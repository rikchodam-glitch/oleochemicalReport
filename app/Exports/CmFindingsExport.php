<?php

namespace App\Exports;

use App\Models\CmFinding;
use App\Services\PencarianFindingCmService;
use App\Support\GayaExportExcel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export data Finding CM ke Excel bergaya standar.
 *
 * Filter mengikuti halaman Finding CM: PT, status, PIC, severity, pencarian
 * multi-kata, serta rentang tanggal temuan.
 */
class CmFindingsExport
{
    /** Label kolom tetap urut dari kiri ke kanan. */
    private const HEADERS = [
        'Equipment Tag', 'PT Location', 'Tanggal Temuan', 'Severity', 'Kategori',
        'Deskripsi', 'Analisa', 'Tindakan', 'Remark', 'Status', 'PIC', 'Hari Open',
    ];

    /** Lebar tetap kolom teks panjang (huruf kolom => lebar). */
    private const LEBAR_KOLOM = [
        'F' => 38,
        'G' => 30,
        'H' => 30,
        'I' => 26,
    ];

    /**
     * Export data findings ke file Excel dengan filter opsional.
     *
     * @param  string|null  $filterPt  Filter PT location
     * @param  string|null  $filterStatus  Filter status (open/closed)
     * @param  string|null  $filterPic  Nama PIC, atau '__none' untuk tanpa PIC
     * @param  string|null  $filterSeverity  Filter severity (low/medium/high)
     * @param  string|null  $search  Kata kunci pencarian multi-kata
     * @param  string|null  $dateFrom  Tanggal temuan awal (Y-m-d)
     * @param  string|null  $dateTo  Tanggal temuan akhir (Y-m-d)
     * @return StreamedResponse
     */
    public function export(
        ?string $filterPt = null,
        ?string $filterStatus = null,
        ?string $filterPic = null,
        ?string $filterSeverity = null,
        ?string $search = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): StreamedResponse {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $filterSeverity = strtolower(trim((string) $filterSeverity));
        if (!in_array($filterSeverity, ['low', 'medium', 'high'], true)) {
            $filterSeverity = null;
        }

        $query = CmFinding::with('equipment');

        if ($filterPt) {
            $query->whereHas('equipment', fn ($q) => $q->where('pt_location', $filterPt));
        }
        if ($filterStatus) {
            $query->where('status', $filterStatus);
        }
        if ($filterPic === '__none') {
            $query->where(function ($q) {
                $q->whereNull('pic')->orWhere('pic', '');
            });
        } elseif ($filterPic) {
            $query->where('pic', $filterPic);
        }
        if ($filterSeverity) {
            $query->where('severity', $filterSeverity);
        }
        if ($dateFrom) {
            $query->whereDate('tanggal_temuan', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('tanggal_temuan', '<=', $dateTo);
        }

        $search = trim((string) $search);
        if ($search !== '') {
            $pencarian = app(PencarianFindingCmService::class);
            $pencarian->terapkan($query, $search);
            $pencarian->terapkanUrutan($query, $search);
        }

        $findings = $query
            ->orderByDesc('cm_findings.tanggal_temuan')
            ->orderByDesc('cm_findings.id')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Finding CM');

        $kolomAkhir = Coordinate::stringFromColumnIndex(count(self::HEADERS));
        $barisHeader = GayaExportExcel::BARIS_HEADER;

        GayaExportExcel::tulisJudul(
            $sheet,
            $kolomAkhir,
            'FINDING CM — CONDITION MONITORING',
            $this->ringkasanFilter($filterPt, $filterStatus, $filterPic, $filterSeverity, $search, $dateFrom, $dateTo),
            'finding',
            $findings->count()
        );
        GayaExportExcel::tulisHeader($sheet, $barisHeader, self::HEADERS);

        $baris = $barisHeader + 1;

        foreach ($findings as $finding) {
            GayaExportExcel::tulisBaris($sheet, $baris, [
                $finding->equipment->equipment_tag ?? '-',
                $finding->equipment->pt_location ?? '-',
                $finding->tanggal_temuan ? $finding->tanggal_temuan->format('Y-m-d') : '-',
                $finding->severity ?? '-',
                $finding->kategori ?? '-',
                $finding->deskripsi ?? '-',
                $finding->analysis ?? '-',
                $finding->action ?? '-',
                $finding->remark ?? '-',
                $finding->status ?? '-',
                $finding->pic ?? '-',
                $finding->hari_open ?? 0,
            ]);
            $baris++;
        }

        GayaExportExcel::rapikanTabel(
            $sheet,
            $kolomAkhir,
            $barisHeader,
            max($baris - 1, $barisHeader),
            self::LEBAR_KOLOM
        );

        return GayaExportExcel::unduh($spreadsheet, 'cm-findings-' . now()->format('Ymd-His') . '.xlsx');
    }

    /**
     * Susun ringkasan filter untuk baris keterangan Excel.
     *
     * @param  string|null  $filterPt  Filter PT
     * @param  string|null  $filterStatus  Filter status
     * @param  string|null  $filterPic  Filter PIC
     * @param  string|null  $filterSeverity  Filter severity
     * @param  string  $search  Kata kunci
     * @param  string|null  $dateFrom  Tanggal awal
     * @param  string|null  $dateTo  Tanggal akhir
     */
    private function ringkasanFilter(
        ?string $filterPt,
        ?string $filterStatus,
        ?string $filterPic,
        ?string $filterSeverity,
        string $search,
        ?string $dateFrom,
        ?string $dateTo
    ): string {
        $rentang = 'Semua tanggal';
        if ($dateFrom && $dateTo) {
            $rentang = $dateFrom . ' s.d. ' . $dateTo;
        } elseif ($dateFrom) {
            $rentang = 'mulai ' . $dateFrom;
        } elseif ($dateTo) {
            $rentang = 'sampai ' . $dateTo;
        }

        $pic = $filterPic === '__none' ? 'Tanpa PIC' : ($filterPic ?: 'Semua PIC');

        return implode(' | ', [
            'PT: ' . ($filterPt ?: 'Semua PT'),
            'Status: ' . ($filterStatus ?: 'Semua status'),
            'PIC: ' . $pic,
            'Severity: ' . ($filterSeverity ?: 'Semua severity'),
            'Tanggal: ' . $rentang,
            'Cari: ' . ($search !== '' ? $search : '-'),
        ]);
    }
}
