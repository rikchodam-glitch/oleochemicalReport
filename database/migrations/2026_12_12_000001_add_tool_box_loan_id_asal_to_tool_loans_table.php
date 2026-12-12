<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tool_loans', function (Blueprint $table) {
            $table->foreignId('tool_box_loan_id_asal')
                ->nullable()
                ->after('tool_box_loan_id')
                ->constrained('tool_box_loans')
                ->nullOnDelete();
        });

        DB::table('tool_loans')
            ->whereNotNull('tool_box_loan_id')
            ->update(['tool_box_loan_id_asal' => DB::raw('tool_box_loan_id')]);
    }

    public function down(): void
    {
        Schema::table('tool_loans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tool_box_loan_id_asal');
        });
    }
};
