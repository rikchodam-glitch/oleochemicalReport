<?php

namespace App\Http\Controllers;

use App\Exports\CmFindingsExport;
use App\Exports\CmMonitoringExport;
use App\Exports\CmReadingsExport;
use App\Models\CmEquipment;
use App\Models\CmFinding;
use App\Models\CmMonthlyTracking;
use App\Models\CmReading;
use App\Models\Report;
use App\Models\WorkOrder;
use App\Jobs\ProcessCmExcelImport;
use App\Jobs\SyncGoogleSheetsJob;
use App\Services\EquipmentMentionService;
use App\Services\Telegram\PhotoStorageService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Rap2hpoutre\FastExcel\FastExcel;

class CmController extends Controller
{
    /**
     * Tampilkan halaman Overview Condition Monitoring.
     */
    public function overview(Request $request)
    {
        $filterPt    = $request->input('pt');
        $filterTahun = $request->input('tahun', now()->year);
        $filterStatus = $request->get('status', '');

        // Overview menampilkan data yang paling update: bila parameter ?bulan
        // tidak dikirim / kosong (kunjungan pertama, tombol Reset, link lama),
        // otomatis dipakai bulan terakhir yang punya data pada tahun & PT yang
        // sedang difilter. Pilihan "Semua Bulan" tetap bisa dipakai karena
        // dikirim sebagai ?bulan=all.
        $bulanTerakhir = $this->bulanTerakhirDenganData($filterPt, $filterTahun);
        $filterBulan   = $this->bulanFilter($request->input('bulan'));
        if (!$request->filled('bulan')) {
            $filterBulan = $bulanTerakhir;
        }

        // Query dasar dengan filter
        // Hanya baris dengan minimal satu nilai pengukuran aktual (> 0) yang
        // dihitung — baris semua 0/strip dianggap tidak ada pembacaan.
        $baseQuery = CmReading::query()
            ->whereRaw($this->measureSql())
            ->whereHas('equipment', fn($q) => $q->active());
        if ($filterPt) {
            $baseQuery->whereHas('equipment', fn($q) => $q->where('pt_location', $filterPt));
        }
        if ($filterTahun) {
            $baseQuery->whereYear('tanggal', $filterTahun);
        }
        if ($filterBulan) {
            $baseQuery->whereMonth('tanggal', $filterBulan);
        }
        if ($filterStatus) {
            $baseQuery->where('kondisi', $filterStatus);
        }

        // Data untuk summary cards
        $totalRecords  = (clone $baseQuery)->count();
        $goodCount     = (clone $baseQuery)->where('kondisi', 'good')->count();
        $alarmCount    = (clone $baseQuery)->where('kondisi', 'alarm')->count();
        $dangerCount   = (clone $baseQuery)->where('kondisi', 'danger')->count();
        $visualBadCount = (clone $baseQuery)->where('kondisi', 'visual_bad')->count();

        $goodPct = $totalRecords > 0 ? round(($goodCount / $totalRecords) * 100, 1) : 0;
        $alarmPct = $totalRecords > 0 ? round(($alarmCount / $totalRecords) * 100, 1) : 0;
        $dangerPct = $totalRecords > 0 ? round(($dangerCount / $totalRecords) * 100, 1) : 0;
        $visualBadPct = $totalRecords > 0 ? round(($visualBadCount / $totalRecords) * 100, 1) : 0;

        // Permintaan user: visual bad adalah temuan visual, sedangkan nilai
        // vibrasinya masih baik. Untuk persentase kondisi utama, visual bad
        // dihitung sebagai kondisi baik tetapi tetap ditampilkan terpisah
        // sebagai catatan tindak lanjut.
        $baikCount = $goodCount + $visualBadCount;
        $baikPct = $totalRecords > 0 ? round(($baikCount / $totalRecords) * 100, 1) : 0;

        // Breakdown status per PT untuk donut chart
        $donutQuery = CmReading::selectRaw('cm_equipment.pt_location, cm_readings.kondisi, COUNT(*) as total')
            ->join('cm_equipment', 'cm_equipment.id', '=', 'cm_readings.cm_equipment_id')
            ->where('cm_equipment.is_active', true);

        if ($filterPt) {
            $donutQuery->where('cm_equipment.pt_location', $filterPt);
        }
        if ($filterTahun) {
            $donutQuery->whereYear('cm_readings.tanggal', $filterTahun);
        }
        if ($filterBulan) {
            $donutQuery->whereMonth('cm_readings.tanggal', $filterBulan);
        }
        if ($filterStatus) {
            $donutQuery->where('cm_readings.kondisi', $filterStatus);
        }

        $statusPerPt = $donutQuery
            ->groupBy('cm_equipment.pt_location', 'cm_readings.kondisi')
            ->orderBy('cm_equipment.pt_location')
            ->get()
            ->groupBy('pt_location');

        // Trend bulanan stacked
        $trendQuery = CmReading::selectRaw('YEAR(tanggal) as tahun, MONTH(tanggal) as bulan, kondisi, COUNT(*) as total')
            ->whereHas('equipment', fn($q) => $q->active());

        if ($filterPt) {
            $trendQuery->whereHas('equipment', fn($q) => $q->where('pt_location', $filterPt));
        }
        if ($filterTahun) {
            $trendQuery->whereYear('tanggal', $filterTahun);
        }
        if ($filterBulan) {
            $trendQuery->whereMonth('tanggal', $filterBulan);
        }
        if ($filterStatus) {
            $trendQuery->where('kondisi', $filterStatus);
        }

        $trendData = $trendQuery
            ->groupBy('tahun', 'bulan', 'kondisi')
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->get();

        // Top 10 vibrasi tertinggi — latest reading per equipment yg masih DANGER
        // Subquery: ambil (cm_equipment_id, tanggal_max) per equipment
        $latestSub = CmReading::selectRaw('cm_equipment_id, MAX(tanggal) as tanggal_max')
            ->whereHas('equipment', fn($q) => $q->active())
            ->groupBy('cm_equipment_id');

        if ($filterTahun) {
            $latestSub->whereYear('tanggal', $filterTahun);
        }
        if ($filterBulan) {
            $latestSub->whereMonth('tanggal', $filterBulan);
        }

        $topVibrasiQuery = CmReading::selectRaw('r.*, cm_equipment.equipment_tag, cm_equipment.pt_location, GREATEST(COALESCE(r.ndev_motor,0), COALESCE(r.ndeh_motor,0), COALESCE(r.ndea_motor,0), COALESCE(r.dev_motor,0), COALESCE(r.deh_motor,0), COALESCE(r.dea_motor,0)) as max_motor, GREATEST(COALESCE(r.ndev_pompa,0), COALESCE(r.ndeh_pompa,0), COALESCE(r.ndea_pompa,0), COALESCE(r.dev_pompa,0), COALESCE(r.deh_pompa,0), COALESCE(r.dea_pompa,0)) as max_mesin, GREATEST(COALESCE(r.temp_de_motor,0), COALESCE(r.temp_nde_motor,0)) as max_temp_motor, GREATEST(COALESCE(r.temp_de_pompa,0), COALESCE(r.temp_nde_pompa,0)) as max_temp_mesin')
            ->from('cm_readings as r')
            ->joinSub($latestSub, 'latest', function ($join) {
                $join->on('r.cm_equipment_id', '=', 'latest.cm_equipment_id')
                     ->on('r.tanggal', '=', 'latest.tanggal_max');
            })
            ->join('cm_equipment', 'cm_equipment.id', '=', 'r.cm_equipment_id')
            ->where('cm_equipment.is_active', true)
            ->where('r.kondisi', 'danger');

        if ($filterPt) {
            $topVibrasiQuery->where('cm_equipment.pt_location', $filterPt);
        }

        $topVibrasi = $topVibrasiQuery
            ->orderByRaw('GREATEST(max_motor, max_mesin) DESC')
            ->take(10)
            ->get();

        // Daftar PT untuk filter
        $ptList = CmEquipment::active()->select('pt_location')->distinct()->pluck('pt_location');

        // Tahun untuk filter
        $tahunList = CmReading::selectRaw('YEAR(tanggal) as tahun')
            ->whereHas('equipment', fn($q) => $q->active())
            ->distinct()
            ->orderBy('tahun', 'desc')
            ->pluck('tahun');

        // Ringkasan finding untuk panel tindak lanjut PM engineer. Angka ini
        // adalah kondisi finding saat ini, bukan agregasi reading per periode.
        $findingOpen = CmFinding::where('status', 'open')->count();
        $findingOpenOver7 = CmFinding::where('status', 'open')->where('hari_open', '>', 7)->count();
        $findingOpenTanpaPic = CmFinding::where('status', 'open')
            ->where(function ($q) {
                $q->whereNull('pic')->orWhere('pic', '');
            })
            ->count();
        $findingEquipmentOpen = CmFinding::where('status', 'open')->distinct()->count('cm_equipment_id');

        return view('cm.overview', compact(
            'totalRecords', 'goodCount', 'alarmCount', 'dangerCount', 'visualBadCount',
            'goodPct', 'alarmPct', 'dangerPct', 'visualBadPct', 'baikCount', 'baikPct',
            'statusPerPt', 'trendData', 'topVibrasi',
            'ptList', 'tahunList', 'bulanTerakhir',
            'filterPt', 'filterTahun', 'filterBulan', 'filterStatus',
            'findingOpen', 'findingOpenOver7', 'findingOpenTanpaPic', 'findingEquipmentOpen'
        ));
    }

    /**
     * Tampilkan halaman Finding CM.
     */
    public function findings(Request $request)
    {
        $filterPt     = $request->input('pt');
        $filterStatus = $request->get('status', '');
        $filterPic    = (string) $request->input('pic', '');
        $search       = $request->get('search', '');

        $query = CmFinding::with('equipment');

        if ($filterPt) {
            $query->whereHas('equipment', fn($q) => $q->where('pt_location', $filterPt));
        }
        if ($filterStatus) {
            $query->where('status', $filterStatus);
        }
        if ($filterPic === '__none') {
            $query->where(function ($q) {
                $q->whereNull('pic')->orWhere('pic', '');
            });
        } elseif ($filterPic !== '') {
            $query->where('pic', $filterPic);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', "%{$search}%")
                  ->orWhereHas('equipment', fn($sq) => $sq->where('equipment_tag', 'like', "%{$search}%"));
            });
        }

        $findings = $query->orderBy('tanggal_temuan', 'desc')->paginate(10)->withQueryString();

        // Jika request AJAX, return partial view
        if ($request->ajax() || $request->get('ajax')) {
            return view('cm._findings-list', compact('findings'));
        }

        // Summary cards
        $totalOpen      = CmFinding::where('status', 'open')->count();
        $openOver7      = CmFinding::where('status', 'open')->where('hari_open', '>', 7)->count();
        $totalClosed    = CmFinding::where('status', 'closed')->count();
        $totalFindings  = CmFinding::count();

        // Beban open per PIC dipakai untuk ringkasan di atas tabel. Nilai PIC
        // kosong digabung menjadi "Tanpa PIC" supaya pekerjaan yang belum
        // punya penanggung jawab tetap terlihat.
        $openByPic = CmFinding::query()
            ->selectRaw("COALESCE(NULLIF(pic, ''), 'Tanpa PIC') as pic_label, COUNT(*) as open_count, SUM(CASE WHEN hari_open > 7 THEN 1 ELSE 0 END) as over7_count")
            ->where('status', 'open')
            ->groupByRaw("COALESCE(NULLIF(pic, ''), 'Tanpa PIC')")
            ->orderByDesc('open_count')
            ->get();

        $maxOpenPic = max(1, (int) $openByPic->max('open_count'));
        $openTanpaPic = (int) ($openByPic->firstWhere('pic_label', 'Tanpa PIC')?->open_count ?? 0);

        $openAging = [
            '0-7'   => CmFinding::where('status', 'open')->where('hari_open', '<=', 7)->count(),
            '8-30'  => CmFinding::where('status', 'open')->whereBetween('hari_open', [8, 30])->count(),
            '>30'   => CmFinding::where('status', 'open')->where('hari_open', '>', 30)->count(),
        ];

        $openEquipmentCount = CmFinding::where('status', 'open')->distinct()->count('cm_equipment_id');

        $ptList = CmEquipment::active()->select('pt_location')->distinct()->pluck('pt_location');

        // Daftar PIC diambil dari data finding (sesuai kolom PIC di sheet
        // Finding CM) supaya filter hanya menampilkan tim yang benar-benar ada.
        $picList = CmFinding::query()
            ->whereNotNull('pic')
            ->where('pic', '!=', '')
            ->distinct()
            ->orderBy('pic')
            ->pluck('pic');

        return view('cm.findings', compact(
            'findings', 'ptList', 'picList',
            'filterPt', 'filterStatus', 'filterPic', 'search',
            'totalOpen', 'openOver7', 'totalClosed', 'totalFindings',
            'openByPic', 'maxOpenPic', 'openTanpaPic', 'openAging', 'openEquipmentCount'
        ));
    }

    /**
     * Tampilkan detail satu finding berdasarkan kode finding.
     */
    public function findingShow(string $kodeFinding)
    {
        $finding = CmFinding::with(['equipment.asset', 'workOrder', 'reading'])
            ->where('kode_finding', $kodeFinding)
            ->firstOrFail();

        return view('cm.finding-show', compact('finding'));
    }

    /**
     * Tampilkan halaman CM Monitoring.
     *
     * Fokus halaman ini adalah BULAN BERJALAN: berapa equipment yang sudah
     * diambil datanya, berapa yang belum, dan mana yang perlu di-arrange
     * running (stop). Rekap bulanan tetap tersedia di tabel sebagai konteks
     * progres, tetapi tabel dipaginasi 20 baris supaya halaman tidak perlu
     * di-scroll panjang.
     *
     * Semua angka ringkasan, kartu per PT, dan daftar equipment memakai data
     * bulan acuan yang sama (bulan terakhir), sehingga konsisten satu sama lain.
     */
    public function monitoring(Request $request)
    {
        $filterTahun = (int) $request->input('tahun', now()->year);

        // Bulan acuan: bulan berjalan untuk tahun ini, atau Desember untuk
        // tahun yang sudah lewat (seluruh bulan pada tahun itu sudah selesai).
        $bulanIni   = ($filterTahun === (int) now()->year) ? (int) now()->format('n') : 12;
        $bulanMulai = ($filterTahun === 2026) ? 3 : 1;
        $bulanTampil = ($bulanIni >= $bulanMulai) ? range($bulanMulai, $bulanIni) : [];

        $bulanPanjang = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $bulanNama = $bulanPanjang[$bulanIni] ?? '';

        // Semua equipment AKTIF (termasuk yang belum pernah diambil reading,
        // karena equipment bisa valid tetapi datanya memang belum diambil
        // manpower). Tag yang sudah dihapus dari sheet "Master Equipment"
        // tidak lagi ikut dihitung / tampil di modal "belum diambil data".
        $equipments = CmEquipment::active()->with(['monthlyTrackings' => fn($q) => $q->where('tahun', $filterTahun)])
            ->orderBy('pt_location')
            ->orderBy('equipment_tag')
            ->get();

        // Satu baris ringkas per equipment untuk kartu ringkasan, kartu per PT,
        // tabel, sekaligus daftar equipment di modal. Semua memakai data bulan
        // acuan saja supaya informasi yang tampil konsisten.
        $eqRows = $equipments->map(function ($eq) use ($bulanIni, $bulanMulai, $bulanTampil) {
            $trackIni = $eq->monthlyTrackings->firstWhere('bulan', $bulanIni);
            $status   = $trackIni->status ?? 'belum';

            // Status bulan sebelumnya — dipakai untuk mendeteksi 2 bulan
            // berturut tanpa data (belum) atau berturut stop (tidak running).
            $statusSebelum = null;
            if ($bulanIni - 1 >= $bulanMulai) {
                $trackSebelum  = $eq->monthlyTrackings->firstWhere('bulan', $bulanIni - 1);
                $statusSebelum = $trackSebelum->status ?? 'belum';
            }

            $issue = null;
            if ($statusSebelum !== null && $status !== 'sudah' && $statusSebelum !== 'sudah') {
                if ($status === 'free' && $statusSebelum === 'free') {
                    $issue = 'stop2';
                } elseif ($status === 'free' || $statusSebelum === 'free') {
                    $issue = 'campur';
                } else {
                    $issue = 'belum2';
                }
            }

            $dalamRentang = $eq->monthlyTrackings->where('bulan', '>=', $bulanMulai);
            $covered      = $dalamRentang->whereIn('status', ['sudah', 'free'])->count();
            $totalBulan   = count($bulanTampil);

            // Bulan terakhir yang benar-benar ada datanya (status "sudah").
            $lastSudah = $eq->monthlyTrackings->where('status', 'sudah')->sortByDesc('bulan')->first();

            $months = [];
            foreach ($bulanTampil as $b) {
                $track       = $eq->monthlyTrackings->firstWhere('bulan', $b);
                $months[$b]  = $track ? $track->status : 'belum';
            }
            return [
                'tag'          => $eq->equipment_tag,
                'pt'           => $eq->pt_location,
                'url'          => route('cm.equipment-show', $eq->equipment_tag),
                'status'       => $status,
                'status_label' => $status === 'sudah' ? 'Sudah' : ($status === 'free' ? 'Stop' : 'Belum'),
                'issue'        => $issue,
                'issue_label'  => match ($issue) {
                    'belum2' => 'belum 2 bln',
                    'stop2'  => 'stop 2 bln',
                    'campur' => 'belum/stop 2 bln',
                    default  => '',
                },
                'months'       => $months,
                'last'         => $lastSudah ? $this->bulanLabel((int) $lastSudah->bulan) : null,
                'covered'      => $covered,
                'total'        => $totalBulan,
                'pct'          => $totalBulan > 0 ? (int) round(($covered / $totalBulan) * 100) : 0,
            ];
        })->values();

        // Ringkasan bulan acuan (angka besar di kartu atas).
        $ringkasan = [
            'total'  => $eqRows->count(),
            'sudah'  => $eqRows->where('status', 'sudah')->count(),
            'belum'  => $eqRows->where('status', 'belum')->count(),
            'stop'   => $eqRows->where('status', 'free')->count(),
            'belum2' => $eqRows->where('issue', 'belum2')->count(),
            'stop2'  => $eqRows->where('issue', 'stop2')->count(),
            'campur' => $eqRows->where('issue', 'campur')->count(),
        ];
        $ringkasan['covered'] = $ringkasan['sudah'] + $ringkasan['stop'];
        $ringkasan['pct']     = $ringkasan['total'] > 0
            ? (int) round(($ringkasan['covered'] / $ringkasan['total']) * 100)
            : 0;
        $ringkasan['perlu']   = $ringkasan['belum2'] + $ringkasan['stop2'] + $ringkasan['campur'];
        // Ringkasan per PT — diurutkan dari yang paling banyak belum diambil
        // supaya PT yang butuh perhatian langsung terlihat di depan.
        $ptSummary = $eqRows->groupBy('pt')->map(function ($rows, $pt) {
            $total   = $rows->count();
            $sudah   = $rows->where('status', 'sudah')->count();
            $stop    = $rows->where('status', 'free')->count();
            $belum   = $rows->where('status', 'belum')->count();
            $covered = $sudah + $stop;

            return [
                'pt'      => $pt,
                'total'   => $total,
                'sudah'   => $sudah,
                'stop'    => $stop,
                'belum'   => $belum,
                'covered' => $covered,
                'pct'     => $total > 0 ? (int) round(($covered / $total) * 100) : 0,
                'belum2'  => $rows->where('issue', 'belum2')->count(),
                'stop2'   => $rows->where('issue', 'stop2')->count(),
                'campur'  => $rows->where('issue', 'campur')->count(),
            ];
        })->sortByDesc('belum')->values();

        // Tabel memakai urutan PT yang sama dengan kartu (paling banyak belum
        // diambil di atas), lalu tag equipment A-Z di dalam PT.
        $ptRank = $ptSummary->pluck('pt')->flip();
        $eqRows = $eqRows
            ->sortBy(fn($row) => sprintf('%02d|%s', $ptRank[$row['pt']] ?? 99, $row['tag']))
            ->values();

        // Hanya tahun yang punya data tracking (+ tahun berjalan & tahun yang
        // sedang dipilih) supaya dropdown tidak menawarkan tahun kosong yang
        // membuat semua equipment seolah-olah belum diambil.
        $tahunList = CmMonthlyTracking::query()
            ->distinct()
            ->orderBy('tahun')
            ->pluck('tahun')
            ->push((int) now()->year)
            ->push($filterTahun)
            ->unique()
            ->sort()
            ->values();

        return view('cm.monitoring', compact(
            'filterTahun', 'tahunList', 'bulanIni', 'bulanMulai', 'bulanNama',
            'bulanTampil', 'eqRows', 'ringkasan', 'ptSummary'
        ));
    }

    /**
     * Tampilkan halaman detail equipment berdasarkan tag.
     * Route /cm/equipment/{tag} dengan filter rentang waktu.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $tag
     * @return \Illuminate\View\View
     */
    public function equipmentShow(Request $request, string $tag)
    {
        $range = $request->get('range', (string) now()->year); // default tahun berjalan

        // Threshold untuk garis bantu di chart trend
        $vibThresholds = config('cm.vibration_insight.thresholds', ['alarm' => 7.1, 'danger' => 11.2]);
        $tempThreshold = config('cm.temperature_high_threshold', 80); // konsisten dengan card stat Temp Maks

        $equipment = CmEquipment::with([
            'asset.company',
            // Relasi finding dipakai tabel Temuan: reading menyediakan remark
            // pembacaan, workOrder menentukan tombol WO pada kolom aksi.
            'findings.reading',
            'findings.workOrder',
        ])
            ->where('equipment_tag', $tag)
            ->firstOrFail();

        // Simpan asset asli sebelum aturan "asset manual bukan data SAP"
        // diterapkan. Foto dan tautan Asset Management tetap memakai asset
        // ini, sedangkan kolom spek SAP tetap mengikuti aturan lama.
        $assetTerkait = $equipment->asset;

        // Asset manual (data_source = 'manual') bukan data SAP asli — bisa
        // berupa data sisa percobaan edit. Jangan ditampilkan sebagai data
        // SAP di halaman ini; perlakukan seperti equipment tanpa asset.
        if ($equipment->asset?->data_source === 'manual') {
            $equipment->setRelation('asset', null);
        }

        // Query readings dengan filter tanggal
        $filteredQuery = $equipment->readings()
            ->orderBy('tanggal', 'desc');

        if ($range !== 'all') {
            $filteredQuery->whereYear('tanggal', (int) $range);
        }

        // Ambil semua readings yang difilter untuk data ringkasan
        $filteredReadings = $filteredQuery->get();

        // Data ringkasan dari last reading
        $lastReading = $filteredReadings->first();
        $equipment->current_status = $lastReading?->kondisi ?? 'good';

        // Vibrasi & temperatur maks dari last reading
        $vibMax = '-';
        $tempMax = '-';
        if ($lastReading) {
            $vibValues = array_filter([
                $lastReading->ndev_motor, $lastReading->ndeh_motor, $lastReading->ndea_motor,
                $lastReading->dev_motor,  $lastReading->deh_motor,  $lastReading->dea_motor,
                $lastReading->ndev_pompa, $lastReading->ndeh_pompa, $lastReading->ndea_pompa,
                $lastReading->dev_pompa,  $lastReading->deh_pompa,  $lastReading->dea_pompa,
                $lastReading->ndev_screw, $lastReading->ndeh_screw, $lastReading->ndea_screw,
                $lastReading->dev_screw,  $lastReading->deh_screw,  $lastReading->dea_screw,
            ], fn($v) => $v !== null);
            if (count($vibValues) > 0) {
                $maxV = max($vibValues);
                $vibMax = $maxV > 0 ? number_format($maxV, 1) : '-';
            }

            $tempValues = array_filter([
                $lastReading->temp_de_motor, $lastReading->temp_nde_motor,
                $lastReading->temp_de_pompa, $lastReading->temp_nde_pompa,
                $lastReading->temp_de_screw, $lastReading->temp_nde_screw,
            ], fn($t) => $t !== null);
            if (count($tempValues) > 0) {
                $maxT = max($tempValues);
                $tempMax = $maxT > 0 ? number_format($maxT, 1) : '-';
            }
        }

        // Data JSON untuk Chart.js (sort ascending by tanggal)
        // Nilai 0 (benar-benar 0,000) diabaikan (diubah jadi null) karena
        // dianggap data tidak diambil — Chart.js otomatis membuat gap.
        $trendKeys = [
            'ndev_motor', 'ndeh_motor', 'ndea_motor',
            'dev_motor',  'deh_motor',  'dea_motor',
            'ndev_pompa', 'ndeh_pompa', 'ndea_pompa',
            'dev_pompa',  'deh_pompa',  'dea_pompa',
            'temp_de_motor', 'temp_nde_motor',
            'temp_de_pompa', 'temp_nde_pompa',
            // Parameter proses — dipakai chart & analisa Pressure/Ampere
            'ampere', 'discharge_pressure',
        ];
        $chartData = $filteredReadings->sortBy('tanggal')->values()->map(function ($r) use ($trendKeys) {
            $row = ['tanggal' => $r->tanggal->format('Y-m-d')];
            foreach ($trendKeys as $key) {
                $value = $r->{$key};
                $row[$key] = ($value === null || (float) $value == 0) ? null : (float) $value;
            }
            return $row;
        });

        // Readings dengan pagination (10 per halaman) — tetap difilter
        $paginatedQuery = $equipment->readings()
            ->orderBy('tanggal', 'desc');

        if ($range !== 'all') {
            $paginatedQuery->whereYear('tanggal', (int) $range);
        }

        $readings = $paginatedQuery->paginate(10)->appends(['range' => $range]);

        // ------------------------------------------------------------------
        // Total Readings Aktual & Visual Bad
        // ------------------------------------------------------------------
        // "Total Readings" = baris yang punya minimal satu nilai pengukuran
        // aktual (> 0). Baris yang semua nilai pengukurannya 0/NULL (termasuk
        // yang berstatus visual_bad) dianggap TIDAK ada pembacaan instrumen.
        // Baris visual_bad dihitung terpisah karena merupakan catatan visual,
        // bukan pengukuran.
        $measureSql = $this->measureSql();

        $totalReadings = $equipment->readings()
            ->whereRaw($measureSql)
            ->count();

        $totalVisualBad = $equipment->readings()
            ->where('kondisi', 'visual_bad')
            ->count();

        // Hitung total findings open/closed
        $totalFindingsOpen   = $equipment->findings->where('status', 'open')->count();
        $totalFindingsClosed = $equipment->findings->where('status', 'closed')->count();

        // ------------------------------------------------------------------
        // MTBF, Total Failures & Last Failure — dari tabel Reports (Laporan)
        // Sumber: Report dengan jenis_pekerjaan IN ('CM','dCM') untuk
        // equipment ini, dalam rentang filter yang aktif.
        // ------------------------------------------------------------------
        $mtbfData = [
            'mtbf'          => '-',
            'total_failures' => 0,
            'last_failure'   => null,
            'days_since'     => null,
        ];

        $failureReportsQuery = $this->whereLaporanEquipment(Report::query(), $equipment)
            ->whereIn('jenis_pekerjaan', ['CM', 'dCM']);

        // Terapkan filter rentang waktu
        if ($range !== 'all') {
            $year = (int) $range;
            $failureReportsQuery->where(function ($q) use ($year) {
                $q->whereYear('tanggal_kejadian', $year)
                  ->orWhere(function ($sq) use ($year) {
                      $sq->whereNull('tanggal_kejadian')
                         ->whereYear('report_date', $year);
                  });
            });
        }

        $failureReports = $failureReportsQuery
            ->orderByRaw('COALESCE(tanggal_kejadian, report_date) ASC')
            ->get(['tanggal_kejadian', 'report_date']);

        if ($failureReports->isNotEmpty()) {
            $totalFailures = $failureReports->count();

            // Last failure = tanggal_kejadian terakhir (atau report_date jika null)
            $lastReport  = $failureReports->last();
            $lastFailure = $lastReport->tanggal_kejadian ?? $lastReport->report_date;
            $daysSince   = $lastFailure ? now()->startOfDay()->diffInDays($lastFailure) : null;

            // Hitung MTBF
            $dates = $failureReports->map(function ($r) {
                return $r->tanggal_kejadian ?? $r->report_date;
            })->filter()->sort()->values();

            if ($dates->count() >= 2) {
                $diffs = [];
                for ($i = 1; $i < $dates->count(); $i++) {
                    $diffs[] = $dates[$i]->diffInDays($dates[$i - 1]);
                }
                $mtbf = count($diffs) > 0 ? array_sum($diffs) / count($diffs) : 0;
            } else {
                // Hanya 1 failure — MTBF = jarak dari tanggal failure ke sekarang
                $mtbf = $dates->first() ? now()->startOfDay()->diffInDays($dates->first()) : 0;
            }

            $mtbfData = [
                'mtbf'           => round($mtbf, 1),
                'total_failures' => $totalFailures,
                'last_failure'   => $lastFailure ? $lastFailure->format('d M Y') : null,
                'days_since'     => $daysSince,
            ];
        }

        // ------------------------------------------------------------------
        // Laporan Teknisi (hasil laporan / daftar perbaikan) untuk equipment ini
        // ------------------------------------------------------------------
        // Sumber: tabel reports. HANYA laporan yang benar-benar BERTAG equipment
        // ini yang diambil, dan dicocokkan PERSIS (bukan pencarian teks):
        //   (1) reports.equipment_tag == cm_equipment.equipment_tag, atau
        //   (2) reports.asset_id menunjuk asset yang tech_ident_no-nya sama
        //       persis dengan equipment_tag (relasi CmEquipment::asset()), atau
        //   (3) laporan LAMA yang belum punya tag & asset, tetapi deskripsinya
        //       menyebut tag ini secara persis (bukan LIKE wildcard).
        // Pencocokan (3) memakai EquipmentMentionService: batas kata + longest
        // match, sehingga laporan "2-6163P8" TIDAK ikut tampil di "6163P8"
        // (permintaan user 14/10/2026: "jangan sampai salah equipment").
        // Salinan laporan kolaborator (collaborator_of terisi) disembunyikan
        // supaya satu pekerjaan tampil sekali, sama seperti halaman detail asset.
        $laporanTeknisi = $this->whereLaporanEquipment(
            Report::query()
                ->with(['technician', 'collaboratorReports.technician'])
                ->whereNull('collaborator_of'),
            $equipment
        )
            ->orderByDesc('report_date')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'pageLaporan')
            ->appends(['range' => $range]);

        // ------------------------------------------------------------------
        // Insight Trend Vibrasi Motor — deteksi slope/kenaikan signifikan
        // ------------------------------------------------------------------
        $vibrationInsight = $this->detectVibrationTrend($chartData);

        // ------------------------------------------------------------------
        // Analisa Trend Pressure & Ampere — supaya SETIAP halaman equipment
        // punya bagian "Trend & Analisa" untuk kedua parameter ini, bukan
        // hanya untuk vibrasi.
        // ------------------------------------------------------------------
        $parameterTrend = $this->analisaParameterTrend($chartData);

        // Tahun-tahun yang tersedia untuk dropdown filter
        $availableYears = $equipment->readings()
            ->selectRaw('YEAR(tanggal) as year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->toArray();
        $currentYear = (int) now()->format('Y');
        if (!in_array($currentYear, $availableYears)) {
            $availableYears[] = $currentYear;
        }
        if (!in_array($currentYear + 1, $availableYears)) {
            $availableYears[] = $currentYear + 1;
        }
        rsort($availableYears);

        return view('cm.equipment-show', compact(
            'equipment',
            'assetTerkait',
            'lastReading',
            'vibMax',
            'tempMax',
            'chartData',
            'readings',
            'range',
            'totalReadings',
            'totalVisualBad',
            'totalFindingsOpen',
            'totalFindingsClosed',
            'mtbfData',
            'laporanTeknisi',
            'vibrationInsight',
            'parameterTrend',
            'availableYears',
            'vibThresholds',
            'tempThreshold'
        ));
    }

    /**
     * Batasi query laporan ke satu equipment CM.
     *
     * Tiga jalur pencocokan, semuanya PERSIS (tanpa LIKE wildcard):
     *   1. reports.equipment_tag = cm_equipment.equipment_tag — kunci utama CM;
     *   2. reports.asset_id menunjuk asset dengan tech_ident_no = equipment_tag;
     *   3. laporan lama yang BELUM punya tag & asset, tetapi deskripsinya
     *      menyebut tag tersebut (EquipmentMentionService).
     *
     * Jalur 3 diperlukan karena laporan dari wizard Telegram sebelum perbaikan
     * 19/10/2026 tidak menyimpan equipment_tag sama sekali, padahal teknisi
     * menuliskan kode equipment di deskripsi pekerjaan.
     *
     * @param  Builder      $query      Query laporan yang akan dibatasi
     * @param  CmEquipment  $equipment  Equipment CM yang dibuka
     * @return Builder
     */
    private function whereLaporanEquipment(Builder $query, CmEquipment $equipment): Builder
    {
        $mentions = app(EquipmentMentionService::class);

        return $query->where(function (Builder $q) use ($equipment, $mentions): void {
            $q->where('equipment_tag', $equipment->equipment_tag)
                ->orWhereIn('asset_id', function ($sub) use ($equipment): void {
                    $sub->select('id')
                        ->from('assets')
                        ->where('tech_ident_no', $equipment->equipment_tag);
                })
                ->orWhere(function (Builder $legacy) use ($equipment, $mentions): void {
                    // Hanya laporan yang benar-benar belum tertaut ke aset/tag.
                    $legacy->where(function (Builder $t): void {
                        $t->whereNull('equipment_tag')->orWhere('equipment_tag', '');
                    })->whereNull('asset_id');

                    $mentions->whereMentions($legacy, $equipment->equipment_tag);
                });
        });
    }

    /**
     * Update informasi spek equipment (tipe_lubrikasi, manufacturer, model_number, construct_year).
     * Dipanggil dari form modal Edit Informasi Spek di halaman detail equipment.
     */
    public function equipmentUpdate(Request $request, string $tag)
    {
        $request->validate([
            'tipe_lubrikasi' => 'nullable|string|max:255',
            'manufacturer'   => 'nullable|string|max:255',
            'model_number'   => 'nullable|string|max:255',
            'construct_year' => 'nullable|integer|min:1900|max:2099',
        ]);

        $equipment = CmEquipment::where('equipment_tag', $tag)->firstOrFail();

        $updateData = [];
        if ($request->has('tipe_lubrikasi')) {
            $updateData['tipe_lubrikasi'] = $request->input('tipe_lubrikasi');
        }

        if (!empty($updateData)) {
            $equipment->update($updateData);
        }

        // Update relasi Asset jika ada
        $assetUpdate = [];
        if ($request->has('manufacturer')) {
            $assetUpdate['manufacturer'] = $request->input('manufacturer');
        }
        if ($request->has('model_number')) {
            $assetUpdate['model_number'] = $request->input('model_number');
        }
        if ($request->has('construct_year')) {
            $assetUpdate['construct_year'] = $request->input('construct_year');
        }
        if ($equipment->asset && !empty($assetUpdate)) {
            $equipment->asset->update($assetUpdate);
        }

        return redirect()->route('cm.equipment-show', $tag)->with('success', 'Informasi spek berhasil diperbarui.');
    }

    /**
     * Hapus satu reading (riwayat pembacaan) secara manual dari halaman
     * detail equipment. Finding yang merujuk ke reading ini otomatis
     * ter-lepas (FK cm_reading_id nullOnDelete), dan status tracking
     * bulanan dihitung ulang untuk bulan reading tersebut.
     *
     * @param  CmReading $reading Reading yang akan dihapus
     * @return \Illuminate\Http\RedirectResponse
     */
    public function readingDestroy(CmReading $reading)
    {
        try {
            $equipmentTag = $reading->equipment?->equipment_tag ?? '-';
            $tanggal      = $reading->tanggal ? Carbon::parse($reading->tanggal)->format('d/m/Y') : '-';

            $reading->delete();

            // Hitung ulang tracking SETELAH delete, agar reading yang baru
            // dihapus tidak ikut terhitung sebagai sisa di bulan tersebut.
            $this->refreshMonthlyTrackingForReading($reading);

            return back()->with('success', "Reading {$equipmentTag} ({$tanggal}) berhasil dihapus.");
        } catch (\Exception $e) {
            Log::error('Gagal hapus reading #' . $reading->id . ': ' . $e->getMessage());

            return back()->with('error', 'Gagal menghapus reading. Silakan coba lagi.');
        }
    }

    /**
     * Hitung ulang status tracking bulanan untuk equipment & bulan dari
     * reading yang akan dihapus. Jika tidak ada reading tersisa di bulan
     * itu, baris tracking dihapus; jika masih ada, status ditentukan ulang
     * dari sisa reading (ada yang START = sudah, hanya Stop = free).
     *
     * @param  CmReading $reading Reading yang sedang dihapus
     * @return void
     */
    private function refreshMonthlyTrackingForReading(CmReading $reading): void
    {
        if (!$reading->tanggal) {
            return;
        }

        $tahun = (int) $reading->tanggal->format('Y');
        $bulan = (int) $reading->tanggal->format('n');

        $sisaReadings = CmReading::where('cm_equipment_id', $reading->cm_equipment_id)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->get();

        if ($sisaReadings->isEmpty()) {
            CmMonthlyTracking::where('cm_equipment_id', $reading->cm_equipment_id)
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->delete();

            return;
        }

        $adaStart = $sisaReadings->contains(function ($r) {
            return str_contains(strtoupper(trim((string) $r->status)), 'START');
        });

        CmMonthlyTracking::updateOrCreate(
            [
                'cm_equipment_id' => $reading->cm_equipment_id,
                'tahun'           => $tahun,
                'bulan'           => $bulan,
            ],
            ['status' => $adaStart ? 'sudah' : 'free']
        );
    }

    /**
     * Perbarui satu finding dari modal Edit Finding.
     *
     * Remark disimpan di kolom sendiri supaya bisa dibaca terpisah dari
     * deskripsi/analisa/tindakan. Hari open dihitung ulang dari tanggal temuan
     * dan tanggal tindakan (bila sudah closed) agar angka umur temuan tidak
     * basi setelah status diubah.
     *
     * @param  Request   $request Data form edit finding
     * @param  CmFinding $finding Finding yang akan diperbarui
     * @return \Illuminate\Http\RedirectResponse
     */
    public function findingUpdate(Request $request, CmFinding $finding)
    {
        $validated = $request->validate([
            'severity'       => 'required|in:low,medium,high',
            'kategori'       => 'required|string|max:255',
            'deskripsi'      => 'nullable|string',
            'analysis'       => 'nullable|string',
            'action'         => 'nullable|string',
            'remark'         => 'nullable|string|max:2000',
            'status'         => 'required|in:open,closed',
            'pic'            => 'nullable|string|max:100',
            'tanggal_temuan' => 'required|date',
            'date_action'    => 'nullable|date|after_or_equal:tanggal_temuan',
        ]);

        $validated['deskripsi'] = trim((string) ($validated['deskripsi'] ?? '')) ?: '-';
        $validated['remark']    = filled($validated['remark'] ?? null)
            ? trim((string) $validated['remark'])
            : null;

        $tanggalMulai = Carbon::parse($validated['tanggal_temuan'])->startOfDay();
        $tanggalAkhir = $validated['status'] === 'closed' && ! empty($validated['date_action'])
            ? Carbon::parse($validated['date_action'])->startOfDay()
            : now()->startOfDay();

        $validated['hari_open'] = max(0, (int) $tanggalMulai->diffInDays($tanggalAkhir));

        $finding->update($validated);

        $kode = $finding->kode_finding ?? '#' . $finding->id;
        $tag  = $finding->equipment?->equipment_tag;

        // Edit dari halaman detail finding: kembali ke detail supaya pengguna
        // tetap melihat konteks yang baru diperbarui.
        if ($request->input('redirect') === 'finding' && $finding->kode_finding) {
            return redirect()
                ->route('cm.findings.show', $finding->kode_finding)
                ->with('success', "Finding {$kode} berhasil diperbarui.");
        }

        if ($tag) {
            return redirect()
                ->route('cm.equipment-show', $tag)
                ->with('success', "Finding {$kode} berhasil diperbarui.");
        }

        return redirect()
            ->route('cm.findings')
            ->with('success', "Finding {$kode} berhasil diperbarui.");
    }

    /**
     * Hapus satu finding secara manual (dari halaman detail equipment atau
     * daftar finding). Work order yang terhubung otomatis ter-lepas
     * (FK linked_finding_id nullOnDelete) dan foto finding ikut dihapus
     * dari storage.
     *
     * @param  CmFinding $finding Finding yang akan dihapus
     * @return \Illuminate\Http\RedirectResponse
     */
    public function findingDestroy(CmFinding $finding)
    {
        try {
            $kode = $finding->kode_finding ?? '#' . $finding->id;

            $fotoPaths = collect($finding->foto_urls ?? [])
                ->push($finding->foto_url)
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            $finding->delete();

            if (!empty($fotoPaths)) {
                app(PhotoStorageService::class)->delete($fotoPaths);
            }

            return back()->with('success', "Finding {$kode} berhasil dihapus.");
        } catch (\Exception $e) {
            Log::error('Gagal hapus finding #' . $finding->id . ': ' . $e->getMessage());

            return back()->with('error', 'Gagal menghapus finding. Silakan coba lagi.');
        }
    }

    /**
     * Tarik data CM langsung dari spreadsheet Google Sheets online.
     * Spreadsheet di-download sebagai xlsx lalu import dijadwalkan lewat
     * queued job yang sama dengan upload manual. Response JSON jika request
     * meminta JSON (tombol sync di halaman Overview), selain itu redirect.
     *
     * @param  Request $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function syncGoogleSheets(Request $request)
    {
        set_time_limit(300);

        try {
            $results = SyncGoogleSheetsJob::runSync();
        } catch (\Exception $e) {
            Log::error('Sync Google Sheets gagal: ' . $e->getMessage());

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sync Google Sheets gagal: ' . $e->getMessage(),
                ]);
            }

            return back()->with('error', 'Sync Google Sheets gagal: ' . $e->getMessage());
        }

        $messages = [];
        foreach ($results as $key => $result) {
            $label      = $key === 'data_cm' ? 'Data CM' : 'Finding CM';
            $messages[] = $label . ': ' . $result['message'];
        }

        $hasError = collect($results)->contains('status', 'error');
        $summary  = 'Sync Google Sheets: ' . implode(' | ', $messages);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => !$hasError,
                'message' => $summary,
            ]);
        }

        return back()->with(
            $hasError ? 'warning' : 'success',
            $summary
        );
    }

    /**
     * Tampilkan halaman Equipment Status — daftar equipment dengan
     * search, filter PT, filter status, dan ringkasan vibrasi/temperatur.
     *
     * @param  Request  $request
     * @return \Illuminate\View\View
     */
    public function equipmentStatus(Request $request)
    {
        $filterPt     = $request->input('pt');
        $filterStatus = $request->get('status', []);
        $filterStatus = is_string($filterStatus) ? array_filter(explode(',', $filterStatus)) : (array) $filterStatus;
        $filterStatus = array_values(array_intersect($filterStatus, ['good', 'alarm', 'danger', 'visual_bad']));
        $search       = $request->get('search', '');

        $query = CmEquipment::active()->with(['asset.company']);

        // Filter PT
        if ($filterPt) {
            $query->where('pt_location', $filterPt);
        }

        // Filter status — cari equipment dengan last reading sesuai status
        if ($filterStatus) {
            $query->whereHas('readings', function ($q) use ($filterStatus) {
                $q->whereIn('kondisi', $filterStatus)
                  ->whereIn('id', function ($sub) {
                      $sub->selectRaw('MAX(id)')
                          ->from('cm_readings')
                          ->whereColumn('cm_equipment_id', 'cm_equipment.id');
                  });
            });
        }

        // Search — cari tag, PT, plant, atau nama/model asset
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('equipment_tag', 'like', "%{$search}%")
                  ->orWhere('pt_location', 'like', "%{$search}%")
                  ->orWhere('plant', 'like', "%{$search}%")
                  ->orWhereHas('asset', function ($sq) use ($search) {
                      $sq->where('description', 'like', "%{$search}%")
                         ->orWhere('model_number', 'like', "%{$search}%");
                  });
            });
        }

        $equipments = $query->orderBy('pt_location')
            ->orderBy('equipment_tag')
            ->paginate(20)
            ->withQueryString();

        // Load reading terakhir untuk ringkasan vibrasi & temperatur
        $equipments->load(['readings' => function ($q) {
            $q->orderBy('tanggal', 'desc');
        }]);

        $equipments->each(function ($eq) {
            $lastReading = $eq->readings->first();
            $eq->current_status     = $lastReading?->kondisi ?? 'good';
            $eq->last_reading_date  = $lastReading?->tanggal;

            // Ringkasan nilai maks vibrasi & temperatur dari reading terakhir
            if ($lastReading) {
                $vibMax = max(
                    $lastReading->ndev_motor ?? 0, $lastReading->ndeh_motor ?? 0, $lastReading->ndea_motor ?? 0,
                    $lastReading->dev_motor ?? 0,  $lastReading->deh_motor ?? 0,  $lastReading->dea_motor ?? 0,
                    $lastReading->ndev_pompa ?? 0, $lastReading->ndeh_pompa ?? 0, $lastReading->ndea_pompa ?? 0,
                    $lastReading->dev_pompa ?? 0,  $lastReading->deh_pompa ?? 0,  $lastReading->dea_pompa ?? 0
                );
                $tempMax = max(
                    $lastReading->temp_de_motor ?? 0,  $lastReading->temp_nde_motor ?? 0,
                    $lastReading->temp_de_pompa ?? 0,  $lastReading->temp_nde_pompa ?? 0
                );
                $eq->last_vibration = $vibMax > 0 ? number_format($vibMax, 1) : '-';
                $eq->last_temp      = $tempMax > 0 ? number_format($tempMax, 1) : '-';
            } else {
                $eq->last_vibration = '-';
                $eq->last_temp      = '-';
            }
        });

        $ptList = CmEquipment::active()->select('pt_location')->distinct()->pluck('pt_location');

        return view('cm.equipment-status', compact(
            'equipments', 'ptList',
            'filterPt', 'filterStatus', 'search'
        ));
    }

    /**
     * Tampilkan halaman Report & Analysis.
     *
     * Menyediakan data untuk:
     * 1. Section "Equipment Vibrasi Tinggi per PT" — breakdown 3 kolom per PT
     * 2. Section "Ranking Analisa Bulanan" — tabel trend per kategori (semua PT)
     * 3. Insight analisa otomatis rule-based
     * 4. Export Analisa Vibrasi (Excel)
     */
    public function reportAnalysis(Request $request)
    {
        $filterTahun = $request->input('tahun', now()->year);
        $filterPt    = $request->input('pt');
        $filterBulan = $request->input('bulan');

        // Threshold dari config
        $vibThreshold = config('cm.high_vibration.threshold', 4.5);
        $statusFilter = config('cm.high_vibration.status_filter', ['alarm', 'danger']);
        $activeEquipmentIds = CmEquipment::active()->pluck('id');

        // ---------------------------------------------------------------
        // SECTION 1: Equipment Vibrasi Tinggi per PT (LATEST PER EQUIPMENT)
        // ---------------------------------------------------------------
        // Pendekatan Opsi A:
        // 1. Latest reading = ALARM/DANGER + vib > threshold → tampilkan
        // 2. Latest reading = GOOD/VISUAL_BAD vib ≤ 0.5, tapi PERNAH
        //    alarm/danger di 3 bulan sebelumnya → fallback ke reading
        //    alarm/danger TERAKHIR (trouble belum selesai, cuma blm terdata)
        // STEP 1: Cari reading TERBARU per equipment (self-join by MAX tanggal).
        // PENTING: pakai MAX(tanggal) karena id TIDAK mencerminkan urutan
        // tanggal (ada anomali — id lebih besar tapi tanggal lebih kecil).
        $latestReadingIds = DB::table('cm_readings as r1')
            ->select('r1.id')
            ->whereIn('r1.cm_equipment_id', $activeEquipmentIds)
            ->whereRaw('r1.tanggal = (
                select MAX(r2.tanggal) from cm_readings r2
                where r2.cm_equipment_id = r1.cm_equipment_id
            )')
            ->pluck('r1.id');

        // STEP 2a: Cari ID reading TERAKHIR yang ALARM/DANGER vib>threshold
        // per equipment (untuk fallback Opsi A)
        $lastAlarmDangerIds = DB::table('cm_readings as r1')
            ->select(DB::raw('MAX(r1.id) as id'))
            ->whereIn('r1.cm_equipment_id', $activeEquipmentIds)
            ->whereIn('r1.kondisi', $statusFilter)
            ->where('r1.max_vibration', '>', $vibThreshold)
            ->groupBy('r1.cm_equipment_id')
            ->pluck('id');

        // STEP 2b tidak dipakai lagi: analisis harus berasal dari reading yang
        // dipilih (latest/fallback), bukan analisis lama dari reading lain.

        // STEP 2c: Ambil SEMUA data yang relevan — gabung via UNION logic
        // Set A: Latest reading ALARM/DANGER (masih aktif)
        // Set B: Latest GOOD/VISUAL_BAD vib≤0.5, fallback ke alarm/danger terakhir
        $alarmDangerLatest = DB::table('cm_readings')
            ->join('cm_equipment', 'cm_equipment.id', '=', 'cm_readings.cm_equipment_id')
            ->where('cm_equipment.is_active', true)
            ->whereIn('cm_readings.id', $latestReadingIds)
            ->whereIn('cm_readings.kondisi', $statusFilter)
            ->where('cm_readings.max_vibration', '>', $vibThreshold);

        // Equipment yang latest GOOD/VISUAL_BAD vib≤0.5 — ambil reading
        // alarm/danger TERAKHIR-nya sebagai fallback
        $goodLowLatestIds = DB::table('cm_readings')
            ->whereIn('id', $latestReadingIds)
            ->whereIn('kondisi', ['good', 'visual_bad'])
            ->where('max_vibration', '<=', 0.5)
            ->pluck('cm_equipment_id');

        $fallbackSet = DB::table('cm_readings')
            ->join('cm_equipment', 'cm_equipment.id', '=', 'cm_readings.cm_equipment_id')
            ->where('cm_equipment.is_active', true)
            ->whereIn('cm_readings.id', $lastAlarmDangerIds)
            ->whereIn('cm_readings.cm_equipment_id', $goodLowLatestIds);

        // Gabung filter
        if ($filterTahun) {
            $alarmDangerLatest->whereYear('cm_readings.tanggal', $filterTahun);
            $fallbackSet->whereYear('cm_readings.tanggal', $filterTahun);
        }
        if ($filterBulan) {
            $alarmDangerLatest->whereMonth('cm_readings.tanggal', $filterBulan);
            $fallbackSet->whereMonth('cm_readings.tanggal', $filterBulan);
        }
        if ($filterPt) {
            $alarmDangerLatest->where('cm_equipment.pt_location', $filterPt);
            $fallbackSet->where('cm_equipment.pt_location', $filterPt);
        }

        $alarmDangerRows = (clone $alarmDangerLatest)
            ->select(
                DB::raw("'aktif' as source"),
                'cm_equipment.pt_location',
                'cm_equipment.plant',
                'cm_readings.analysis',
                'cm_readings.cm_equipment_id',
                'cm_equipment.equipment_tag',
                'cm_readings.kondisi',
                'cm_readings.tanggal',
                'cm_readings.max_vibration',
                'cm_readings.max_temp'
            );

        $fallbackRows = (clone $fallbackSet)
            ->select(
                DB::raw("'fallback' as source"),
                'cm_equipment.pt_location',
                'cm_equipment.plant',
                'cm_readings.analysis',
                'cm_readings.cm_equipment_id',
                'cm_equipment.equipment_tag',
                'cm_readings.kondisi',
                'cm_readings.tanggal',
                'cm_readings.max_vibration',
                'cm_readings.max_temp'
            );

        // Union kedua set — pakai raw SQL karena Eloquent tidak mendukung union
        // antar query builder yang sudah di-joinSub.
        // CATATAN KOMPATIBILITAS: MySQL menerima tanda kurung di sekitar
        // subquery UNION "(SELECT...) UNION (SELECT...)", namun SQLite menolaknya
        // (error "near \"(\": syntax error"). Bentuk tanpa tanda kurung
        // "SELECT ... UNION SELECT ..." valid di kedua driver.
        $unionSql = $alarmDangerRows->toSql() . ' UNION ' . $fallbackRows->toSql();
        $unionBindings = array_merge(
            $alarmDangerRows->getBindings(),
            $fallbackRows->getBindings()
        );

        $latestRows = collect(DB::select($unionSql, $unionBindings))
            ->map(function ($row) {
                $row->analysis = $this->normalizeAnalysisCategory($row->analysis);

                return $row;
            })
            ->filter(fn($row) => !empty($row->analysis))
            ->unique('cm_equipment_id')
            ->values();

        // Jika user memilih BULAN tertentu, kotak "Equipment Vibrasi Tinggi per PT"
        // ditampilkan berdasarkan equipment yang alarm/danger pada bulan tersebut,
        // bukan latest sepanjang waktu. Ambil reading alarm/danger terakhir per
        // equipment di dalam tahun+bulan terpilih.
        if ($filterBulan) {
            $monthlyIds = DB::table('cm_readings')
                ->select(DB::raw('MAX(id) as id'))
                ->whereIn('cm_equipment_id', $activeEquipmentIds)
                ->whereIn('kondisi', $statusFilter)
                ->where('max_vibration', '>', $vibThreshold)
                ->whereYear('tanggal', (int) $filterTahun)
                ->whereMonth('tanggal', (int) $filterBulan)
                ->groupBy('cm_equipment_id')
                ->pluck('id');

            $latestRows = DB::table('cm_readings')
                ->join('cm_equipment', 'cm_equipment.id', '=', 'cm_readings.cm_equipment_id')
                ->where('cm_equipment.is_active', true)
                ->whereIn('cm_readings.id', $monthlyIds)
                ->select(
                    DB::raw("'bulanan' as source"),
                    'cm_equipment.pt_location',
                    'cm_equipment.plant',
                    'cm_readings.analysis',
                    'cm_readings.cm_equipment_id',
                    'cm_equipment.equipment_tag',
                    'cm_readings.kondisi',
                    'cm_readings.tanggal',
                    'cm_readings.max_vibration',
                    'cm_readings.max_temp'
                )
                ->get()
                ->map(function ($row) {
                    $row->analysis = $this->normalizeAnalysisCategory($row->analysis);

                    return $row;
                })
                ->filter(fn($row) => !empty($row->analysis))
                ->unique('cm_equipment_id')
                ->values();
        }

        // Daftar PT
        $ptListForCards = $filterPt
            ? [$filterPt]
            : $latestRows->pluck('pt_location')->unique()->sort()->values()->toArray();

        $ptBreakdown = [];

        foreach ($ptListForCards as $pt) {
            $ptRows = $latestRows->where('pt_location', $pt);
            $totalPt = $ptRows->count();

            if ($totalPt === 0) {
                $ptBreakdown[$pt] = ['total' => 0, 'categories' => []];
                continue;
            }

            // Group by analysis — sudah 1 per equipment (pakai Collection)
            $catGroups = $ptRows->groupBy('analysis')->sortByDesc(function ($group) {
                return $group->count();
            });

            $categories = [];
            $rank = 1;
            foreach ($catGroups as $analysisName => $group) {
                $count = $group->count();
                $pct = $totalPt > 0 ? round(($count / $totalPt) * 100, 1) : 0;

                // Sample equipment (semua tag unik; tidak dipotong).
                $sampleTags = $group->pluck('equipment_tag')->unique();
                $equipments = $sampleTags->map(function ($tag) use ($group) {
                    $row = $group->firstWhere('equipment_tag', $tag);
                    $bulanLabel = $row->tanggal
                        ? $this->bulanLabel((int) \Carbon\Carbon::parse($row->tanggal)->format('n')) . '-' . \Carbon\Carbon::parse($row->tanggal)->format('y')
                        : '';
                    return [
                        'tag'           => $tag,
                        'status'        => $row->kondisi,
                        'bulan'         => $bulanLabel,
                        'plant'         => $row->plant ?? '',
                        'max_vibration' => $row->max_vibration,
                        'max_temp'      => $row->max_temp,
                        'analysis'      => $row->analysis,
                    ];
                    });

                $categories[] = [
                    'rank'        => $rank++,
                    'name'        => $analysisName,
                    'count'       => $count,
                    'percentage'  => $pct,
                    'equipments'  => $equipments,
                ];
            }

            $ptBreakdown[$pt] = [
                'total'      => $totalPt,
                'categories' => $categories,
            ];
        }

        // ---------------------------------------------------------------
        // SECTION 2: Ranking Analisa Bulanan (tabel trend per kategori)
        // ---------------------------------------------------------------
        // SEMUA histori kejadian (bukan latest-only) — supaya trend bulanan
        // tetap valid untuk melihat pola historis, meskipun equipment sudah
        // membaik di bulan berikutnya.
        $trendAllQuery = CmReading::query()
            ->join('cm_equipment', 'cm_equipment.id', '=', 'cm_readings.cm_equipment_id')
            ->where('cm_equipment.is_active', true)
            ->whereIn('cm_readings.kondisi', $statusFilter)
            ->where('cm_readings.max_vibration', '>', $vibThreshold)
            ->whereNotNull('cm_readings.analysis')
            ->where('cm_readings.analysis', '!=', '');

        if ($filterTahun) { $trendAllQuery->whereYear('cm_readings.tanggal', $filterTahun); }
        if ($filterBulan) { $trendAllQuery->whereMonth('cm_readings.tanggal', $filterBulan); }
        if ($filterPt) { $trendAllQuery->where('cm_equipment.pt_location', $filterPt); }

        $trendRaw = (clone $trendAllQuery)
            ->selectRaw('cm_readings.analysis, MONTH(cm_readings.tanggal) as bulan, COUNT(DISTINCT cm_readings.cm_equipment_id) as total')
            ->groupBy('cm_readings.analysis', 'bulan')
            ->orderBy('cm_readings.analysis')
            ->orderBy('bulan')
            ->get()
            ->map(function ($row) {
                $row->analysis = $this->normalizeAnalysisCategory($row->analysis);

                return $row;
            })
            ->filter(fn($row) => !empty($row->analysis))
            ->groupBy(fn($row) => $row->analysis . '|' . (int) $row->bulan)
            ->map(function ($group) {
                $row = clone $group->first();
                $row->total = (int) $group->sum('total');

                return $row;
            })
            ->values();

        // Kumpulkan semua kategori dan bulan
        $allCategories = $trendRaw->pluck('analysis')->unique()->values()->toArray();
        $allMonths = range(1, 12);

        // Bangun tabel ranking
        $rankingTable = [];
        $totalsPerBulan = array_fill_keys($allMonths, 0);
        $grandTotalAll = 0;

        foreach ($allCategories as $cat) {
            $row = ['analysis' => $cat];
            $rowTotal = 0;
            foreach ($allMonths as $m) {
                $val = $trendRaw->firstWhere(function ($item) use ($cat, $m) {
                    return $item->analysis === $cat && (int) $item->bulan === $m;
                });
                $count = $val ? (int) $val->total : 0;
                $row[$m] = $count;
                $rowTotal += $count;
                $totalsPerBulan[$m] += $count;
            }
            $row['total'] = $rowTotal;
            $grandTotalAll += $rowTotal;
            $rankingTable[] = $row;
        }

        // Urutkan berdasarkan total terbesar (ranking)
        usort($rankingTable, fn($a, $b) => $b['total'] <=> $a['total']);

        // Tambahkan rank (setelah sorting)
        $rankedTable = [];
        $rank = 1;
        foreach ($rankingTable as &$row) {
            $row['rank'] = $rank++;
            $rankedTable[] = $row;
        }

        // ---------------------------------------------------------------
        // SECTION 3: Insight Analisa Otomatis (Rule-Based)
        // ---------------------------------------------------------------
        $insight = null;

        if (!empty($rankedTable) && $rankedTable[0]['total'] > 0) {
            $topCategory = $rankedTable[0];

            // Kategori dominan
            $dominantCatName = $topCategory['analysis'];
            $dominantTotal = $topCategory['total'];

            // Cari PT dengan proporsi tertinggi untuk kategori dominan
            $ptProporsi = [];
            foreach ($ptBreakdown as $pt => $ptData) {
                foreach ($ptData['categories'] as $cat) {
                    if ($cat['name'] === $dominantCatName) {
                        $ptProporsi[$pt] = [
                            'count' => $cat['count'],
                            'pct'   => $cat['percentage'],
                            'total' => $ptData['total'],
                        ];
                        break;
                    }
                }
            }

            // PT dengan proporsi tertinggi
            $topPt = null;
            $topPtPct = 0;
            foreach ($ptProporsi as $pt => $prop) {
                if ($prop['pct'] > $topPtPct) {
                    $topPt = $pt;
                    $topPtPct = $prop['pct'];
                }
            }

            // Trend naik/turun — bandingkan 2 bulan terakhir
            $trendDirection = null;
            $monthsWithData = array_filter($allMonths, fn($m) => $topCategory[$m] > 0);
            $sortedMonths = array_values($monthsWithData);
            if (count($sortedMonths) >= 2) {
                $lastMonth = end($sortedMonths);
                $prevMonth = prev($sortedMonths);
                $lastVal = $topCategory[$lastMonth];
                $prevVal = $topCategory[$prevMonth];

                if ($lastVal > $prevVal) {
                    $diff = $lastVal - $prevVal;
                    $trendDirection = "naik {$diff} kasus dari bulan sebelumnya";
                } elseif ($lastVal < $prevVal) {
                    $diff = $prevVal - $lastVal;
                    $trendDirection = "turun {$diff} kasus dari bulan sebelumnya";
                } else {
                    $trendDirection = "stabil (sama dengan bulan sebelumnya)";
                }
            } else {
                $trendDirection = "data baru tersedia untuk 1 bulan";
            }

            $insight = [
                'dominant_category' => $dominantCatName,
                'dominant_total'    => $dominantTotal,
                'top_pt'            => $topPt,
                'top_pt_pct'        => $topPtPct,
                'trend_direction'   => $trendDirection,
            ];
        }

        // ---------------------------------------------------------------
        // DATA UNTUK RINGKASAN UMUM (existing)
        // ---------------------------------------------------------------
        $totalEquipment = CmEquipment::active()->when($filterPt, fn($q) => $q->where('pt_location', $filterPt))->count();

        $totalReadingsQuery = CmReading::query()
            ->whereHas('equipment', fn($q) => $q->active())
            ->when($filterPt, fn($q) => $q->whereHas('equipment', fn($sq) => $sq->where('pt_location', $filterPt)));
        if ($filterTahun) { $totalReadingsQuery->whereYear('tanggal', $filterTahun); }
        $totalReadings = $totalReadingsQuery->count();

        $totalFindings = CmFinding::when($filterPt, fn($q) => $q->whereHas('equipment', fn($sq) => $sq->where('pt_location', $filterPt)))->count();

        $openFindings = CmFinding::where('status', 'open')
            ->when($filterPt, fn($q) => $q->whereHas('equipment', fn($sq) => $sq->where('pt_location', $filterPt)))
            ->count();

        $monitoringProgress = CmMonthlyTracking::where('tahun', $filterTahun)
            ->whereHas('equipment', function ($sq) use ($filterPt) {
                $sq->active();

                if ($filterPt) {
                    $sq->where('pt_location', $filterPt);
                }
            })
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $monitoringSudah = (int) ($monitoringProgress['sudah']->total ?? 0);
        $monitoringTotal = $monitoringProgress->sum('total');
        $monitoringPct = $monitoringTotal > 0 ? round(($monitoringSudah / $monitoringTotal) * 100, 1) : 0;

        // Daftar bulan untuk filter
        $bulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $ptList = CmEquipment::active()->select('pt_location')->distinct()->pluck('pt_location');
        $tahunList = range(now()->year - 2, now()->year);

        return view('cm.report-analysis', compact(
            'totalEquipment', 'totalReadings', 'totalFindings', 'openFindings',
            'monitoringSudah', 'monitoringTotal', 'monitoringPct',
            'ptList', 'tahunList', 'filterTahun', 'filterPt', 'filterBulan',
            'bulanList',
            'ptBreakdown', 'rankedTable', 'allMonths', 'insight',
        ));
    }

    /**
     * Ambil data JSON untuk chart trend bulanan.
     */
    public function trendChartData(Request $request)
    {
        $filterPt    = $request->input('pt');
        $filterTahun = $request->get('tahun', '');
        $filterBulan = $this->bulanFilter($request->input('bulan'));
        $filterStatus = $request->get('status', '');

        $query = CmReading::selectRaw('YEAR(tanggal) as tahun, MONTH(tanggal) as bulan, kondisi, COUNT(*) as total')
            ->whereHas('equipment', fn($q) => $q->active());

        if ($filterPt) {
            $query->whereHas('equipment', fn($q) => $q->where('pt_location', $filterPt));
        }
        if ($filterTahun) {
            $query->whereYear('tanggal', $filterTahun);
        }
        if ($filterBulan) {
            $query->whereMonth('tanggal', $filterBulan);
        }
        if ($filterStatus) {
            $query->where('kondisi', $filterStatus);
        }

        $data = $query
            ->groupBy('tahun', 'bulan', 'kondisi')
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->get();

        // Format untuk chart
        $months = collect();
        $grouped = $data->groupBy(fn($d) => $d->tahun . '-' . str_pad($d->bulan, 2, '0', STR_PAD_LEFT));

        $result = [];
        foreach ($grouped as $period => $items) {
            $row = ['period' => $period];
            $row['good'] = $items->where('kondisi', 'good')->sum('total');
            $row['alarm'] = $items->where('kondisi', 'alarm')->sum('total');
            $row['danger'] = $items->where('kondisi', 'danger')->sum('total');
            $row['visual_bad'] = $items->where('kondisi', 'visual_bad')->sum('total');
            $result[] = $row;
        }

        return response()->json($result);
    }

    /**
     * Ambil data JSON untuk chart donut (breakdown per PT).
     */
    public function donutData(Request $request)
    {
        $filterPt    = $request->input('pt');
        $filterTahun = $request->get('tahun', '');
        $filterBulan = $this->bulanFilter($request->input('bulan'));
        $filterStatus = $request->get('status', '');

        $query = CmReading::selectRaw('cm_equipment.pt_location, cm_readings.kondisi, COUNT(*) as total')
            ->join('cm_equipment', 'cm_equipment.id', '=', 'cm_readings.cm_equipment_id')
            ->where('cm_equipment.is_active', true);

        if ($filterPt) {
            $query->where('cm_equipment.pt_location', $filterPt);
        }
        if ($filterTahun) {
            $query->whereYear('cm_readings.tanggal', $filterTahun);
        }
        if ($filterBulan) {
            $query->whereMonth('cm_readings.tanggal', $filterBulan);
        }
        if ($filterStatus) {
            $query->where('cm_readings.kondisi', $filterStatus);
        }

        $data = $query
            ->groupBy('cm_equipment.pt_location', 'cm_readings.kondisi')
            ->orderBy('cm_equipment.pt_location')
            ->get()
            ->groupBy('pt_location');

        $result = [];
        foreach ($data as $pt => $items) {
            $result[$pt] = ['good' => 0, 'alarm' => 0, 'danger' => 0, 'visual_bad' => 0];
            foreach ($items as $item) {
                $result[$pt][$item->kondisi] = (int) $item->total;
            }
        }

        return response()->json($result);
    }

    /**
     * Render partial summary cards via AJAX.
     */
    public function overviewSummary(Request $request)
    {
        $filterPt    = $request->input('pt');
        $filterTahun = $request->get('tahun', '');
        $filterBulan = $this->bulanFilter($request->input('bulan'));
        $filterStatus = $request->get('status', '');

        $query = CmReading::query()
            ->whereRaw($this->measureSql())
            ->whereHas('equipment', fn($q) => $q->active());
        if ($filterPt) {
            $query->whereHas('equipment', fn($q) => $q->where('pt_location', $filterPt));
        }
        if ($filterTahun) {
            $query->whereYear('tanggal', $filterTahun);
        }
        if ($filterBulan) {
            $query->whereMonth('tanggal', $filterBulan);
        }
        if ($filterStatus) {
            $query->where('kondisi', $filterStatus);
        }

        $totalRecords  = (clone $query)->count();
        $goodCount     = (clone $query)->where('kondisi', 'good')->count();
        $alarmCount    = (clone $query)->where('kondisi', 'alarm')->count();
        $dangerCount   = (clone $query)->where('kondisi', 'danger')->count();
        $visualBadCount = (clone $query)->where('kondisi', 'visual_bad')->count();

        $goodPct     = $totalRecords > 0 ? round(($goodCount / $totalRecords) * 100, 1) : 0;
        $alarmPct    = $totalRecords > 0 ? round(($alarmCount / $totalRecords) * 100, 1) : 0;
        $dangerPct   = $totalRecords > 0 ? round(($dangerCount / $totalRecords) * 100, 1) : 0;
        $visualBadPct = $totalRecords > 0 ? round(($visualBadCount / $totalRecords) * 100, 1) : 0;

        $baikCount = $goodCount + $visualBadCount;
        $baikPct = $totalRecords > 0 ? round(($baikCount / $totalRecords) * 100, 1) : 0;

        return view('cm._overview-cards', compact(
            'totalRecords', 'goodCount', 'goodPct',
            'alarmCount', 'alarmPct',
            'dangerCount', 'dangerPct',
            'visualBadCount', 'visualBadPct',
            'baikCount', 'baikPct'
        ));
    }

        /**
     * Deteksi trend kenaikan vibrasi motor (NDEV, NDEH, NDEA) dari data
     * chart yang sudah di-sort ascending. Mengembalikan array insight
     * atau null jika tidak ada kenaikan signifikan.
     *
     * Hanya data non-zero yang diproses - data vibrasi 0 mm/s berarti
     * equipment belum running / belum diambil, tidak dianggap tren.
     *
     * @param  \Illuminate\Support\Collection  $chartData
     * @return array|null
     */
    private function detectVibrationTrend($chartData): ?array
    {
        $config = config('cm.vibration_insight');
        $minPoints = $config['min_data_points'] ?? 3;
        $risePct = $config['significant_rise_pct'] ?? 20;
        $alarmThreshold = $config['alarm_threshold'] ?? 4.5;
        $dangerThreshold = $config['danger_threshold'] ?? 10.0;

        $params = ['ndev_motor', 'ndeh_motor', 'ndea_motor'];
        $insight = null;

        foreach ($params as $param) {
            $validPoints = collect($chartData)
                ->filter(fn($d) => isset($d[$param]) && $d[$param] !== null && $d[$param] > 0)
                ->values();

            if ($validPoints->count() < $minPoints) {
                continue;
            }

            $first = $validPoints->first()[$param];
            $last  = $validPoints->last()[$param];

            if ($first <= 0 || $last <= 0) {
                continue;
            }

            $pctChange = $first > 0 ? (($last - $first) / $first) * 100 : 0;

            if ($pctChange >= $risePct && $last > $first) {
                $firstDate = \Carbon\Carbon::parse($validPoints->first()['tanggal']);
                $lastDate  = \Carbon\Carbon::parse($validPoints->last()['tanggal']);
                $daysSpan  = $firstDate->diffInDays($lastDate);

                $projectedDaysToAlarm = null;
                $projectedDaysToDanger = null;
                if ($daysSpan > 0) {
                    $slope = ($last - $first) / $daysSpan;
                    if ($slope > 0) {
                        if ($alarmThreshold > $last) {
                            $projectedDaysToAlarm = ceil(($alarmThreshold - $last) / $slope);
                        }
                        if ($dangerThreshold > $last) {
                            $projectedDaysToDanger = ceil(($dangerThreshold - $last) / $slope);
                        }
                    }
                }

                $paramLabels = [
                    'ndev_motor' => 'NDEV Motor',
                    'ndeh_motor' => 'NDEH Motor',
                    'ndea_motor' => 'NDEA Motor',
                ];
                $label = $paramLabels[$param] ?? $param;

                $msg = "Tren vibrasi {$label} naik signifikan (dari " . number_format($first, 2) . " mm/s ke " . number_format($last, 2) . " mm/s dalam {$daysSpan} hari terakhir, kenaikan " . round($pctChange, 1) . "%).";

                $insight = [
                    'parameter' => $param,
                    'from_val' => $first,
                    'to_val' => $last,
                    'days_span' => $daysSpan,
                    'projected_days_to_alarm' => $projectedDaysToAlarm,
                    'projected_days_to_danger' => $projectedDaysToDanger,
                    'message' => $msg,
                ];

                if ($param === 'ndea_motor') {
                    break;
                }
            }
        }

        return $insight;
    }

    /**
     * Hitung analisa tren sederhana untuk parameter proses (Ampere & Discharge
     * Pressure) dari data chart yang sudah di-sort ascending.
     *
     * Dipakai halaman detail equipment supaya SETIAP equipment punya bagian
     * "Trend & Analisa" untuk pressure dan ampere, terlepas dari ada atau
     * tidaknya kenaikan vibrasi. Analisanya bersifat deskriptif (nilai
     * terakhir, rata-rata, minimum, maksimum, arah tren, dan persentase
     * perubahan) karena kedua parameter ini belum punya batas Alarm/Danger
     * resmi seperti vibrasi (ISO 10816-3).
     *
     * Nilai 0/NULL pada $chartData berarti pembacaan tidak diambil (lihat cara
     * $chartData dibentuk), sehingga otomatis tidak ikut dihitung.
     *
     * @param  \Illuminate\Support\Collection  $chartData  Baris tren (kunci: tanggal + nama parameter)
     * @return array<string, array|null>  Analisa per parameter; null bila parameter itu tidak punya data
     */
    private function analisaParameterTrend($chartData): array
    {
        $config = config('cm.process_parameter_insight', []);
        $minPoints = $config['min_data_points'] ?? 3;
        $changePct = $config['significant_change_pct'] ?? 20;

        // Kunci parameter pada $chartData => label yang ditampilkan di layar
        $parameters = [
            'ampere'             => 'Ampere',
            'discharge_pressure' => 'Discharge Pressure',
        ];

        $hasil = [];

        foreach ($parameters as $key => $label) {
            $points = collect($chartData)
                ->filter(fn($d) => isset($d[$key]) && $d[$key] !== null)
                ->values();

            // Parameter ini tidak pernah diisi pada rentang filter yang aktif.
            if ($points->isEmpty()) {
                $hasil[$key] = null;
                continue;
            }

            $values   = $points->pluck($key)->map(fn($v) => (float) $v);
            $awal     = (float) $points->first()[$key];
            $akhir    = (float) $points->last()[$key];
            $tglAwal  = (string) $points->first()['tanggal'];
            $tglAkhir = (string) $points->last()['tanggal'];
            $hari     = (int) Carbon::parse($tglAwal)->diffInDays(Carbon::parse($tglAkhir));
            $slope    = $hari > 0 ? ($akhir - $awal) / $hari : 0.0;
            $pct      = $awal != 0.0 ? (($akhir - $awal) / abs($awal)) * 100 : null;

            if ($slope > 0) {
                $arah = 'naik';
            } elseif ($slope < 0) {
                $arah = 'turun';
            } else {
                $arah = 'stabil';
            }

            // Nilai persen dibulatkan lebih dulu supaya ambang "signifikan"
            // selalu sama dengan angka yang tampil di layar (menghindari
            // selisih presisi float, mis. 20% terbaca 19,999999...)
            $pctBulat = $pct !== null ? round($pct, 1) : null;

            $analisa = [
                'kunci'          => $key,
                'label'          => $label,
                'titik'          => $points->count(),
                'min_titik'      => $minPoints,
                'awal'           => $awal,
                'akhir'          => $akhir,
                'rata_rata'      => round((float) $values->avg(), 2),
                'min'            => round((float) $values->min(), 2),
                'maks'           => round((float) $values->max(), 2),
                'tanggal_awal'   => $tglAwal,
                'tanggal_akhir'  => $tglAkhir,
                'hari'           => $hari,
                'slope_per_hari' => round($slope, 4),
                'perubahan_pct'  => $pctBulat,
                'arah'           => $arah,
                'cukup_data'     => $points->count() >= $minPoints,
                'signifikan'     => $pctBulat !== null && abs($pctBulat) >= $changePct && $arah !== 'stabil',
            ];
            $analisa['message'] = $this->pesanAnalisaParameter($analisa);

            $hasil[$key] = $analisa;
        }

        return $hasil;
    }

    /**
     * Susun kalimat analisa berbahasa Indonesia untuk satu parameter proses.
     *
     * @param  array<string, mixed>  $analisa  Hasil hitungan analisaParameterTrend untuk satu parameter
     * @return string  Kalimat analisa yang siap ditampilkan di view
     */
    private function pesanAnalisaParameter(array $analisa): string
    {
        $label = $analisa['label'];

        // Data terlalu sedikit: arah tren tidak boleh disimpulkan.
        if (! $analisa['cukup_data']) {
            return "Data {$label} baru {$analisa['titik']} titik pada rentang ini (minimal "
                . $analisa['min_titik'] . ' titik) - arah tren belum bisa disimpulkan.';
        }

        if ($analisa['signifikan']) {
            $arah = $analisa['arah'] === 'naik' ? 'naik signifikan' : 'turun signifikan';

            return "Tren {$label} {$arah} (dari " . number_format($analisa['awal'], 2)
                . ' ke ' . number_format($analisa['akhir'], 2)
                . " dalam {$analisa['hari']} hari, "
                . number_format((float) $analisa['perubahan_pct'], 1) . '%).';
        }

        return "Tren {$label} relatif {$analisa['arah']} pada {$analisa['hari']} hari terakhir "
            . '(rata-rata ' . number_format($analisa['rata_rata'], 2)
            . ', rentang ' . number_format($analisa['min'], 2)
            . ' - ' . number_format($analisa['maks'], 2) . ').';
    }

    /**
     * Konversi angka bulan ke label Indonesia.
     */
    /**
     * Normalisasi kategori analisa dari sheet Status CM.
     *
     * Menggabungkan typo yang diketahui dan membuang catatan yang bukan
     * kategori (mis. "Vibration Min : 13 mm/s"). Mengembalikan null bila
     * nilainya kosong/bukan kategori, supaya tidak muncul sebagai grup palsu
     * di Report & Analysis.
     */
    private function normalizeAnalysisCategory(?string $analysis): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) $analysis));

        if ($text === '') {
            return null;
        }

        $lower = strtolower($text);
        $map = [
            'structure looseness' => 'Structure Looseness',
            'bearing defect'      => 'Bearing Defect',
            'misalignment'        => 'Misalignment',
            'unbalance'           => 'Unbalance',
            'cavitation'          => 'Cavitation',
            'cavitaton'           => 'Cavitation',
        ];

        if (isset($map[$lower])) {
            return $map[$lower];
        }

        if (str_contains($lower, 'vibration min') || preg_match('/mm\s*\/\s*s/i', $text)) {
            return null;
        }

        return $text;
    }

    private function bulanLabel(int $bulan): string
    {
        $labels = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        return $labels[$bulan] ?? '';
    }

    /**
     * Buat keterangan singkat untuk insight 2 bulan terakhir tanpa data "sudah".
     *
     * @param  string  $statusIni      Status pada bulan berjalan.
     * @param  string  $statusSebelum  Status pada bulan sebelumnya.
     */
    private function insightKeterangan(string $statusIni, string $statusSebelum): string
    {
        if ($statusIni === 'free' && $statusSebelum === 'free') {
            return 'stop 2 bulan berturut';
        }
        if ($statusIni === 'free' || $statusSebelum === 'free') {
            return 'belum / stop';
        }
        return 'belum 2 bulan berturut';
    }

    /**
     * SQL condition untuk baris yang punya minimal satu nilai pengukuran
     * aktual (> 0). Baris yang semua nilai pengukurannya 0/NULL dianggap
     * TIDAK ada pembacaan instrumen (0 / strip), sehingga tidak dihitung
     * dalam Total Records / Total Readings.
     *
     * @return string
     */
    private function measureSql(): string
    {
        $columns = [
            'ndev_motor', 'ndeh_motor', 'ndea_motor',
            'dev_motor', 'deh_motor', 'dea_motor',
            'ndev_pompa', 'ndeh_pompa', 'ndea_pompa',
            'dev_pompa', 'deh_pompa', 'dea_pompa',
            'ndev_screw', 'ndeh_screw', 'ndea_screw',
            'dev_screw', 'deh_screw', 'dea_screw',
            'temp_de_motor', 'temp_nde_motor',
            'temp_de_pompa', 'temp_nde_pompa',
            'temp_de_screw', 'temp_nde_screw',
            'ampere', 'discharge_pressure',
        ];

        return '(' . implode(' OR ', array_map(fn($c) => "`{$c}` > 0", $columns)) . ')';
    }

    /**
     * Bulan terakhir (1-12) yang punya minimal satu baris pengukuran pada
     * tahun & PT yang sedang difilter. Dipakai sebagai default halaman
     * Overview supaya yang tampil adalah kondisi paling update (bulan
     * terakhir), bukan akumulasi seluruh tahun.
     *
     * @return int|null Null bila tidak ada data sama sekali.
     */
    private function bulanTerakhirDenganData(?string $pt, $tahun): ?int
    {
        $query = CmReading::query()
            ->whereRaw($this->measureSql())
            ->whereHas('equipment', fn($q) => $q->active());

        if ($pt) {
            $query->whereHas('equipment', fn($q) => $q->where('pt_location', $pt));
        }
        if ($tahun) {
            $query->whereYear('tanggal', $tahun);
        }

        $tanggalTerakhir = $query->max('tanggal');

        return $tanggalTerakhir ? (int) date('n', strtotime($tanggalTerakhir)) : null;
    }

    /**
     * Normalisasi parameter ?bulan= menjadi nomor bulan 1-12, atau null bila
     * berarti "semua bulan" (kosong / 'all' / nilai tidak valid).
     */
    private function bulanFilter($bulan): ?int
    {
        if ($bulan === null || $bulan === '' || $bulan === 'all') {
            return null;
        }

        $bulan = (int) $bulan;

        return ($bulan >= 1 && $bulan <= 12) ? $bulan : null;
    }

    // ====================================================================
    // EXPORT METHODS
    // ====================================================================

    /**
     * Export readings ke Excel.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function exportReadings(Request $request)
    {
        $filterPt    = $request->input('pt');
        $filterTahun = $request->get('tahun', '');
        $filterBulan = $request->input('bulan');
        $filterStatus = $request->get('status', '');

        $exporter = new CmReadingsExport();
        return $exporter->export(
            $filterPt ?: null,
            $filterTahun ?: null,
            $filterBulan ?: null,
            $filterStatus ?: null
        );
    }

    /**
     * Export findings ke Excel.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function exportFindings(Request $request)
    {
        $filterPt     = $request->input('pt');
        $filterStatus = $request->get('status', '');
        $filterPic    = $request->input('pic');

        $exporter = new CmFindingsExport();
        return $exporter->export(
            $filterPt ?: null,
            $filterStatus ?: null,
            $filterPic ?: null
        );
    }

    /**
     * Export monitoring monthly tracking ke Excel.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function exportMonitoring(Request $request)
    {
        $filterTahun = $request->get('tahun', '');
        $filterPt    = $request->input('pt');

        $exporter = new CmMonitoringExport();
        return $exporter->export(
            $filterTahun ?: null,
            $filterPt ?: null
        );
    }

    /**
     * Export Analisa Vibrasi ke Excel.
     *
     * Data yang di-export mencakup:
     * 1. Sheet "Per PT" — breakdown equipment vibrasi tinggi per kategori per PT
     * 2. Sheet "Ranking Bulanan" — tabel ranking kategori per bulan (semua PT)
     *
     * Filter tahun, bulan, dan PT diterapkan sama seperti halaman Report & Analysis.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function exportAnalysis(Request $request)
    {
        $filterTahun = $request->input('tahun', now()->year);
        $filterPt    = $request->input('pt');
        $filterBulan = $request->input('bulan');

        $vibThreshold = config('cm.high_vibration.threshold', 4.5);
        $statusFilter = config('cm.high_vibration.status_filter', ['alarm', 'danger']);
        $activeEquipmentIds = CmEquipment::active()->pluck('id');

        // --- Sheet 1: Breakdown per PT ---
        // Hanya equipment dengan reading terakhir alarm/danger
        $latestReadingSub = CmReading::selectRaw('cm_equipment_id, MAX(tanggal) as max_tanggal')
            ->whereIn('cm_equipment_id', $activeEquipmentIds)
            ->groupBy('cm_equipment_id');

        $vibEqIds = CmReading::select('cm_readings.cm_equipment_id')
            ->joinSub($latestReadingSub, 'latest', function ($join) {
                $join->on('cm_readings.cm_equipment_id', '=', 'latest.cm_equipment_id')
                     ->on('cm_readings.tanggal', '=', 'latest.max_tanggal');
            })
            ->whereIn('cm_readings.cm_equipment_id', $activeEquipmentIds)
            ->whereIn('cm_readings.kondisi', $statusFilter)
            ->where('cm_readings.max_vibration', '>', $vibThreshold);

        if ($filterTahun) { $vibEqIds->whereYear('cm_readings.tanggal', $filterTahun); }
        if ($filterBulan) { $vibEqIds->whereMonth('cm_readings.tanggal', $filterBulan); }
        if ($filterPt) {
            $vibEqIds->whereIn('cm_readings.cm_equipment_id', function ($q) use ($filterPt) {
                $q->select('id')->from('cm_equipment')->where('pt_location', $filterPt);
            });
        }

        $vibEqIds = $vibEqIds->distinct()->pluck('cm_equipment_id');

        $baseQuery = CmReading::join('cm_equipment', 'cm_equipment.id', '=', 'cm_readings.cm_equipment_id')
            ->where('cm_equipment.is_active', true)
            ->whereIn('cm_readings.cm_equipment_id', $vibEqIds)
            ->whereIn('cm_readings.kondisi', $statusFilter)
            ->where('cm_readings.max_vibration', '>', $vibThreshold);

        $sheet1Data = (clone $baseQuery)
            ->select(
                'cm_equipment.pt_location',
                'cm_equipment.equipment_tag',
                'cm_equipment.plant',
                'cm_readings.analysis',
                'cm_readings.kondisi',
                'cm_readings.max_vibration',
                'cm_readings.max_temp',
                'cm_readings.tanggal'
            )
            ->orderBy('cm_equipment.pt_location')
            ->orderBy('cm_readings.analysis')
            ->orderBy('cm_equipment.equipment_tag')
            ->get()
            ->map(function ($item) {
                $item->analysis = $this->normalizeAnalysisCategory($item->analysis);

                return $item;
            })
            ->filter(fn($item) => !empty($item->analysis))
            ->map(function ($item) {
                return [
                    'PT'             => $item->pt_location,
                    'Plant'          => $item->plant,
                    'Equipment Tag'  => $item->equipment_tag,
                    'Analysis'       => $item->analysis,
                    'Kondisi'        => $item->kondisi,
                    'Max Vibration'  => $item->max_vibration,
                    'Max Temp'       => $item->max_temp,
                    'Tanggal'        => $item->tanggal ? $item->tanggal->format('Y-m-d') : '',
                ];
            });

        // --- Sheet 2: Ranking Bulanan ---
        $trendBase = CmReading::join('cm_equipment', 'cm_equipment.id', '=', 'cm_readings.cm_equipment_id')
            ->where('cm_equipment.is_active', true)
            ->whereIn('cm_readings.kondisi', $statusFilter)
            ->where('cm_readings.max_vibration', '>', $vibThreshold)
            ->whereNotNull('cm_readings.analysis')
            ->where('cm_readings.analysis', '!=', '');

        if ($filterTahun) { $trendBase->whereYear('cm_readings.tanggal', $filterTahun); }
        if ($filterBulan) { $trendBase->whereMonth('cm_readings.tanggal', $filterBulan); }

        $trendRaw = (clone $trendBase)
            ->selectRaw('cm_readings.analysis, MONTH(cm_readings.tanggal) as bulan, COUNT(*) as total')
            ->groupBy('cm_readings.analysis', 'bulan')
            ->orderBy('cm_readings.analysis')
            ->orderBy('bulan')
            ->get()
            ->map(function ($row) {
                $row->analysis = $this->normalizeAnalysisCategory($row->analysis);

                return $row;
            })
            ->filter(fn($row) => !empty($row->analysis))
            ->groupBy(fn($row) => $row->analysis . '|' . (int) $row->bulan)
            ->map(function ($group) {
                $row = clone $group->first();
                $row->total = (int) $group->sum('total');

                return $row;
            })
            ->values();

        $allCategories = $trendRaw->pluck('analysis')->unique()->values()->toArray();
        $allMonths = range(1, 12);

        $rankingRows = [];
        foreach ($allCategories as $cat) {
            $row = ['Kategori' => $cat];
            $rowTotal = 0;
            foreach ($allMonths as $m) {
                $val = $trendRaw->firstWhere(function ($item) use ($cat, $m) {
                    return $item->analysis === $cat && (int) $item->bulan === $m;
                });
                $count = $val ? (int) $val->total : 0;
                $label = $this->bulanLabel($m);
                $row[$label] = $count;
                $rowTotal += $count;
            }
            $row['Total'] = $rowTotal;
            $rankingRows[] = $row;
        }

        usort($rankingRows, fn($a, $b) => $b['Total'] <=> $a['Total']);

        $bulanLabels = array_map(fn($m) => $this->bulanLabel($m), $allMonths);

        // Buat data flat untuk FastExcel (2 sheet via separate files approach — we'll combine inline)
        // FastExcel hanya support single sheet, jadi kita gabung jadi 1 sheet dengan separator header
        // Atau lebih baik: gunakan pendekatan file terpisah / manual spreadsheet
        // Alternatif: gunakan Laravel Excel / PhpSpreadsheet langsung

        // Karena FastExcel tidak mendukung multi-sheet dengan mudah,
        // kita buat satu file dengan dua bagian yang dipisah baris kosong.
        // Atau lebih praktis: buat 2 file terpisah dalam satu ZIP.
        // Paling sederhana: export sebagai 1 sheet dengan kolom berbeda.

        // Pendekatan: export 1 sheet detail + 1 sheet rekap dalam file berbeda? Tidak user-friendly.
        // Lebih baik: gunakan PhpSpreadsheet langsung untuk multi-sheet.
        // Tapi constraint: aplikasi pakai FastExcel. Alternatif: buat 2 sheet via PhpSpreadsheet.

        // Gunakan PhpSpreadsheet langsung untuk multi-sheet
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // --- Sheet 1: Per PT ---
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Per PT');

        // Header
        $sheet1Headers = ['PT', 'Plant', 'Equipment Tag', 'Analysis', 'Kondisi', 'Max Vibration (mm/s)', 'Max Temp (C)', 'Tanggal'];
        $col = 'A';
        foreach ($sheet1Headers as $header) {
            $sheet1->setCellValue($col . '1', $header);
            $sheet1->getStyle($col . '1')->getFont()->setBold(true);
            $col++;
        }

        // Data
        $rowNum = 2;
        foreach ($sheet1Data as $row) {
            $sheet1->setCellValue('A' . $rowNum, $row['PT']);
            $sheet1->setCellValue('B' . $rowNum, $row['Plant']);
            $sheet1->setCellValue('C' . $rowNum, $row['Equipment Tag']);
            $sheet1->setCellValue('D' . $rowNum, $row['Analysis']);
            $sheet1->setCellValue('E' . $rowNum, $row['Kondisi']);
            $sheet1->setCellValue('F' . $rowNum, $row['Max Vibration']);
            $sheet1->setCellValue('G' . $rowNum, $row['Max Temp']);
            $sheet1->setCellValue('H' . $rowNum, $row['Tanggal']);
            $rowNum++;
        }

        // Auto-size columns
        foreach (range('A', 'H') as $colLetter) {
            $sheet1->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // --- Sheet 2: Ranking Bulanan ---
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Ranking Bulanan');

        // Header
        $sheet2Headers = ['Rank', 'Kategori'];
        foreach ($bulanLabels as $label) {
            $sheet2Headers[] = $label;
        }
        $sheet2Headers[] = 'Total';

        $col = 'A';
        foreach ($sheet2Headers as $header) {
            $sheet2->setCellValue($col . '1', $header);
            $sheet2->getStyle($col . '1')->getFont()->setBold(true);
            $col++;
        }

        // Data
        $rowNum = 2;
        $rank = 1;
        $totalsRow = array_fill(0, count($bulanLabels), 0);
        $grandTotal = 0;

        foreach ($rankingRows as $row) {
            $sheet2->setCellValue('A' . $rowNum, $rank);
            $sheet2->setCellValue('B' . $rowNum, $row['Kategori']);

            $colIdx = 0;
            foreach ($bulanLabels as $label) {
                $val = $row[$label] ?? 0;
                $sheet2->setCellValue(chr(67 + $colIdx) . $rowNum, $val);
                $totalsRow[$colIdx] += $val;
                $colIdx++;
            }

            $sheet2->setCellValue(chr(67 + count($bulanLabels)) . $rowNum, $row['Total']);
            $grandTotal += $row['Total'];
            $rank++;
            $rowNum++;
        }

        // Baris Total
        $sheet2->setCellValue('A' . $rowNum, '');
        $sheet2->setCellValue('B' . $rowNum, 'Total');
        $sheet2->getStyle('B' . $rowNum)->getFont()->setBold(true);
        $colIdx = 0;
        foreach ($bulanLabels as $label) {
            $sheet2->setCellValue(chr(67 + $colIdx) . $rowNum, $totalsRow[$colIdx]);
            $sheet2->getStyle(chr(67 + $colIdx) . $rowNum)->getFont()->setBold(true);
            $colIdx++;
        }
        $sheet2->setCellValue(chr(67 + count($bulanLabels)) . $rowNum, $grandTotal);
        $sheet2->getStyle(chr(67 + count($bulanLabels)) . $rowNum)->getFont()->setBold(true);

        // Auto-size
        $maxCol = chr(67 + count($bulanLabels));
        foreach (range('A', $maxCol) as $colLetter) {
            $sheet2->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // Output
        $filename = 'analisa-vibrasi-' . now()->format('Ymd-His') . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        // Stream download
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
