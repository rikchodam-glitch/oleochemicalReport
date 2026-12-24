<?php

namespace App\Exports;

use App\Models\CmReading;
use App\Support\GayaExportExcel;
use Illuminate\Database\Eloquent\Builder;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export data readings modul CM ke Excel bergaya standar.
 *
 * Filter mengikuti halaman Equipment Status: PT, pencarian equipment, status
 * kondisi reading, serta rentang tanggal reading. Tahun/bulan tetap didukung
 * untuk kompatibilitas tautan lama.
 */
class CmReadingsExport
{
    /** Label kolom tetap urut dari kiri ke kanan. */
    private const HEADERS = [
        'Equipment Tag', 'PT Location', 'Tanggal', 'Status', 'Kondisi',
        'NDEV Motor', 'NDEH Motor', 'NDEA Motor', 'Temp DE Motor',
        'DEV Motor', 'DEH Motor', 'DEA Motor',
        'NDEV Pompa', 'NDEH Pompa', 'NDEA Pompa', 'Temp DE Pompa',
        'DEV Pompa', 'DEH Pompa', 'DEA Pompa',
    ];

    /**
     * Export data readings ke file Excel dengan filter opsional.
     *
     * @param  string|null  $filterPt  Filter PT location
     * @param  string|null  $filterTahun  Filter tahun (kompatibilitas)
     * @param  string|null  $filterBulan  Filter bulan (kompatibilitas)
     * @param  string|array<int, string>|null  $filterStatus  Kondisi reading (boleh array)
     * @param  string|null  $dateFrom  Tanggal awal (Y-m-d)
     * @param  string|null  $dateTo  Tanggal akhir (Y-m-d)
     * @param  string|null  $search  Pencarian tag/PT/plant/asset equipment
     * @return StreamedResponse
     */
    public function export(
        ?string $filterPt = null,
        ?string $filterTahun = null,
        ?string $filterBulan = null,
        string|array|null $filterStatus = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $search = null
    ): StreamedResponse {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $statuses = array_values(array_filter((array) $filterStatus, fn ($nilai) => $nilai !== null && $nilai !== ''));

        $query = CmReading::with('equipment')
            ->whereHas('equipment', function (Builder $equipment) use ($filterPt, $search) {
                $equipment->active();

                if ($filterPt) {
                    $equipment->where('pt_location', $filterPt);
                }

                if ($search) {
                    $pola = '%' . $search . '%';
                    $equipment->where(function (Builder $sub) use ($pola) {
                        $sub->where('equipment_tag', 'like', $pola)
                            ->orWhere('pt_location', 'like', $pola)
                            ->orWhere('plant', 'like', $pola)
                            ->orWhereHas('asset', function (Builder $asset) use ($pola) {
                                $asset->where('description', 'like', $pola)
                                    ->orWhere('model_number', 'like', $pola);
                            });
                    });
                }
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        if ($filterTahun) {
            $query->whereYear('tanggal', $filterTahun);
        }
        if ($filterBulan) {
            $query->whereMonth('tanggal', $filterBulan);
        }
        if ($statuses !== []) {
            $query->whereIn('kondisi', $statuses);
        }
        if ($dateFrom) {
            $query->whereDate('tanggal', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('tanggal', '<=', $dateTo);
        }

        $readings = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Readings');

        $kolomAkhir = Coordinate::stringFromColumnIndex(count(self::HEADERS));
        $barisHeader = GayaExportExcel::BARIS_HEADER;

        GayaExportExcel::tulisJudul(
            $sheet,
            $kolomAkhir,
            'CM READINGS — CONDITION MONITORING',
            $this->ringkasanFilter($filterPt, $statuses, $dateFrom, $dateTo, $search),
            'reading',
            $readings->count()
        );
        GayaExportExcel::tulisHeader($sheet, $barisHeader, self::HEADERS);

        $baris = $barisHeader + 1;

        foreach ($readings as $reading) {
            GayaExportExcel::tulisBaris($sheet, $baris, [
                $reading->equipment->equipment_tag ?? '-',
                $reading->equipment->pt_location ?? '-',
                $reading->tanggal ? $reading->tanggal->format('Y-m-d') : '-',
                $reading->status ?? '-',
                $reading->kondisi ?? '-',
                $reading->ndev_motor,
                $reading->ndeh_motor,
                $reading->ndea_motor,
                $reading->temp_de_motor,
                $reading->dev_motor,
                $reading->deh_motor,
                $reading->dea_motor,
                $reading->ndev_pompa,
                $reading->ndeh_pompa,
                $reading->ndea_pompa,
                $reading->temp_de_pompa,
                $reading->dev_pompa,
                $reading->deh_pompa,
                $reading->dea_pompa,
            ]);
            $baris++;
        }

        GayaExportExcel::rapikanTabel($sheet, $kolomAkhir, $barisHeader, max($baris - 1, $barisHeader));

        return GayaExportExcel::unduh($spreadsheet, 'cm-readings-' . now()->format('Ymd-His') . '.xlsx');
    }

    /**
     * Susun ringkasan filter untuk baris keterangan Excel.
     *
     * @param  string|null  $filterPt  Filter PT
     * @param  array<int, string>  $statuses  Daftar kondisi reading
     * @param  string|null  $dateFrom  Tanggal awal
     * @param  string|null  $dateTo  Tanggal akhir
     * @param  string|null  $search  Pencarian equipment
     */
    private function ringkasanFilter(
        ?string $filterPt,
        array $statuses,
        ?string $dateFrom,
        ?string $dateTo,
        ?string $search
    ): string {
        $rentang = 'Semua tanggal';
        if ($dateFrom && $dateTo) {
            $rentang = $dateFrom . ' s.d. ' . $dateTo;
        } elseif ($dateFrom) {
            $rentang = 'mulai ' . $dateFrom;
        } elseif ($dateTo) {
            $rentang = 'sampai ' . $dateTo;
        }

        return implode(' | ', [
            'PT: ' . ($filterPt ?: 'Semua PT'),
            'Status: ' . ($statuses !== [] ? implode(', ', $statuses) : 'Semua status'),
            'Tanggal: ' . $rentang,
            'Cari: ' . ($search ?: '-'),
        ]);
    }
}
