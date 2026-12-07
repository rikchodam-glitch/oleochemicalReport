<?php

use App\Models\CmEquipment;
use App\Models\CmReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Report & Analysis harus memakai analisis dari reading yang dipilih,
 * bukan analisis lama dari reading lain. Catatan seperti "Vibration Min :
 * 13 mm/s" bukan kategori dan tidak boleh muncul sebagai grup.
 */
beforeEach(function () {
    $this->seed();
    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->equipment = CmEquipment::create([
        'equipment_tag'  => 'TEST-REPORT-01',
        'pt_location'    => 'PT. NPA',
        'plant'          => 'PLANT-1',
        'tipe_lubrikasi' => 'oli',
    ]);

    CmReading::create([
        'cm_equipment_id' => $this->equipment->id,
        'tanggal'         => '2026-04-22',
        'status'          => 'Start',
        'kondisi'         => 'alarm',
        'max_vibration'   => 5.60,
        'analysis'        => 'Vibration Min : 13 mm/s',
    ]);

    CmReading::create([
        'cm_equipment_id' => $this->equipment->id,
        'tanggal'         => '2026-12-03',
        'status'          => 'Start',
        'kondisi'         => 'alarm',
        'max_vibration'   => 4.87,
        'analysis'        => null,
    ]);

    $equipmentTypo = CmEquipment::create([
        'equipment_tag'  => 'TEST-REPORT-02',
        'pt_location'    => 'PT. NPA',
        'plant'          => 'PLANT-1',
        'tipe_lubrikasi' => 'oli',
    ]);

    CmReading::create([
        'cm_equipment_id' => $equipmentTypo->id,
        'tanggal'         => '2026-12-01',
        'status'          => 'Start',
        'kondisi'         => 'danger',
        'max_vibration'   => 6.10,
        'analysis'        => 'Cavitaton',
    ]);
});

test('equipment tanpa hasil analisa terbaru tidak ditampilkan dan analisis lama tidak dipakai', function () {
    $response = $this->actingAs($this->admin)
        ->get('/cm/report-analysis?tahun=2026');

    $response->assertOk()
        ->assertDontSee('Vibration Min', false)
        ->assertDontSee('Belum dianalisis')
        ->assertDontSee('TEST-REPORT-01');
});

test('typo Cavitaton digabung menjadi Cavitation', function () {
    $response = $this->actingAs($this->admin)
        ->get('/cm/report-analysis?tahun=2026');

    $response->assertOk()
        ->assertSee('Cavitation')
        ->assertDontSee('Cavitaton', false)
        ->assertSee('6.10 mm/s')
        ->assertSee('Plant PLANT-1');
});
