<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolBox;
use App\Models\ToolLoan;
use App\Services\ToolLendingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Template Tools Box dan peminjaman beberapa alat sekaligus.
 */
class ToolBoxController extends Controller
{
    public function __construct(private ToolLendingService $peminjaman)
    {
    }

    public function index(): View
    {
        return view('tools.boxes', [
            'daftarBox' => ToolBox::query()->with('tools')->withCount('tools')->orderBy('name')->get(),
            'daftarAlat' => Tool::query()
                ->with(['rack.location', 'group'])
                ->orderBy('name')
                ->orderBy('code')
                ->get(),
            'bolehTulis' => (bool) auth()->user()?->bolehMenulisTools(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasiBox($request);

        $box = ToolBox::create([
            'name'        => trim($data['name']),
            'description' => $data['description'] ?? null,
            'is_active'   => true,
            'created_by'  => $request->user()?->id,
        ]);

        $this->syncAlat($box, $data['tool_ids'] ?? []);

        return back()->with('success', 'Tools Box berhasil dibuat.');
    }

    public function update(Request $request, ToolBox $toolBox): RedirectResponse
    {
        $data = $this->validasiBox($request, $toolBox);

        $toolBox->update([
            'name'        => trim($data['name']),
            'description' => $data['description'] ?? $toolBox->description,
            'is_active'   => $request->boolean('is_active', $toolBox->is_active),
        ]);
        $this->syncAlat($toolBox, $data['tool_ids'] ?? []);

        return back()->with('success', 'Tools Box berhasil diperbarui.');
    }

    public function destroy(ToolBox $toolBox): RedirectResponse
    {
        $toolBox->delete();

        return back()->with('success', 'Tools Box berhasil dihapus.');
    }

    /**
     * Pinjamkan isi box (atau pilihan custom) untuk satu peminjam.
     */
    public function pinjam(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tool_box_id'             => ['nullable', 'exists:tool_boxes,id'],
            'tool_ids'                => ['nullable', 'array'],
            'tool_ids.*'              => ['integer', 'exists:tools,id'],
            'box_name'                => ['nullable', 'string', 'max:150'],
            'simpan_box'              => ['nullable', 'boolean'],
            'borrower_type'           => ['required', Rule::in([ToolLoan::BORROWER_TEKNISI, ToolLoan::BORROWER_NON_TEKNISI])],
            'technician_id'           => ['required_if:borrower_type,teknisi', 'nullable', 'exists:technicians,id'],
            'borrower_name'           => ['required_if:borrower_type,non_teknisi', 'nullable', 'string', 'max:150'],
            'borrower_department_id'  => ['nullable', 'exists:departments,id'],
            'catatan'                 => ['nullable', 'string', 'max:1000'],
        ]);

        $box = filled($data['tool_box_id'] ?? null)
            ? ToolBox::query()->with('tools')->findOrFail((int) $data['tool_box_id'])
            : null;

        $toolIds = $box !== null
            ? $box->tools->pluck('id')->all()
            : array_values(array_unique(array_map('intval', $data['tool_ids'] ?? [])));

        if ($toolIds === []) {
            return back()->withErrors(['tool_ids' => 'Pilih minimal satu alat.'])->withInput();
        }

        $namaBox = $box?->name ?? trim((string) ($data['box_name'] ?? ''));

        if ($namaBox === '') {
            $namaBox = 'Custom ' . now()->format('d/m/Y H:i');
        }

        $boxBaru = null;

        if ($box === null && $request->boolean('simpan_box')) {
            $boxBaru = ToolBox::create([
                'name'        => $namaBox,
                'description' => 'Dibuat dari peminjaman custom.',
                'is_active'   => true,
                'created_by'  => $request->user()?->id,
            ]);
            $boxBaru->tools()->sync($toolIds);
            $box = $boxBaru;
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

        $user     = $request->user();
        $keeper   = $user?->technician;
        $jenis    = $user?->isAdmin() ? ToolLoan::HANDLED_ADMIN : ToolLoan::HANDLED_KEEPER;

        try {
            $this->peminjaman->pinjamkanKumpulan(
                $toolIds,
                $peminjam,
                $jenis,
                $jenis === ToolLoan::HANDLED_KEEPER ? $keeper : null,
                $jenis === ToolLoan::HANDLED_ADMIN ? $user : null,
                $box,
                $namaBox,
                $data['catatan'] ?? null
            );
        } catch (\Throwable $e) {
            if ($boxBaru !== null) {
                $boxBaru->delete();
            }

            throw $e;
        }

        return back()->with('success', 'Tools Box "' . $namaBox . '" berhasil dipinjamkan.');
    }

    /**
     * Sinkronkan isi box. Satu unit hanya boleh berada dalam satu Tools Box;
     * memilih unit yang sudah ada di box lain akan memindahkannya.
     *
     * @param array<int,int> $toolIds
     */
    private function syncAlat(ToolBox $box, array $toolIds): void
    {
        $toolIds = array_values(array_unique(array_map('intval', $toolIds)));

        $box->tools()->sync($toolIds);

        if ($toolIds !== []) {
            \Illuminate\Support\Facades\DB::table('tool_box_items')
                ->whereIn('tool_id', $toolIds)
                ->where('tool_box_id', '!=', $box->id)
                ->delete();
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function validasiBox(Request $request, ?ToolBox $toolBox = null): array
    {
        return $request->validate([
            'name'        => [
                'required',
                'string',
                'max:150',
                Rule::unique('tool_boxes', 'name')->ignore($toolBox?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'tool_ids'    => ['nullable', 'array'],
            'tool_ids.*'  => ['integer', 'exists:tools,id'],
            'is_active'   => ['nullable', 'boolean'],
        ]);
    }
}
