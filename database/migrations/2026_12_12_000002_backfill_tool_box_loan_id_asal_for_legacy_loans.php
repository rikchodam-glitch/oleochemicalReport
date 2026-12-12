<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $anchors = DB::table('tool_loans')
            ->whereNotNull('tool_box_loan_id_asal')
            ->get([
                'id',
                'tool_box_loan_id_asal',
                'borrowed_at',
                'borrower_type',
                'technician_id',
                'borrower_name',
                'borrower_department_id',
                'borrower_department_nama',
                'handled_by_type',
                'handled_by_technician_id',
                'handled_by_user_id',
            ]);

        if ($anchors->isEmpty()) {
            return;
        }

        $orphans = DB::table('tool_loans')
            ->whereNull('tool_box_loan_id_asal')
            ->whereNull('tool_box_loan_id')
            ->whereNotNull('returned_at')
            ->get([
                'id',
                'borrowed_at',
                'borrower_type',
                'technician_id',
                'borrower_name',
                'borrower_department_id',
                'borrower_department_nama',
                'handled_by_type',
                'handled_by_technician_id',
                'handled_by_user_id',
            ]);

        foreach ($orphans as $orphan) {
            $kandidat = [];

            foreach ($anchors as $anchor) {
                if (! $this->peminjamSama($anchor, $orphan)) {
                    continue;
                }

                $selisihDetik = abs(
                    strtotime((string) $anchor->borrowed_at) - strtotime((string) $orphan->borrowed_at)
                );

                if ($selisihDetik <= 5) {
                    $kandidat[(int) $anchor->tool_box_loan_id_asal] = true;
                }
            }

            if (count($kandidat) === 1) {
                DB::table('tool_loans')
                    ->where('id', $orphan->id)
                    ->update(['tool_box_loan_id_asal' => array_key_first($kandidat)]);
            }
        }
    }

    public function down(): void
    {
        // Pemulihan data tidak dibatalkan otomatis.
    }

    /**
     * Apakah dua pinjaman berasal dari transaksi peminjaman yang sama.
     *
     * @param  object $a Baris pinjaman pembanding (anchor box)
     * @param  object $b Baris pinjaman yang akan dipulihkan
     * @return bool
     */
    private function peminjamSama(object $a, object $b): bool
    {
        return $a->borrower_type === $b->borrower_type
            && (int) ($a->technician_id ?? 0) === (int) ($b->technician_id ?? 0)
            && $a->borrower_name === $b->borrower_name
            && (int) ($a->borrower_department_id ?? 0) === (int) ($b->borrower_department_id ?? 0)
            && $a->borrower_department_nama === $b->borrower_department_nama
            && $a->handled_by_type === $b->handled_by_type
            && (int) ($a->handled_by_technician_id ?? 0) === (int) ($b->handled_by_technician_id ?? 0)
            && (int) ($a->handled_by_user_id ?? 0) === (int) ($b->handled_by_user_id ?? 0);
    }
};
