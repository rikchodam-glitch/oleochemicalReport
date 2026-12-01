<?php

namespace App\Services\Sparepart;

use App\Support\PencarianKataKunci;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Pencarian pintar halaman Spare Part.
 *
 * Kata kunci dipecah menjadi token; SEMUA token harus cocok (AND), satu token
 * boleh cocok di kode material, deskripsi, nomor PR/PO, vendor, atau tipe MRP.
 * Saran dropdown mengikuti pola halaman Asset Management.
 */
class SparepartSearchService
{
    /**
     * Panjang kata kunci minimum.
     */
    public function minHuruf(): int
    {
        return 2;
    }

    /**
     * Terapkan kata kunci ke query tabel keadaan.
     */
    public function terapkanKataKunci(Builder $query, string $kataKunci): Builder
    {
        $token = $this->token($kataKunci);

        foreach ($token as $kata) {
            $pola = '%'.$kata.'%';

            $query->where(function (Builder $sub) use ($pola): void {
                $sub->where('sp_pantau.kode_material', 'like', $pola)
                    ->orWhere('sp_pantau.deskripsi', 'like', $pola)
                    ->orWhere('sp_material.deskripsi', 'like', $pola)
                    ->orWhere('sp_material.pr_no', 'like', $pola)
                    ->orWhere('sp_material.pr_nums', 'like', $pola)
                    ->orWhere('sp_material.pr_open_nums', 'like', $pola)
                    ->orWhere('sp_material.po_no', 'like', $pola)
                    ->orWhere('sp_material.po_nums', 'like', $pola)
                    ->orWhere('sp_material.po_open_nums', 'like', $pola)
                    ->orWhere('sp_material.vendor', 'like', $pola)
                    ->orWhere('sp_material.vendor_last', 'like', $pola)
                    ->orWhere('sp_material.purch', 'like', $pola)
                    ->orWhere('sp_material.purch_last', 'like', $pola)
                    ->orWhere('sp_material.mrp_type', 'like', $pola);
            });
        }

        return $query;
    }

    /**
     * Susun saran dropdown.
     *
     * @return array{kata_kunci:string,total:int,kelompok:array<int,array<string,mixed>>}
     */
    public function saran(string $kataKunci): array
    {
        $kunci = PencarianKataKunci::bersihkan($kataKunci);
        $token = $this->token($kataKunci);

        if ($kunci === '' || $token === []) {
            return ['kata_kunci' => $kunci, 'total' => 0, 'kelompok' => []];
        }

        $kelompok = [];
        $material = $this->saranMaterial($kunci);
        $total = $material['jumlah'];

        if ($material['items'] !== []) {
            $kelompok[] = $material;
        }

        foreach ([$this->saranVendor($token), $this->saranTipe($token)] as $grup) {
            if ($grup['items'] !== []) {
                $kelompok[] = $grup;
            }
        }

        return ['kata_kunci' => $kunci, 'total' => $total, 'kelompok' => $kelompok];
    }

    /**
     * @return array<string,mixed>
     */
    private function saranMaterial(string $kunci): array
    {
        $dasar = $this->queryDasar();
        $this->terapkanKataKunci($dasar, $kunci);
        $jumlah = (clone $dasar)->count('sp_pantau.kode_material');

        $items = (clone $dasar)
            ->select([
                'sp_pantau.kode_material',
                'sp_pantau.deskripsi as deskripsi_pantau',
                'sp_material.deskripsi as deskripsi_material',
                'sp_material.stok_min',
                'sp_material.stok_tersedia',
                'sp_material.reorder',
                'sp_material.aksi',
                'sp_material.vendor',
                'sp_material.mrp_type',
            ])
            ->orderByRaw(
                'CASE WHEN sp_pantau.kode_material = ? THEN 0 WHEN sp_pantau.kode_material LIKE ? THEN 1 ELSE 2 END',
                [$kunci, $kunci.'%']
            )
            ->orderBy('sp_pantau.kode_material')
            ->limit(5)
            ->get()
            ->map(function ($baris): array {
                $status = $baris->stok_min === null
                    ? 'Belum MRP'
                    : ((bool) $baris->reorder ? 'REORDER' : 'Aman');
                $stok = $baris->stok_tersedia === null ? '-' : (string) $baris->stok_tersedia;
                $min = $baris->stok_min === null ? '-' : (string) $baris->stok_min;

                return [
                    'kunci' => 'material-'.$baris->kode_material,
                    'judul' => (string) $baris->kode_material,
                    'subjudul' => (string) ($baris->deskripsi_pantau ?? $baris->deskripsi_material ?? '(tanpa deskripsi)'),
                    'meta' => implode(' · ', array_filter([
                        $status,
                        'Stok '.$stok.' / Min '.$min,
                        $baris->aksi,
                        $baris->vendor,
                        $baris->mrp_type,
                    ])),
                    'url' => route('sparepart.index', ['q' => $baris->kode_material]),
                ];
            })
            ->values()
            ->all();

        return ['tipe' => 'material', 'label' => 'Material', 'jumlah' => (int) $jumlah, 'items' => $items];
    }

    /**
     * @param  array<int,string>  $token
     * @return array<string,mixed>
     */
    private function saranVendor(array $token): array
    {
        $query = DB::table('sp_material')
            ->join('sp_pantau', 'sp_pantau.kode_material', '=', 'sp_material.kode_material')
            ->where('sp_pantau.aktif', true)
            ->whereNotNull('sp_material.vendor')
            ->where('sp_material.vendor', '!=', '');

        $this->terapkanTokenKolom($query, ['sp_material.vendor', 'sp_material.vendor_last'], $token);

        $jumlah = (clone $query)->distinct()->count('sp_material.vendor');

        $items = (clone $query)
            ->select('sp_material.vendor')
            ->selectRaw('COUNT(DISTINCT sp_material.kode_material) as jumlah_material')
            ->groupBy('sp_material.vendor')
            ->orderBy('sp_material.vendor')
            ->limit(3)
            ->get()
            ->map(fn ($baris): array => [
                'kunci' => 'vendor-'.md5((string) $baris->vendor),
                'judul' => (string) $baris->vendor,
                'subjudul' => 'Vendor',
                'meta' => $baris->jumlah_material.' material',
                'url' => route('sparepart.index', ['vendor' => $baris->vendor]),
            ])
            ->values()
            ->all();

        return ['tipe' => 'vendor', 'label' => 'Vendor', 'jumlah' => (int) $jumlah, 'items' => $items];
    }

    /**
     * @param  array<int,string>  $token
     * @return array<string,mixed>
     */
    private function saranTipe(array $token): array
    {
        $query = DB::table('sp_material')
            ->join('sp_pantau', 'sp_pantau.kode_material', '=', 'sp_material.kode_material')
            ->where('sp_pantau.aktif', true)
            ->whereNotNull('sp_material.mrp_type')
            ->where('sp_material.mrp_type', '!=', '');

        $this->terapkanTokenKolom($query, ['sp_material.mrp_type'], $token);

        $jumlah = (clone $query)->distinct()->count('sp_material.mrp_type');

        $items = (clone $query)
            ->select('sp_material.mrp_type')
            ->selectRaw('COUNT(DISTINCT sp_material.kode_material) as jumlah_material')
            ->groupBy('sp_material.mrp_type')
            ->orderBy('sp_material.mrp_type')
            ->limit(3)
            ->get()
            ->map(fn ($baris): array => [
                'kunci' => 'mrp-'.md5((string) $baris->mrp_type),
                'judul' => (string) $baris->mrp_type,
                'subjudul' => 'Tipe MRP',
                'meta' => $baris->jumlah_material.' material',
                'url' => route('sparepart.index', ['q' => $baris->mrp_type]),
            ])
            ->values()
            ->all();

        return ['tipe' => 'mrp', 'label' => 'Tipe MRP', 'jumlah' => (int) $jumlah, 'items' => $items];
    }

    /**
     * Query dasar tabel keadaan.
     */
    private function queryDasar(): Builder
    {
        return DB::table('sp_pantau')
            ->leftJoin('sp_material', 'sp_material.kode_material', '=', 'sp_pantau.kode_material')
            ->where('sp_pantau.aktif', true);
    }

    /**
     * @param  array<int,string>  $kolom
     * @param  array<int,string>  $token
     */
    private function terapkanTokenKolom(Builder $query, array $kolom, array $token): void
    {
        foreach ($token as $kata) {
            $pola = '%'.$kata.'%';

            $query->where(function (Builder $sub) use ($kolom, $pola): void {
                foreach ($kolom as $nama) {
                    $sub->orWhere($nama, 'like', $pola);
                }
            });
        }
    }

    /**
     * @return array<int,string>
     */
    private function token(string $kataKunci): array
    {
        return PencarianKataKunci::token($kataKunci, $this->minHuruf(), 8);
    }
}
