<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        if (! Schema::hasTable('assets')) {
            return;
        }

        $sudah = [];

        foreach (DB::table('assets')->whereNotNull('equipment_type')->where('equipment_type', '!=', '')->pluck('equipment_type') as $nilai) {
            $bersih = trim((string) $nilai);

            if ($bersih === '') {
                continue;
            }

            $kunci = mb_strtolower($bersih);

            if (isset($sudah[$kunci])) {
                continue;
            }

            $sudah[$kunci] = true;

            DB::table('equipment_types')->insert([
                'name'       => $bersih,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_types');
    }
};
