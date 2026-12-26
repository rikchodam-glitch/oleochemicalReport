<?php

use App\Jobs\ProcessCmExcelImport;
use App\Models\CmEquipment;
use App\Models\CmReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Penjaga batas vibrasi Alarm 4.5 mm/s dan Danger 7.1 mm/s yang berlaku di
 * seluruh modul CM: chart Trend & Analisa, insight/proyeksi, Report &
 * Analysis, serta klasifikasi kondisi saat import Excel.
 */

test('config batas vibrasi memakai Alarm 4.5 dan Danger 7.1', function () {
    expect((float) config('cm.vibration_insight.thresholds.alarm'))->toBe(4.5)
        ->and((float) config('cm.vibration_insight.thresholds.danger'))->toBe(7.1)
        ->and((float) config('cm.high_vibration.threshold'))->toBe(4.5);
});

test('halaman detail equipment memakai batas Alarm 4.5 dan Danger 7.1 pada Trend & Analisa', function () {
    $this->seed();

    $admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $equipment = CmEquipment::create([
        'equipment_tag'  => 'TEST-BATAS01',
        'pt_location'    => 'PT-TEST',
        'plant'          => 'PLANT-1',
        'tipe_lubrikasi' => 'oli',
    ]);

    // NDEV Motor naik 30% dalam 59 hari; proyeksi menyentuh Danger 7.1
    // dihitung dari slope 1,5/59 = 0,02542 mm/s per hari:
    // ceil((7.1 - 6.5) / 0,02542) = 24 hari.
    foreach ([
        ['2026-01-01', 5.00, 'alarm'],
        ['2026-02-01', 5.75, 'alarm'],
        ['2026-03-01', 6.50, 'alarm'],
    ] as [$tanggal, $ndev, $kondisi]) {
        CmReading::create([
            'cm_equipment_id' => $equipment->id,
            'tanggal'         => $tanggal,
            'status'          => 'start',
            'kondisi'         => $kondisi,
            'ndev_motor'      => $ndev,
        ]);
    }

    $response = $this->actingAs($admin)->get('/cm/equipment/TEST-BATAS01?range=all');

    $response->assertOk()
        ->assertSee('Trend & Analisa', false)
        ->assertSee('Alarm 4.5', false)
        ->assertSee('Danger 7.1', false)
        ->assertSee('sebelum ~24 hari ke depan (proyeksi menyentuh batas Danger)', false);
});

test('klasifikasi kondisi saat import memakai batas config', function () {
    $equipment = CmEquipment::create([
        'equipment_tag' => 'TEST-BATAS02',
        'pt_location'   => 'PT-TEST',
        'plant'         => 'PLANT-1',
    ]);

    $job = new ProcessCmExcelImport('', 0, 0);
    $method = new ReflectionMethod(ProcessCmExcelImport::class, 'computeStatusCondition');
    $method->setAccessible(true);

    $kasus = [
        [4.49, 'good'],
        [4.50, 'alarm'],
        [7.10, 'alarm'],
        [7.11, 'danger'],
    ];

    foreach ($kasus as [$nilai, $harapan]) {
        $reading = CmReading::create([
            'cm_equipment_id' => $equipment->id,
            'tanggal'         => '2026-03-01',
            'status'          => 'start',
            'kondisi'         => 'good',
        ]);

        $method->invoke($job, $reading, ['NDEV Motor' => $nilai]);

        expect($reading->fresh()->kondisi)->toBe($harapan);
    }

    // Bila config diubah, klasifikasi ikut berubah (tidak hardcode).
    config([
        'cm.vibration_insight.thresholds.alarm'  => 6.0,
        'cm.vibration_insight.thresholds.danger' => 10.0,
    ]);

    $reading = CmReading::create([
        'cm_equipment_id' => $equipment->id,
        'tanggal'         => '2026-04-01',
        'status'          => 'start',
        'kondisi'         => 'good',
    ]);

    $method->invoke($job, $reading, ['NDEV Motor' => 7.5]);

    expect($reading->fresh()->kondisi)->toBe('alarm');
});
