<?php

namespace App\Http\Controllers;

use App\Services\PencarianRiwayatToolService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint saran pencarian halaman Riwayat Peminjaman Alat.
 */
class ToolLoanSearchController extends Controller
{
    /**
     * Kembalikan saran pencarian untuk kata kunci riwayat peminjaman.
     */
    public function __invoke(Request $request, PencarianRiwayatToolService $pencarian): JsonResponse
    {
        $kataKunci = trim((string) $request->query('q', ''));

        if (mb_strlen($kataKunci) < $pencarian->minHuruf()) {
            return response()->json(['kata_kunci' => $kataKunci, 'total' => 0, 'kelompok' => []]);
        }

        return response()->json($pencarian->saran($kataKunci));
    }
}
