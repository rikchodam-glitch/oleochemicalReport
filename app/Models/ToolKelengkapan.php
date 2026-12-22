<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu item kelengkapan milik unit alat.
 */
class ToolKelengkapan extends Model
{
    public const KONDISI_LENGKAP         = 'lengkap';
    public const KONDISI_TIDAK_LENGKAP   = 'tidak_lengkap';
    public const KONDISI_TIDAK_TERSEDIA  = 'tidak_tersedia';

    public const KONDISI = [
        self::KONDISI_LENGKAP        => 'Lengkap',
        self::KONDISI_TIDAK_LENGKAP  => 'Tidak Lengkap',
        self::KONDISI_TIDAK_TERSEDIA => 'Tidak Tersedia',
    ];

    /**
     * Warna badge kondisi kelengkapan.
     */
    public const KONDISI_WARNA = [
        self::KONDISI_LENGKAP        => 'bg-green-100 text-green-700',
        self::KONDISI_TIDAK_LENGKAP  => 'bg-amber-100 text-amber-700',
        self::KONDISI_TIDAK_TERSEDIA => 'bg-red-100 text-red-700',
    ];

    /**
     * Keterangan bawaan saat kondisi Tidak Lengkap/Tidak Tersedia dipilih.
     */
    public const KETERANGAN_DEFAULT = [
        self::KONDISI_TIDAK_LENGKAP  => 'barang tidak utuh',
        self::KONDISI_TIDAK_TERSEDIA => 'barang tidak ditemukan',
    ];

    protected $table = 'tool_kelengkapans';

    protected $fillable = [
        'tool_id',
        'nama',
        'kondisi',
        'keterangan',
    ];

    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class, 'tool_id');
    }

    /**
     * Kondisi yang aman dipakai untuk tampilan (data lama tanpa kondisi
     * dianggap Lengkap).
     */
    public function kondisiAktif(): string
    {
        $kondisi = (string) ($this->kondisi ?? '');

        return array_key_exists($kondisi, self::KONDISI)
            ? $kondisi
            : self::KONDISI_LENGKAP;
    }

    /**
     * Label kondisi kelengkapan.
     */
    public function kondisiLabel(): string
    {
        return self::KONDISI[$this->kondisiAktif()];
    }

    /**
     * Kelas Tailwind warna badge kondisi kelengkapan.
     */
    public function kelasKondisi(): string
    {
        return self::KONDISI_WARNA[$this->kondisiAktif()];
    }

    /**
     * Keterangan bawaan berdasarkan kondisi; null untuk kondisi Lengkap.
     */
    public static function keteranganDefault(string $kondisi): ?string
    {
        return self::KETERANGAN_DEFAULT[$kondisi] ?? null;
    }
}
