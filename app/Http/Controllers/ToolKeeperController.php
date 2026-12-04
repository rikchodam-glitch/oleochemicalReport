<?php

namespace App\Http\Controllers;

use App\Models\Technician;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Penunjukan tool keeper oleh administrator.
 *
 * Keeper adalah akun user yang terhubung ke teknisi aktif. Telegram tidak
 * diwajibkan karena operasional sekarang melalui halaman web.
 */
class ToolKeeperController extends Controller
{
    /**
     * Daftar akun teknisi aktif beserta status keeper.
     */
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));

        $daftar = User::query()
            ->whereHas('technician', fn ($query) => $query->where('status', 'active'))
            ->with(['technician.department'])
            ->when($cari !== '', function ($query) use ($cari): void {
                $query->where(function ($sub) use ($cari): void {
                    $sub->where('name', 'like', '%' . $cari . '%')
                        ->orWhere('email', 'like', '%' . $cari . '%')
                        ->orWhere('username', 'like', '%' . $cari . '%')
                        ->orWhereHas('technician', function ($teknisi) use ($cari): void {
                            $teknisi->where('name', 'like', '%' . $cari . '%')
                                ->orWhere('nik', 'like', '%' . $cari . '%');
                        });
                });
            })
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('tools.keeper', [
            'daftar'     => $daftar,
            'cari'       => $cari,
            'bolehTulis' => (bool) auth()->user()?->bolehMenulisTools(),
            'bolehAtur'  => (bool) auth()->user()?->isAdmin(),
        ]);
    }

    /**
     * Jadikan/lepas satu teknisi sebagai keeper.
     */
    public function toggle(Request $request, Technician $technician): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya administrator yang boleh menunjuk tool keeper.');

        if ($technician->status !== 'active') {
            return back()->withErrors(['keeper' => 'Keeper harus akun dengan teknisi aktif.']);
        }

        $technician->update(['is_tool_keeper' => ! $technician->is_tool_keeper]);

        return back()->with(
            'success',
            $technician->is_tool_keeper
                ? $technician->name . ' sekarang menjadi tool keeper.'
                : $technician->name . ' tidak lagi menjadi tool keeper.'
        );
    }
}
