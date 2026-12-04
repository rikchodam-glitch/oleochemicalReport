<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolBox;
use App\Models\ToolLoan;
use App\Services\ToolCheckoutService;
use App\Services\ToolLendingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Checkout Tools Box: keranjang alat/box lalu isi form peminjam.
 */
class ToolCheckoutController extends Controller
{
    public function __construct(
        private ToolCheckoutService $keranjang,
        private ToolLendingService $peminjaman
    ) {
    }

    public function index(): View
    {
        $box = $this->keranjang->box();
        $extras = $this->keranjang->extras();

        return view('tools.checkout', [
            'box'            => $box,
            'extras'         => $extras,
            'daftarBox'      => ToolBox::query()
                ->with('tools.rack.location')
                ->withCount('tools')
                ->orderBy('name')
                ->get(),
            'daftarAlat'     => Tool::query()
                ->with(['rack.location', 'group'])
                ->whereDoesntHave('boxes')
                ->orderBy('name')
                ->orderBy('code')
                ->get(),
            'daftarTeknisi'  => Technician::query()
                ->active()
                ->with('department')
                ->orderBy('name')
                ->get(),
            'daftarDepartemen' => Department::query()->orderBy('name')->get(),
            'bolehTulis'     => (bool) auth()->user()?->bolehMenulisTools(),
        ]);
    }

    public function tambahTool(Request $request, Tool $tool): RedirectResponse
    {
        $this->pastikanBolehCheckout($request);

        if ($tool->boxes()->exists()) {
            return back()->withErrors(['tool' => 'Alat ini sudah menjadi bagian Tools Box.']);
        }

        if ($tool->status !== Tool::STATUS_TERSEDIA || $tool->loans()->whereNull('returned_at')->exists()) {
            return back()->withErrors(['tool' => 'Alat ini sedang tidak tersedia.']);
        }

        $this->keranjang->tambahTool($tool->id);

        return redirect()->route('tools.checkout.index')
            ->with('success', $tool->name . ' ditambahkan ke checkout.');
    }

    public function pilihBox(Request $request): RedirectResponse
    {
        $this->pastikanBolehCheckout($request);

        $data = $request->validate([
            'tool_box_id' => ['nullable', 'exists:tool_boxes,id'],
        ]);

        $this->keranjang->pilihBox(isset($data['tool_box_id']) ? (int) $data['tool_box_id'] : null);

        return redirect()->route('tools.checkout.index')
            ->with('success', 'Tools Box diperbarui.');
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
            'borrower_department_id' => ['nullable', 'exists:departments,id'],
            'catatan'                => ['nullable', 'string', 'max:1000'],
        ]);

        $box     = $this->keranjang->box();
        $extras  = $this->keranjang->extras();
        $toolIds = $box !== null
            ? $box->tools->pluck('id')->merge($extras->pluck('id'))->unique()->values()->all()
            : $extras->pluck('id')->all();

        if ($toolIds === []) {
            return back()->withErrors(['checkout' => 'Checkout masih kosong.'])->withInput();
        }

        if ($data['borrower_type'] === ToolLoan::BORROWER_TEKNISI) {
            $teknisi = Technician::query()->active()->with('department')->findOrFail($data['technician_id']);
            $peminjam = $this->peminjaman->dataPeminjamTeknisi($teknisi);
        } else {
            $departemen = isset($data['borrower_department_id'])
                ? Department::query()->find($data['borrower_department_id'])
                : null;

            $peminjam = $this->peminjaman->dataPeminjamNonTeknisi(
                trim((string) $data['borrower_name']),
                $departemen?->id,
                $departemen?->name
            );
        }

        $nama = $box?->name ?? 'Custom ' . now()->format('d/m/Y H:i');
        $user = $request->user();
        $jenis = $user?->isAdmin() ? ToolLoan::HANDLED_ADMIN : ToolLoan::HANDLED_KEEPER;

        $this->peminjaman->pinjamkanKumpulan(
            $toolIds,
            $peminjam,
            $jenis,
            $jenis === ToolLoan::HANDLED_KEEPER ? $user?->technician : null,
            $jenis === ToolLoan::HANDLED_ADMIN ? $user : null,
            $box,
            $nama,
            $data['catatan'] ?? null
        );

        $this->keranjang->kosongkan();

        return redirect()->route('tools.loans.index')
            ->with('success', 'Tools Box "' . $nama . '" berhasil dipinjamkan.');
    }

    private function pastikanBolehCheckout(Request $request): void
    {
        abort_unless($request->user()?->bolehMenulisTools(), 403, 'Hanya tool keeper atau administrator yang boleh meminjamkan alat.');
    }
}
