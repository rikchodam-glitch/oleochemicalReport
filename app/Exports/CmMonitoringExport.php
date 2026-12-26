<?php

namespace App\Exports;

use App\Models\CmMonthlyTracking;
use App\Support\GayaExportExcel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export data monthly tracking modul CM ke Excel bergaya standar.
 *
 * Filter mengikuti halaman CM Monitoring: tahun, PT, dan rentang bulan.
 */
class CmMonitoringExport
{
    /** Label kolom tetap urut dari kiri ke kanan. */
    private const HEADERS = [
        'Equipment Tag', 'PT Location', 'Tahun', 'Bulan', 'Bulan (Angka)', 'Status',
    ];

    /** Nama bulan singkat untuk kolom Bulan. */
    private const BULAN_LABELS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    /**
     * Export data monthly tracking ke file Excel dengan filter opsional.
     *
     * @param  string|null  $filterTahun  Filter tahun
     * @param  string|null  $filterPt  Filter PT location
     * @param  int|null  $bulanDari  Bulan awal (1-12)
     * @param  int|null  $bulanSampai  Bulan akhir (1-12)
     * @return StreamedResponse
     */
    public function export(
        ?string $filterTahun = null,
        ?string $filterPt = null,
        ?int $bulanDari = null,
        ?int $bulanSampai = null
    ): StreamedResponse {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $bulanDari = ($bulanDari !== null && $bulanDari >= 1 && $bulanDari <= 12) ? $bulanDari : null;
        $bulanSampai = ($bulanSampai !== null && $bulanSampai >= 1 && $bulanSampai <= 12) ? $bulanSampai : null;

        if ($bulanDari !== null && $bulanSampai !== null && $bulanDari > $bulanSampai) {
            [$bulanDari, $bulanSampai] = [$bulanSampai, $bulanDari];
        }

        $query = CmMonthlyTracking::with('equipment')
            ->whereHas('equipment', function ($equipment) use ($filterPt) {
                $equipment->active();

                if ($filterPt) {
                    $equipment->where('pt_location', $filterPt);
                }
            })
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderBy('id');

        if ($filterTahun) {
            $query->where('tahun', $filterTahun);
        }
        if ($bulanDari !== null) {
            $query->where('bulan', '>=', $bulanDari);
        }
        if ($bulanSampai !== null) {
            $query->where('bulan', '<=', $bulanSampai);
        }

        $trackings = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Monitoring');

        $kolomAkhir = Coordinate::stringFromColumnIndex(count(self::HEADERS));
        $barisHeader = GayaExportExcel::BARIS_HEADER;

        GayaExportExcel::tulisJudul(
            $sheet,
            $kolomAkhir,
            'CM MONITORING — CONDITION MONITORING',
            $this->ringkasanFilter($filterTahun, $filterPt, $bulanDari, $bulanSampai),
            'baris',
            $trackings->count()
        );
        GayaExportExcel::tulisHeader($sheet, $barisHeader, self::HEADERS);

        $baris = $barisHeader + 1;

        foreach ($trackings as $tracking) {
            GayaExportExcel::tulisBaris($sheet, $baris, [
                $tracking->equipment->equipment_tag ?? '-',
                $tracking->equipment->pt_location ?? '-',
                $tracking->tahun,
                self::BULAN_LABELS[$tracking->bulan] ?? $tracking->bulan,
                $tracking->bulan,
                ucfirst($tracking->status ?? '-'),
            ]);
            $baris++;
        }

        GayaExportExcel::rapikanTabel($sheet, $kolomAkhir, $barisHeader, max($baris - 1, $barisHeader));

        return GayaExportExcel::unduh($spreadsheet, 'cm-monitoring-' . now()->format('Ymd-His') . '.xlsx');
    }

    /**
     * Susun ringkasan filter untuk baris keterangan Excel.
     *
     * @param  string|null  $filterTahun  Filter tahun
     * @param  string|null  $filterPt  Filter PT
     * @param  int|null  $bulanDari  Bulan awal
     * @param  int|null  $bulanSampai  Bulan akhir
     */
    private function ringkasanFilter(?string $filterTahun, ?string $filterPt, ?int $bulanDari, ?int $bulanSampai): string
    {
        $awal = $bulanDari !== null ? (self::BULAN_LABELS[$bulanDari] ?? $bulanDari) : 'Jan';
        $akhir = $bulanSampai !== null ? (self::BULAN_LABELS[$bulanSampai] ?? $bulanSampai) : 'Des';

        return implode(' | ', [
            'Tahun: ' . ($filterTahun ?: 'Semua tahun'),
            'PT: ' . ($filterPt ?: 'Semua PT'),
            'Bulan: ' . $awal . ' s.d. ' . $akhir,
        ]);
    }
}
