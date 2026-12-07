<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cm_readings', function (Blueprint $table) {
            $table->boolean('status_cm')->default(false)->after('analysis')->index();
        });
    }

    public function down(): void
    {
        Schema::table('cm_readings', function (Blueprint $table) {
            $table->dropIndex(['status_cm']);
            $table->dropColumn('status_cm');
        });
    }
};
