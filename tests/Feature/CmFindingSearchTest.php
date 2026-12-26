<?php

use App\Models\CmEquipment;
use App\Models\CmFinding;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Penjaga pencarian pintar dan filter lengkap halaman Finding CM:
 * pencarian multi-kata (AND antar kata lintas kolom/relasi), filter PT,
 * status, PIC, severity, dropdown saran, dan endpoint saran.
 */
beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->equipment = CmEquipment::create([
        'equipment_tag'  => 'TEST-SEARCH01',
        'pt_location'    => 'PT-SEARCH',
        'plant'          => 'PLANT-1',
        'tipe_lubrikasi' => 'oli',
    ]);

    $this->findingMotor = CmFinding::create([
        'cm_equipment_id' => $this->equipment->id,
        'kode_finding'    => 'FS-001',
        'severity'        => 'high',
        'kategori'        => 'High Vibration',
        'deskripsi'       => 'Vibrasi tinggi di motor DE.',
        'remark'          => 'Perlu cek alignment.',
        'status'          => 'open',
        'pic'             => 'Mechanic',
        'tanggal_temuan'  => '2026-11-10',
        'hari_open'       => 3,
    ]);

    $this->findingKabel = CmFinding::create([
        'cm_equipment_id' => $this->equipment->id,
        'kode_finding'    => 'FS-002',
        'severity'        => 'medium',
        'kategori'        => 'Electrical',
        'deskripsi'       => 'Kabel motor perlu dicek.',
        'status'          => 'open',
        'pic'             => 'Electric',
        'tanggal_temuan'  => '2026-11-09',
        'hari_open'       => 4,
    ]);

    $this->findingKotor = CmFinding::create([
        'cm_equipment_id' => $this->equipment->id,
        'kode_finding'    => 'FS-003',
        'severity'        => 'low',
        'kategori'        => 'Housekeeping',
        'deskripsi'       => 'Area sekitar pompa kotor.',
        'status'          => 'closed',
        'pic'             => null,
        'tanggal_temuan'  => '2026-11-08',
        'hari_open'       => 0,
    ]);
});

test('pencarian finding memakai AND antar kata lintas kolom dan relasi', function () {
    $response = $this->actingAs($this->admin)->get('/cm/findings?search=' . urlencode('TEST-SEARCH01 Mechanic'));

    $response->assertOk()
        ->assertSee('FS-001')
        ->assertDontSee('FS-002')
        ->assertDontSee('FS-003');

    $response = $this->actingAs($this->admin)->get('/cm/findings?search=' . urlencode('kabel motor'));

    $response->assertOk()
        ->assertSee('FS-002')
        ->assertDontSee('FS-001')
        ->assertDontSee('FS-003');
});

test('filter severity menyaring finding sesuai tingkat severity', function () {
    $response = $this->actingAs($this->admin)->get('/cm/findings?severity=high');

    $response->assertOk()
        ->assertSee('FS-001')
        ->assertDontSee('FS-002')
        ->assertDontSee('FS-003');

    // Filter severity digabung dengan kata kunci juga harus bekerja.
    $response = $this->actingAs($this->admin)->get('/cm/findings?severity=medium&search=kabel');

    $response->assertOk()
        ->assertSee('FS-002')
        ->assertDontSee('FS-001');
});

test('halaman finding memuat kotak pencarian pintar dan form filter dengan hidden search', function () {
    $response = $this->actingAs($this->admin)->get('/cm/findings?search=vibrasi');

    $response->assertOk()
        ->assertSee('id="searchFinding"', false)
        ->assertSee('pencarianEntitas(', false)
        ->assertSee('name="severity"', false)
        ->assertSee('Filter aktif:', false);
});

test('endpoint saran finding mengembalikan kelompok finding dan PIC', function () {
    $response = $this->actingAs($this->admin)->getJson('/cm/findings/cari?q=Mechanic');

    $response->assertOk()
        ->assertJsonPath('total', 1);

    $kelompok = collect($response->json('kelompok'));
    $tipe = $kelompok->pluck('tipe')->all();

    expect($tipe)->toContain('finding')
        ->and($tipe)->toContain('pic');

    $grupPic = $kelompok->firstWhere('tipe', 'pic');
    expect($grupPic['items'][0]['url'])->toBe(route('cm.findings', ['pic' => 'Mechanic']));

    $grupFinding = $kelompok->firstWhere('tipe', 'finding');
    expect($grupFinding['items'][0]['url'])->toBe(route('cm.findings.show', 'FS-001'));
});

test('endpoint saran finding mengembalikan kosong untuk kata kunci pendek', function () {
    $response = $this->actingAs($this->admin)->getJson('/cm/findings/cari?q=m');

    $response->assertOk()
        ->assertJsonPath('total', 0)
        ->assertJsonPath('kelompok', []);
});

test('permintaan AJAX finding mengembalikan potongan daftar sesuai pencarian', function () {
    $response = $this->actingAs($this->admin)->get('/cm/findings?search=kabel&ajax=1');

    $response->assertOk()
        ->assertSee('FS-002')
        ->assertDontSee('FS-001')
        ->assertDontSee('FS-003');
});
