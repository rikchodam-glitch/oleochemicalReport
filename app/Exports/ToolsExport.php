<?php

namespace App\Exports;

use App\Models\Tool;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export daftar alat Management Tools ke Excel dengan tata letak cetak A4.
 *
 * Kolom wajib selalu ada: Kelompok, Tagging, Nama Alat, Lokasi. Kolom lain
 * dipilih lewat popup export (OPSIONAL). Urutan baris mengikuti pilihan
 * kelompokan: berdasarkan Kelompok atau Lokasi. Bila dikelompokkan berdasarkan
 * Lokasi, kolom Lokasi diletakkan pertama dan Kelompok diletakkan terakhir.
 */
class ToolsExport
{
    /** Baris header tabel; baris 1-3 untuk blok judul/keterangan. */
    private const BARIS_HEADER = 4;

    /** Kolom wajib dan labelnya. */
    public const WAJIB = [
        'kelompok' => 'Kelompok',
        'tagging'  => 'Tagging',
        'nama'     => 'Nama Alat',
        'lokasi'   => 'Lokasi',
    ];

    /** Kolom opsional yang dapat dicentang pada popup export. */
    public const OPSIONAL = [
        'status'            => 'Status',
        'rak'               => 'Rak',
        'deskripsi'         => 'Deskripsi',
        'kelengkapan'       => 'Kelengkapan',
        'keterangan'        => 'Keterangan',
        'peminjam_aktif'    => 'Peminjam Aktif',
        'peminjam_terakhir' => 'Peminjam Terakhir',
        'tanggal_pinjam'    => 'Tanggal Pinjam Aktif',
        'diperbarui'        => 'Terakhir Diperbarui',
    ];

    /** Kolom panjang yang dibungkus teks dan diberi lebar tetap. */
    private const KOLOM_LEBAR = [
        'deskripsi'   => 42,
        'kelengkapan' => 36,
        'keterangan'  => 42,
    ];

    /**
     * Susun dan kirim berkas Excel daftar alat.
     *
     * @param  Collection<int, Tool> $daftar
     * @param  string                $groupBy  kelompok|lokasi
     * @param  array<int, string>    $kolom    Kunci kolom opsional terpilih
     * @param  string                $saringan Ringkasan filter aktif
     * @return StreamedResponse
     */
    public function export(Collection $daftar, string $groupBy = 'kelompok', array $kolom = [], string $saringan = 'Semua alat'): StreamedResponse
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $groupBy = $groupBy === 'lokasi' ? 'lokasi' : 'kelompok';
        $kunciKolom = $this->kunciKolom($groupBy, $kolom);
        $terurut = $this->urutkan($daftar, $groupBy);

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Alat');

        $jumlahKolom = count($kunciKolom);
        $kolomAkhir  = Coordinate::stringFromColumnIndex($jumlahKolom);
        $barisHeader = self::BARIS_HEADER;

        $this->tulisJudul($sheet, $kolomAkhir, $groupBy, $terurut->count(), $saringan);

        foreach ($kunciKolom as $i => $kunci) {
            $kolomSel = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($kolomSel . $barisHeader, $this->labelKolom($kunci));
        }

        $gayaHeader = 'A' . $barisHeader . ':' . $kolomAkhir . $barisHeader;
        $sheet->getStyle($gayaHeader)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($gayaHeader)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0E9E8E');
        $sheet->getStyle($gayaHeader)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle($gayaHeader)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF0B7A6E');
        $sheet->getRowDimension($barisHeader)->setRowHeight(28);

        $baris = $barisHeader + 1;

        foreach ($terurut as $alat) {
            foreach ($kunciKolom as $i => $kunci) {
                $sel = Coordinate::stringFromColumnIndex($i + 1) . $baris;
                $sheet->setCellValueExplicit(
                    $sel,
                    $this->nilaiKolom($alat, $kunci),
                    DataType::TYPE_STRING
                );
            }

            if (($baris - $barisHeader) % 2 === 0) {
                $sheet->getStyle('A' . $baris . ':' . $kolomAkhir . $baris)
                    ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF1F5F9');
            }

            $baris++;
        }

        $barisTerakhir = max($baris - 1, $barisHeader);

        $sheet->getStyle('A' . $barisHeader . ':' . $kolomAkhir . $barisTerakhir)
            ->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
        $sheet->getStyle('A' . ($barisHeader + 1) . ':' . $kolomAkhir . $barisTerakhir)
            ->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);

        foreach ($kunciKolom as $i => $kunci) {
            $huruf = Coordinate::stringFromColumnIndex($i + 1);

            if (isset(self::KOLOM_LEBAR[$kunci])) {
                $sheet->getColumnDimension($huruf)->setWidth(self::KOLOM_LEBAR[$kunci]);
            } else {
                $sheet->getColumnDimension($huruf)->setAutoSize(true);
            }
        }

        if ($terurut->isNotEmpty()) {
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

        $writer   = new Xlsx($spreadsheet);
        $filename = 'tools-export-' . now()->format('Y-m-d-His') . '.xlsx';

        return response()->streamDownload(function () use ($writer, $spreadsheet): void {
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Tulis blok judul dan keterangan (baris 1-3).
     */
    private function tulisJudul($sheet, string $kolomAkhir, string $groupBy, int $jumlah, string $saringan): void
    {
        $sheet->mergeCells('A1:' . $kolomAkhir . '1');
        $sheet->setCellValue('A1', 'DAFTAR ALAT - MANAGEMENT TOOLS');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0E9E8E');
        $sheet->getStyle('A1')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $pengguna = auth()->check() ? ' oleh ' . auth()->user()->name : '';
        $info = [
            2 => 'Diekspor: ' . now()->format('d/m/Y H:i') . ' WIB' . $pengguna,
            3 => 'Dikelompokkan berdasarkan: ' . ($groupBy === 'lokasi' ? 'Lokasi' : 'Kelompok')
                . ' | Saringan: ' . $saringan
                . ' | Jumlah: ' . number_format($jumlah, 0, ',', '.') . ' alat',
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
     * Tentukan urutan kunci kolom sesuai pilihan kelompokan.
     *
     * @param  array<int, string> $kolom
     * @return array<int, string>
     */
    private function kunciKolom(string $groupBy, array $kolom): array
    {
        $opsional = array_values(array_filter(
            array_keys(self::OPSIONAL),
            fn (string $kunci): bool => in_array($kunci, $kolom, true)
        ));

        if ($groupBy === 'lokasi') {
            return array_merge(['lokasi', 'tagging', 'nama'], $opsional, ['kelompok']);
        }

        return array_merge(['kelompok', 'tagging', 'nama', 'lokasi'], $opsional);
    }

    private function labelKolom(string $kunci): string
    {
        return self::WAJIB[$kunci] ?? self::OPSIONAL[$kunci] ?? $kunci;
    }

    private function nilaiKolom(Tool $alat, string $kunci): string
    {
        return match ($kunci) {
            'kelompok'          => (string) ($alat->group?->name ?? '-'),
            'tagging'           => (string) ($alat->code ?? ''),
            'nama'              => (string) ($alat->name ?? ''),
            'lokasi'            => (string) ($alat->rack?->location?->name ?? '-'),
            'status'            => $alat->statusLabel(),
            'rak'               => (string) ($alat->rack?->name ?? '-'),
            'deskripsi'         => (string) ($alat->note ?? ''),
            'kelengkapan'       => $alat->kelengkapans->pluck('nama')->implode(', '),
            'keterangan'        => $alat->keterangans->pluck('keterangan')->implode('; '),
            'peminjam_aktif'    => (string) ($alat->pinjamanAktif?->peminjamLabel() ?? '-'),
            'peminjam_terakhir' => (string) ($alat->pinjamanTerakhir?->peminjamLabel() ?? '-'),
            'tanggal_pinjam'    => (string) ($alat->pinjamanAktif?->borrowed_at?->format('d/m/Y H:i') ?? '-'),
            'diperbarui'        => (string) ($alat->updated_at?->format('d/m/Y H:i') ?? '-'),
            default             => '',
        };
    }

    /**
     * Urutkan data sesuai pilihan kelompokan (Kelompok dulu atau Lokasi dulu).
     *
     * @param  Collection<int, Tool> $daftar
     * @return Collection<int, Tool>
     */
    private function urutkan(Collection $daftar, string $groupBy): Collection
    {
        return $daftar
            ->sortBy(function (Tool $alat) use ($groupBy): string {
                $kelompok = mb_strtolower(trim((string) ($alat->group?->name ?? '')));
                $lokasi   = mb_strtolower(trim((string) ($alat->rack?->location?->name ?? '')));
                $nama     = mb_strtolower(trim((string) $alat->name));
                $kode     = mb_strtolower(trim((string) $alat->code));

                return $groupBy === 'lokasi'
                    ? $lokasi . "\0" . $kelompok . "\0" . $nama . "\0" . $kode
                    : $kelompok . "\0" . $lokasi . "\0" . $nama . "\0" . $kode;
            }, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
