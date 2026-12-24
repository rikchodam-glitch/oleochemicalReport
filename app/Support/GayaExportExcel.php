<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * GayaExcel standar untuk semua export modul Condition Monitoring.
 *
 * Menyamakan tata letak dengan export system (Management Tools): blok judul
 * baris 1-3, header tabel baris 4 berwarna teal, border tipis, zebra, freeze
 * pane, autofilter, dan pengaturan cetak A4 landscape.
 */
final class GayaExportExcel
{
    /** Baris header tabel; baris 1-3 dipakai untuk judul dan keterangan. */
    public const BARIS_HEADER = 4;

    /**
     * Tulis blok judul dan keterangan (baris 1-3).
     *
     * @param  Worksheet  $sheet  Lembar kerja
     * @param  string  $kolomAkhir  Huruf kolom terakhir
     * @param  string  $judul  Judul laporan
     * @param  string  $saringan  Ringkasan filter aktif
     * @param  string  $satuan  Satuan baris (mis. finding, reading, baris)
     * @param  int  $jumlah  Jumlah data yang diekspor
     */
    public static function tulisJudul(
        Worksheet $sheet,
        string $kolomAkhir,
        string $judul,
        string $saringan,
        string $satuan,
        int $jumlah
    ): void {
        $sheet->mergeCells('A1:' . $kolomAkhir . '1');
        $sheet->setCellValue('A1', $judul);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0E9E8E');
        $sheet->getStyle('A1')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $pengguna = auth()->check() ? ' oleh ' . auth()->user()->name : '';
        $info = [
            2 => 'Diekspor: ' . now()->format('d/m/Y H:i') . ' WIB' . $pengguna,
            3 => 'Saringan: ' . $saringan
                . ' | Jumlah: ' . number_format($jumlah, 0, ',', '.') . ' ' . $satuan,
        ];

        foreach ($info as $nomor => $teks) {
            $sheet->mergeCells('A' . $nomor . ':' . $kolomAkhir . $nomor);
            $sheet->setCellValue('A' . $nomor, $teks);
            $sheet->getStyle('A' . $nomor)->getFont()->setSize(10)->getColor()->setARGB('FF475569');
            $sheet->getStyle('A' . $nomor)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension($nomor)->setRowHeight(18);
        }
    }

    /**
     * Tulis dan beri gaya baris header tabel.
     *
     * @param  Worksheet  $sheet  Lembar kerja
     * @param  int  $baris  Nomor baris header
     * @param  array<int, string>  $headers  Label kolom
     */
    public static function tulisHeader(Worksheet $sheet, int $baris, array $headers): void
    {
        foreach ($headers as $i => $label) {
            $kolom = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($kolom . $baris, $label);
        }

        $kolomAkhir = Coordinate::stringFromColumnIndex(max(1, count($headers)));
        $gayaHeader = 'A' . $baris . ':' . $kolomAkhir . $baris;
        $sheet->getStyle($gayaHeader)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($gayaHeader)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0E9E8E');
        $sheet->getStyle($gayaHeader)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle($gayaHeader)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF0B7A6E');
        $sheet->getRowDimension($baris)->setRowHeight(28);
    }

    /**
     * Tulis satu baris data mulai kolom A.
     *
     * @param  Worksheet  $sheet  Lembar kerja
     * @param  int  $baris  Nomor baris tujuan
     * @param  array<int, mixed>  $nilai  Nilai tiap kolom
     */
    public static function tulisBaris(Worksheet $sheet, int $baris, array $nilai): void
    {
        foreach (array_values($nilai) as $i => $isi) {
            $kolom = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($kolom . $baris, $isi);
        }
    }

    /**
     * Beri border, zebra, lebar kolom, freeze, autofilter, dan aturan cetak.
     *
     * @param  Worksheet  $sheet  Lembar kerja
     * @param  string  $kolomAkhir  Huruf kolom terakhir
     * @param  int  $barisHeader  Nomor baris header
     * @param  int  $barisTerakhir  Nomor baris data terakhir
     * @param  array<string, float|int>  $lebarKolom  Lebar tetap per huruf kolom
     */
    public static function rapikanTabel(
        Worksheet $sheet,
        string $kolomAkhir,
        int $barisHeader,
        int $barisTerakhir,
        array $lebarKolom = []
    ): void {
        $sheet->getStyle('A' . $barisHeader . ':' . $kolomAkhir . $barisTerakhir)
            ->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');

        if ($barisTerakhir > $barisHeader) {
            $sheet->getStyle('A' . ($barisHeader + 1) . ':' . $kolomAkhir . $barisTerakhir)
                ->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);

            for ($baris = $barisHeader + 1; $baris <= $barisTerakhir; $baris++) {
                if (($baris - $barisHeader) % 2 === 0) {
                    $sheet->getStyle('A' . $baris . ':' . $kolomAkhir . $baris)
                        ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF1F5F9');
                }
            }
        }

        $jumlahKolom = Coordinate::columnIndexFromString($kolomAkhir);

        for ($i = 1; $i <= $jumlahKolom; $i++) {
            $huruf = Coordinate::stringFromColumnIndex($i);

            if (isset($lebarKolom[$huruf])) {
                $sheet->getColumnDimension($huruf)->setWidth($lebarKolom[$huruf]);
            } else {
                $sheet->getColumnDimension($huruf)->setAutoSize(true);
            }
        }

        if ($barisTerakhir > $barisHeader) {
            $sheet->freezePane('A' . ($barisHeader + 1));
            $sheet->setAutoFilter('A' . $barisHeader . ':' . $kolomAkhir . $barisHeader);
        }

        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(1, $barisHeader)
            ->setHorizontalCentered(true)
            ->setVerticalCentered(false)
            ->setPrintArea('A1:' . $kolomAkhir . $barisTerakhir);
        $sheet->getPageMargins()
            ->setTop(0.45)
            ->setBottom(0.45)
            ->setLeft(0.4)
            ->setRight(0.4)
            ->setHeader(0.2)
            ->setFooter(0.2);
    }

    /**
     * Kirim spreadsheet sebagai unduhan xlsx.
     *
     * @param  Spreadsheet  $spreadsheet  Buku kerja siap tulis
     * @param  string  $filename  Nama berkas unduhan
     * @return StreamedResponse
     */
    public static function unduh(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer, $spreadsheet): void {
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
