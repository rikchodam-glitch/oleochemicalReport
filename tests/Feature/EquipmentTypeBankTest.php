<?php

use App\Models\Area;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Department;
use App\Models\EquipmentType;
use App\Models\FunctionalLocation;
use App\Models\SubArea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->company = Company::firstOrCreate(['code' => 'EQBT'], ['name' => 'PT Bank Equipment']);
    $this->dept    = Department::firstOrCreate(
        ['company_id' => $this->company->id, 'code' => 'DEQBT'],
        ['name' => 'Departemen Bank Equipment']
    );
    $this->area    = Area::firstOrCreate(
        ['department_id' => $this->dept->id, 'code' => 'AREQBT'],
        ['name' => 'Area Bank Equipment']
    );
    $this->subArea = SubArea::firstOrCreate(
        ['area_id' => $this->area->id, 'code' => 'SAEQBT'],
        ['name' => 'Sub Area Bank Equipment']
    );

    $this->funcloc = $this->subArea->fresh()->functionalLocation
        ?? FunctionalLocation::create([
            'code'          => 'EQBT-DEQBT-AREQBT-SAEQBT',
            'segment'       => 'SAEQBT',
            'name'          => 'Sub Area Bank Equipment',
            'level'         => FunctionalLocation::LEVEL_SECTION,
            'company_id'    => $this->company->id,
            'department_id' => $this->dept->id,
            'area_id'       => $this->area->id,
            'sub_area_id'   => $this->subArea->id,
            'is_active'     => true,
        ]);
});

test('halaman assets menampilkan tombol Equipment Type, popup bank, dan popup tambah asset', function () {
    Asset::create([
        'equipment_no'   => '20000001',
        'description'    => 'Pompa Bank',
        'tech_ident_no'  => 'BANK-PUMP-01',
        'equipment_type' => 'PUMP',
        'funcloc_id'     => $this->funcloc->id,
        'company_id'     => $this->company->id,
        'department_id'  => $this->dept->id,
        'area_id'        => $this->area->id,
        'sub_area_id'    => $this->subArea->id,
        'status'         => 'active',
        'data_source'    => 'manual',
    ]);

    $html = $this->actingAs($this->admin)
        ->get(route('assets.index'))
        ->assertOk()
        ->assertSee('data-buka-bank-equipment-type', false)
        ->assertSee('Equipment Type')
        ->assertSee('id="modal-bank-equipment-type"', false)
        ->assertSee('Bank Equipment Type')
        ->assertSee('id="cari-bank-equipment-type"', false)
        ->assertSee('id="form-bank-equipment-type"', false)
        ->assertSee(route('assets.equipment-types.store'), false)
        ->assertSee('id="modal-tambah-asset"', false)
        ->assertSee('data-buka-modal-tambah-asset', false)
        ->assertSee('data-form-asset-baru', false)
        ->assertSee(route('assets.store'), false)
        ->assertSee('type="hidden" name="equipment_type"', false)
        ->assertSee('Cari atau pilih Equipment Type...')
        ->assertSee('equipmentTypePicker', false)
        ->assertSee('data-nama="PUMP"', false)
        ->getContent();

    expect(substr_count($html, 'id="modal-tambah-asset"'))->toBe(1);

    // Field Equipment Type tidak lagi berupa input teks bebas.
    expect($html)->not->toContain('type="text" name="equipment_type"')
        ->and($html)->not->toContain('name="equipment_type" value="PUMP"');
});

test('Equipment Type dapat dibuat lewat bank dan duplikat ditolak tanpa membedakan huruf besar kecil', function () {
    $this->actingAs($this->admin)
        ->postJson(route('assets.equipment-types.store'), ['name' => '  Compressor  '])
        ->assertCreated()
        ->assertJsonPath('name', 'Compressor');

    expect(EquipmentType::query()->count())->toBe(1)
        ->and(EquipmentType::firstOrFail()->name)->toBe('Compressor');

    $this->actingAs($this->admin)
        ->postJson(route('assets.equipment-types.store'), ['name' => ' compressor '])
        ->assertStatus(422)
        ->assertJsonValidationErrors('name');

    expect(EquipmentType::query()->count())->toBe(1);

    $this->actingAs($this->admin)
        ->post(route('assets.equipment-types.store'), ['name' => 'FAN'])
        ->assertRedirect(route('assets.index'))
        ->assertSessionHas('success')
        ->assertSessionHas('buka_modal_bank_equipment_type', true);

    expect(EquipmentType::where('name', 'FAN')->exists())->toBeTrue();

    $this->actingAs($this->admin)
        ->get(route('assets.index'))
        ->assertOk()
        ->assertSee('data-nama="Compressor"', false)
        ->assertSee('data-nama="FAN"', false);
});

test('asset menyimpan equipment type dari bank dan nama kanonik dipakai saat beda huruf', function () {
    EquipmentType::create(['name' => 'PUMP']);

    $this->actingAs($this->admin)
        ->post(route('assets.store'), [
            '_form'          => 'tambah-asset',
            'description'    => 'Pompa dari bank',
            'tech_ident_no'  => 'BANK-PUMP-02',
            'equipment_type' => 'pump',
            'funcloc_id'     => $this->funcloc->id,
            'status'         => 'active',
        ])
        ->assertRedirect(route('assets.index'))
        ->assertSessionHas('success');

    $asset = Asset::where('tech_ident_no', 'BANK-PUMP-02')->firstOrFail();

    expect($asset->equipment_type)->toBe('PUMP')
        ->and(EquipmentType::query()->count())->toBe(1);

    // Tipe baru dari request tetap masuk bank tanpa dobel.
    $this->actingAs($this->admin)
        ->post(route('assets.store'), [
            '_form'          => 'tambah-asset',
            'description'    => 'Kompresor baru',
            'tech_ident_no'  => 'BANK-COMP-01',
            'equipment_type' => 'COMPRESSOR',
            'funcloc_id'     => $this->funcloc->id,
            'status'         => 'active',
        ])
        ->assertRedirect(route('assets.index'));

    expect(EquipmentType::where('name', 'COMPRESSOR')->exists())->toBeTrue()
        ->and(EquipmentType::query()->count())->toBe(2);
});

test('form edit asset memakai pemilih Equipment Type dari bank', function () {
    EquipmentType::create(['name' => 'PUMP']);

    $asset = Asset::create([
        'equipment_no'   => '20000002',
        'description'    => 'Pompa Edit Bank',
        'tech_ident_no'  => 'BANK-PUMP-03',
        'equipment_type' => 'PUMP',
        'funcloc_id'     => $this->funcloc->id,
        'company_id'     => $this->company->id,
        'department_id'  => $this->dept->id,
        'area_id'        => $this->area->id,
        'sub_area_id'    => $this->subArea->id,
        'status'         => 'active',
        'data_source'    => 'manual',
    ]);

    $html = $this->actingAs($this->admin)
        ->get(route('assets.edit', $asset))
        ->assertOk()
        ->assertSee('equipmentTypePicker', false)
        ->assertSee('type="hidden" name="equipment_type"', false)
        ->assertSee('Cari atau pilih Equipment Type...')
        ->assertSee('id="modal-bank-equipment-type"', false)
        ->getContent();

    expect($html)->toContain('value="PUMP"')
        ->and($html)->not->toContain('type="text" name="equipment_type"');
});

test('sinkronisasi bank dari assets tidak membuat duplikat beda huruf besar kecil', function () {
    foreach (['pump', 'PUMP', 'Motor'] as $urutan => $tipe) {
        Asset::create([
            'equipment_no'   => '2000001' . $urutan,
            'description'    => 'Asset Tipe ' . $tipe,
            'tech_ident_no'  => 'BANK-TIPE-' . $urutan,
            'equipment_type' => $tipe,
            'funcloc_id'     => $this->funcloc->id,
            'status'         => 'active',
            'data_source'    => 'manual',
        ]);
    }

    $daftar = EquipmentType::daftarTersinkron();

    expect($daftar)->toHaveCount(2)
        ->and($daftar->map(fn ($nama) => mb_strtolower($nama))->sort()->values()->all())
        ->toBe(['motor', 'pump']);
});
