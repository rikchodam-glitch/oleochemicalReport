<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kondisi pengembalian alat.
 *
 * - tool_loans.return_condition: lengkap, tidak_lengkap, atau rusak.
 * - tool_loans.return_note: catatan/remarks kondisi saat dikembalikan.
 * - tools.kondisi: penanda kondisi unit saat ini (khusus tidak lengkap).
 */
return new class extends Migration
{
    /**
     * Tambah kolom kondisi pengembalian.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('tool_loans', function (Blueprint $table) {
            $table->string('return_condition', 20)->nullable()->after('returned_at');
            $table->text('return_note')->nullable()->after('return_condition');
        });

        Schema::table('tools', function (Blueprint $table) {
            $table->string('kondisi', 20)->default('lengkap')->after('status');
        });
    }

    /**
     * Hapus kolom kondisi pengembalian.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('tools', function (Blueprint $table) {
            $table->dropColumn('kondisi');
        });

        Schema::table('tool_loans', function (Blueprint $table) {
            $table->dropColumn(['return_condition', 'return_note']);
        });
    }
};
