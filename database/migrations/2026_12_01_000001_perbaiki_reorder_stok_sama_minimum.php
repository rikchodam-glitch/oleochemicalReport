<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Perbaiki status REORDER data lama setelah batas berubah dari <= menjadi <.
 *
 * Stok yang sama dengan stok minimum/Safety Stk sekarang AMAN. Tanpa backfill,
 * baris yang sudah tersimpan tetap berstatus REORDER sampai import berikutnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->perbarui('<');
    }

    public function down(): void
    {
        $this->perbarui('<=');
    }

    /**
     * Hitung ulang reorder dan keterangan untuk seluruh baris keadaan.
     */
    private function perbarui(string $operator): void
    {
        DB::table('sp_material')->update([
            'reorder' => DB::raw(
                'CASE WHEN stok_min IS NOT NULL AND COALESCE(stok_tersedia, 0) '
                . $operator . ' stok_min THEN 1 ELSE 0 END'
            ),
            'ket' => DB::raw(
                "CASE
                    WHEN pr_line > 0 OR po_line > 0 THEN 'Sudah ada PR/PO'
                    WHEN stok_min IS NULL THEN 'Belum MRP'
                    WHEN COALESCE(stok_tersedia, 0) " . $operator . " stok_min
                        THEN 'REORDER - belum ada PR/PO'
                    ELSE 'AMAN'
                END"
            ),
        ]);
    }
};
