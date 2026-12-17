<?php

namespace App\Http\Controllers;

use App\Models\Tool;
use App\Models\ToolKelengkapan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Kelola daftar kelengkapan untuk setiap unit alat.
 */
class ToolKelengkapanController extends Controller
{
    public function store(Request $request, Tool $tool): RedirectResponse
    {
        $this->pastikanBolehKelola($request);

        $data = $this->validasi($request);

        $tool->kelengkapans()->create($data);

        return back()->with('success', 'Kelengkapan ' . $data['nama'] . ' berhasil ditambahkan.');
    }

    public function update(Request $request, ToolKelengkapan $toolKelengkapan): RedirectResponse
    {
        $this->pastikanBolehKelola($request);

        $data = $this->validasi($request);
        $toolKelengkapan->update($data);

        return back()->with('success', 'Kelengkapan ' . $data['nama'] . ' berhasil diperbarui.');
    }

    public function destroy(Request $request, ToolKelengkapan $toolKelengkapan): RedirectResponse
    {
        $this->pastikanBolehKelola($request);

        $nama = $toolKelengkapan->nama;
        $toolKelengkapan->delete();

        return back()->with('success', 'Kelengkapan ' . $nama . ' berhasil dihapus.');
    }

    /**
     * @return array{nama:string,keterangan:string|null}
     */
    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama'       => ['required', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        return [
            'nama'       => trim($data['nama']),
            'keterangan' => filled($data['keterangan'] ?? null) ? trim((string) $data['keterangan']) : null,
        ];
    }

    private function pastikanBolehKelola(Request $request): void
    {
        abort_unless(
            $request->user()?->bolehMenulisTools(),
            403,
            'Hanya tool keeper atau administrator yang boleh mengubah kelengkapan alat.'
        );
    }
}
