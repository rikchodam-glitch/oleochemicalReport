<?php

namespace App\Console\Commands;

use App\Models\Tool;
use App\Services\ToolPhotoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Kompres foto alat lama tanpa mengubah dimensinya.
 */
class KompresFotoTool extends Command
{
    /** Ambang berkas JPEG yang dianggap sudah kecil (byte). */
    private const AMBANG_KECIL = 250 * 1024;

    protected $signature = 'tools:kompres-foto
                            {--uji : Hanya laporkan hasil tanpa mengubah berkas}
                            {--cadangkan : Simpan foto asli ke storage/app/private/tools-foto-asli}
                            {--semua : Kompres juga JPEG yang sudah berukuran kecil}';

    protected $description = 'Kompres foto alat (dimensi tetap, kualitas diturunkan) untuk foto lama.';

    public function handle(ToolPhotoService $foto): int
    {
        $disk      = Storage::disk('public');
        $daftar    = Tool::query()->whereNotNull('photo_path')->orderBy('id')->get();
        $diproses  = 0;
        $dilewati  = 0;
        $gagal     = 0;
        $totalLama = 0;
        $totalBaru = 0;

        foreach ($daftar as $alat) {
            $path = (string) $alat->photo_path;

            if ($path === '' || ! $disk->exists($path)) {
                $dilewati++;
                $this->warn($alat->code . ': berkas foto tidak ditemukan (' . $path . ').');

                continue;
            }

            $lama      = (int) $disk->size($path);
            $ekstensi  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $jpegKecil = in_array($ekstensi, ['jpg', 'jpeg'], true) && $lama <= self::AMBANG_KECIL;

            if (! $this->option('semua') && $jpegKecil) {
                $dilewati++;
                $totalLama += $lama;
                $totalBaru += $lama;

                continue;
            }

            $hasil = $foto->kompresTersimpan($path);

            if ($hasil === null) {
                $gagal++;
                $this->warn($alat->code . ': gagal dikompres (dilewati).');

                continue;
            }

            $diproses++;
            $totalLama += $hasil['lama'];
            $totalBaru += $hasil['baru'];

            $this->line(sprintf(
                '%s: %s -> %s',
                $alat->code,
                $this->ukuran($hasil['lama']),
                $this->ukuran($hasil['baru'])
            ));

            if ($this->option('uji')) {
                continue;
            }

            if ($this->option('cadangkan')) {
                $tujuanCadangan = 'tools-foto-asli/' . $path;

                if (! Storage::disk('local')->exists($tujuanCadangan)) {
                    Storage::disk('local')->put($tujuanCadangan, $disk->get($path));
                }
            }

            $disk->put($hasil['path_baru'], $hasil['data']);

            if ($hasil['path_baru'] !== $path) {
                $disk->delete($path);
                $alat->update(['photo_path' => $hasil['path_baru']]);
            }
        }

        $this->newLine();
        $this->info(sprintf(
            '%s: %d diproses, %d dilewati, %d gagal. Ukuran %s -> %s.',
            $this->option('uji') ? 'Simulasi' : 'Selesai',
            $diproses,
            $dilewati,
            $gagal,
            $this->ukuran($totalLama),
            $this->ukuran($totalBaru)
        ));

        return self::SUCCESS;
    }

    /**
     * Format ukuran byte menjadi KB/MB.
     *
     * @param  int $byte Ukuran berkas
     * @return string
     */
    private function ukuran(int $byte): string
    {
        if ($byte >= 1024 * 1024) {
            return round($byte / 1048576, 1) . ' MB';
        }

        return round($byte / 1024, 1) . ' KB';
    }
}
