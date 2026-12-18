<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesReportAnalytics;
use App\Http\Controllers\Concerns\ResolvesReportFilters;
use App\Http\Controllers\Traits\AssetExportLengkapTrait;
use App\Http\Controllers\Traits\AssetExportTrait;
use App\Http\Controllers\Traits\AssetLocationTrait;
use App\Http\Controllers\Traits\AssetTechnicianTrait;
use App\Models\Area;
use App\Models\Asset;
use App\Models\CmEquipment;
use App\Models\Company;
use App\Models\Department;
use App\Models\EquipmentType;
use App\Models\FuncLocSyncLog;
use App\Models\FunctionalLocation;
use App\Models\Report;
use App\Models\SubArea;
use App\Models\Technician;
use App\Services\AssetNumberService;
use App\Services\FuncLocSyncService;
use App\Services\PencarianAsetService;
use App\Services\LocationHierarchyService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AssetController extends Controller
{
    use AssetExportTrait;
    use AssetExportLengkapTrait;
    use AssetTechnicianTrait;
    use AssetLocationTrait;
    use ResolvesReportFilters;
    use ResolvesReportAnalytics;

    /**
     * @var AssetNumberService Pembuat nomor equipment otomatis untuk asset
     *                         baru yang kolom Equipment No-nya dikosongkan
     */
    protected AssetNumberService $assetNumbers;

    /**
     * @param  AssetNumberService  $assetNumbers
     */
    public function __construct(AssetNumberService $assetNumbers)
    {
        $this->assetNumbers = $assetNumbers;
    }

    /**
     * Tampilkan daftar asset dengan filter dan paginasi.
     *
     * @param  Request  $request
     * @param  FuncLocSyncService  $syncService
     * @return \Illuminate\View\View
     */
    public function index(Request $request, FuncLocSyncService $syncService, LocationHierarchyService $locations)
    {
        $cariAktif = $request->filled('search');
        $kataKunci = trim((string) $request->get('search', ''));
        $query     = Asset::with(['company', 'department', 'area', 'subArea']);

        if ($cariAktif) {
            // Seluruh aturan kata kunci (multi-kata, sinonim, relasi) ada di
            // PencarianAsetService supaya daftar hasil dan dropdown saran
            // memakai aturan yang sama.
            app(PencarianAsetService::class)->terapkan($query, $kataKunci);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('area_id')) {
            $query->where('area_id', $request->area_id);
        }
        if ($request->filled('sub_area_id')) {
            $query->where('sub_area_id', $request->sub_area_id);
        }
        if ($request->filled('equipment_type')) {
            $query->where('equipment_type', $request->equipment_type);
        }

        if ($cariAktif) {
            // Pencarian: yang paling relevan di atas, lalu yang terbaru.
            app(PencarianAsetService::class)->terapkanUrutan($query, $kataKunci);
            $query->orderByDesc('created_at')->orderByDesc('id');
        } else {
            $query->latest();
        }

        $assets = $query->paginate(20)->withQueryString();

        if ($cariAktif) {
            // Kolom hitung urutan pencarian tidak perlu ikut tampil.
            $assets->getCollection()->transform(
                fn (Asset $asset) => $asset->makeHidden('relevansi')
            );
        }

        $companies = Company::all();

        EquipmentType::sinkronkanDariAssets();
        $equipmentTypeBank = EquipmentType::query()->orderBy('name')->get();
        $equipmentTypes    = $equipmentTypeBank->pluck('name');

        // Dropdown lokasi dinamis — hanya diisi jika filter terkait aktif
        $departments = $request->filled('company_id')
            ? $locations->departemenUntukCompany((int) $request->company_id)
            : collect();

        $areas = $request->filled('department_id')
            ? $locations->areaUntukDepartemen((int) $request->department_id)
            : collect();

        $subAreas = $request->filled('area_id')
            ? $locations->subAreaUntukArea((int) $request->area_id)
            : collect();

        // Jumlah asset yang belum tertaut funcloc_id — untuk badge tautan
        // menuju halaman rekonsiliasi manual.
        $unlinkedFuncLocCount = $syncService->unlinkedAssetsCount();

        // Jumlah equipment CM yang belum punya baris Asset Management.
        $cmTanpaAsset = CmEquipment::query()
            ->whereNotExists(function ($sub): void {
                $sub->selectRaw('1')
                    ->from('assets')
                    ->whereRaw('UPPER(TRIM(assets.tech_ident_no)) = UPPER(TRIM(cm_equipment.equipment_tag))');
            })
            ->count();

        return view('assets.index', compact(
            'assets', 'companies', 'equipmentTypes', 'equipmentTypeBank', 'departments', 'areas', 'subAreas',
            'unlinkedFuncLocCount', 'cmTanpaAsset', 'cariAktif', 'kataKunci'
        ));
    }

    /**
     * Tampilkan detail asset beserta riwayat laporan dan statistik.
     *
     * @param  Asset  $asset
     * @return \Illuminate\View\View
     */
    public function show(Request $request, Asset $asset)
    {
        $asset->load(['company', 'department', 'area', 'subArea', 'technicians']);

        // Seluruh laporan asset ini TANPA filter — dipakai untuk statistik kartu
        // dan grafik tren supaya angkanya tetap menyeluruh.
        $reports = $this->queryLaporanAset($asset)
            ->with(['technician', 'collaboratorReports.technician'])
            ->latest('report_date')
            ->get();

        // ---- Filter tabel perbaikan (tanggal per-hari / rentang, teknisi, cari) ----
        $tanggal = $this->tanggalValid($request->query('tanggal'));
        $dari    = $this->tanggalValid($request->query('date_from'));
        $sampai  = $this->tanggalValid($request->query('date_to'));
        $teknisi = $request->filled('teknisi') ? (int) $request->query('teknisi') : null;
        $cari    = trim((string) $request->query('q', ''));

        // Tabel perbaikan: SATU BARIS = SATU PERBAIKAN (satu laporan) milik asset
        // ini. Teknisi pengerja hanya menjadi kolom informasi, BUKAN pengelompok —
        // acuan halaman ini adalah per perbaikan, bukan per teknisi.
        $perbaikan = $this->terapkanFilterTanggal(
            $this->queryLaporanAset($asset)->with(['technician', 'collaboratorReports.technician']),
            $tanggal,
            $dari,
            $sampai
        )
            // Filter teknisi mencakup PELAKSANA maupun KOLABORATOR, karena baris
            // yang tampil hanya laporan induk — kolaborator dicari lewat relasi.
            ->when($teknisi !== null, fn (Builder $q) => $q->where(function (Builder $sq) use ($teknisi) {
                $sq->where('technician_id', $teknisi)
                    ->orWhereHas('collaboratorReports', fn (Builder $cq) => $cq->where('technician_id', $teknisi));
            }))
            ->when($cari !== '', fn (Builder $q) => $q->where(function (Builder $sq) use ($cari) {
                $sq->where('report_code', 'like', '%' . $cari . '%')
                    ->orWhere('work_description', 'like', '%' . $cari . '%')
                    ->orWhere('root_cause', 'like', '%' . $cari . '%')
                    ->orWhereHas('technician', fn (Builder $tq) => $tq
                        ->where('name', 'like', '%' . $cari . '%')
                        ->orWhere('nik', 'like', '%' . $cari . '%'))
                    ->orWhereHas('collaboratorReports.technician', fn (Builder $cq) => $cq
                        ->where('name', 'like', '%' . $cari . '%')
                        ->orWhere('nik', 'like', '%' . $cari . '%'));
            }))
            ->latest('report_date')
            ->latest('id')
            ->paginate(15)
            ->appends($request->query());

        // Statistik per bulan untuk grafik tren (dipakai ringkasan angka).
        $statsPerBulan = $this->susunStatsPerBulan($this->queryLaporanAset($asset));

        // Teknisi yang pernah menangani perbaikan asset ini — dipakai HANYA
        // sebagai pilihan filter tabel, bukan sebagai pengelompok data.
        // Daftar teknisi untuk filter: pelaksana laporan induk MAUPUN kolaborator.
        $idTeknisiTerlibat = $reports->pluck('technician_id')
            ->merge($reports->flatMap(fn (Report $item) => $item->collaboratorReports->pluck('technician_id')))
            ->filter()
            ->unique()
            ->values();

        $teknisiPernahRepair = Technician::whereIn('id', $idTeknisiTerlibat)
            ->orderBy('name')
            ->get();

        $totalReports        = $reports->count();
        $completedReports    = $reports->where('status', 'completed')->count();
        $needsReviewReports  = $reports->where('status', 'needs_review')->count();

        // Semua teknisi aktif untuk dropdown penugasan
        $allTechnicians = Technician::where('status', 'active')->orderBy('name')->get();

        // Data grafik: tren per bulan, komposisi jenis pekerjaan, dan ringkasan.
        $trenPerbaikan = $this->susunTrenPerbaikan($this->queryLaporanAset($asset));
        $komposisiTipe = $this->susunKomposisiJenis($this->queryLaporanAset($asset));
        $ringkasanTren = $this->susunRingkasanTren($reports, $statsPerBulan);

        // Data filter tabel perbaikan yang sedang aktif.
        $filterPerbaikan = [
            'tanggal'   => $tanggal,
            'date_from' => $dari,
            'date_to'   => $sampai,
            'teknisi'   => $teknisi,
            'q'         => $cari,
            'jumlah'    => $perbaikan->total(),
        ];

        // Data popup kolaborator: untuk tiap baris perbaikan, daftar laporan milik
        // kolaboratornya (dibuka lewat tombol "N KOLABORATOR" di kolom Teknisi).
        $kolaboratorPerLaporan = $perbaikan->getCollection()
            ->mapWithKeys(fn (Report $laporan) => [
                $laporan->id => $laporan->collaboratorReports
                    ->map(fn (Report $kolab) => [
                        'nama'    => $kolab->technician?->name ?? 'Tanpa Nama',
                        'kode'    => $kolab->report_code ?? '-',
                        'tanggal' => $kolab->report_date?->format('d M Y') ?? '-',
                        'url'     => route('reports.show', $kolab),
                    ])
                    ->values()
                    ->all(),
            ])
            ->all();

        // Ringkasan equipment CM yang bertaut ke asset ini (exact tech_ident_no).
        $cmEquipment = $asset->tech_ident_no
            ? CmEquipment::with(['readings', 'findings'])
                ->where('equipment_tag', $asset->tech_ident_no)
                ->first()
            : null;

        $cmRingkasan = null;

        if ($cmEquipment !== null) {
            $lastReading = $cmEquipment->readings->sortByDesc('tanggal')->first();

            $cmRingkasan = [
                'equipment'        => $cmEquipment,
                'total_readings'   => $cmEquipment->readings->count(),
                'findings_open'    => $cmEquipment->findings->where('status', 'open')->count(),
                'findings_closed'  => $cmEquipment->findings->where('status', 'closed')->count(),
                'last_reading'     => $lastReading,
                'vib_max'          => $cmEquipment->readings->max('max_vibration'),
                'temp_max'         => $cmEquipment->readings->max('max_temp'),
            ];
        }

        return view('assets.show', compact(
            'asset', 'perbaikan', 'filterPerbaikan',
            'komposisiTipe', 'trenPerbaikan', 'ringkasanTren',
            'teknisiPernahRepair', 'totalReports', 'completedReports', 'needsReviewReports',
            'allTechnicians', 'kolaboratorPerLaporan', 'cmEquipment', 'cmRingkasan'
        ));
    }

    /**
     * Query laporan milik satu asset: lewat relasi asset_id, atau lewat kode
     * (Tech Ident No / Equipment No) yang tertulis di deskripsi pekerjaan —
     * supaya laporan lama yang belum punya asset_id tetap ikut terbaca.
     *
     * @param  Asset  $asset  Asset yang dibuka
     * @return \Illuminate\Database\Eloquent\Builder  Query laporan asset tersebut
     */
    private function queryLaporanAset(Asset $asset)
    {
        return Report::query()
            // Laporan kolaborasi tampil sebagai SATU baris: salinan milik tiap
            // kolaborator (collaborator_of terisi) disembunyikan supaya satu
            // pekerjaan tidak muncul berulang; daftar kolaboratornya dibaca dari
            // relasi collaboratorReports (lihat kolom Teknisi pada tabel perbaikan).
            ->whereNull('collaborator_of')
            ->where(function ($q) use ($asset) {
                $q->where('asset_id', $asset->id);

                if ($asset->tech_ident_no) {
                    $q->orWhere('work_description', 'like', '%' . $asset->tech_ident_no . '%');
                }

                if ($asset->equipment_no) {
                    $q->orWhere('work_description', 'like', '%' . $asset->equipment_no . '%');
                }
            });
    }

    /**
     * Tampilkan form tambah asset baru.
     *
     * Lokasi dipilih lewat komponen <x-funcloc-picker> (bukan lagi input
     * teks bebas), sehingga tidak perlu lagi mengirim data Company/Department
     * ke view ini. Jika sebelumnya submit gagal validasi, funcloc_id yang
     * sempat dipilih (old input) ditampilkan ulang lewat label hasil lookup.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $oldFuncLocId = old('funcloc_id');
        $oldFuncLoc   = $oldFuncLocId ? FunctionalLocation::find($oldFuncLocId) : null;

        return view('assets.create', [
            'selectedFuncLocId'    => $oldFuncLoc?->id,
            'selectedFuncLocLabel' => $this->funcLocLabel($oldFuncLoc),
            'opsiEquipType'        => EquipmentType::daftarTersinkron(),
        ]);
    }

    /**
     * Simpan asset baru ke database.
     *
     * FuncLoc kini wajib dipilih dari node yang sudah ada. Kolom lama
     * (functional_loc string, company_id/department_id/area_id/sub_area_id)
     * tetap diisi otomatis dari FuncLoc terpilih agar filter dan laporan
     * lama yang masih memakainya tetap konsisten.
     *
     * Kolom Equipment No tidak ada di form: nomor adalah id internal yang
     * dibuat sistem mengikuti seri milik PT dari lokasi yang dipilih
     * (lihat AssetNumberService), jadi nilainya tidak pernah diambil dari
     * request meskipun ada yang mengirimkannya.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'description'    => 'nullable|string',
            'tech_ident_no'  => 'nullable|string',
            'equipment_type' => 'nullable|string',
            'funcloc_id'     => 'required|exists:functional_locations,id',
            'manufacturer'   => 'nullable|string',
            'model_number'   => 'nullable|string',
            'construct_year' => 'nullable|string',
            'status'         => 'required|in:active,inactive,needs_review',
        ]);

        $funcLoc = FunctionalLocation::findOrFail($validated['funcloc_id']);

        $tipe = EquipmentType::temukanAtauBuat($validated['equipment_type'] ?? null);
        $validated['equipment_type'] = $tipe?->name;

        $data = array_merge($validated, $this->locationFieldsFromFuncLoc($funcLoc));
        $data['data_source'] = 'manual';

        // Nomor equipment selalu dibuat sistem.
        $data['equipment_no']     = $this->assetNumbers->generateForFuncLoc($funcLoc);
        $data['has_equipment_no'] = true;

        Asset::create($data);

        return redirect()->route('assets.index')
            ->with('success', 'Asset berhasil ditambahkan dengan nomor equipment ' . $data['equipment_no'] . '.');
    }

    /**
     * Tampilkan form edit asset.
     *
     * @param  Asset  $asset
     * @return \Illuminate\View\View
     */
    public function edit(Asset $asset)
    {
        $oldFuncLocId = old('funcloc_id');
        $oldFuncLoc   = $oldFuncLocId ? FunctionalLocation::find($oldFuncLocId) : null;
        $currentFuncLoc = $oldFuncLoc ?? $asset->functionalLocation;

        return view('assets.edit', [
            'asset'                => $asset,
            'selectedFuncLocId'    => $currentFuncLoc?->id,
            'selectedFuncLocLabel' => $this->funcLocLabel($currentFuncLoc),
            'opsiEquipType'        => EquipmentType::daftarTersinkron(),
        ]);
    }

    /**
     * Perbarui data asset di database.
     *
     * Kolom Equipment No tidak bisa diubah dari form (nomor adalah id internal
     * yang dibuat sistem), jadi nilainya sengaja tidak diambil dari request.
     *
     * @param  Request  $request
     * @param  Asset    $asset
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'description'    => 'nullable|string',
            'tech_ident_no'  => 'nullable|string',
            'equipment_type' => 'nullable|string',
            'funcloc_id'     => 'required|exists:functional_locations,id',
            'manufacturer'   => 'nullable|string',
            'model_number'   => 'nullable|string',
            'construct_year' => 'nullable|string',
            'status'         => 'required|in:active,inactive,needs_review',
            'photos'         => 'nullable|array',
            'photos.*'       => 'image|mimes:jpg,jpeg,png,webp|max:10240',
            'hapus_foto'     => 'nullable|array',
            'hapus_foto.*'   => 'string',
        ]);

        $funcLoc = FunctionalLocation::findOrFail($validated['funcloc_id']);

        $foto = $asset->photos ?? [];
        $hapus = $request->input('hapus_foto', []);

        foreach ($foto as $path) {
            if (in_array($path, $hapus, true)) {
                Storage::disk('public')->delete($path);
                $foto = array_values(array_diff($foto, [$path]));
            }
        }

        foreach ($request->file('photos', []) as $file) {
            $foto[] = $file->store('assets/photos/' . $asset->id, 'public');
        }

        unset($validated['photos'], $validated['hapus_foto']);

        $tipe = EquipmentType::temukanAtauBuat($validated['equipment_type'] ?? null);
        $validated['equipment_type'] = $tipe?->name;

        $data = array_merge($validated, $this->locationFieldsFromFuncLoc($funcLoc));
        $data['has_equipment_no'] = $asset->equipment_no !== null && $asset->equipment_no !== '';
        $data['photos'] = array_values($foto);

        $asset->update($data);

        return redirect()->route('assets.index')
            ->with('success', 'Asset berhasil diperbarui.');
    }

    /**
     * Hapus asset dari database.
     *
     * @param  Asset  $asset
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Asset $asset)
    {
        foreach ($asset->photos ?? [] as $path) {
            Storage::disk('public')->delete($path);
        }

        $asset->delete();

        return redirect()->route('assets.index')
            ->with('success', 'Asset berhasil dihapus.');
    }

    /**
     * Buat baris Asset Management untuk equipment CM yang belum punya asset.
     *
     * Pencocokan memakai tech_ident_no = cm_equipment.equipment_tag (exact,
     * case-insensitive, trim). Asset yang sudah ada tidak diubah.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function syncCm()
    {
        $dibuat = 0;
        $dilewati = 0;
        $tanpaLokasi = 0;

        CmEquipment::query()->orderBy('id')->chunkById(200, function ($daftar) use (&$dibuat, &$dilewati, &$tanpaLokasi): void {
            foreach ($daftar as $equipment) {
                $tag = trim((string) $equipment->equipment_tag);

                if ($tag === '') {
                    continue;
                }

                $sudahAda = Asset::query()
                    ->whereRaw('UPPER(TRIM(tech_ident_no)) = ?', [mb_strtoupper($tag)])
                    ->exists();

                if ($sudahAda) {
                    $dilewati++;
                    continue;
                }

                $funcloc = FunctionalLocation::query()
                    ->where('code', $equipment->pt_location)
                    ->orWhere('code', $equipment->plant)
                    ->first()
                    ?? FunctionalLocation::query()->where('level', 0)->orderBy('id')->first();

                if ($funcloc === null) {
                    $tanpaLokasi++;
                    continue;
                }

                Asset::create(array_merge([
                    'tech_ident_no'    => $tag,
                    'description'      => $tag,
                    'status'           => 'active',
                    'has_equipment_no' => false,
                    'data_source'      => 'cm_sync',
                    'imported_at'      => now(),
                ], $this->locationFieldsFromFuncLoc($funcloc)));

                $dibuat++;
            }
        });

        return back()->with(
            'success',
            "Sinkronisasi CM selesai: {$dibuat} asset dibuat, {$dilewati} sudah ada, {$tanpaLokasi} tanpa lokasi."
        );
    }

    /**
     * Tampilkan halaman rekonsiliasi manual: daftar asset yang funcloc_id-nya
     * masih NULL setelah sinkronisasi otomatis (kosong, typo, atau format
     * functional_loc lama tidak sesuai hierarki 4-level SAP).
     *
     * @param  Request  $request
     * @param  FuncLocSyncService  $syncService
     * @return \Illuminate\View\View
     */
    public function unlinked(Request $request, FuncLocSyncService $syncService)
    {
        $query = $syncService->unlinkedAssetsQuery();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('equipment_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('tech_ident_no', 'like', "%{$search}%")
                  ->orWhere('functional_loc', 'like', "%{$search}%");
            });
        }

        $assets = $query->latest()->paginate(20)->withQueryString();

        return view('assets.unlinked', compact('assets'));
    }

    /**
     * Jalankan ulang FuncLocSyncService::execute() dari halaman rekonsiliasi,
     * sebagai langkah pertama sebelum penautan manual. Asset yang
     * functional_loc lamanya cocok dengan kode FuncLoc akan langsung
     * tertaut; sisanya tetap muncul di daftar manual. Log auto_sync dicatat
     * langsung oleh FuncLocSyncService::execute().
     *
     * @param  FuncLocSyncService  $syncService
     * @return \Illuminate\Http\RedirectResponse
     */
    public function runAutoSync(FuncLocSyncService $syncService)
    {
        $analysis = $syncService->analyze();
        $result   = $syncService->execute($analysis);

        return redirect()->route('assets.unlinked-funcloc')->with(
            'success',
            "Sync otomatis selesai: {$result['asset_linked_count']} asset tertaut, " .
            "{$result['node_created_count']} node FuncLoc baru dibuat."
        );
    }

    /**
     * Tautkan satu asset ke FuncLoc yang dipilih secara manual dari halaman
     * rekonsiliasi. Aksi ini dicatat sebagai FuncLocSyncLog bertipe
     * manual_link agar riwayat penautan manual tetap terlacak.
     *
     * @param  Request  $request
     * @param  Asset    $asset
     * @return \Illuminate\Http\RedirectResponse
     */
    public function linkFuncLoc(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'funcloc_id' => 'required|exists:functional_locations,id',
        ]);

        $funcLoc = FunctionalLocation::findOrFail($validated['funcloc_id']);

        $data = array_merge(
            ['funcloc_id' => $funcLoc->id],
            $this->locationFieldsFromFuncLoc($funcLoc)
        );

        $asset->update($data);

        FuncLocSyncLog::create([
            'executed_by'                => auth()->id(),
            'type'                       => FuncLocSyncLog::TYPE_MANUAL_LINK,
            'total_scanned'               => 0,
            'node_created_count'          => 0,
            'asset_linked_count'          => 1,
            'asset_skipped_empty_count'   => 0,
            'asset_missing_node_count'    => 0,
            'detail_json'                 => [
                'asset_id'     => $asset->id,
                'funcloc_id'   => $funcLoc->id,
                'funcloc_code' => $funcLoc->code,
            ],
        ]);

        return redirect()->route('assets.unlinked-funcloc')
            ->with('success', "Asset berhasil ditautkan ke {$funcLoc->code}.");
    }

    /**
     * Tautkan beberapa asset sekaligus ke satu FuncLoc yang sama. Berguna
     * ketika banyak asset lama berasal dari section yang sama sehingga tidak
     * perlu ditautkan satu-per-satu. Aksi ini dicatat sebagai FuncLocSyncLog
     * bertipe bulk_link.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function bulkLinkFuncLoc(Request $request)
    {
        $validated = $request->validate([
            'asset_ids'    => 'required|array|min:1',
            'asset_ids.*'  => 'integer|exists:assets,id',
            'funcloc_id'   => 'required|exists:functional_locations,id',
        ]);

        $funcLoc = FunctionalLocation::findOrFail($validated['funcloc_id']);

        $data = array_merge(
            ['funcloc_id' => $funcLoc->id],
            $this->locationFieldsFromFuncLoc($funcLoc)
        );

        // Batasi ke asset yang masih funcloc_id NULL saja, mencegah race
        // condition menimpa asset yang sudah sempat ditautkan proses lain.
        $updated = Asset::whereIn('id', $validated['asset_ids'])
            ->whereNull('funcloc_id')
            ->update($data);

        FuncLocSyncLog::create([
            'executed_by'                => auth()->id(),
            'type'                       => FuncLocSyncLog::TYPE_BULK_LINK,
            'total_scanned'               => 0,
            'node_created_count'          => 0,
            'asset_linked_count'          => $updated,
            'asset_skipped_empty_count'   => 0,
            'asset_missing_node_count'    => 0,
            'detail_json'                 => [
                'asset_ids'    => $validated['asset_ids'],
                'funcloc_id'   => $funcLoc->id,
                'funcloc_code' => $funcLoc->code,
            ],
        ]);

        return redirect()->route('assets.unlinked-funcloc')
            ->with('success', "{$updated} asset berhasil ditautkan sekaligus ke {$funcLoc->code}.");
    }

    /**
     * Nomor equipment yang AKAN dipakai bila kolom Equipment No dikosongkan di
     * form tambah asset. Hanya untuk pratinjau di form (tidak menyimpan apa
     * pun), supaya pengguna tahu nomor yang akan diberikan sebelum menekan
     * Simpan.
     *
     * @param  Request  $request  Harus mengandung funcloc_id
     * @param  AssetNumberService  $assetNumbers
     * @return \Illuminate\Http\JsonResponse
     */
    public function nextEquipmentNo(Request $request, AssetNumberService $assetNumbers)
    {
        $funcLoc = FunctionalLocation::find((int) $request->input('funcloc_id'));

        if ($funcLoc === null) {
            return response()->json([
                'success' => false,
                'message' => 'Lokasi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success'      => true,
            'equipment_no' => $assetNumbers->generateForFuncLoc($funcLoc),
            'pt'           => $assetNumbers->kodePtForFuncLoc($funcLoc),
        ]);
    }

    /**
     * Bangun label tampilan "KODE — Nama" untuk sebuah FuncLoc, dipakai
     * mengisi ulang komponen picker saat form gagal validasi atau saat
     * membuka form edit.
     *
     * @param  FunctionalLocation|null  $funcLoc
     * @return string|null
     */
    private function funcLocLabel(?FunctionalLocation $funcLoc): ?string
    {
        if ($funcLoc === null) {
            return null;
        }

        return $funcLoc->code . ' — ' . $funcLoc->name;
    }

    /**
     * Turunkan kolom lokasi lama (functional_loc string dan
     * company_id/department_id/area_id/sub_area_id) dari FuncLoc yang
     * dipilih di picker. FuncLoc adalah sumber kebenaran; kolom-kolom ini
     * hanya ikut terisi untuk menjaga kompatibilitas filter dan laporan
     * lama yang masih membacanya. Nilai bisa null jika node FuncLoc dibuat
     * manual tanpa relasi ke master data lama.
     *
     * Khusus company_id: sebagian besar node FuncLoc hasil sinkron belum
     * terhubung ke master Company, padahal kodenya berawalan kode PT
     * (mis. "EPE-PROD-TF01-6010"). PT diambil dari awalan kode itu bila
     * relasinya kosong, supaya asset baru tetap tampil di filter PT yang benar.
     *
     * @param  FunctionalLocation  $funcLoc
     * @return array{functional_loc: string, company_id: int|null, department_id: int|null, area_id: int|null, sub_area_id: int|null}
     */
    private function locationFieldsFromFuncLoc(FunctionalLocation $funcLoc): array
    {
        return [
            'funcloc_id'     => $funcLoc->id,
            'functional_loc' => $funcLoc->code,
            'company_id'     => $this->assetNumbers->companyIdForFuncLoc($funcLoc),
            'department_id'  => $funcLoc->department_id,
            'area_id'        => $funcLoc->area_id,
            'sub_area_id'    => $funcLoc->sub_area_id,
        ];
    }
}
