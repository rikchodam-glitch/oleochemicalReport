<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Kompresi foto alat tanpa mengubah dimensi.
 *
 * Foto lama maupun unggahan baru diubah menjadi JPEG kualitas lebih rendah
 * agar ukuran berkas turun, sementara lebar/tinggi piksel tetap sama.
 * Orientasi EXIF foto ponsel tetap diperbaiki sebelum disimpan.
 */
class ToolPhotoService
{
    /** Kualitas JPEG hasil kompresi (0-100). */
    public const KUALITAS_JPEG = 75;

    /**
     * Simpan foto unggahan sebagai JPEG terkompresi.
     *
     * @param  UploadedFile $foto Foto yang baru diunggah
     * @return string|null Path relatif pada disk public, null bila gagal
     */
    public function simpanUpload(UploadedFile $foto): ?string
    {
        $isi = $this->kompresFile((string) $foto->getRealPath());

        if ($isi === null) {
            return null;
        }

        $path = 'tools/photos/' . Str::random(40) . '.jpg';
        Storage::disk('public')->put($path, $isi);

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
        $isi    = $this->kompresFile($berkas);

        if ($isi === null) {
            return null;
        }

        return [
            'data'      => $isi,
            'lama'      => $lama,
            'baru'      => strlen($isi),
            'path_baru' => $this->pathJpeg($path),
        ];
    }

    /**
     * Path JPEG hasil kompresi untuk sebuah path foto.
     *
     * @param  string $path Path foto asal
     * @return string
     */
    public function pathJpeg(string $path): string
    {
        $tanpaEkstensi = preg_replace('/\.[^.]+$/', '', $path) ?? $path;

        return $tanpaEkstensi . '.jpg';
    }

    /**
     * Baca gambar lalu ubah menjadi JPEG terkompresi dengan dimensi tetap.
     *
     * @param  string $path Path berkas gambar
     * @return string|null Isi JPEG, null bila gambar tidak bisa diproses
     */
    private function kompresFile(string $path): ?string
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

        $lebar  = imagesx($sumber);
        $tinggi = imagesy($sumber);

        if ($lebar < 1 || $tinggi < 1) {
            imagedestroy($sumber);

            return null;
        }

        $kanvas = imagecreatetruecolor($lebar, $tinggi);

        if ($kanvas === false) {
            imagedestroy($sumber);

            return null;
        }

        // Latar putih supaya PNG transparan tidak menjadi hitam saat jadi JPEG.
        imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
        imagealphablending($kanvas, true);
        imagesavealpha($kanvas, false);
        imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebar, $tinggi, $lebar, $tinggi);

        ob_start();
        $berhasil = imagejpeg($kanvas, null, self::KUALITAS_JPEG);
        $hasil    = $berhasil ? (string) ob_get_clean() : null;

        if (! $berhasil) {
            ob_end_clean();
        }

        imagedestroy($sumber);
        imagedestroy($kanvas);

        return $hasil;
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
