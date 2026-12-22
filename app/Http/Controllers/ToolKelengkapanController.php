<?php

namespace App\Http\Controllers;

use App\Models\ToolKelengkapan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Aksi cepat kelengkapan alat di halaman detail alat.
 *
 * Kondisi dan keterangan kelengkapan diisi lewat modal Edit Alat; controller
 * ini hanya menangani penghapusan satu item kelengkapan.
 */
class ToolKelengkapanController extends Controller
{
    public function destroy(Request $request, ToolKelengkapan $toolKelengkapan): RedirectResponse
    {
        abort_unless(
            $request->user()?->bolehMenulisTools(),
            403,
            'Hanya tool keeper atau administrator yang boleh menghapus kelengkapan alat.'
        );

        $nama = $toolKelengkapan->nama;
        $toolKelengkapan->delete();

        return back()->with('success', 'Kelengkapan ' . $nama . ' berhasil dihapus.');
    }
}
