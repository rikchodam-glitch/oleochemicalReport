<?php

use App\Models\CmEquipment;
use App\Models\CmFinding;
use App\Models\CmMonthlyTracking;
use App\Models\CmReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

uses(RefreshDatabase::class);

/**
 * Penjaga export modul CM: gaya Excel standar (blok judul baris 1-3, header
 * baris 4), filter rentang tanggal, filter halaman, dan nama berkas.
 */

/**
 * Muat isi unduhan xlsx menjadi Spreadsheet.
 *
 * @param  string  $isi  Isi berkas xlsx
 */
function cmBacaExport(string $isi): Spreadsheet
{
    $path = tempnam(sys_get_temp_dir(), 'cm-export-') . '.xlsx';
    file_put_contents($path, $isi);

    $spreadsheet = IOFactory::load($path);
    unlink($path);

    return $spreadsheet;
}

beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->eqA = CmEquipment::create([
        'equipment_tag'  => 'EXP-A',
        'pt_location'    => 'PT-A',
        'plant'          => 'PLANT-1',
        'tipe_lubrikasi' => 'oli',
        'is_active'      => true,
    ]);

    $this->eqB = CmEquipment::create([
        'equipment_tag'  => 'EXP-B',
        'pt_location'    => 'PT-B',
        'plant'          => 'PLANT-1',
        'tipe_lubrikasi' => 'oli',
        'is_active'      => true,
    ]);

    $this->eqC = CmEquipment::create([
        'equipment_tag'  => 'EXP-C',
        'pt_location'    => 'PT-A',
        'plant'          => 'PLANT-1',
        'tipe_lubrikasi' => 'oli',
        'is_active'      => true,
    ]);

    $this->eqD = CmEquipment::create([
        'equipment_tag'  => 'EXP-D',
        'pt_location'    => 'PT-A',
        'plant'          => 'PLANT-1',
        'tipe_lubrikasi' => 'oli',
        'is_active'      => true,
    ]);

    // Reading dalam rentang dan di luar rentang.
    CmReading::create([
        'cm_equipment_id' => $this->eqA->id,
        'tanggal'         => '2026-01-10',
        'status'          => 'start',
        'kondisi'         => 'alarm',
        'ndev_motor'      => 5.00,
    ]);
    CmReading::create([
        'cm_equipment_id' => $this->eqA->id,
        'tanggal'         => '2026-02-10',
        'status'          => 'start',
        'kondisi'         => 'danger',
        'ndev_motor'      => 7.50,
        'max_vibration'   => 7.50,
        'analysis'        => 'Unbalance',
        'status_cm'       => true,
    ]);
    CmReading::create([
        'cm_equipment_id' => $this->eqB->id,
        'tanggal'         => '2026-02-15',
        'status'          => 'start',
        'kondisi'         => 'alarm',
        'ndev_motor'      => 5.50,
        'max_vibration'   => 5.50,
        'analysis'        => 'Misalignment',
        'status_cm'       => true,
    ]);
    CmReading::create([
        'cm_equipment_id' => $this->eqC->id,
        'tanggal'         => '2025-12-01',
        'status'          => 'start',
        'kondisi'         => 'danger',
        'ndev_motor'      => 8.00,
        'max_vibration'   => 8.00,
        'analysis'        => 'Unbalance',
        'status_cm'       => true,
    ]);
    CmReading::create([
        'cm_equipment_id' => $this->eqD->id,
        'tanggal'         => '2026-03-10',
        'status'          => 'start',
        'kondisi'         => 'good',
        'ndev_motor'      => 2.00,
    ]);

    CmFinding::create([
        'cm_equipment_id' => $this->eqA->id,
        'kode_finding'    => 'EXP-F1',
        'severity'        => 'high',
        'kategori'        => 'High Vibration',
        'deskripsi'       => 'Vibrasi tinggi bearing pompa.',
        'status'          => 'open',
        'pic'             => 'Mechanic',
        'tanggal_temuan'  => '2026-02-10',
        'hari_open'       => 5,
    ]);
    CmFinding::create([
        'cm_equipment_id' => $this->eqA->id,
        'kode_finding'    => 'EXP-F2',
        'severity'        => 'low',
        'kategori'        => 'Housekeeping',
        'deskripsi'       => 'Area kotor.',
        'status'          => 'closed',
        'pic'             => 'Electric',
        'tanggal_temuan'  => '2026-01-05',
        'hari_open'       => 0,
    ]);
    CmFinding::create([
        'cm_equipment_id' => $this->eqB->id,
        'kode_finding'    => 'EXP-F3',
        'severity'        => 'high',
        'kategori'        => 'High Vibration',
        'deskripsi'       => 'Vibrasi tinggi bearing pompa B.',
        'status'          => 'open',
        'pic'             => 'Mechanic',
        'tanggal_temuan'  => '2026-02-20',
        'hari_open'       => 2,
    ]);

    foreach ([1, 2, 3] as $bulan) {
        CmMonthlyTracking::create([
            'cm_equipment_id' => $this->eqA->id,
            'tahun'           => 2026,
            'bulan'           => $bulan,
            'status'          => 'sudah',
        ]);
    }
    CmMonthlyTracking::create([
        'cm_equipment_id' => $this->eqB->id,
        'tahun'           => 2026,
        'bulan'           => 2,
        'status'          => 'belum',
    ]);
});

test('export readings mengikuti rentang tanggal, PT, status, dan bergaya standar', function () {
    $response = $this->actingAs($this->admin)->get(route('cm.export-readings', [
        'pt'        => 'PT-A',
        'date_from' => '2026-01-01',
        'date_to'   => '2026-02-28',
    ]));

    $response->assertOk();
    expect((string) $response->headers->get('content-disposition'))->toContain('cm-readings-');

    $spreadsheet = cmBacaExport($response->streamedContent());
    $sheet = $spreadsheet->getActiveSheet();

    expect((string) $sheet->getCell('A1')->getValue())->toContain('CM READINGS')
        ->and((string) $sheet->getCell('A3')->getValue())->toContain('Jumlah: 2 reading')
        ->and((string) $sheet->getCell('A4')->getValue())->toBe('Equipment Tag')
        ->and((string) $sheet->getCell('C4')->getValue())->toBe('Tanggal')
        // Baris 5 = reading terbaru dalam rentang (2026-02-10).
        ->and((string) $sheet->getCell('A5')->getValue())->toBe('EXP-A')
        ->and((string) $sheet->getCell('C5')->getValue())->toBe('2026-02-10')
        ->and((string) $sheet->getCell('A6')->getValue())->toBe('EXP-A')
        ->and((string) $sheet->getCell('C6')->getValue())->toBe('2026-01-10')
        // Reading Maret (EXP-D) di luar rentang tidak ikut.
        ->and((string) $sheet->getCell('A7')->getValue())->toBe('');

    // Filter status array kondisi reading.
    $response = $this->actingAs($this->admin)->get(route('cm.export-readings', [
        'pt'     => 'PT-A',
        'status' => ['alarm'],
    ]));
    $spreadsheet = cmBacaExport($response->streamedContent());
    $sheet = $spreadsheet->getActiveSheet();

    expect((string) $sheet->getCell('A3')->getValue())->toContain('Jumlah: 1 reading')
        ->and((string) $sheet->getCell('E5')->getValue())->toBe('alarm');
});

test('export readings menukar rentang tanggal yang terbalik', function () {
    $response = $this->actingAs($this->admin)->get(route('cm.export-readings', [
        'pt'        => 'PT-A',
        'date_from' => '2026-02-28',
        'date_to'   => '2026-01-01',
    ]));

    $response->assertOk();
    $sheet = cmBacaExport($response->streamedContent())->getActiveSheet();

    expect((string) $sheet->getCell('A3')->getValue())->toContain('Jumlah: 2 reading')
        ->and((string) $sheet->getCell('C5')->getValue())->toBe('2026-02-10');
});

test('export findings mengikuti rentang tanggal temuan, filter halaman, dan pencarian', function () {
    $response = $this->actingAs($this->admin)->get(route('cm.export-findings', [
        'pt'        => 'PT-A',
        'status'    => 'open',
        'pic'       => 'Mechanic',
        'severity'  => 'high',
        'search'    => 'bearing',
        'date_from' => '2026-02-01',
        'date_to'   => '2026-02-28',
    ]));

    $response->assertOk();
    expect((string) $response->headers->get('content-disposition'))->toContain('cm-findings-');

    $spreadsheet = cmBacaExport($response->streamedContent());
    $sheet = $spreadsheet->getActiveSheet();

    expect((string) $sheet->getCell('A1')->getValue())->toContain('FINDING CM')
        ->and((string) $sheet->getCell('A3')->getValue())->toContain('Jumlah: 1 finding')
        ->and((string) $sheet->getCell('A4')->getValue())->toBe('Equipment Tag')
        ->and((string) $sheet->getCell('C4')->getValue())->toBe('Tanggal Temuan')
        ->and((string) $sheet->getCell('A5')->getValue())->toBe('EXP-A')
        ->and((string) $sheet->getCell('C5')->getValue())->toBe('2026-02-10')
        ->and((string) $sheet->getCell('F5')->getValue())->toBe('Vibrasi tinggi bearing pompa.')
        ->and((string) $sheet->getCell('A6')->getValue())->toBe('');

    // Tanpa rentang tanggal: semua finding PT-A (EXP-F1 dan EXP-F2), bukan PT-B.
    $response = $this->actingAs($this->admin)->get(route('cm.export-findings', ['pt' => 'PT-A']));
    $sheet = cmBacaExport($response->streamedContent())->getActiveSheet();

    expect((string) $sheet->getCell('A3')->getValue())->toContain('Jumlah: 2 finding');
});

test('export monitoring mengikuti tahun, PT, dan rentang bulan', function () {
    $response = $this->actingAs($this->admin)->get(route('cm.export-monitoring', [
        'tahun'        => 2026,
        'pt'           => 'PT-A',
        'bulan_dari'   => 2,
        'bulan_sampai' => 3,
    ]));

    $response->assertOk();
    expect((string) $response->headers->get('content-disposition'))->toContain('cm-monitoring-');

    $spreadsheet = cmBacaExport($response->streamedContent());
    $sheet = $spreadsheet->getActiveSheet();

    expect((string) $sheet->getCell('A1')->getValue())->toContain('CM MONITORING')
        ->and((string) $sheet->getCell('A3')->getValue())->toContain('Jumlah: 2 baris')
        ->and((string) $sheet->getCell('A4')->getValue())->toBe('Equipment Tag')
        ->and((string) $sheet->getCell('D4')->getValue())->toBe('Bulan')
        // Urut bulan desc: Maret lalu Februari, hanya EXP-A.
        ->and((string) $sheet->getCell('A5')->getValue())->toBe('EXP-A')
        ->and((int) $sheet->getCell('E5')->getValue())->toBe(3)
        ->and((int) $sheet->getCell('E6')->getValue())->toBe(2)
        ->and((string) $sheet->getCell('A7')->getValue())->toBe('');
});

test('export analisa vibrasi memakai dua sheet bergaya standar dan mengikuti rentang tanggal', function () {
    $response = $this->actingAs($this->admin)->get(route('cm.export-analysis', [
        'tahun'     => 2026,
        'date_from' => '2026-02-01',
        'date_to'   => '2026-02-28',
    ]));

    $response->assertOk();
    expect((string) $response->headers->get('content-disposition'))->toContain('analisa-vibrasi-');

    $spreadsheet = cmBacaExport($response->streamedContent());

    expect($spreadsheet->getSheetCount())->toBe(2)
        ->and($spreadsheet->getSheetByName('Ranking Bulanan'))->not->toBeNull();

    $sheet1 = $spreadsheet->getSheetByName('Per PT');
    expect((string) $sheet1->getCell('A1')->getValue())->toContain('ANALISA VIBRASI')
        ->and((string) $sheet1->getCell('A3')->getValue())->toContain('Bagian: Per PT')
        ->and((string) $sheet1->getCell('A4')->getValue())->toBe('PT');

    $baris = $sheet1->rangeToArray('A5:H7');
    $tags = array_map(fn ($row) => (string) $row[2], $baris);
    expect($tags)->toContain('EXP-A')
        ->and($tags)->toContain('EXP-B')
        ->and($tags)->not->toContain('EXP-C');

    $sheet2 = $spreadsheet->getSheetByName('Ranking Bulanan');
    expect((string) $sheet2->getCell('A1')->getValue())->toContain('ANALISA VIBRASI')
        ->and((string) $sheet2->getCell('A3')->getValue())->toContain('Bagian: Ranking Bulanan')
        ->and((string) $sheet2->getCell('A4')->getValue())->toBe('Rank')
        ->and((string) $sheet2->getCell('B4')->getValue())->toBe('Kategori');
});
