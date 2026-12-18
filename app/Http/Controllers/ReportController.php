<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\ReportExportTrait;
use App\Http\Controllers\Traits\ReportLocationTrait;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Company;
use App\Models\FunctionalLocation;
use App\Models\Report;
use App\Models\Technician;
use App\Services\PencarianLaporanService;
use App\Services\ReportCopyService;
use App\Services\Shift\JamKerjaService;
use App\Services\TechnicianKinerjaService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    use ReportExportTrait;
    use ReportLocationTrait;

    /**
     * Halaman daftar laporan.
     *
     * Aturan hitungan angka ringkasan (kartu jenis pekerjaan, kartu status,
     * dan kartu "Total Pekerjaan"):
     *   - Satu laporan = satu baris tampilan. Salinan kolaborasi
     *     (collaborator_of) dan salinan multi alat (multi_of) TIDAK dihitung.
     *   - Kartu jenis pekerjaan & kartu status memakai seluruh filter yang
     *     sedang aktif KECUALI filter yang dipegang kartu itu sendiri
     *     (jenis_pekerjaan / status), supaya angkanya tidak berubah menjadi
     *     nol saat kartu itu sendiri dipakai sebagai filter.
     *   - "Total Pekerjaan" memakai angka paginator, jadi DIJAMIN sama dengan
     *     jumlah baris tabel yang tampil pada filter yang sedang aktif.
     *
     * @param  Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $tampilan     = $request->get('tampilan') === 'shift' ? 'shift' : 'reguler';
        $grubAktif    = $tampilan === 'shift' ? $this->resolveGrub($request->get('grub')) : null;
        $cariAktif    = $request->filled('search');
        $kataKunci    = trim((string) $request->get('search', ''));
        $cakupanSemua = $this->pakaiSemuaTanggal($request);

        // Bila daftar disaring ke SATU teknisi TANPA parameter tampilan (mis.
        // tautan lama atau isian filter teknisi di halaman Laporan), ikuti mode
        // teknisi itu supaya daftarnya tidak tampak kosong: pekerja shift
        // (Grub A-D) dibuka pada tampilan Shift beserta grub-nya, sedangkan
        // teknisi non-shift tetap Reguler. Parameter tampilan yang dikirim
        // eksplisit (tab Reguler/Shift) tetap dihormati.
        if (! $request->filled('tampilan') && $request->filled('technician_id')) {
            $teknisiFilter = Technician::find($request->get('technician_id'));

            if ($teknisiFilter !== null && Technician::grupShift($teknisiFilter->group)) {
                $tampilan  = 'shift';
                $grubAktif = $this->resolveGrub($request->get('grub')) ?? $this->resolveGrub($teknisiFilter->group);
            }
        }

        // Mode pencarian/semua tanggal menampilkan Reguler DAN Shift sekaligus,
        // kecuali daftar sedang disaring ke satu teknisi (tab teknisi itu
        // dipertahankan agar jumlah man hour-nya tidak berubah).
        if ($cakupanSemua && ! $request->filled('technician_id')) {
            $tampilan  = 'semua';
            $grubAktif = null;
        }

        $tanggalAktif = $this->resolveTanggal($request->get('tanggal'));
        $pakaiRentang = $request->filled('date_from') || $request->filled('date_to');

        $query = $this->buildReportQuery($request, $tampilan, $grubAktif, $tanggalAktif);

        // Ringkasan jenis pekerjaan & status: query yang sama tanpa filter
        // jenis_pekerjaan/status (sebelum paginasi).
        $queryRingkasan = $this->buildReportQuery($request, $tampilan, $grubAktif, $tanggalAktif, false);

        $countEI        = (clone $queryRingkasan)->where('jenis_pekerjaan', 'EI')->count();
        $countMekanik   = (clone $queryRingkasan)->where('jenis_pekerjaan', 'Mekanik')->count();
        $countCmPm      = (clone $queryRingkasan)->where('jenis_pekerjaan', 'CM/PM')->count();
        $countFabrikasi = (clone $queryRingkasan)->where('jenis_pekerjaan', 'Fabrikasi')->count();
        $countSipil     = (clone $queryRingkasan)->where('jenis_pekerjaan', 'Sipil')->count();
        $countIT        = (clone $queryRingkasan)->where('jenis_pekerjaan', 'IT')->count();
        $countProject   = (clone $queryRingkasan)->where('jenis_pekerjaan', 'Project')->count();
        $countUmum      = (clone $queryRingkasan)->where('jenis_pekerjaan', 'UMUM')->count();
        $countContinue  = (clone $queryRingkasan)->where('status', 'continue')->count();
        $countDone      = (clone $queryRingkasan)->where('status', 'completed')->count();

        $reports = $query
            ->with(['technician', 'area', 'asset', 'functionalLocation', 'linkedFinding', 'multiItems', 'collaboratorReports.technician']);

        if ($cariAktif) {
            // Pencarian: yang paling relevan di atas, lalu tanggal terbaru.
            // Urutan relevansi memakai SATU sumber aturan dengan dropdown saran.
            app(PencarianLaporanService::class)->terapkanUrutan($reports, (string) $request->search);
            $reports->orderByDesc('report_date')->orderByDesc('id');
        } else {
            // Laporan terbaru di paling atas; dalam satu tanggal diurutkan dari
            // yang paling akhir dibuat (created_at, lalu id sebagai penentu).
            $reports->orderByDesc('report_date')
                ->orderByDesc('created_at')
                ->orderByDesc('id');
        }

        $reports = $reports->paginate(25)->withQueryString();

        // Kartu "Total Pekerjaan" memakai angka paginator supaya DIJAMIN sama
        // dengan jumlah baris tabel ("Menampilkan 1-25 dari N pekerjaan") pada
        // filter yang sedang aktif.
        $totalLaporan = $reports->total();

        // Append jumlah foto dokumentasi & hygiene ke setiap laporan di
        // halaman ini (bukan kolom DB — dihitung dari array JSON).
        $reports->getCollection()->transform(function (Report $report) {
            $report->photo_doc_count = count($report->photo_documentation ?? []);
            $report->photo_hyg_count = count($report->photo_hygiene_clearance ?? []);

            // Kolom hitung urutan pencarian tidak perlu ikut tampil/serialisasi.
            $report->makeHidden('relevansi');

            return $report;
        });

        // Navigasi tanggal tidak dipakai pada mode semua tanggal/pencarian
        // maupun saat rentang tanggal sedang dipakai.
        $tanggalSekitar = ($cakupanSemua || $pakaiRentang)
            ? ['sebelumnya' => null, 'berikutnya' => null, 'daftar' => collect()]
            : $this->tanggalSekitar($request, $tampilan, $grubAktif, $tanggalAktif);

        $areas       = app(\App\Services\LocationHierarchyService::class)->semuaArea();

        if ($request->filled('area_id')
            && ! $areas->contains(fn ($area) => (int) $area->id === (int) $request->area_id)) {
            $lama = Area::find($request->area_id);

            if ($lama !== null) {
                $areas->push($lama);
            }
        }

        $pohonLokasi = Company::query()
            ->with([
                'departments' => function ($query): void {
                    $query->orderBy('code')->with([
                        'areas' => fn ($q) => $q->orderBy('code'),
                    ]);
                },
            ])
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $lokasiTerpilih = $this->labelLokasiTerpilih($request, $pohonLokasi);

        // Pilihan lokasi bertingkat seperti halaman Asset: PT -> Departemen ->
        // Area. Induk dilengkapi dari pilihan lama (mis. URL hanya berisi
        // department_id/area_id) supaya dropdown tetap menampilkan pilihan aktif.
        $ptTerpilihId   = (int) $request->query('pt_id', 0);
        $deptTerpilihId = (int) $request->query('department_id', 0);
        $areaTerpilihId = (int) $request->query('area_id', 0);

        $ptAktif   = null;
        $deptAktif = null;
        $areaAktif = null;

        if ($areaTerpilihId > 0) {
            foreach ($pohonLokasi as $pt) {
                foreach ($pt->departments as $dept) {
                    $area = $dept->areas->firstWhere('id', $areaTerpilihId);

                    if ($area !== null) {
                        $areaAktif = $area;
                        $deptAktif = $dept;
                        $ptAktif   = $pt;
                        break 2;
                    }
                }
            }
        }

        if ($deptAktif === null && $deptTerpilihId > 0) {
            foreach ($pohonLokasi as $pt) {
                $dept = $pt->departments->firstWhere('id', $deptTerpilihId);

                if ($dept !== null) {
                    $deptAktif = $dept;
                    $ptAktif   = $pt;
                    break;
                }
            }
        }

        if ($ptAktif === null && $ptTerpilihId > 0) {
            $ptAktif = $pohonLokasi->firstWhere('id', $ptTerpilihId);
        }

        $ptTerpilihId         = (int) ($ptAktif?->id ?? 0);
        $deptTerpilihId       = (int) ($deptAktif?->id ?? 0);
        $areaTerpilihId       = (int) ($areaAktif?->id ?? 0);
        $departemenTersedia   = $ptAktif?->departments ?? collect();
        $areaTersedia         = $deptAktif?->areas ?? collect();

        $technicians = Technician::orderBy('name')->get(['id', 'name', 'nik']);
        // Pilihan grub hanya untuk pekerja shift (Grub A-D); reguler & reguler
        // staff masuk ke tampilan Reguler, bukan ke daftar grub.
        $grubOptions = array_intersect_key(Technician::GROUPS, array_flip(Technician::GRUP_SHIFT));

        // Lokasi spesifik dari klik saran "Lokasi" tidak punya kotak sendiri
        // di Filter Lanjutan; ditampilkan sebagai chip di banner pencarian.
        $funclocAktif = $request->filled('funcloc_id')
            ? FunctionalLocation::find($request->funcloc_id)
            : null;

        return view('reports.index', compact(
            'reports', 'areas', 'pohonLokasi', 'lokasiTerpilih', 'technicians', 'grubOptions',
            'totalLaporan', 'countEI', 'countMekanik', 'countCmPm', 'countFabrikasi', 'countSipil',
            'countIT', 'countProject', 'countUmum', 'countContinue', 'countDone',
            'tampilan', 'grubAktif', 'tanggalAktif', 'pakaiRentang', 'tanggalSekitar',
            'cariAktif', 'cakupanSemua', 'kataKunci', 'funclocAktif',
            'departemenTersedia', 'areaTersedia', 'ptTerpilihId', 'deptTerpilihId', 'areaTerpilihId'
        ));
    }

    /**
     * Label ringkas lokasi terpilih pada filter hierarki PT > DEPT > AREA.
     *
     * @param  Request                                      $request
     * @param  \Illuminate\Support\Collection<int,Company>  $pohonLokasi
     * @return string
     */
    private function labelLokasiTerpilih(Request $request, $pohonLokasi): string
    {
        $ptId   = (int) $request->query('pt_id', 0);
        $deptId = (int) $request->query('department_id', 0);
        $areaId = (int) $request->query('area_id', 0);

        if ($ptId <= 0 && $deptId <= 0 && $areaId <= 0) {
            return 'Semua Lokasi';
        }

        foreach ($pohonLokasi as $pt) {
            if ($areaId > 0) {
                foreach ($pt->departments as $dept) {
                    $area = $dept->areas->firstWhere('id', $areaId);

                    if ($area !== null) {
                        return $pt->code . ' / ' . $dept->code . ' / ' . $area->code . ' - ' . $area->name;
                    }
                }
            } elseif ($deptId > 0) {
                $dept = $pt->departments->firstWhere('id', $deptId);

                if ($dept !== null) {
                    return $pt->code . ' / ' . $dept->code . ' - ' . $dept->name;
                }
            } elseif ((int) $pt->id === $ptId) {
                return 'PT ' . $pt->code . ($pt->name !== $pt->code ? ' - ' . $pt->name : '');
            }
        }

        if ($areaId > 0) {
            $lama = Area::find($areaId);

            if ($lama !== null) {
                return $lama->code . ' - ' . $lama->name;
            }
        }

        return 'Lokasi terpilih';
    }

    /**
     * Query dasar laporan: aturan konsolidasi + filter tampilan/grup + filter
     * lanjutan, TANPA filter tanggal (filter tanggal ditambahkan oleh
     * buildReportQuery()).
     *
     * Aturan yang dipakai:
     *   - Laporan kolaborasi tampil sebagai SATU baris: hanya laporan induk
     *     (collaborator_of NULL) yang diambil; daftar kolaborator dibaca dari
     *     relasi collaboratorReports. Salinan multi alat (multi_of) juga bukan
     *     baris tersendiri.
     *   - PENGECUALIAN (05/10/2026): bila daftar disaring ke SATU teknisi
     *     (technician_id), salinan kolaborasi milik teknisi itu IKUT tampil.
     *     Baris itulah pekerjaan yang tercatat atas namanya, sehingga jumlahnya
     *     sama dengan kolom "Pekerjaan" pada Rincian Man Hour Harian teknisi
     *     tersebut (baris "N laporan" di sana membuka halaman ini).
     *   - Tampilan "reguler" memuat laporan teknisi non-shift: grup 'reguler'
     *     dan 'reguler_staff' (termasuk teknisi yang grupnya belum diisi).
     *   - Tampilan "shift" memuat laporan teknisi grub/staff grub (A-D) dan
     *     laporan non-shift yang MENCANTUMKAN kolaborator shift/staff grub.
     *     Laporan seperti itu dipindahkan dari Reguler ke Shift supaya tetap
     *     satu baris dan tidak muncul di dua tab. Bila daftar disaring ke satu
     *     teknisi, laporan tetap muncul pada grup teknisi yang difilter agar
     *     jumlah di halaman teknisi/man hour tidak berubah.
     *
     * @param  Request      $request
     * @param  string       $tampilan             'reguler', 'shift', atau 'semua' (keduanya)
     * @param  string|null  $grubAktif            Kunci grub terpilih (khusus shift)
     * @param  bool         $sertakanJenisStatus  Ikutkan filter jenis_pekerjaan & status
     * @return \Illuminate\Database\Eloquent\Builder<Report>
     */
    private function buildBaseQuery(Request $request, string $tampilan, ?string $grubAktif, bool $sertakanJenisStatus = true)
    {
        $query = Report::query()->whereNull('multi_of');

        // Konsolidasi kolaborasi hanya berlaku pada daftar UMUM (tanpa saringan
        // teknisi). Bila daftar disaring ke satu teknisi, salinan kolaborasi
        // milik teknisi itu ikut tampil supaya jumlahnya sama dengan kolom
        // "Pekerjaan" pada Rincian Man Hour Harian (baris "N laporan" di sana
        // membuka halaman ini). Salinan multi alat (multi_of) tetap tidak
        // tampil karena pekerjaan itu sudah terwakili laporan induknya.
        if (!$request->filled('technician_id')) {
            $query->whereNull('collaborator_of');
        }

        $this->applyGroupFilter($query, $tampilan, $grubAktif, $request->filled('technician_id'));

        if ($request->filled('report_type')) {
            $query->where('report_type', $request->report_type);
        }

        if ($request->filled('work_classification')) {
            $query->where('work_classification', $request->work_classification);
        }

        if ($request->filled('area_id')) {
            $query->where('area_id', $request->area_id);
        } elseif ($request->filled('department_id')) {
            $areaIds = Area::query()
                ->where('department_id', $request->department_id)
                ->pluck('id')
                ->all();

            $query->whereIn('area_id', $areaIds !== [] ? $areaIds : [0]);
        } elseif ($request->filled('pt_id')) {
            $areaIds = Area::query()
                ->whereHas('department', fn ($q) => $q->where('company_id', $request->pt_id))
                ->pluck('id')
                ->all();

            $query->whereIn('area_id', $areaIds !== [] ? $areaIds : [0]);
        }

        // Lokasi spesifik dari saran pencarian (klik item "Lokasi").
        if ($request->filled('funcloc_id')) {
            $query->where('funcloc_id', $request->funcloc_id);
        }

        if ($request->filled('technician_id')) {
            $query->where('technician_id', $request->technician_id);
        }

        if ($request->filled('asset_code')) {
            $assetCode = $request->asset_code;
            // Kode alat dari kotak "Kode Alat" maupun saran pencarian: cocokkan
            // tech ident ATAU nomor equipment supaya alat yang belum punya tech
            // ident tetap bisa dibuka dari saran.
            $query->whereHas('asset', function ($q) use ($assetCode) {
                $q->where('tech_ident_no', 'like', '%' . $assetCode . '%')
                    ->orWhere('equipment_no', 'like', '%' . $assetCode . '%');
            });
        }

        if ($request->filled('work_description')) {
            $query->where('work_description', 'like', '%' . $request->work_description . '%');
        }

        if ($request->filled('search')) {
            // Seluruh aturan kata kunci (multi-kata, sinonim, relasi) ada di
            // PencarianLaporanService supaya daftar hasil dan dropdown saran
            // memakai aturan yang sama.
            app(PencarianLaporanService::class)->terapkan($query, (string) $request->search);
        }

        if ($request->filled('report_code')) {
            $query->where('report_code', 'like', '%' . $request->report_code . '%');
        }

        if ($sertakanJenisStatus && $request->filled('jenis_pekerjaan')) {
            $query->where('jenis_pekerjaan', $request->jenis_pekerjaan);
        }

        // Filter status pekerjaan (mis. 'continue' = pekerjaan belum selesai).
        if ($sertakanJenisStatus && $request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query;
    }

    /**
     * Susun query laporan yang tampil pada tabel halaman laporan: query dasar
     * (buildBaseQuery) ditambah filter tanggal — satu hari (default hari ini),
     * atau rentang bila date_from / date_to diisi.
     *
     * @param  Request         $request
     * @param  string          $tampilan             'reguler', 'shift', atau 'semua' (keduanya)
     * @param  string|null     $grubAktif            Kunci grub terpilih (khusus shift)
     * @param  \Carbon\Carbon  $tanggalAktif         Tanggal aktif (dipakai bila tanpa rentang)
     * @param  bool            $sertakanJenisStatus  Ikutkan filter jenis_pekerjaan & status
     * @return \Illuminate\Database\Eloquent\Builder<Report>
     */
    private function buildReportQuery(Request $request, string $tampilan, ?string $grubAktif, $tanggalAktif, bool $sertakanJenisStatus = true)
    {
        $query = $this->buildBaseQuery($request, $tampilan, $grubAktif, $sertakanJenisStatus);

        if ($request->filled('date_from')) {
            $query->whereDate('report_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('report_date', '<=', $request->date_to);
        }

        if (! $request->filled('date_from') && ! $request->filled('date_to')) {
            // Khusus popup Export Laporan: centang "seluruh data" mengirim
            // tanpa_batas=1 sehingga batas tanggal satu hari dilewati.
            // Mode pencarian/semua tanggal (cakupan=semua) juga melewati batas
            // satu hari supaya kata kunci mencari SELURUH riwayat. Rentang
            // tanggal yang diisi eksplisit tetap menang (blok di atas).
            if (! $request->boolean('tanpa_batas') && ! $this->pakaiSemuaTanggal($request)) {
                $query->whereDate('report_date', $tanggalAktif->toDateString());
            }
        }

        return $query;
    }

    /**
     * Apakah daftar laporan memakai cakupan SEMUA tanggal.
     *
     * Dinyalakan oleh kotak pencarian utama (cakupan=semua) atau oleh
     * pencarian tanpa parameter tanggal/tampilan (tautan lama). Mode ini
     * melewati batas satu hari dan menampilkan Reguler + Shift sekaligus,
     * kecuali daftar sedang disaring ke satu teknisi.
     *
     * @param  Request  $request  Permintaan halaman laporan/export
     * @return bool
     */
    private function pakaiSemuaTanggal(Request $request): bool
    {
        if ($request->input('cakupan') === 'semua') {
            return true;
        }

        return $request->filled('search')
            && ! $request->filled('tanggal')
            && ! $request->filled('date_from')
            && ! $request->filled('date_to')
            && ! $request->filled('tampilan');
    }

    /**
     * Terapkan filter grup teknisi sesuai tampilan yang dipilih.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<Report>  $query
     * @param  string       $tampilan       'reguler', 'shift', atau 'semua'
     * @param  string|null  $grubAktif      Kunci grub terpilih (khusus shift)
     * @param  bool         $saringTeknisi  True bila daftar difilter ke satu teknisi
     * @return void
     */
    private function applyGroupFilter($query, string $tampilan, ?string $grubAktif, bool $saringTeknisi = false): void
    {
        // Tampilan 'semua' (diputuskan user 08/10/2026) = pilihan "Keduanya"
        // pada popup export: pekerja reguler DAN shift ikut, jadi tidak ada
        // penyaringan grup sama sekali. Halaman Laporan tidak pernah mengirim
        // nilai ini (selalu 'reguler' atau 'shift'), jadi perilakunya utuh.
        if ($tampilan === 'semua') {
            return;
        }

        if ($tampilan === 'shift') {
            // Tampilan Shift memuat pekerja shift (Grub A-D), Staff Grub yang
            // menaungi grub itu (keputusan user 15/10/2026), DAN laporan
            // non-shift yang mencantumkan kolaborator shift/staff grub.
            // Laporan non-shift itu dipindahkan dari Reguler, bukan diduplikasi.
            $kelompok = Technician::grupTampilanShift($grubAktif);

            $query->where(function ($q) use ($kelompok) {
                $q->whereHas('technician', function ($sub) use ($kelompok) {
                    $sub->whereIn('group', $kelompok);
                })->orWhere(function ($sub) use ($kelompok) {
                    $sub->whereHas('technician', function ($pelapor) {
                        $pelapor->whereIn('group', Technician::GRUP_NON_SHIFT)
                            ->orWhereNull('group');
                    })->whereHas('collaboratorReports.technician', function ($kolaborator) use ($kelompok) {
                        $kolaborator->whereIn('group', $kelompok);
                    });
                });
            });

            return;
        }

        // Reguler: grup 'reguler' DAN 'reguler_staff' (keduanya non-shift),
        // termasuk teknisi yang grupnya belum diisi. Laporan yang punya
        // kolaborator shift/staff grub TIDAK ditampilkan di Reguler umum.
        // Pengecualian: saat daftar difilter ke satu teknisi, laporan tetap
        // tampil pada grup teknisi itu supaya jumlah di halaman teknisi/man
        // hour tidak berubah.
        $query->whereHas('technician', function ($q) {
            $q->whereIn('group', Technician::GRUP_NON_SHIFT)->orWhereNull('group');
        });

        if (! $saringTeknisi) {
            $query->whereDoesntHave('collaboratorReports.technician', function ($q) {
                $q->whereIn('group', array_merge(Technician::GRUP_SHIFT, Technician::GRUP_STAFF));
            });
        }
    }

    /**
     * Pastikan kunci grub yang dipilih benar-benar ada pada daftar grup.
     *
     * @param  string|null  $grub
     * @return string|null
     */
    private function resolveGrub(?string $grub): ?string
    {
        if ($grub === null || $grub === '') {
            return null;
        }

        return array_key_exists($grub, Technician::GROUPS) ? $grub : null;
    }

    /**
     * Tentukan tanggal aktif halaman laporan (default hari ini).
     *
     * @param  string|null  $tanggal  Format Y-m-d
     * @return \Carbon\Carbon
     */
    private function resolveTanggal(?string $tanggal)
    {
        if ($tanggal === null || $tanggal === '') {
            return now()->startOfDay();
        }

        try {
            return \Carbon\Carbon::createFromFormat('Y-m-d', $tanggal)->startOfDay();
        } catch (\Exception $e) {
            return now()->startOfDay();
        }
    }


    /**
     * Cari tanggal laporan terdekat sebelum/sesudah tanggal aktif, plus daftar
     * tanggal terakhir yang punya laporan (untuk tombol lompat cepat).
     *
     * Hitungan per tanggal memakai definisi yang SAMA dengan tabel: satu
     * laporan = satu baris (salinan kolaborasi & salinan multi alat tidak
     * dihitung) dan mengikuti seluruh filter yang sedang aktif kecuali tanggal.
     *
     * @param  Request         $request
     * @param  string          $tampilan
     * @param  string|null     $grubAktif
     * @param  \Carbon\Carbon  $tanggalAktif
     * @return array{sebelumnya: string|null, berikutnya: string|null, daftar: \Illuminate\Support\Collection}
     */
    private function tanggalSekitar(Request $request, string $tampilan, ?string $grubAktif, $tanggalAktif): array
    {
        $dasar = $this->buildBaseQuery($request, $tampilan, $grubAktif);

        $sebelumnya = (clone $dasar)
            ->whereDate('report_date', '<', $tanggalAktif->toDateString())
            ->max('report_date');

        $berikutnya = (clone $dasar)
            ->whereDate('report_date', '>', $tanggalAktif->toDateString())
            ->min('report_date');

        $daftar = (clone $dasar)
            ->selectRaw('report_date, count(*) as jumlah')
            ->whereNotNull('report_date')
            ->groupBy('report_date')
            ->orderByDesc('report_date')
            ->limit(10)
            ->get()
            ->map(fn ($baris) => [
                'tanggal' => \Carbon\Carbon::parse($baris->report_date)->toDateString(),
                'jumlah'  => (int) $baris->jumlah,
            ]);

        return [
            'sebelumnya' => $sebelumnya !== null ? \Carbon\Carbon::parse($sebelumnya)->toDateString() : null,
            'berikutnya' => $berikutnya !== null ? \Carbon\Carbon::parse($berikutnya)->toDateString() : null,
            'daftar'     => $daftar,
        ];
    }

    /**
     * Tampilkan form laporan baru (dibuat manual oleh admin di web).
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $areas = app(\App\Services\LocationHierarchyService::class)->semuaArea();

        return view('reports.create', compact('areas'));
    }

    /**
     * Simpan laporan baru yang dibuat manual oleh admin di web.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'report_date'             => 'required|date',
            'work_description'        => 'required|string',
            'work_duration_minutes'   => 'required|integer|min:0',
            'root_cause'              => 'nullable|string',
            // Temuan (finding) — dicatat teknisi setelah root cause, opsional.
            'finding'                 => 'nullable|string',
            'area_id'                 => 'nullable|exists:areas,id',
            'funcloc_id'              => 'nullable|exists:functional_locations,id',
            'asset_id'                => 'nullable|exists:assets,id',
            'report_type'             => 'required|in:equipment_repair,area_work,general',
            'work_classification'     => 'nullable|in:zpm1,zpm3,zpm6,zpm5,zpm7,zpm8',
            'jenis_pekerjaan'         => 'nullable|in:CM,dCM,PM,EI,Mekanik,CM/PM,Fabrikasi,Sipil,IT,Project,UMUM',
            'linked_finding_id'       => 'nullable|exists:cm_findings,id',
            'sesuai_rencana'          => 'nullable|in:ya,tidak',
            'tanggal_kejadian'        => 'nullable|date',
            'equipment_tag'           => 'nullable|string|max:100',
        ]);

        // Validasi khusus dCM: sesuai_rencana wajib bila jenis dCM
        if (($validated['jenis_pekerjaan'] ?? '') === 'dCM' && empty($validated['sesuai_rencana'])) {
            return back()->withErrors(['sesuai_rencana' => 'Untuk pekerjaan dCM, field "Sesuai Rencana" wajib diisi.'])
                ->withInput();
        }

        // Validasi non-dCM: null-kan sesuai_rencana
        if (($validated['jenis_pekerjaan'] ?? '') !== 'dCM') {
            $validated['sesuai_rencana'] = null;
        }

        $validated['report_code']    = Report::generateReportCode();
        // Status 'draft' sudah tidak dipakai; laporan manual langsung 'completed'.
        $validated['status']         = $request->status ?? 'completed';
        $validated['is_manually_edited'] = true;

        $report = Report::create($validated);

        return redirect()->route('reports.show', $report)
            ->with('success', 'Laporan berhasil dibuat.');
    }

    public function show(Report $report)
{
    $report->load([
        'technician',
        'area',
        'asset',
        'aiSuggestions.suggestedArea',
        'aiSuggestions.suggestedAsset',
        'creator',
        'parentReport.technician',
        'collaboratorReports.technician',
        'linkedFinding',
        'cmEquipment',
    ]);

    // Variabel untuk dropdown inline edit di show.blade.php.
    // Mengikuti pola yang sama dengan edit() agar prefetch awal sudah terisi.
    $areas = app(\App\Services\LocationHierarchyService::class)->semuaArea();

    if ($report->area_id !== null
        && ! $areas->contains(fn ($area) => (int) $area->id === (int) $report->area_id)) {
        $lama = Area::find($report->area_id);

        if ($lama !== null) {
            $areas->push($lama);
        }
    }

    $funcLocs = $report->area_id
        ? FunctionalLocation::where('area_id', $report->area_id)->orderBy('code')->get(['id', 'code', 'name', 'level'])
        : collect();

    $assets = $report->area_id
        ? Asset::where('area_id', $report->area_id)->orderBy('tech_ident_no')->get(['id', 'equipment_no', 'tech_ident_no', 'description'])
        : collect();

    // Data pengelolaan (laporan induk, kolaborator, teknisi, alat tambahan)
    // dipakai kartu Kolaborasi Teknisi & Alat/Lokasi Tambahan pada halaman
    // detail, karena halaman edit terpisah sudah tidak ada lagi.
    $pengelolaan = $this->dataPengelolaanLaporan($report);

    // Data kartu "Teknisi Pelaksana" pada kolom kanan (profil + grafik kinerja).
    $kartuTeknisi = $this->siapkanKartuTeknisi($report, $pengelolaan['laporanInduk'], $pengelolaan['kolaborator']);

    // Boleh tidaknya pengguna kini mengelola laporan ini (batas group STAFF).
    $bolehKelolaLaporan = (bool) auth()->user()?->bolehKelolaLaporan($pengelolaan['laporanInduk']);

    return view('reports.show', array_merge(
        compact('report', 'areas', 'funcLocs', 'assets', 'kartuTeknisi', 'bolehKelolaLaporan'),
        $pengelolaan
    ));
}

    /**
     * Siapkan data pengelolaan laporan untuk halaman DETAIL laporan.
     *
     * Halaman detail adalah SATU-SATUNYA tempat mengubah laporan sekarang
     * (rute reports.edit sudah dihapus), jadi kartu Kolaborasi Teknisi dan
     * Alat/Lokasi Tambahan membutuhkan data yang dulu disiapkan halaman edit.
     * Kolaborator dan alat tambahan SELALU dikelola dari laporan INDUK supaya
     * satu pekerjaan tidak bercabang menjadi banyak daftar.
     *
     * @param  Report  $report  Laporan yang sedang dibuka.
     * @return array<string, mixed>  Kunci: laporanInduk, kolaborator,
     *                               teknisiPilihan, alatTambahan.
     */
    private function dataPengelolaanLaporan(Report $report): array
    {
        // Laporan INDUK dari keluarga laporan ini: salinan kolaborasi
        // (collaborator_of) maupun salinan alat tambahan (multi_of) selalu
        // dikelola dari laporan induknya.
        $laporanInduk = $report->multi_of !== null
            ? $report->multiOf
            : ($report->collaborator_of !== null ? $report->parentReport : $report);

        // Null-safe bila kolom penautnya menunjuk laporan yang sudah terhapus.
        $laporanInduk ??= $report;

        return [
            'laporanInduk'   => $laporanInduk,
            'kolaborator'    => $laporanInduk->collaboratorReports()
                ->with('technician:id,name')
                ->orderBy('id')
                ->get(),
            'teknisiPilihan' => Technician::orderBy('name')->get(['id', 'name', 'nik']),
            'alatTambahan'   => $laporanInduk->multiItems()
                ->with(['asset', 'functionalLocation'])
                ->orderBy('id')
                ->get(),
        ];
    }

    /**
     * Siapkan data kartu "Teknisi Pelaksana" pada kolom kanan halaman detail:
     * profil + angka kinerja + deret bulanan grafik untuk setiap teknisi yang
     * terlibat pada pekerjaan ini.
     *
     * Teknisi yang ikut dihitung (urutannya juga urutan chip di tampilan):
     *   1. pelaksana laporan INDUK (pemilik pekerjaan),
     *   2. pelaksana baris yang sedang dibuka (mis. saat membuka baris salinan),
     *   3. seluruh teknisi kolaborator laporan induk.
     *
     * Laporan tanpa teknisi (data lama) menghasilkan daftar kosong supaya kartu
     * bisa disembunyikan, bukan menampilkan nama kosong.
     *
     * @param  Report                              $report        Laporan yang sedang dibuka
     * @param  Report                              $laporanInduk  Laporan induk pekerjaan ini
     * @param  \Illuminate\Support\Collection       $kolaborator   Baris salinan kolaborasi laporan induk
     * @return array{pelaksana: int|null, daftar: array<int, array<string, mixed>>}
     */
    private function siapkanKartuTeknisi(Report $report, Report $laporanInduk, $kolaborator): array
    {
        $idTeknisi = [];

        if ($laporanInduk->technician_id !== null) {
            $idTeknisi[] = (int) $laporanInduk->technician_id;
        }

        if ($report->technician_id !== null) {
            $idTeknisi[] = (int) $report->technician_id;
        }

        foreach ($kolaborator as $baris) {
            if ($baris->technician_id !== null) {
                $idTeknisi[] = (int) $baris->technician_id;
            }
        }

        $idTeknisi = array_values(array_unique($idTeknisi));

        if ($idTeknisi === []) {
            return ['pelaksana' => null, 'daftar' => []];
        }

        $kinerja = app(TechnicianKinerjaService::class)->ringkasUntuk($idTeknisi);

        // Tidak ada satu pun teknisi yang datanya masih ada: kartu disembunyikan.
        if ($kinerja === []) {
            return ['pelaksana' => null, 'daftar' => []];
        }

        // Pelaksana = pemilik laporan induk; bila datanya tidak ada, ambil
        // teknisi pertama yang masih punya data kinerja.
        $pelaksana = (int) ($laporanInduk->technician_id ?? $idTeknisi[0]);

        if (! isset($kinerja[$pelaksana])) {
            $pelaksana = (int) array_key_first($kinerja);
        }

        foreach ($kinerja as $id => $data) {
            $kinerja[$id]['peran'] = $id === $pelaksana ? 'Pelaksana' : 'Kolaborator';
        }

        return [
            'pelaksana' => $pelaksana,
            'daftar'    => array_values($kinerja),
        ];
    }

    /**
     * Simpan perubahan hasil edit admin pada laporan.
     * Menandai laporan sebagai is_manually_edited agar panel AI di halaman
     * show/index menampilkan badge "Edited" alih-alih persentase confidence.
     * Termasuk perubahan Area, Functional Location, dan Asset (kode alat).
     *
     * @param  Request  $request  Data form edit.
     * @param  Report  $report  Laporan yang diperbarui.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Report $report)
    {
        // Hanya laporan INDUK yang boleh diubah; baris salinan (kolaborasi /
        // alat tambahan) selalu dikelola dari induknya supaya perubahan tidak
        // terpasang sebagian (lihat ReportCopyService::sinkronkanSalinan()).
        if (($galat = $this->penjagaKelolaInduk($report)) !== null) {
            return back()->with('error', $galat);
        }

        // Group STAFF (Reguler Staff / Staff Grub A-D) hanya boleh mengelola
        // laporan grub yang dinaunginya.
        if (($galat = $this->penjagaStafLaporan($report)) !== null) {
            return back()->with('error', $galat);
        }

        $validated = $request->validate([
            'work_description'       => 'required|string',
            // Durasi boleh dikosongkan: bila jam mulai & jam selesai diisi,
            // durasinya dihitung otomatis dari rentang jam (lihat di bawah).
            'work_duration_minutes'  => 'nullable|integer|min:0',
            // Jam kerja format HH:MM. Memakai regex (bukan date_format) supaya
            // nilainya benar-benar jam dan pesan galatnya jelas. Jam SELESAI
            // boleh "24:00" (akhir hari) karena 18 laporan lama memakai nilai
            // itu dan harus bisa disimpan ulang apa adanya
            // (Report::JAM_AKHIR_HARI); jam MULAI tetap 00:00-23:59.
            'start_time'             => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'end_time'               => ['nullable', 'regex:/^(([01]?\d|2[0-3]):[0-5]\d|24:00)$/'],
            'root_cause'              => 'nullable|string',
            // Temuan (finding) — dicatat teknisi setelah root cause, opsional.
            'finding'                 => 'nullable|string',
            'report_date'             => 'required|date',
            'area_id'                 => 'nullable|exists:areas,id',
            'funcloc_id'              => 'nullable|exists:functional_locations,id',
            'asset_id'                => 'nullable|exists:assets,id',
            'work_classification'     => 'nullable|in:zpm1,zpm3,zpm6,zpm5,zpm7,zpm8',
            'jenis_pekerjaan'         => 'nullable|in:CM,dCM,PM,EI,Mekanik,CM/PM,Fabrikasi,Sipil,IT,Project,UMUM',
            'linked_finding_id'       => 'nullable|exists:cm_findings,id',
            'sesuai_rencana'          => 'nullable|in:ya,tidak',
            'tanggal_kejadian'        => 'nullable|date',
            'equipment_tag'           => 'nullable|string|max:100',
            // Tipe laporan & status boleh dikirim dari form edit. Dibuat
            // nullable supaya pemanggil lama (mis. uji yang hanya mengirim
            // sebagian data) tidak memaksa nilai baru dan status lama tidak
            // ikut terhapus.
            'report_type'             => 'nullable|in:equipment_repair,area_work,general',
            'status'                  => 'nullable|in:completed,continue,needs_review',
        ], [
            'start_time.regex' => 'Jam mulai harus format HH:MM (contoh 08:00).',
            'end_time.regex'   => 'Jam selesai harus format HH:MM (contoh 09:00) atau 24:00 untuk akhir hari.',
        ]);

        // Jam mulai = jam selesai BUKAN rentang, jadi ditolak dengan pesan yang
        // jelas. Tanpa penjaga ini durasi bisa tersimpan 0 menit (man hour
        // hilang) atau 24 jam hanya karena salah ketik pada satu sisi.
        $menitMulai   = Report::menitDariJam($validated['start_time'] ?? null);
        $menitSelesai = Report::menitDariJam($validated['end_time'] ?? null);

        if ($menitMulai !== null && $menitSelesai !== null && $menitMulai === $menitSelesai) {
            return back()
                ->withErrors(['end_time' => 'Jam selesai tidak boleh sama dengan jam mulai.'])
                ->withInput();
        }

        // Durasi dikosongkan + jam mulai/selesai terisi -> hitung dari rentang
        // jam lewat SATU sumber aturan (JamKerjaService::durasiKerja()):
        // selisih jam menurut Report::durasiDariJam() (jam selesai lebih kecil
        // dari jam mulai = melewati tengah malam ditambah 24 jam, jam selesai
        // 24:00 = akhir hari) DIKURANGI istirahat hari itu untuk pekerja
        // non-shift. Contoh: reguler Selasa 10:00-16:00 = 360 - 60 (istirahat
        // 12:00-13:00) = 300 menit; pekerja shift tetap 8 jam penuh. Bila durasi
        // kosong DAN jam juga kosong, nilai lama DIPERTAHANKAN (kolom dihapus
        // dari data update) supaya angka man hour tidak hilang karena kolom
        // terlewat; isi 0 bila memang ingin dinolkan.
        $durasiDikirim = $validated['work_duration_minutes'] ?? null;

        if ($durasiDikirim === null || $durasiDikirim === '') {
            $jamMulai   = $validated['start_time'] ?? null;
            $jamSelesai = $validated['end_time'] ?? null;

            $durasi = $jamMulai !== null && $jamSelesai !== null
                ? app(JamKerjaService::class)->durasiKerja(
                    $report->technician,
                    Carbon::parse($validated['report_date']),
                    $jamMulai,
                    $jamSelesai
                )
                : null;

            if ($durasi !== null) {
                $validated['work_duration_minutes'] = $durasi;
            } else {
                unset($validated['work_duration_minutes']);
            }
        }

        // Status yang dikirim form edit ikut menyetel completed_at seperti
        // tombol status di halaman detail: 'completed' -> waktu selesai diisi
        // (nilai lama dipertahankan bila sudah pernah selesai), status lain
        // (continue / needs_review) mengosongkan waktu selesai.
        if (! empty($validated['status'])) {
            $validated['completed_at'] = $validated['status'] === 'completed'
                ? ($report->completed_at ?? now())
                : null;
        } else {
            unset($validated['status']);
        }

        // Validasi khusus dCM: sesuai_rencana wajib jika jenis diisi dCM
        if (($validated['jenis_pekerjaan'] ?? '') === 'dCM' && empty($validated['sesuai_rencana'])) {
            return back()->withErrors(['sesuai_rencana' => 'Untuk pekerjaan dCM, field "Sesuai Rencana" wajib diisi.'])
                ->withInput();
        }

        // Validasi non-dCM: null-kan sesuai_rencana
        if (($validated['jenis_pekerjaan'] ?? '') !== 'dCM') {
            $validated['sesuai_rencana'] = null;
        }

        // Jaring pengaman: bila form tidak mengirim jenis pekerjaan sama sekali
        // (isian dikosongkan), klasifikasi IT yang sudah tercatat tidak ikut
        // terhapus — jenis ini dulu hanya bisa dipilih dari wizard Telegram.
        if (empty($validated['jenis_pekerjaan']) && $report->jenis_pekerjaan === 'IT') {
            $validated['jenis_pekerjaan'] = 'IT';
        }

        $validated['is_manually_edited'] = true;

        $report->update($validated);

        // Perubahan laporan INDUK disebarkan ke SELURUH baris salinannya
        // (kolaborasi & alat tambahan) supaya isinya tidak pernah berbeda.
        app(ReportCopyService::class)->sinkronkanSalinan($report);

        return redirect()->route('reports.show', $report)
            ->with('success', 'Laporan berhasil diperbarui.');
    }

    /**
     * Ubah status laporan dari jalur lama (tombol pintas).
     *
     * Sama seperti update(): hanya laporan INDUK yang boleh diubah, dan
     * perubahan statusnya ikut disebarkan ke seluruh baris salinannya.
     *
     * @param  Request  $request  Berisi status baru
     * @param  Report   $report   Laporan yang diubah
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateStatus(Request $request, Report $report)
    {
        if (($galat = $this->penjagaKelolaInduk($report)) !== null) {
            return back()->with('error', $galat);
        }

        if (($galat = $this->penjagaStafLaporan($report)) !== null) {
            return back()->with('error', $galat);
        }

        $request->validate([
            // 'draft' sudah tidak dipakai lagi (lihat migration 2026_09_26_000005).
            'status' => 'required|in:needs_review,completed,continue',
        ]);

        $data = ['status' => $request->status];
        if ($request->status === 'completed') {
            $data['completed_at'] = now();
        } else {
            $data['completed_at'] = null;
        }

        $report->update($data);

        // Status baris salinan mengikuti status laporan induknya.
        app(ReportCopyService::class)->sinkronkanSalinan($report);

        return back()->with('success', 'Status laporan berhasil diperbarui.');
    }

    /**
     * Tambah foto ke laporan lewat upload manual admin (web), bukan dari bot.
     * Disk & folder mengikuti config('telegram.photo_disk'/'photo_folder')
     * yang sama dipakai PhotoStorageService, supaya accessor URL di Model
     * Report tetap konsisten untuk foto dari sumber manapun.
     *
     * Mendukung dua bentuk kiriman:
     *   - `photo`   : satu berkas (dipakai form di halaman detail laporan).
     *   - `photos[]`: banyak berkas sekaligus (dipakai halaman edit laporan).
     *
     * Balasan JSON (berisi daftar URL terbaru) bila pemanggilnya fetch, atau
     * redirect kembali bila pemanggilnya form biasa.
     *
     * @param  Request  $request  Permintaan berisi berkas foto dan jenisnya
     * @param  Report   $report   Laporan yang diberi foto
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function addPhoto(Request $request, Report $report)
    {
        $maxKb = (int) (config('telegram.photo_max_bytes', 20 * 1024 * 1024) / 1024);

        $request->validate([
            'photo'    => "nullable|image|mimes:jpg,jpeg,png,webp|max:{$maxKb}",
            'photos'   => 'nullable|array',
            'photos.*' => "image|mimes:jpg,jpeg,png,webp|max:{$maxKb}",
            'type'     => 'required|in:documentation,hygiene',
        ]);

        $berkas = $this->kumpulkanBerkasFoto($request);

        if (($galat = $this->penjagaFotoInduk($report)) !== null) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $galat], 422);
            }

            return back()->with('error', $galat);
        }

        if (($galat = $this->penjagaStafLaporan($report)) !== null) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $galat], 422);
            }

            return back()->with('error', $galat);
        }

        if ($berkas === []) {
            $pesan = 'Tidak ada berkas foto yang dikirim.';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $pesan], 422);
            }

            return back()->with('error', $pesan);
        }

        $disk   = config('telegram.photo_disk', 'public');
        $folder = config('telegram.photo_folder', 'reports');
        $kolom  = $request->type === 'hygiene' ? 'photo_hygiene_clearance' : 'photo_documentation';

        $photos = $report->{$kolom} ?? [];

        foreach ($berkas as $file) {
            $photos[] = $file->store(
                "{$folder}/" . now()->format('Y/m/d') . "/{$report->id}",
                $disk
            );
        }

        $report->update([$kolom => array_values($photos)]);

        $pesan = count($berkas) . ' foto berhasil ditambahkan ke laporan.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
                'foto'    => [
                    'documentation' => $report->photo_documentation_urls,
                    'hygiene'       => $report->photo_hygiene_urls,
                ],
            ]);
        }

        return back()->with('success', $pesan);
    }

    /**
     * Kumpulkan berkas foto dari permintaan, baik bentuk tunggal (`photo`)
     * maupun bentuk banyak (`photos[]`).
     *
     * @param  Request  $request  Permintaan
     * @return array<int, \Illuminate\Http\UploadedFile>  Berkas foto yang dikirim
     */
    private function kumpulkanBerkasFoto(Request $request): array
    {
        $berkas = [];

        if ($request->hasFile('photo')) {
            $berkas[] = $request->file('photo');
        }

        foreach ((array) $request->file('photos', []) as $file) {
            if ($file !== null) {
                $berkas[] = $file;
            }
        }

        return $berkas;
    }

    /**
     * Foto hanya boleh diubah pada laporan INDUK. Baris salinan kolaborasi dan
     * salinan multi alat memakai PATH FOTO YANG SAMA dengan induk, sehingga
     * menghapus foto lewat baris salinan akan ikut menghapus berkas milik
     * laporan induk (dan menyisakan path kosong di sana).
     *
     * @param  Report  $report  Laporan yang sedang diproses
     * @return string|null      Pesan galat, null bila foto boleh diubah
     */
    private function penjagaFotoInduk(Report $report): ?string
    {
        if ($report->collaborator_of !== null || $report->multi_of !== null) {
            return 'Foto hanya bisa diubah dari laporan induk (laporan ini baris salinan).';
        }

        return null;
    }

    /**
     * Laporan yang boleh DIEDIT atau DIHAPUS adalah laporan INDUK: bukan salinan
     * kolaborasi (collaborator_of) dan bukan salinan alat/lokasi tambahan
     * (multi_of). Baris salinan selalu dikelola dari laporan induknya supaya
     * satu pekerjaan tidak berubah hanya pada sebagian barisnya.
     *
     * Penjaga ini sepasang dengan tombol pada halaman detail: baris salinan
     * menampilkan popup penolakan yang mengarahkan admin ke laporan induk
     * (partial resources/views/reports/partials/_penolakan-salinan.blade.php),
     * sedangkan di sini penolakannya ditegakkan di sisi server.
     *
     * @param  Report  $report  Laporan yang sedang diproses
     * @return string|null      Pesan galat, null bila laporan boleh dikelola
     */
    private function penjagaKelolaInduk(Report $report): ?string
    {
        if ($report->collaborator_of === null && $report->multi_of === null) {
            return null;
        }

        $induk = $report->multi_of !== null ? $report->multiOf : $report->parentReport;
        $kode  = $induk?->report_code ?? ($induk ? '#' . $induk->id : 'laporan induknya');

        return 'Laporan ini baris salinan (kolaborasi / alat tambahan). Edit dan hapus hanya bisa dilakukan dari laporan INDUK ' . $kode . '.';
    }

    /**
     * Batas pengelolaan untuk group STAFF (Reguler Staff / Staff Grub A-D):
     * akun group itu hanya boleh mengelola laporan yang pemiliknya berada di
     * grup yang dinaungi (lihat Technician::grupYangDikelola()).
     *
     * Untuk akun lain (administrator, supervisor, Bagian non-staff) penjaga ini
     * selalu meloloskan, sehingga perilaku lamanya tidak berubah.
     *
     * @param  Report  $induk  Laporan INDUK yang sedang diproses
     * @return string|null     Pesan galat, null bila boleh dikelola
     */
    private function penjagaStafLaporan(Report $induk): ?string
    {
        $user = auth()->user();

        if ($user !== null && $user->bolehKelolaLaporan($induk)) {
            return null;
        }

        return (string) config(
            'akses.pesan_kelola_grub',
            'Akun Anda hanya bisa mengelola laporan grub yang Anda naungi.'
        );
    }

    /**
     * Hapus satu foto dari laporan (dokumentasi atau hygiene clearance).
     * Dipanggil via fetch() dari halaman detail — return JSON, tidak redirect.
     * File fisik dihapus dari storage; array di DB di-splice dan di-reindex.
     *
     * @param  Request  $request  Query param: type (documentation|hygiene)
     * @param  Report   $report   Laporan yang fotonya dihapus.
     * @param  int      $index    Index foto dalam array JSON (0-based).
     * @return \Illuminate\Http\JsonResponse
     */
    public function deletePhoto(Request $request, Report $report, int $index)
    {
        $request->validate([
            'type' => 'required|in:documentation,hygiene',
        ]);

        // Baris salinan memakai path foto yang sama dengan laporan induk,
        // jadi penghapusan foto hanya boleh dari laporan induk.
        if (($galat = $this->penjagaFotoInduk($report)) !== null) {
            return response()->json(['success' => false, 'message' => $galat], 422);
        }

        if (($galat = $this->penjagaStafLaporan($report)) !== null) {
            return response()->json(['success' => false, 'message' => $galat], 422);
        }

        // Tentukan kolom DB berdasarkan tipe foto
        $column = $request->type === 'hygiene'
            ? 'photo_hygiene_clearance'
            : 'photo_documentation';

        $photos = $report->{$column} ?? [];

        // Pastikan index valid sebelum proses apapun
        if (!array_key_exists($index, $photos)) {
            return response()->json([
                'success' => false,
                'message' => 'Foto tidak ditemukan pada index tersebut.',
            ], 404);
        }

        // Hapus file fisik dari storage (gagal diam-diam jika file sudah tidak ada)
        $disk = config('telegram.photo_disk', 'public');
        Storage::disk($disk)->delete($photos[$index]);

        // Buang elemen dari array, pastikan tetap sequential (bukan associative)
        // agar disimpan sebagai JSON array bukan JSON object
        array_splice($photos, $index, 1);

        $report->update([$column => array_values($photos)]);

        return response()->json(['success' => true]);
    }

    /**
     * Hapus laporan INDUK beserta seluruh baris salinannya.
     *
     * Baris salinan (kolaborasi / alat tambahan) TIDAK boleh dihapus sendiri:
     * menghapus satu baris salinan akan memecah satu pekerjaan menjadi beberapa
     * laporan lepas. Penghapusan selalu dilakukan dari laporan induk, dan
     * Report::boot() menghapus seluruh salinan yang menunjuk ke induk itu.
     *
     * @param  Report  $report  Laporan induk yang dihapus
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Report $report)
    {
        if (($galat = $this->penjagaKelolaInduk($report)) !== null) {
            return back()->with('error', $galat);
        }

        if (($galat = $this->penjagaStafLaporan($report)) !== null) {
            return back()->with('error', $galat);
        }

        $report->delete();

        return redirect()->route('reports.index')
            ->with('success', 'Laporan berhasil dihapus.');
    }
}
