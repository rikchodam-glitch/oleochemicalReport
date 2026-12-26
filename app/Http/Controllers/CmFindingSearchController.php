<?php

namespace App\Http\Controllers;

use App\Services\PencarianFindingCmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint saran pencarian halaman Finding CM.
 *
 * Dipanggil oleh dropdown kotak pencarian utama (debounce di browser) dan
 * mengembalikan potongan finding, equipment, PIC, serta kategori yang cocok.
 * Aturan kata kunci sepenuhnya didelegasikan ke PencarianFindingCmService
 * supaya hasil saran sama dengan daftar hasil.
 */
class CmFindingSearchController extends Controller
{
    /**
     * Kembalikan rekomendasi pencarian untuk kata kunci yang sedang diketik.
     *
     * @param  Request  $request  Berisi q (kata kunci)
     * @param  PencarianFindingCmService  $pencarian  Service pencarian finding CM
     */
    public function __invoke(Request $request, PencarianFindingCmService $pencarian): JsonResponse
    {
        $kataKunci = trim((string) $request->query('q', ''));

        if (mb_strlen($kataKunci) < $pencarian->minHuruf()) {
            return response()->json([
                'kata_kunci' => $kataKunci,
                'total' => 0,
                'kelompok' => [],
            ]);
        }

        return response()->json($pencarian->saran($kataKunci));
    }
}
