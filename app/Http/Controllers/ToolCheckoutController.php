<?php

namespace App\Http\Controllers;

use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolLoan;
use App\Services\ToolCheckoutService;
use App\Services\ToolLendingService;
use App\Support\DepartemenNonTeknisi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Checkout alat: keranjang alat lalu isi form peminjam.
 */
class ToolCheckoutController extends Controller
{
    /** Departemen non-teknisi yang boleh dipilih pada checkout. */
    public const DEPARTEMEN_NON_TEKNISI = DepartemenNonTeknisi::DAFTAR;

    public function __construct(
        private ToolCheckoutService $keranjang,
        private ToolLendingService $peminjaman
    ) {
    }

    public function index(): View
    {
        return view('tools.checkout', [
            'extras'         => $this->keranjang->extras(),
            'daftarTeknisi'  => Technician::query()
                ->active()
                ->with('department')
                ->orderBy('name')
                ->get(),
            'daftarDepartemenNonTeknisi' => self::DEPARTEMEN_NON_TEKNISI,
            'bolehTulis'     => (bool) auth()->user()?->bolehMenulisTools(),
        ]);
    }

    public function tambahTool(Request $request, Tool $tool): RedirectResponse
    {
        $this->pastikanBolehCheckout($request);

        if ($tool->status !== Tool::STATUS_TERSEDIA || $tool->loans()->whereNull('returned_at')->exists()) {
            return back()->withErrors(['tool' => 'Alat ini sedang tidak tersedia.']);
        }

        $this->keranjang->tambahTool($tool->id);

        return back()->with('success', $tool->name . ' berhasil ditambahkan ke checkout.');
    }

    public function hapusTool(Request $request, Tool $tool): RedirectResponse
    {
        $this->pastikanBolehCheckout($request);
        $this->keranjang->hapusTool($tool->id);

        return back()->with('success', $tool->name . ' dihapus dari checkout.');
    }

    public function kosongkan(Request $request): RedirectResponse
    {
        $this->pastikanBolehCheckout($request);
        $this->keranjang->kosongkan();

        return back()->with('success', 'Checkout dikosongkan.');
    }

    public function pinjam(Request $request): RedirectResponse
    {
        $this->pastikanBolehCheckout($request);

        $data = $request->validate([
            'borrower_type'          => ['required', Rule::in([ToolLoan::BORROWER_TEKNISI, ToolLoan::BORROWER_NON_TEKNISI])],
            'technician_id'          => ['required_if:borrower_type,teknisi', 'nullable', 'exists:technicians,id'],
            'borrower_name'          => ['required_if:borrower_type,non_teknisi', 'nullable', 'string', 'max:150'],
            'borrower_department_nama' => ['nullable', Rule::in(self::DEPARTEMEN_NON_TEKNISI)],
            'catatan'                => ['nullable', 'string', 'max:1000'],
        ]);

        $toolIds = $this->keranjang->extras()->pluck('id')->all();

        if ($toolIds === []) {
            return back()->withErrors(['checkout' => 'Checkout masih kosong.'])->withInput();
        }

        if ($data['borrower_type'] === ToolLoan::BORROWER_TEKNISI) {
            $teknisi = Technician::query()->active()->with('department')->findOrFail($data['technician_id']);
            $peminjam = $this->peminjaman->dataPeminjamTeknisi($teknisi);
        } else {
            $peminjam = $this->peminjaman->dataPeminjamNonTeknisi(
                trim((string) $data['borrower_name']),
                null,
                (string) ($data['borrower_department_nama'] ?? '')
            );
        }

        $nama = 'Checkout ' . now()->format('d/m/Y H:i');
        $user = $request->user();
        $jenis = $user?->isAdmin() ? ToolLoan::HANDLED_ADMIN : ToolLoan::HANDLED_KEEPER;

        $this->peminjaman->pinjamkanKumpulan(
            $toolIds,
            $peminjam,
            $jenis,
            $jenis === ToolLoan::HANDLED_KEEPER ? $user?->technician : null,
            $jenis === ToolLoan::HANDLED_ADMIN ? $user : null,
            null,
            $nama,
            $data['catatan'] ?? null
        );

        $this->keranjang->kosongkan();

        return redirect()->route('tools.loans.index')
            ->with('success', 'Checkout berhasil dipinjamkan.');
    }

    private function pastikanBolehCheckout(Request $request): void
    {
        abort_unless($request->user()?->bolehMenulisTools(), 403, 'Hanya tool keeper atau administrator yang boleh meminjamkan alat.');
    }
}
