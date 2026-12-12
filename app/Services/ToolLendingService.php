<?php

namespace App\Services;

use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolBox;
use App\Models\ToolBoxLoan;
use App\Models\ToolLoan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan transaksi peminjaman dan pengembalian alat.
 *
 * Semua perubahan status alat dilakukan di dalam transaksi dengan kunci baris
 * supaya dua permintaan bersamaan tidak bisa meminjam unit yang sama.
 */
class ToolLendingService
{
    public function __construct(private ToolLoanNotifier $notifier)
    {
    }

    /**
     * Catat peminjaman satu unit alat.
     *
     * @param  Tool                $alat               Unit yang akan dipinjam
     * @param  array<string,mixed> $peminjam           Data peminjam yang sudah divalidasi
     * @param  string              $jenisPenangan      ToolLoan::HANDLED_*
     * @param  Technician|null     $penanganTeknisi    Keeper yang menyerahkan (bila ada)
     * @param  User|null           $penanganUser       Admin web yang menyerahkan (bila ada)
     * @param  string|null         $catatan            Catatan tambahan
     * @return ToolLoan
     *
     * @throws ValidationException Bila alat tidak tersedia atau sudah dipinjam
     */
    public function pinjamkan(
        Tool $alat,
        array $peminjam,
        string $jenisPenangan,
        ?Technician $penanganTeknisi = null,
        ?User $penanganUser = null,
        ?string $catatan = null
    ): ToolLoan {
        $pinjaman = DB::transaction(function () use (
            $alat,
            $peminjam,
            $jenisPenangan,
            $penanganTeknisi,
            $penanganUser,
            $catatan
        ): ToolLoan {
            $terkunci = Tool::query()->lockForUpdate()->findOrFail($alat->id);

            if ($terkunci->status === Tool::STATUS_RUSAK) {
                throw ValidationException::withMessages([
                    'tool_id' => 'Alat ' . $terkunci->name . ' (' . $terkunci->code . ') sedang rusak.',
                ]);
            }

            if ($terkunci->status !== Tool::STATUS_TERSEDIA
                || $terkunci->loans()->whereNull('returned_at')->exists()) {
                throw ValidationException::withMessages([
                    'tool_id' => 'Alat ' . $terkunci->name . ' (' . $terkunci->code . ') sedang dipakai.',
                ]);
            }

            $pinjaman = ToolLoan::create([
                'kode'                      => ToolLoan::generateKode(),
                'tool_id'                   => $terkunci->id,
                'tool_name'                 => $terkunci->name,
                'tool_code'                 => $terkunci->code,
                'borrower_type'             => $peminjam['borrower_type'],
                'technician_id'             => $peminjam['technician_id'] ?? null,
                'borrower_name'             => $peminjam['borrower_name'],
                'borrower_department_id'    => $peminjam['borrower_department_id'] ?? null,
                'borrower_department_nama'  => $peminjam['borrower_department_nama'] ?? null,
                'borrowed_at'               => now(),
                'handled_by_type'           => $jenisPenangan,
                'handled_by_technician_id'  => $penanganTeknisi?->id,
                'handled_by_user_id'        => $penanganUser?->id,
                'catatan'                   => $catatan,
            ]);

            $terkunci->update(['status' => Tool::STATUS_DIPAKAI]);

            return $pinjaman->load(['technician', 'tool', 'borrowerDepartment']);
        });

        $this->notifier->kirimDipinjam($pinjaman);

        return $pinjaman;
    }

    /**
     * Pinjamkan beberapa alat sekaligus sebagai satu transaksi Tools Box.
     *
     * @param  array<int,int>      $toolIds       Unit yang dipinjam
     * @param  array<string,mixed> $peminjam      Data peminjam tervalidasi
     * @param  string              $jenisPenangan ToolLoan::HANDLED_*
     * @param  Technician|null     $penangan     Keeper penyerah
     * @param  User|null           $user         Admin penyerah
     * @param  ToolBox|null        $box          Template box (null untuk custom)
     * @param  string              $namaBox      Nama transaksi/box
     */
    public function pinjamkanKumpulan(
        array $toolIds,
        array $peminjam,
        string $jenisPenangan,
        ?Technician $penangan,
        ?User $user,
        ?ToolBox $box,
        string $namaBox,
        ?string $catatan = null
    ): ToolBoxLoan {
        $toolIds = array_values(array_unique(array_map('intval', $toolIds)));

        if ($toolIds === []) {
            throw ValidationException::withMessages(['tool_ids' => 'Pilih minimal satu alat.']);
        }

        $transaksi = DB::transaction(function () use (
            $toolIds,
            $peminjam,
            $jenisPenangan,
            $penangan,
            $user,
            $box,
            $namaBox,
            $catatan
        ): array {
            $alat = Tool::query()->whereIn('id', $toolIds)->lockForUpdate()->get();

            if ($alat->count() !== count($toolIds)) {
                throw ValidationException::withMessages(['tool_ids' => 'Ada alat yang tidak ditemukan.']);
            }

            $tidakSiap = $alat->filter(
                fn (Tool $unit): bool => $unit->status !== Tool::STATUS_TERSEDIA
                    || $unit->loans()->whereNull('returned_at')->exists()
            );

            if ($tidakSiap->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'tool_ids' => 'Alat berikut tidak tersedia: ' . $tidakSiap->map(
                        fn (Tool $unit): string => $unit->name . ' (' . $unit->code . ')'
                    )->implode(', ') . '.',
                ]);
            }

            $boxLoan = ToolBoxLoan::create([
                'tool_box_id'              => $box?->id,
                'name'                     => $namaBox,
                'borrower_type'            => $peminjam['borrower_type'],
                'technician_id'            => $peminjam['technician_id'] ?? null,
                'borrower_name'            => $peminjam['borrower_name'],
                'borrower_department_id'   => $peminjam['borrower_department_id'] ?? null,
                'borrower_department_nama' => $peminjam['borrower_department_nama'] ?? null,
                'borrowed_at'              => now(),
                'handled_by_type'          => $jenisPenangan,
                'handled_by_technician_id' => $penangan?->id,
                'handled_by_user_id'       => $user?->id,
            ]);

            $pinjaman = [];

            foreach ($alat as $unit) {
                $pinjaman[] = ToolLoan::create([
                    'kode'               => ToolLoan::generateKode(),
                    'tool_id'            => $unit->id,
                    'tool_name'          => $unit->name,
                    'tool_code'          => $unit->code,
                    'tool_box_loan_id'   => $boxLoan->id,
                    'tool_box_loan_id_asal' => $boxLoan->id,
                    'borrower_type'      => $peminjam['borrower_type'],
                    'technician_id'      => $peminjam['technician_id'] ?? null,
                    'borrower_name'      => $peminjam['borrower_name'],
                    'borrower_department_id'   => $peminjam['borrower_department_id'] ?? null,
                    'borrower_department_nama' => $peminjam['borrower_department_nama'] ?? null,
                    'borrowed_at'        => now(),
                    'handled_by_type'    => $jenisPenangan,
                    'handled_by_technician_id' => $penangan?->id,
                    'handled_by_user_id' => $user?->id,
                    'catatan'            => $catatan,
                ]);

                $unit->update(['status' => Tool::STATUS_DIPAKAI]);
            }

            return [$boxLoan, $pinjaman];
        });

        [$boxLoan, $pinjaman] = $transaksi;

        $boxLoan = $boxLoan->load(['loans', 'technician', 'borrowerDepartment']);
        $this->notifier->kirimDipinjamKumpulan($boxLoan);

        return $boxLoan;
    }

    /**
     * Terima beberapa pengembalian dari halaman Riwayat (checklist).
     *
     * Bila hanya sebagian isi Tools Box dikembalikan, pinjaman yang kembali
     * dilepas dari box agar riwayatnya terpisah. Bila seluruh isi box
     * dikembalikan, transaksi box ditutup dan tetap utuh sebagai riwayat.
     *
     * @param  array<int,int>         $loanIds
     * @param  array<int,string>      $kondisi  Kondisi per pinjaman (lengkap/tidak_lengkap/rusak)
     * @param  array<int,string|null> $catatan  Catatan kondisi per pinjaman
     */
    public function terimaKembaliBanyak(
        array $loanIds,
        string $jenisPenerima,
        ?Technician $teknisi = null,
        ?User $user = null,
        array $kondisi = [],
        array $catatan = []
    ): int {
        $loanIds = array_values(array_unique(array_map('intval', $loanIds)));
        $daftar  = ToolLoan::query()
            ->with('boxLoan')
            ->whereIn('id', $loanIds)
            ->get();

        $jumlah = 0;
        $dikembalikan = [];

        foreach ($daftar as $loan) {
            if ($loan->returned_at !== null) {
                continue;
            }

            $boxLoanId = $loan->tool_box_loan_id;

            $this->terimaKembali(
                $loan,
                $jenisPenerima,
                $teknisi,
                $user,
                false,
                $kondisi[$loan->id] ?? ToolLoan::KONDISI_LENGKAP,
                $catatan[$loan->id] ?? null
            );
            $jumlah++;
            $dikembalikan[] = $loan->fresh(['technician', 'tool']);

            if ($boxLoanId !== null) {
                $sisa = ToolLoan::query()
                    ->where('tool_box_loan_id', $boxLoanId)
                    ->whereNull('returned_at')
                    ->exists();

                if ($sisa) {
                    // Kembali terpisah dari box: lepaskan dari grup.
                    $loan->update(['tool_box_loan_id' => null]);
                } else {
                    ToolBoxLoan::query()->whereKey($boxLoanId)->update(['returned_at' => now()]);
                }
            }
        }

        $perTeknisi = collect($dikembalikan)->groupBy(fn (ToolLoan $loan): int => (int) $loan->technician_id);

        foreach ($perTeknisi as $grup) {
            $this->notifier->kirimDikembalikanKumpulan($grup->values()->all());
        }

        return $jumlah;
    }

    /**
     * Ajukan pengembalian alat; alat tetap berstatus dipakai sampai keeper
     * menerima fisiknya.
     *
     * @param  ToolLoan        $pinjaman       Pinjaman yang diajukan kembali
     * @param  string          $jenisPengaju   ToolLoan::HANDLED_*
     * @param  Technician|null $teknisi         Pengaju teknisi
     * @param  User|null       $user            Pengaju admin web
     * @return ToolLoan
     */
    public function mintaKembali(
        ToolLoan $pinjaman,
        string $jenisPengaju,
        ?Technician $teknisi = null,
        ?User $user = null
    ): ToolLoan {
        $baruDiajukan = false;

        $hasil = DB::transaction(function () use (
            $pinjaman,
            $jenisPengaju,
            $teknisi,
            $user,
            &$baruDiajukan
        ): ToolLoan {
            $terkunci = ToolLoan::query()->lockForUpdate()->findOrFail($pinjaman->id);

            if ($terkunci->returned_at !== null) {
                return $terkunci;
            }

            if ($terkunci->return_requested_at === null) {
                $terkunci->update([
                    'return_requested_at'                  => now(),
                    'return_requested_by_type'             => $jenisPengaju,
                    'return_requested_by_technician_id'    => $teknisi?->id,
                    'return_requested_by_user_id'          => $user?->id,
                ]);

                $baruDiajukan = true;
            }

            return $terkunci->load(['technician', 'tool', 'borrowerDepartment']);
        });

        if ($baruDiajukan) {
            $this->notifier->kirimPermintaanKembali($hasil);
        }

        return $hasil;
    }

    /**
     * Terima pengembalian (final): alat kembali tersedia.
     *
     * Dipakai keeper/administrator setelah memeriksa fisik alat.
     *
     * @param  ToolLoan        $pinjaman       Pinjaman yang diterima kembali
     * @param  string          $jenisPenerima  ToolLoan::HANDLED_*
     * @param  Technician|null $teknisi         Penerima teknisi
     * @param  User|null       $user            Penerima admin web
     * @param  bool            $kirimNotifikasi Kirim notifikasi Telegram
     * @param  string          $kondisi         Kondisi fisik alat (ToolLoan::KONDISI_*)
     * @param  string|null     $catatan         Catatan kondisi saat dikembalikan
     * @return ToolLoan
     */
    public function terimaKembali(
        ToolLoan $pinjaman,
        string $jenisPenerima,
        ?Technician $teknisi = null,
        ?User $user = null,
        bool $kirimNotifikasi = true,
        string $kondisi = ToolLoan::KONDISI_LENGKAP,
        ?string $catatan = null
    ): ToolLoan {
        $kondisi = array_key_exists($kondisi, ToolLoan::KONDISI)
            ? $kondisi
            : ToolLoan::KONDISI_LENGKAP;
        $catatan = $kondisi === ToolLoan::KONDISI_LENGKAP
            ? null
            : trim((string) $catatan);

        $baruDikembalikan = false;

        $hasil = DB::transaction(function () use (
            $pinjaman,
            $jenisPenerima,
            $teknisi,
            $user,
            $kondisi,
            $catatan,
            &$baruDikembalikan
        ): ToolLoan {
            $terkunci = ToolLoan::query()->lockForUpdate()->findOrFail($pinjaman->id);

            if ($terkunci->returned_at !== null) {
                return $terkunci;
            }

            $terkunci->update([
                'return_requested_at'         => $terkunci->return_requested_at ?? now(),
                'returned_at'                 => now(),
                'return_condition'            => $kondisi,
                'return_note'                 => $catatan !== '' ? $catatan : null,
                'returned_by_type'            => $jenisPenerima,
                'returned_by_technician_id'   => $teknisi?->id,
                'returned_by_user_id'         => $user?->id,
            ]);

            $this->terapkanKondisiAlat($terkunci, $kondisi, $catatan);

            $baruDikembalikan = true;

            return $terkunci->load(['technician', 'tool', 'borrowerDepartment']);
        });

        if ($baruDikembalikan && $kirimNotifikasi) {
            $this->notifier->kirimDikembalikan($hasil);
        }

        return $hasil;
    }

    /**
     * Terapkan kondisi pengembalian ke unit alat.
     *
     * Tersedia untuk kembali lengkap/tidak lengkap, rusak untuk barang rusak.
     * Khusus tidak lengkap, catatan kondisi disimpan pada alat agar tampil di
     * halaman detail dan dapat diperbaiki keeper lewat Edit Alat.
     *
     * @return void
     */
    private function terapkanKondisiAlat(ToolLoan $pinjaman, string $kondisi, ?string $catatan): void
    {
        if ($pinjaman->tool_id === null) {
            return;
        }

        $alat = Tool::query()->lockForUpdate()->find($pinjaman->tool_id);

        if ($alat === null || $alat->status !== Tool::STATUS_DIPAKAI) {
            return;
        }

        $perubahan = [
            'status' => $kondisi === ToolLoan::KONDISI_RUSAK
                ? Tool::STATUS_RUSAK
                : Tool::STATUS_TERSEDIA,
        ];

        if ($kondisi === ToolLoan::KONDISI_TIDAK_LENGKAP) {
            $perubahan['kondisi'] = Tool::KONDISI_TIDAK_LENGKAP;
            $perubahan['note']    = $catatan;
        } elseif ($kondisi === ToolLoan::KONDISI_RUSAK) {
            $perubahan['kondisi'] = Tool::KONDISI_LENGKAP;
            $perubahan['note']    = $catatan;
        } else {
            $perubahan['kondisi'] = Tool::KONDISI_LENGKAP;

            if ($alat->kondisi === Tool::KONDISI_TIDAK_LENGKAP) {
                $perubahan['note'] = null;
            }
        }

        $alat->update($perubahan);
    }

    /**
     * Alias lama: pengembalian final (keeper/administrator).
     */
    public function kembalikan(
        ToolLoan $pinjaman,
        string $jenisPengembali,
        ?Technician $teknisi = null,
        ?User $user = null
    ): ToolLoan {
        return $this->terimaKembali($pinjaman, $jenisPengembali, $teknisi, $user);
    }

    /**
     * Ajukan pengembalian semua pinjaman aktif satu teknisi.
     *
     * @return int Jumlah pinjaman yang diajukan
     */
    public function mintaKembaliSemua(Technician $teknisi, string $jenisPengaju = ToolLoan::HANDLED_SELF): int
    {
        $daftar = ToolLoan::query()
            ->where('technician_id', $teknisi->id)
            ->aktif()
            ->whereNull('return_requested_at')
            ->orderBy('id')
            ->get();

        $jumlah = 0;

        foreach ($daftar as $pinjaman) {
            $this->mintaKembali($pinjaman, $jenisPengaju, $teknisi);
            $jumlah++;
        }

        return $jumlah;
    }

    /**
     * Kembalikan semua pinjaman aktif satu teknisi.
     *
     * @return int Jumlah pinjaman yang benar-benar dikembalikan
     */
    public function kembalikanSemua(Technician $teknisi, string $jenisPengembali): int
    {
        $daftar = ToolLoan::query()
            ->where('technician_id', $teknisi->id)
            ->aktif()
            ->orderBy('id')
            ->get();

        $jumlah = 0;

        foreach ($daftar as $pinjaman) {
            $hasil = $this->kembalikan($pinjaman, $jenisPengembali, $teknisi);
            $jumlah++;
        }

        return $jumlah;
    }

    /**
     * Susun data peminjam teknisi untuk disimpan pada pinjaman.
     *
     * @return array<string,mixed>
     */
    public function dataPeminjamTeknisi(Technician $teknisi): array
    {
        $teknisi->loadMissing('department');

        return [
            'borrower_type'            => ToolLoan::BORROWER_TEKNISI,
            'technician_id'            => $teknisi->id,
            'borrower_name'            => $teknisi->name,
            'borrower_department_id'   => $teknisi->department_id,
            'borrower_department_nama' => $teknisi->department?->name,
        ];
    }

    /**
     * Susun data peminjam non-teknisi (nama bebas + departemen pilihan).
     *
     * @return array<string,mixed>
     */
    public function dataPeminjamNonTeknisi(string $nama, ?int $departmentId, ?string $departmentNama): array
    {
        return [
            'borrower_type'            => ToolLoan::BORROWER_NON_TEKNISI,
            'technician_id'            => null,
            'borrower_name'            => $nama,
            'borrower_department_id'   => $departmentId,
            'borrower_department_nama' => $departmentNama,
        ];
    }
}
