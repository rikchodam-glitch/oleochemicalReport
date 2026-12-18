<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/**
 * Bank Equipment Type: daftar master tipe equipment agar input tidak dobel.
 */
class EquipmentType extends Model
{
    protected $table = 'equipment_types';

    protected $fillable = [
        'name',
    ];

    /**
     * Cari nama Equipment Type tanpa membedakan huruf besar/kecil; buat baru
     * bila belum ada. Mengembalikan null untuk nama kosong.
     */
    public static function temukanAtauBuat(?string $nama): ?self
    {
        $bersih = trim((string) $nama);

        if ($bersih === '') {
            return null;
        }

        $kunci = mb_strtolower($bersih);
        $ada   = static::query()->whereRaw('LOWER(name) = ?', [$kunci])->first();

        if ($ada !== null) {
            return $ada;
        }

        try {
            return static::create(['name' => $bersih]);
        } catch (QueryException) {
            return static::query()->whereRaw('LOWER(name) = ?', [$kunci])->first();
        }
    }

    /**
     * Masukkan semua equipment_type yang sudah ada di tabel assets ke bank
     * (mis. data lama/import) tanpa membuat duplikat.
     */
    public static function sinkronkanDariAssets(): void
    {
        if (! class_exists(Asset::class)) {
            return;
        }

        $daftar = Asset::query()
            ->whereNotNull('equipment_type')
            ->where('equipment_type', '!=', '')
            ->distinct()
            ->pluck('equipment_type');

        foreach ($daftar as $nama) {
            static::temukanAtauBuat((string) $nama);
        }
    }

    /**
     * Daftar nama Equipment Type yang sudah tersinkron dengan data asset.
     *
     * @return Collection<int, string>
     */
    public static function daftarTersinkron(): Collection
    {
        static::sinkronkanDariAssets();

        return static::query()->orderBy('name')->pluck('name');
    }
}
