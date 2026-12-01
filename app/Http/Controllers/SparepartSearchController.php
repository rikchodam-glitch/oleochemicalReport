<?php

namespace App\Http\Controllers;

use App\Services\Sparepart\SparepartSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint saran pencarian halaman Spare Part.
 */
class SparepartSearchController extends Controller
{
    /**
     * Kembalikan saran material/vendor/tipe MRP untuk kata kunci.
     */
    public function __invoke(Request $request, SparepartSearchService $pencarian): JsonResponse
    {
        $kataKunci = trim((string) $request->query('q', ''));

        if (mb_strlen($kataKunci) < $pencarian->minHuruf()) {
            return response()->json(['kata_kunci' => $kataKunci, 'total' => 0, 'kelompok' => []]);
        }

        return response()->json($pencarian->saran($kataKunci));
    }
}
