<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tool_kelengkapans', function (Blueprint $table) {
            $table->string('kondisi', 30)->default('lengkap')->after('nama');
        });
    }

    public function down(): void
    {
        Schema::table('tool_kelengkapans', function (Blueprint $table) {
            $table->dropColumn('kondisi');
        });
    }
};
