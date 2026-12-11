<?php

namespace App\Services;

use App\Models\ToolBoxLoan;
use App\Models\ToolLoan;
use App\Support\PencarianKataKunci;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aturan pencarian riwayat peminjaman alat.
 *
 * Kata kunci dipecah menjadi token; semua token harus cocok (AND). Satu token
 * boleh cocok pada kode pinjaman, alat, peminjam/departemen, Tools Box,
 * lemari/rak, catatan, atau petugas.
 */
class PencarianRiwayatToolService
{
    /**
     * Panjang kata kunci minimum.
     */
    public function minHuruf(): int
    {
        return (int) config('pencarian_tools.min_huruf', 2);
    }

    /**
     * Terapkan pencarian kata kunci ke query riwayat peminjaman.
     *
     * @param  Builder<ToolLoan> $query
     * @return Builder<ToolLoan>
     */
    public function terapkan(Builder $query, string $kataKunci): Builder
    {
        $token = $this->token($kataKunci);

        if ($token === []) {
            return $query;
        }

        foreach ($token as $kata) {
            $pola = '%' . $kata . '%';

            $query->where(function (Builder $sub) use ($pola): void {
                $sub->where('tool_loans.kode', 'like', $pola)
                    ->orWhere('tool_loans.tool_name', 'like', $pola)
                    ->orWhere('tool_loans.tool_code', 'like', $pola)
                    ->orWhere('tool_loans.borrower_name', 'like', $pola)
                    ->orWhere('tool_loans.borrower_department_nama', 'like', $pola)
                    ->orWhere('tool_loans.catatan', 'like', $pola)
                    ->orWhere('tool_loans.return_note', 'like', $pola)
                    ->orWhereHas('technician', function (Builder $teknisi) use ($pola): void {
                        $teknisi->where('name', 'like', $pola)
                            ->orWhere('nik', 'like', $pola);
                    })
                    ->orWhereHas('borrowerDepartment', fn (Builder $departemen) => $departemen->where('name', 'like', $pola))
                    ->orWhereHas('boxLoan', fn (Builder $box) => $box->where('name', 'like', $pola))
                    ->orWhereHas('handlerTechnician', fn (Builder $teknisi) => $teknisi->where('name', 'like', $pola))
                    ->orWhereHas('handlerUser', fn (Builder $user) => $user->where('name', 'like', $pola))
                    ->orWhereHas('tool.rack', function (Builder $rak) use ($pola): void {
                        $rak->where('name', 'like', $pola)
                            ->orWhereHas('location', fn (Builder $lokasi) => $lokasi->where('name', 'like', $pola));
                    });
            });
        }

        return $query;
    }

    /**
     * Saran pencarian riwayat untuk dropdown.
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

        $total = $this->terapkan(ToolLoan::query(), $kunci)->count();

        $kelompok = [];

        foreach ([
            $this->saranKode($token),
            $this->saranAlat($token),
            $this->saranPeminjam($token),
            $this->saranBox($token),
        ] as $grup) {
            if ($grup['items'] !== []) {
                $kelompok[] = $grup;
            }
        }

        return ['kata_kunci' => $kunci, 'total' => $total, 'kelompok' => $kelompok];
    }

    /**
     * @param array<int,string> $token
     * @return array<string,mixed>
     */
    private function saranKode(array $token): array
    {
        $query = ToolLoan::query()->with(['technician', 'borrowerDepartment']);
        $this->terapkanTokenKolom($query, ['kode'], $token);

        $jumlah = (clone $query)->count();

        $items = $query->orderByDesc('borrowed_at')
            ->orderByDesc('id')
            ->limit((int) config('pencarian_tools.batas_saran_alat', 5))
            ->get()
            ->map(fn (ToolLoan $pinjaman): array => [
                'kunci'    => 'kode-' . $pinjaman->id,
                'judul'    => $pinjaman->kode,
                'subjudul' => $pinjaman->tool_name . ' · ' . $pinjaman->tool_code,
                'meta'     => $pinjaman->peminjamLabel() . ' · ' . $pinjaman->statusLabel(),
                'url'      => route('tools.loans.index', ['q' => $pinjaman->kode]),
            ])
            ->values()
            ->all();

        return ['tipe' => 'kode', 'label' => 'Kode Pinjaman', 'jumlah' => $jumlah, 'items' => $items];
    }

    /**
     * @param array<int,string> $token
     * @return array<string,mixed>
     */
    private function saranAlat(array $token): array
    {
        $query = ToolLoan::query();
        $this->terapkanTokenKolom($query, ['tool_name', 'tool_code'], $token);

        $jumlah = (clone $query)->distinct()->count('tool_code');

        $items = $query->selectRaw('tool_name, tool_code, COUNT(*) as jumlah, MAX(borrowed_at) as terakhir')
            ->groupBy('tool_name', 'tool_code')
            ->orderByDesc('terakhir')
            ->limit((int) config('pencarian_tools.batas_saran_alat', 5))
            ->get()
            ->map(fn ($baris): array => [
                'kunci'    => 'alat-' . $baris->tool_code,
                'judul'    => $baris->tool_name,
                'subjudul' => $baris->tool_code,
                'meta'     => $baris->jumlah . ' transaksi',
                'url'      => route('tools.loans.index', ['q' => $baris->tool_code]),
            ])
            ->values()
            ->all();

        return ['tipe' => 'alat', 'label' => 'Alat', 'jumlah' => $jumlah, 'items' => $items];
    }

    /**
     * @param array<int,string> $token
     * @return array<string,mixed>
     */
    private function saranPeminjam(array $token): array
    {
        $query = ToolLoan::query();

        foreach ($token as $kata) {
            $pola = '%' . $kata . '%';

            $query->where(function (Builder $sub) use ($pola): void {
                $sub->where('borrower_name', 'like', $pola)
                    ->orWhere('borrower_department_nama', 'like', $pola)
                    ->orWhereHas('technician', function (Builder $teknisi) use ($pola): void {
                        $teknisi->where('name', 'like', $pola)
                            ->orWhere('nik', 'like', $pola);
                    });
            });
        }

        $jumlah = (clone $query)->distinct()->count('borrower_name');

        $items = $query->selectRaw('borrower_name, borrower_department_nama, COUNT(*) as jumlah, MAX(borrowed_at) as terakhir')
            ->groupBy('borrower_name', 'borrower_department_nama')
            ->orderByDesc('terakhir')
            ->limit((int) config('pencarian_tools.batas_saran_entitas', 3))
            ->get()
            ->map(fn ($baris): array => [
                'kunci'    => 'peminjam-' . md5((string) $baris->borrower_name . '|' . (string) $baris->borrower_department_nama),
                'judul'    => $baris->borrower_name,
                'subjudul' => $baris->borrower_department_nama ?: 'Peminjam',
                'meta'     => $baris->jumlah . ' transaksi',
                'url'      => route('tools.loans.index', ['q' => $baris->borrower_name]),
            ])
            ->values()
            ->all();

        return ['tipe' => 'peminjam', 'label' => 'Peminjam', 'jumlah' => $jumlah, 'items' => $items];
    }

    /**
     * @param array<int,string> $token
     * @return array<string,mixed>
     */
    private function saranBox(array $token): array
    {
        $query = ToolBoxLoan::query();
        $this->terapkanTokenKolom($query, ['name'], $token);

        $jumlah = (clone $query)->count();

        $items = $query->withCount('loans')
            ->orderByDesc('borrowed_at')
            ->limit((int) config('pencarian_tools.batas_saran_entitas', 3))
            ->get()
            ->map(fn (ToolBoxLoan $box): array => [
                'kunci'    => 'box-' . $box->id,
                'judul'    => $box->name,
                'subjudul' => 'Tools Box',
                'meta'     => $box->loans_count . ' alat',
                'url'      => route('tools.loans.index', ['q' => $box->name]),
            ])
            ->values()
            ->all();

        return ['tipe' => 'box', 'label' => 'Tools Box', 'jumlah' => $jumlah, 'items' => $items];
    }

    /**
     * Terapkan semua token ke beberapa kolom (AND antar token).
     *
     * @param Builder<ToolLoan|ToolBoxLoan> $query
     * @param array<int,string>             $kolom
     * @param array<int,string>             $token
     */
    private function terapkanTokenKolom(Builder $query, array $kolom, array $token): void
    {
        foreach ($token as $kata) {
            $pola = '%' . $kata . '%';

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
        return PencarianKataKunci::token(
            $kataKunci,
            $this->minHuruf(),
            (int) config('pencarian_tools.maks_token', 8)
        );
    }
}
