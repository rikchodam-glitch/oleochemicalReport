<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tools')
            ->where('status', 'tersedia')
            ->where('kondisi', 'tidak_lengkap')
            ->update(['status' => 'tidak_lengkap']);
    }

    public function down(): void
    {
        DB::table('tools')
            ->where('status', 'tidak_lengkap')
            ->update(['status' => 'tersedia', 'kondisi' => 'tidak_lengkap']);
    }
};
