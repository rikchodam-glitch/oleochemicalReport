<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Kompresi foto alat menjadi WebP transparan.
 *
 * Foto lama maupun unggahan baru diubah menjadi WebP kualitas 85 agar ukuran
 * berkas jauh lebih kecil, sementara latar transparan dan dimensi piksel tetap
 * sama. Orientasi EXIF foto ponsel tetap diperbaiki sebelum disimpan.
 */
class ToolPhotoService
{
    /** Kualitas WebP hasil kompresi (0-100). */
    public const KUALITAS_WEBP = 85;

    /**
     * Simpan foto unggahan sebagai WebP terkompresi.
     *
     * @param  UploadedFile $foto Foto yang baru diunggah
     * @return string|null Path relatif pada disk public, null bila gagal
     */
    public function simpanUpload(UploadedFile $foto): ?string
    {
        $hasil = $this->kompresFile((string) $foto->getRealPath());

        if ($hasil === null) {
            return null;
        }

        $path = 'tools/photos/' . Str::random(40) . '.' . $hasil['ekstensi'];
        Storage::disk('public')->put($path, $hasil['data']);

        return $path;
    }

    /**
     * Kompres satu foto yang sudah tersimpan pada disk public.
     *
     * @param  string $path Path relatif disk public
     * @return array{data:string,lama:int,baru:int,path_baru:string}|null
     */
    public function kompresTersimpan(string $path): ?array
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return null;
        }

        $berkas = $disk->path($path);
        $lama   = (int) @filesize($berkas);
        $hasil  = $this->kompresFile($berkas);

        if ($hasil === null) {
            return null;
        }

        return [
            'data'      => $hasil['data'],
            'lama'      => $lama,
            'baru'      => strlen($hasil['data']),
            'path_baru' => $this->pathDenganEkstensi($path, $hasil['ekstensi']),
        ];
    }

    /**
     * Kompres satu berkas gambar dari path absolut.
     *
     * Dipakai command mode cadangan (berkas asli berada di disk local).
     *
     * @param  string $berkas Path absolut berkas gambar
     * @return array{data:string,ekstensi:string}|null
     */
    public function kompresBerkas(string $berkas): ?array
    {
        return $this->kompresFile($berkas);
    }

    /**
     * Ganti ekstensi path foto.
     *
     * @param  string $path     Path foto asal
     * @param  string $ekstensi Ekstensi baru tanpa titik
     * @return string
     */
    public function pathDenganEkstensi(string $path, string $ekstensi): string
    {
        $tanpaEkstensi = preg_replace('/\.[^.]+$/', '', $path) ?? $path;

        return $tanpaEkstensi . '.' . $ekstensi;
    }

    /**
     * Baca gambar lalu ubah menjadi WebP terkompresi (fallback: PNG).
     *
     * @param  string $path Path berkas gambar
     * @return array{data:string,ekstensi:string}|null
     */
    private function kompresFile(string $path): ?array
    {
        if (! extension_loaded('gd') || ! is_file($path)) {
            return null;
        }

        $isi = @file_get_contents($path);

        if ($isi === false) {
            return null;
        }

        $sumber = @imagecreatefromstring($isi);

        if ($sumber === false) {
            return null;
        }

        $sumber = $this->perbaikiOrientasi($sumber, $path);

        if (imagesx($sumber) < 1 || imagesy($sumber) < 1) {
            imagedestroy($sumber);

            return null;
        }

        if (! imageistruecolor($sumber) && function_exists('imagepalettetotruecolor')) {
            imagepalettetotruecolor($sumber);
        }

        imagesavealpha($sumber, true);
        imagealphablending($sumber, false);

        if (function_exists('imagewebp') && (imagetypes() & IMG_WEBP)) {
            ob_start();
            $berhasil = imagewebp($sumber, null, self::KUALITAS_WEBP);
            $data     = $berhasil ? (string) ob_get_clean() : null;

            if (! $berhasil) {
                ob_end_clean();
            }

            imagedestroy($sumber);

            return $data === null ? null : ['data' => $data, 'ekstensi' => 'webp'];
        }

        // Fallback: PNG mempertahankan transparansi walau ukurannya lebih besar.
        ob_start();
        $berhasil = imagepng($sumber, null, 9);
        $data     = $berhasil ? (string) ob_get_clean() : null;

        if (! $berhasil) {
            ob_end_clean();
        }

        imagedestroy($sumber);

        return $data === null ? null : ['data' => $data, 'ekstensi' => 'png'];
    }

    /**
     * Putar/flip gambar mengikuti orientasi EXIF (khusus foto JPEG).
     *
     * @param  \GdImage $gambar Gambar GD
     * @param  string   $path   Path berkas asal
     * @return \GdImage
     */
    private function perbaikiOrientasi($gambar, string $path)
    {
        if (! function_exists('exif_read_data') || @exif_imagetype($path) !== IMAGETYPE_JPEG) {
            return $gambar;
        }

        $exif      = @exif_read_data($path);
        $orientasi = (int) ($exif['Orientation'] ?? 1);

        if ($orientasi === 1) {
            return $gambar;
        }

        $baru = match ($orientasi) {
            2 => $this->flip($gambar, IMG_FLIP_HORIZONTAL),
            3 => imagerotate($gambar, 180, 0),
            4 => $this->flip($gambar, IMG_FLIP_VERTICAL),
            5 => $this->putarLaluFlip($gambar, 90),
            6 => imagerotate($gambar, -90, 0),
            7 => $this->putarLaluFlip($gambar, -90),
            8 => imagerotate($gambar, 90, 0),
            default => $gambar,
        };

        if ($baru === false) {
            return $gambar;
        }

        if ($baru !== $gambar) {
            imagedestroy($gambar);
        }

        return $baru;
    }

    /**
     * Flip gambar di tempat.
     *
     * @param  \GdImage $gambar Gambar GD
     * @param  int      $mode   IMG_FLIP_* (horizontal/vertical)
     * @return \GdImage
     */
    private function flip($gambar, int $mode)
    {
        imageflip($gambar, $mode);

        return $gambar;
    }

    /**
     * Putar gambar lalu flip horizontal (orientasi EXIF 5 dan 7).
     *
     * @param  \GdImage $gambar  Gambar GD
     * @param  int      $derajat Derajat putar GD (positif = berlawanan jarum jam)
     * @return \GdImage|false
     */
    private function putarLaluFlip($gambar, int $derajat)
    {
        $putar = imagerotate($gambar, $derajat, 0);

        if ($putar === false) {
            return false;
        }

        imageflip($putar, IMG_FLIP_HORIZONTAL);

        return $putar;
    }
}
