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
        'status_cm'       => true,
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
        'status_cm'       => true,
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

test('STOP diabaikan dan equipment yang sudah good hilang dari daftar', function () {
    $belumDiperbaiki = CmEquipment::create([
        'equipment_tag'  => 'TEST-REPORT-APRIL',
        'pt_location'    => 'PT. NPA',
        'plant'          => 'PLANT-1',
        'tipe_lubrikasi' => 'oli',
    ]);

    CmReading::create([
        'cm_equipment_id' => $belumDiperbaiki->id,
        'tanggal'         => '2026-04-10',
        'status'          => 'Start',
        'kondisi'         => 'danger',
        'max_vibration'   => 6.50,
        'analysis'        => 'Misalignment',
        'status_cm'       => true,
    ]);

    foreach (['2026-05-10', '2026-06-10', '2026-07-10', '2026-08-10', '2026-09-10', '2026-10-10', '2026-11-10'] as $tanggal) {
        CmReading::create([
            'cm_equipment_id' => $belumDiperbaiki->id,
            'tanggal'         => $tanggal,
            'status'          => 'Stop',
            'kondisi'         => 'danger',
            'max_vibration'   => 6.50,
            'analysis'        => null,
        ]);
    }

    $sudahDiperbaiki = CmEquipment::create([
        'equipment_tag'  => 'TEST-REPORT-CORRECTED',
        'pt_location'    => 'PT. NPA',
        'plant'          => 'PLANT-1',
        'tipe_lubrikasi' => 'oli',
    ]);

    CmReading::create([
        'cm_equipment_id' => $sudahDiperbaiki->id,
        'tanggal'         => '2026-04-10',
        'status'          => 'Start',
        'kondisi'         => 'danger',
        'max_vibration'   => 6.50,
        'analysis'        => 'Misalignment',
        'status_cm'       => true,
    ]);

    CmReading::create([
        'cm_equipment_id' => $sudahDiperbaiki->id,
        'tanggal'         => '2026-10-10',
        'status'          => 'Stop',
        'kondisi'         => 'danger',
        'max_vibration'   => 6.50,
        'analysis'        => null,
    ]);

    CmReading::create([
        'cm_equipment_id' => $sudahDiperbaiki->id,
        'tanggal'         => '2026-11-10',
        'status'          => 'Start',
        'kondisi'         => 'good',
        'max_vibration'   => 2.10,
        'analysis'        => 'Misalignment',
        'status_cm'       => true,
    ]);

    $response = $this->actingAs($this->admin)
        ->get('/cm/report-analysis?tahun=2026');

    $response->assertOk()
        ->assertSee('TEST-REPORT-APRIL')
        ->assertDontSee('TEST-REPORT-CORRECTED')
        ->assertSee('Apr-26');
});

test('report memakai Status CM, bukan reading Data AppSheet yang belum masuk Status CM', function () {
    $equipment = CmEquipment::create([
        'equipment_tag'  => 'TEST-REPORT-STATUSCM',
        'pt_location'    => 'PT. NPA',
        'plant'          => 'PLANT-1',
        'tipe_lubrikasi' => 'oli',
    ]);

    CmReading::create([
        'cm_equipment_id' => $equipment->id,
        'tanggal'         => '2026-11-12',
        'status'          => 'Start',
        'kondisi'         => 'alarm',
        'max_vibration'   => 6.00,
        'analysis'        => 'Unbalance',
        'status_cm'       => true,
    ]);

    // Reading baru dari Data AppSheet yang belum masuk sheet Status CM.
    CmReading::create([
        'cm_equipment_id' => $equipment->id,
        'tanggal'         => '2026-12-03',
        'status'          => 'Start',
        'kondisi'         => 'danger',
        'max_vibration'   => 9.00,
        'analysis'        => null,
        'status_cm'       => false,
    ]);

    $response = $this->actingAs($this->admin)
        ->get('/cm/report-analysis?tahun=2026');

    $response->assertOk()
        ->assertSee('TEST-REPORT-STATUSCM')
        ->assertSee('Unbalance')
        ->assertSee('Nov-26');
});
