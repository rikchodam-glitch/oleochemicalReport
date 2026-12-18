<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Satu unit fisik alat.
 *
 * Nama boleh sama untuk beberapa unit (mis. Bor Batrai), tetapi kode wajib
 * unik per unit (BRBT001, BRBT002).
 */
class Tool extends Model
{
    public const STATUS_TERSEDIA      = 'tersedia';
    public const STATUS_TIDAK_LENGKAP = 'tidak_lengkap';
    public const STATUS_DIPAKAI       = 'dipakai';
    public const STATUS_RUSAK         = 'rusak';

    public const KONDISI_LENGKAP       = 'lengkap';
    public const KONDISI_TIDAK_LENGKAP = 'tidak_lengkap';

    /**
     * Label status untuk tampilan.
     */
    public const STATUS = [
        self::STATUS_TERSEDIA      => 'Tersedia',
        self::STATUS_TIDAK_LENGKAP => 'Tidak Lengkap',
        self::STATUS_DIPAKAI       => 'Dipakai',
        self::STATUS_RUSAK         => 'Rusak',
    ];

    protected $fillable = [
        'tool_rack_id',
        'tool_group_id',
        'name',
        'code',
        'photo_path',
        'status',
        'kondisi',
        'note',
    ];

    /**
     * Rak tempat alat disimpan.
     */
    public function rack(): BelongsTo
    {
        return $this->belongsTo(ToolRack::class, 'tool_rack_id');
    }

    /**
     * Kelompok alat (mis. Bor Batrai).
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ToolGroup::class, 'tool_group_id');
    }

    /**
     * Seluruh riwayat pinjaman alat ini.
     */
    public function loans(): HasMany
    {
        return $this->hasMany(ToolLoan::class);
    }

    /**
     * Pinjaman yang belum dikembalikan (bila ada).
     */
    public function pinjamanAktif(): HasOne
    {
        return $this->hasOne(ToolLoan::class)
            ->whereNull('returned_at')
            ->orderByDesc('id');
    }

    /**
     * Pinjaman terakhir, baik yang masih aktif maupun sudah dikembalikan.
     */
    public function pinjamanTerakhir(): HasOne
    {
        return $this->hasOne(ToolLoan::class)->orderByDesc('id');
    }

    /**
     * Daftar kelengkapan milik unit alat ini.
     */
    public function kelengkapans(): HasMany
    {
        return $this->hasMany(ToolKelengkapan::class, 'tool_id');
    }

    /**
     * Keterangan kondisi yang tercatat dari pengembalian tidak lengkap/rusak.
     */
    public function keterangans(): HasMany
    {
        return $this->hasMany(ToolKeterangan::class, 'tool_id');
    }

    /**
     * Tools Box yang memuat unit ini.
     */
    public function boxes(): BelongsToMany
    {
        return $this->belongsToMany(ToolBox::class, 'tool_box_items')
            ->withTimestamps();
    }

    /**
     * URL foto alat untuk ditampilkan di halaman.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if ($this->photo_path === null || $this->photo_path === '') {
            return null;
        }

        return Storage::disk('public')->url($this->photo_path);
    }

    /**
     * Label status alat.
     */
    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? ucfirst((string) $this->status);
    }

    /**
     * Apakah unit bisa dipinjam (tersedia atau tidak lengkap).
     */
    public function bisaDipinjam(): bool
    {
        return in_array($this->status, [self::STATUS_TERSEDIA, self::STATUS_TIDAK_LENGKAP], true);
    }

    /**
     * Apakah unit berstatus tidak lengkap.
     */
    public function tidakLengkap(): bool
    {
        return $this->status === self::STATUS_TIDAK_LENGKAP;
    }

    /**
     * Status non-pinjam yang sesuai dengan daftar keterangan saat ini.
     */
    public function statusDariKeterangan(): string
    {
        if ($this->keterangans()->where('kondisi', ToolLoan::KONDISI_RUSAK)->exists()) {
            return self::STATUS_RUSAK;
        }

        return $this->keterangans()->exists()
            ? self::STATUS_TIDAK_LENGKAP
            : self::STATUS_TERSEDIA;
    }

    /**
     * Sinkronkan status dari daftar keterangan bila unit tidak sedang dipinjam.
     */
    public function sinkronkanStatusDariKeterangan(): string
    {
        if ($this->loans()->whereNull('returned_at')->exists()) {
            return $this->status;
        }

        $status = $this->statusDariKeterangan();

        $this->update([
            'status'  => $status,
            'kondisi' => $status === self::STATUS_TIDAK_LENGKAP
                ? self::KONDISI_TIDAK_LENGKAP
                : self::KONDISI_LENGKAP,
        ]);

        return $status;
    }

    /**
     * Cari alat berdasarkan nama atau kode.
     */
    public function scopeCari(Builder $query, ?string $teks): Builder
    {
        $teks = trim((string) $teks);

        if ($teks === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($teks): void {
            $sub->where('name', 'like', '%' . $teks . '%')
                ->orWhere('code', 'like', '%' . $teks . '%')
                ->orWhere('note', 'like', '%' . $teks . '%')
                ->orWhereHas('kelengkapans', function (Builder $kelengkapan) use ($teks): void {
                    $kelengkapan->where('nama', 'like', '%' . $teks . '%');
                });
        });
    }

    /**
     * Batasi ke alat yang bisa dipinjam (tersedia/tidak lengkap).
     */
    public function scopeBisaDipinjam(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_TERSEDIA, self::STATUS_TIDAK_LENGKAP]);
    }

    /**
     * Hapus foto alat bersama barisnya.
     *
     * Kegagalan hapus berkas hanya dicatat supaya penghapusan data tetap
     * berhasil. Riwayat pinjaman menyimpan salinan nama/kode sehingga tetap
     * terbaca setelah unit dihapus.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::deleting(function (Tool $alat): void {
            if ($alat->photo_path === null || $alat->photo_path === '') {
                return;
            }

            try {
                Storage::disk('public')->delete($alat->photo_path);
            } catch (\Throwable $galat) {
                Log::warning('Tool: gagal menghapus foto alat', [
                    'id'    => $alat->id,
                    'foto'  => $alat->photo_path,
                    'error' => $galat->getMessage(),
                ]);
            }
        });
    }
}
