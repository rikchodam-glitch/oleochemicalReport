<?php

namespace App\Http\Controllers;

use App\Models\ToolKeterangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Hapus keterangan kondisi alat; status alat menyesuaikan otomatis.
 */
class ToolKeteranganController extends Controller
{
    public function destroy(Request $request, ToolKeterangan $toolKeterangan): RedirectResponse
    {
        abort_unless(
            $request->user()?->bolehMenulisTools(),
            403,
            'Hanya tool keeper atau administrator yang boleh menghapus keterangan alat.'
        );

        $alat = $toolKeterangan->tool;
        $toolKeterangan->delete();

        if ($alat !== null) {
            $alat->sinkronkanStatusDariKeterangan();
        }

        return back()->with('success', 'Keterangan berhasil dihapus.');
    }
}
