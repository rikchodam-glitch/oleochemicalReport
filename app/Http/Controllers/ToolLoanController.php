<?php

namespace App\Http\Controllers;

use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolBoxLoan;
use App\Models\ToolLoan;
use App\Models\ToolRack;
use App\Services\PencarianRiwayatToolService;
use App\Services\ToolLendingService;
use App\Support\DepartemenNonTeknisi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Riwayat peminjaman alat dan aksi Pinjamkan/Kembalikan dari halaman admin.
 */
class ToolLoanController extends Controller
{
    public function __construct(
        private ToolLendingService $peminjaman,
        private PencarianRiwayatToolService $pencarian
    ) {
    }

    /**
     * Daftar riwayat peminjaman dengan filter, pencarian, dan pagination.
     */
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['aktif', 'selesai', 'semua'], true)
            ? $request->query('status')
            : 'semua';

        $cari = trim((string) $request->query('q', ''));

        $bulan = (int) $request->query('bulan', 0);
        $bulan = $bulan >= 1 && $bulan <= 12 ? $bulan : null;

        $tahun = (string) $request->query('tahun', '');
        $tahun = preg_match('/^\d{4}$/', $tahun) === 1 ? (int) $tahun : null;

        if ($bulan !== null && $tahun === null) {
            $tahun = (int) now()->year;
        }

        $query = ToolLoan::query()
            ->with([
                'tool.rack.location',
                'technician',
                'borrowerDepartment',
                'handlerTechnician',
                'handlerUser',
                'boxLoan.technician',
                'boxLoan.borrowerDepartment',
                'boxLoan.handlerTechnician',
                'boxLoan.handlerUser',
                'asalBoxLoan.technician',
                'asalBoxLoan.borrowerDepartment',
                'asalBoxLoan.handlerTechnician',
                'asalBoxLoan.handlerUser',
            ])
            ->when($status === 'aktif', fn ($query) => $query->aktif())
            ->when($status === 'selesai', fn ($query) => $query->selesai())
            ->when($cari !== '', fn ($query) => $this->pencarian->terapkan($query, $cari))
            ->when($request->filled('lokasi'), function ($query) use ($request): void {
                $query->whereHas('tool.rack', fn ($rak) => $rak->where('tool_location_id', $request->query('lokasi')));
            })
            ->when($request->filled('rak'), function ($query) use ($request): void {
                $query->whereHas('tool', fn ($alat) => $alat->where('tool_rack_id', $request->query('rak')));
            })
            ->when($tahun !== null, function ($query) use ($tahun, $bulan): void {
                $mulai = Carbon::create($tahun, $bulan ?? 1, 1);

                if ($bulan !== null) {
                    $query->whereBetween('borrowed_at', [$mulai->copy()->startOfMonth(), $mulai->copy()->endOfMonth()]);
                } else {
                    $query->whereBetween('borrowed_at', [$mulai->copy()->startOfYear(), $mulai->copy()->endOfYear()]);
                }
            })
            ->orderByDesc('borrowed_at')
            ->orderByDesc('id');

        $daftar = $query->paginate(25)->withQueryString();

        // Alat yang sudah dilepas dari grup saat dikembalikan bertahap tetap
        // dikelompokkan ke box asalnya supaya riwayat box tampil utuh.
        $grup = $daftar->getCollection()->groupBy(
            function (ToolLoan $loan): string {
                $boxId = $loan->tool_box_loan_id ?? $loan->tool_box_loan_id_asal;

                return $boxId !== null ? 'box-' . $boxId : 'loan-' . $loan->id;
            }
        );

        return view('tools.riwayat', [
            'grup'               => $grup,
            'daftar'             => $daftar,
            'status'             => $status,
            'cari'               => $cari,
            'bulan'              => $bulan,
            'tahun'              => $tahun,
            'daftarTahun'        => $this->daftarTahun($tahun),
            'daftarLokasi'       => \App\Models\ToolLocation::query()->orderBy('name')->get(['id', 'name']),
            'daftarRak'          => ToolRack::query()->orderBy('name')->get(['id', 'tool_location_id', 'name']),
            'bolehTulis'         => (bool) auth()->user()?->bolehMenulisTools(),
            'jumlahTidakLengkap' => Tool::query()
                ->where('status', Tool::STATUS_TERSEDIA)
                ->where('kondisi', Tool::KONDISI_TIDAK_LENGKAP)
                ->count(),
            'jumlahRusak'        => Tool::query()->where('status', Tool::STATUS_RUSAK)->count(),
        ]);
    }

    /**
     * Halaman History untuk teknisi: alat yang sedang dipinjam dan riwayat
     * pinjaman lama milik teknisi yang login, dilengkapi pencarian.
     */
    public function historySaya(Request $request): View
    {
        $pengguna = $request->user();
        $teknisi  = $pengguna?->adalahTeknisiAktif() ? $pengguna->technician : null;
        $cari     = trim((string) $request->query('q', ''));

        $aturanFilter = [
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ];

        if ($request->filled('dari')) {
            $aturanFilter['sampai'][] = 'after_or_equal:dari';
        }

        $filter = $request->validate($aturanFilter);
        $dari   = $filter['dari'] ?? null;
        $sampai = $filter['sampai'] ?? null;

        $aktif = ToolLoan::query()
            ->with(['handlerTechnician', 'handlerUser', 'returnerTechnician', 'returnerUser'])
            ->where('technician_id', $teknisi?->id ?? 0)
            ->aktif()
            ->when($cari !== '', function (Builder $query) use ($cari): void {
                $this->cariHistorySaya($query, $cari);
            })
            ->when($dari !== null, fn (Builder $query) => $query->whereDate('borrowed_at', '>=', $dari))
            ->when($sampai !== null, fn (Builder $query) => $query->whereDate('borrowed_at', '<=', $sampai))
            ->orderByDesc('borrowed_at')
            ->orderByDesc('id')
            ->get();

        $riwayat = ToolLoan::query()
            ->with(['handlerTechnician', 'handlerUser', 'returnerTechnician', 'returnerUser'])
            ->where('technician_id', $teknisi?->id ?? 0)
            ->whereNotNull('returned_at')
            ->when($cari !== '', function (Builder $query) use ($cari): void {
                $this->cariHistorySaya($query, $cari);
            })
            ->when($dari !== null, fn (Builder $query) => $query->whereDate('borrowed_at', '>=', $dari))
            ->when($sampai !== null, fn (Builder $query) => $query->whereDate('borrowed_at', '<=', $sampai))
            ->orderByDesc('borrowed_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('tools.history', [
            'teknisi' => $teknisi,
            'cari'    => $cari,
            'dari'    => $dari,
            'sampai'  => $sampai,
            'aktif'   => $aktif,
            'riwayat' => $riwayat,
        ]);
    }

    /**
     * Terapkan pencarian riwayat milik teknisi (nama/kode alat, kode pinjaman,
     * catatan, kondisi, dan status pinjaman).
     */
    private function cariHistorySaya(Builder $query, string $cari): void
    {
        $pola  = '%' . $cari . '%';
        $kunci = strtolower($cari);

        $query->where(function (Builder $sub) use ($pola, $kunci): void {
            $sub->where('kode', 'like', $pola)
                ->orWhere('tool_name', 'like', $pola)
                ->orWhere('tool_code', 'like', $pola)
                ->orWhere('catatan', 'like', $pola)
                ->orWhere('return_note', 'like', $pola);

            if (str_contains($kunci, 'tidak lengkap')) {
                $sub->orWhere('return_condition', ToolLoan::KONDISI_TIDAK_LENGKAP);
            } elseif (str_contains($kunci, 'rusak')) {
                $sub->orWhere('return_condition', ToolLoan::KONDISI_RUSAK);
            } elseif (str_contains($kunci, 'lengkap')) {
                $sub->orWhere('return_condition', ToolLoan::KONDISI_LENGKAP);
            }

            if (str_contains($kunci, 'menunggu')) {
                $sub->orWhere(function (Builder $q): void {
                    $q->whereNull('returned_at')->whereNotNull('return_requested_at');
                });
            } elseif (str_contains($kunci, 'dipinjam')) {
                $sub->orWhereNull('returned_at');
            }
        });
    }

    /**
     * Daftar tahun yang bisa dipilih pada filter riwayat.
     *
     * @return array<int,int>
     */
    private function daftarTahun(?int $tahunAktif): array
    {
        $awal = ToolLoan::query()->min('borrowed_at');
        $tahunAwal = $awal !== null ? (int) substr((string) $awal, 0, 4) : (int) now()->year;
        $tahunSekarang = (int) now()->year;
        $tahunTertinggi = max($tahunSekarang, $tahunAwal);

        $daftar = range($tahunTertinggi, min($tahunAwal, $tahunSekarang));

        if ($tahunAktif !== null && ! in_array($tahunAktif, $daftar, true)) {
            $daftar[] = $tahunAktif;
            rsort($daftar);
        }

        return $daftar;
    }

    /**
     * Pinjamkan alat dari dashboard admin.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tool_id'                 => ['required', 'exists:tools,id'],
            'borrower_type'           => ['required', Rule::in([ToolLoan::BORROWER_TEKNISI, ToolLoan::BORROWER_NON_TEKNISI])],
            'technician_id'           => [
                'required_if:borrower_type,teknisi',
                'nullable',
                Rule::exists('technicians', 'id')->where('status', 'active'),
            ],
            'borrower_name'           => ['required_if:borrower_type,non_teknisi', 'nullable', 'string', 'max:150'],
            'borrower_department_nama' => ['nullable', Rule::in(DepartemenNonTeknisi::DAFTAR)],
            'catatan'                 => ['nullable', 'string', 'max:1000'],
        ]);

        $alat = Tool::query()->with('rack.location')->findOrFail($data['tool_id']);

        if ($data['borrower_type'] === ToolLoan::BORROWER_TEKNISI) {
            $teknisi = Technician::query()->active()->with('department')->findOrFail($data['technician_id']);
            $peminjam = $this->peminjaman->dataPeminjamTeknisi($teknisi);
        } else {
            $peminjam = $this->peminjaman->dataPeminjamNonTeknisi(
                trim($data['borrower_name']),
                null,
                trim((string) ($data['borrower_department_nama'] ?? ''))
            );
        }

        $this->peminjaman->pinjamkan(
            $alat,
            $peminjam,
            ToolLoan::HANDLED_ADMIN,
            null,
            $request->user(),
            $data['catatan'] ?? null
        );

        return back()->with('success', 'Peminjaman alat berhasil dicatat.');
    }

    /**
     * Kembalikan satu pinjaman dari halaman admin.
     */
    public function kembalikan(Request $request, ToolLoan $toolLoan): RedirectResponse
    {
        $user   = $request->user();
        $keeper = $user?->technician;
        $jenis  = $user?->isAdmin() ? ToolLoan::HANDLED_ADMIN : ToolLoan::HANDLED_KEEPER;

        $this->peminjaman->kembalikan(
            $toolLoan,
            $jenis,
            $jenis === ToolLoan::HANDLED_KEEPER ? $keeper : null,
            $jenis === ToolLoan::HANDLED_ADMIN ? $user : null
        );

        return back()->with('success', 'Alat berhasil dikembalikan.');
    }

    /**
     * Kembalikan beberapa alat dari checklist Riwayat.
     */
    public function kembalikanBanyak(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()?->isAdmin() || $request->user()?->adalahToolKeeper(),
            403,
            'Hanya tool keeper atau administrator yang boleh mengembalikan alat.'
        );

        $data = $request->validate([
            'loan_ids'   => ['required', 'array'],
            'loan_ids.*' => ['integer', 'exists:tool_loans,id'],
            'conditions' => ['nullable', 'array'],
            'conditions.*' => ['nullable', Rule::in(array_keys(ToolLoan::KONDISI))],
            'notes'      => ['nullable', 'array'],
            'notes.*'    => ['nullable', 'string', 'max:1000'],
        ]);

        $kondisi = [];
        $catatan = [];

        foreach ($data['loan_ids'] as $loanId) {
            $nilai = $data['conditions'][$loanId] ?? ToolLoan::KONDISI_LENGKAP;
            $rem   = trim((string) ($data['notes'][$loanId] ?? ''));

            if ($nilai !== ToolLoan::KONDISI_LENGKAP && $rem === '') {
                throw ValidationException::withMessages([
                    'notes' => 'Catatan wajib diisi untuk kondisi Tidak Lengkap atau Rusak.',
                ]);
            }

            $kondisi[$loanId] = $nilai;
            $catatan[$loanId] = $nilai === ToolLoan::KONDISI_LENGKAP ? null : $rem;
        }

        $user   = $request->user();
        $keeper = $user?->technician;
        $jenis  = $user?->isAdmin() ? ToolLoan::HANDLED_ADMIN : ToolLoan::HANDLED_KEEPER;

        $jumlah = $this->peminjaman->terimaKembaliBanyak(
            $data['loan_ids'],
            $jenis,
            $jenis === ToolLoan::HANDLED_KEEPER ? $keeper : null,
            $jenis === ToolLoan::HANDLED_ADMIN ? $user : null,
            $kondisi,
            $catatan
        );

        return back()->with('success', $jumlah . ' alat berhasil dikembalikan.');
    }

    /**
     * Hapus beberapa riwayat peminjaman yang sudah dikembalikan.
     */
    public function hapusBanyak(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()?->isAdmin() || $request->user()?->adalahToolKeeper(),
            403,
            'Hanya tool keeper atau administrator yang boleh menghapus riwayat.'
        );

        $data = $request->validate([
            'loan_ids'   => ['required', 'array', 'min:1'],
            'loan_ids.*' => ['integer', 'exists:tool_loans,id'],
        ]);

        $daftar  = ToolLoan::query()->whereIn('id', $data['loan_ids'])->get();
        $dihapus = 0;
        $boxIds  = [];

        foreach ($daftar as $pinjaman) {
            if ($pinjaman->returned_at === null) {
                continue;
            }

            foreach (array_filter([$pinjaman->tool_box_loan_id, $pinjaman->tool_box_loan_id_asal]) as $boxId) {
                $boxIds[$boxId] = true;
            }

            $pinjaman->delete();
            $dihapus++;
        }

        foreach (array_keys($boxIds) as $boxId) {
            $masihAda = ToolLoan::query()
                ->where(function ($query) use ($boxId): void {
                    $query->where('tool_box_loan_id', $boxId)
                        ->orWhere('tool_box_loan_id_asal', $boxId);
                })
                ->exists();

            if (! $masihAda) {
                ToolBoxLoan::query()->whereKey($boxId)->delete();
            }
        }

        if ($dihapus === 0) {
            return back()->withErrors(['riwayat' => 'Hanya riwayat yang sudah dikembalikan yang dapat dihapus.']);
        }

        return back()->with('success', $dihapus . ' riwayat berhasil dihapus.');
    }

    /**
     * Bukti pengembalian satu transaksi Checkout khusus Non-Teknisi.
     *
     * Daftar alat memakai penaut box asal supaya alat yang sudah dilepas dari
     * grup saat dikembalikan bertahap tetap tercantum di bukti.
     */
    public function dokumen(Request $request, ToolBoxLoan $toolBoxLoan): View
    {
        $this->pastikanBolehDokumen($request);

        abort_unless(
            $toolBoxLoan->borrower_type === ToolLoan::BORROWER_NON_TEKNISI,
            403,
            'Bukti kembali hanya tersedia untuk peminjaman Non-Teknisi.'
        );

        abort_if(
            $toolBoxLoan->returned_at === null,
            403,
            'Bukti kembali tersedia setelah seluruh isi Checkout dikembalikan.'
        );

        $toolBoxLoan->load([
            'technician',
            'borrowerDepartment',
            'handlerTechnician',
            'handlerUser',
        ]);

        $items = ToolLoan::query()
            ->where(function ($query) use ($toolBoxLoan): void {
                $query->where('tool_box_loan_id_asal', $toolBoxLoan->id)
                    ->orWhere('tool_box_loan_id', $toolBoxLoan->id);
            })
            ->with('tool.rack.location')
            ->orderBy('id')
            ->get();

        return view('tools.dokumen-peminjaman', [
            'boxLoan' => $toolBoxLoan,
            'items'   => $items,
        ]);
    }

    private function pastikanBolehDokumen(Request $request): void
    {
        abort_unless(
            $request->user()?->isAdmin() || $request->user()?->adalahToolKeeper(),
            403,
            'Hanya tool keeper atau administrator yang boleh membuka dokumen.'
        );
    }
}
