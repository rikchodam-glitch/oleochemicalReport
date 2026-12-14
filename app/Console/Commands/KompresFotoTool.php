<?php

namespace App\Console\Commands;

use App\Models\Tool;
use App\Services\ToolPhotoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Kompres foto alat menjadi WebP transparan tanpa mengubah dimensinya.
 */
class KompresFotoTool extends Command
{
    /** Ambang berkas yang dianggap sudah kecil (byte). */
    private const AMBANG_KECIL = 250 * 1024;

    protected $signature = 'tools:kompres-foto
                            {--uji : Hanya laporkan hasil tanpa mengubah berkas}
                            {--cadangkan : Simpan foto asli ke storage/app/private/tools-foto-asli}
                            {--dari-cadangan : Pulihkan foto dari cadangan asli lalu kompres ulang}
                            {--semua : Kompres juga berkas yang sudah berukuran kecil}';

    protected $description = 'Kompres foto alat menjadi WebP transparan (dimensi tetap).';

    public function handle(ToolPhotoService $foto): int
    {
        $disk        = Storage::disk('public');
        $diskLokal   = Storage::disk('local');
        $dariCadangan = (bool) $this->option('dari-cadangan');
        $daftar      = Tool::query()->whereNotNull('photo_path')->orderBy('id')->get();

        $petaCadangan = [];

        if ($dariCadangan) {
            foreach ($diskLokal->allFiles('tools-foto-asli/tools/photos') as $cadangan) {
                $petaCadangan[pathinfo($cadangan, PATHINFO_FILENAME)] = $cadangan;
            }

            if ($petaCadangan === []) {
                $this->error('Cadangan foto asli tidak ditemukan di storage/app/private/tools-foto-asli.');

                return self::FAILURE;
            }
        }

        $diproses  = 0;
        $dilewati  = 0;
        $gagal     = 0;
        $totalLama = 0;
        $totalBaru = 0;

        foreach ($daftar as $alat) {
            $path         = (string) $alat->photo_path;
            $hasil        = null;
            $ukuranSumber = 0;
            $pathBaru     = null;

            if ($dariCadangan) {
                $cadangan = $petaCadangan[pathinfo($path, PATHINFO_FILENAME)] ?? null;

                if ($cadangan === null) {
                    $dilewati++;
                    $this->warn($alat->code . ': cadangan tidak ditemukan (dilewati).');

                    continue;
                }

                $ukuranSumber = (int) $diskLokal->size($cadangan);
                $hasil        = $foto->kompresBerkas($diskLokal->path($cadangan));

                if ($hasil !== null) {
                    $pathBaru = $foto->pathDenganEkstensi($path, $hasil['ekstensi']);
                }
            } else {
                if ($path === '' || ! $disk->exists($path)) {
                    $dilewati++;
                    $this->warn($alat->code . ': berkas foto tidak ditemukan (' . $path . ').');

                    continue;
                }

                $ukuranSumber = (int) $disk->size($path);
                $ekstensi     = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                $sudahKecil   = in_array($ekstensi, ['jpg', 'jpeg', 'webp', 'png'], true)
                    && $ukuranSumber <= self::AMBANG_KECIL;

                if (! $this->option('semua') && $sudahKecil) {
                    $dilewati++;
                    $totalLama += $ukuranSumber;
                    $totalBaru += $ukuranSumber;

                    continue;
                }

                $hasil = $foto->kompresTersimpan($path);

                if ($hasil !== null) {
                    $pathBaru = $hasil['path_baru'];
                }
            }

            if ($hasil === null || $pathBaru === null) {
                $gagal++;
                $this->warn($alat->code . ': gagal dikompres (dilewati).');

                continue;
            }

            $ukuranBaru = strlen($hasil['data']);
            $diproses++;
            $totalLama += $ukuranSumber;
            $totalBaru += $ukuranBaru;

            $this->line(sprintf(
                '%s: %s -> %s',
                $alat->code,
                $this->ukuran($ukuranSumber),
                $this->ukuran($ukuranBaru)
            ));

            if ($this->option('uji')) {
                continue;
            }

            if (! $dariCadangan && $this->option('cadangkan')) {
                $tujuanCadangan = 'tools-foto-asli/' . $path;

                if (! $diskLokal->exists($tujuanCadangan)) {
                    $diskLokal->put($tujuanCadangan, $disk->get($path));
                }
            }

            $disk->put($pathBaru, $hasil['data']);

            if ($pathBaru !== $path) {
                $disk->delete($path);
                $alat->update(['photo_path' => $pathBaru]);
            }
        }

        $label = $this->option('uji')
            ? 'Simulasi'
            : ($dariCadangan ? 'Selesai (dari cadangan)' : 'Selesai');

        $this->newLine();
        $this->info(sprintf(
            '%s: %d diproses, %d dilewati, %d gagal. Ukuran %s -> %s.',
            $label,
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
