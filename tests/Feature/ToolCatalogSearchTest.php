<?php

use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolGroup;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Master kelompok/lokasi alat dan pencarian pintar Management Tools.
 */
beforeEach(function () {
    $this->seed();
    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->lokasi = ToolLocation::create(['name' => 'Workshop']);
    $this->rak    = ToolRack::create(['tool_location_id' => $this->lokasi->id, 'name' => 'Rak A']);
    $this->grup   = ToolGroup::create(['name' => 'Bor Batrai']);

    $this->alat = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Bor Batrai',
        'code'          => 'BRBT001',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);
});

test('halaman kelompok dan lokasi dapat dibuka tanpa jenis', function () {
    $this->actingAs($this->admin)
        ->get(route('tools.catalog.index'))
        ->assertOk()
        ->assertSee('Kelompok & Lemari')
        ->assertSee('Bor Batrai')
        ->assertSee('cari-kelompok', false)
        ->assertSee('data-buka-kelompok', false)
        ->assertSee('data-lemari-card', false)
        ->assertSee('data-rak-card', false)
        ->assertSee('data-cari-lemari', false)
        ->assertSee('BRBT001')
        ->assertDontSee('Jenis');
});

test('kelompok dapat dikelola tanpa mengubah nama unit', function () {
    $this->actingAs($this->admin)->post(route('tools.groups.store'), [
        'name' => 'Kunci Pas',
    ])->assertRedirect();

    $grupBaru = ToolGroup::where('name', 'Kunci Pas')->firstOrFail();

    $this->actingAs($this->admin)->put(route('tools.groups.update', $this->grup->id), [
        'name' => 'Bor Batrai 18V',
    ])->assertRedirect();

    expect($this->alat->fresh()->name)->toBe('Bor Batrai')
        ->and($grupBaru->name)->toBe('Kunci Pas');
});

test('kelompok yang masih dipakai tidak dapat dihapus', function () {
    $this->actingAs($this->admin)->delete(route('tools.groups.destroy', $this->grup->id))
        ->assertSessionHasErrors('kelompok');

    expect(ToolGroup::whereKey($this->grup->id)->exists())->toBeTrue();
});

test('form alat memakai kelompok', function () {
    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('Bor Batrai')
        ->assertSee('BRBT001');

    $this->actingAs($this->admin)->post(route('tools.items.store'), [
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Bor Batrai Unit 2',
        'code'          => 'BRBT002',
        'status'        => Tool::STATUS_TERSEDIA,
    ])->assertRedirect();

    expect(Tool::where('code', 'BRBT002')->firstOrFail()->name)->toBe('Bor Batrai Unit 2');
});

test('pencarian dan saran menemukan kelompok, lokasi, rak, dan unit', function () {
    $this->actingAs($this->admin)
        ->getJson(route('tools.cari', ['q' => 'bor']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonFragment(['judul' => 'Bor Batrai'])
        ->assertJsonFragment(['subjudul' => 'BRBT001']);
});

test('pencarian menemukan alat melalui deskripsi', function () {
    $this->alat->update(['note' => 'Dipakai untuk mengencangkan baut kayu']);

    $this->actingAs($this->admin)
        ->get(route('tools.index', ['search' => 'baut kayu']))
        ->assertOk()
        ->assertSee('BRBT001');

    $this->actingAs($this->admin)
        ->getJson(route('tools.cari', ['q' => 'baut kayu']))
        ->assertOk()
        ->assertJsonFragment(['subjudul' => 'BRBT001']);
});

test('pencarian menemukan alat melalui daftar kelengkapan', function () {
    $alatLain = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Bor Batrai Cadangan',
        'code'          => 'BRBT002',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $this->alat->kelengkapans()->createMany([
        ['nama' => 'Mata Bor'],
        ['nama' => 'Charger 20V'],
    ]);
    $alatLain->kelengkapans()->create(['nama' => 'Kunci Pas']);

    $this->actingAs($this->admin)
        ->get(route('tools.index', ['search' => 'mata bor']))
        ->assertOk()
        ->assertSee('BRBT001')
        ->assertDontSee('BRBT002');

    $this->actingAs($this->admin)
        ->get(route('tools.index', ['search' => 'charger']))
        ->assertOk()
        ->assertSee('BRBT001')
        ->assertDontSee('BRBT002');

    $this->actingAs($this->admin)
        ->get(route('tools.index', ['search' => 'kunci pas']))
        ->assertOk()
        ->assertSee('BRBT002')
        ->assertDontSee('BRBT001');

    // Multi-kata boleh cocok di item kelengkapan yang berbeda pada alat yang sama.
    $this->actingAs($this->admin)
        ->get(route('tools.index', ['search' => 'mata charger']))
        ->assertOk()
        ->assertSee('BRBT001')
        ->assertDontSee('BRBT002');

    $this->actingAs($this->admin)
        ->getJson(route('tools.cari', ['q' => 'mata bor']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonFragment(['subjudul' => 'BRBT001'])
        ->assertJsonFragment(['url' => route('alat.show', $this->alat)]);

    $this->actingAs($this->admin)
        ->getJson(route('tools.cari', ['q' => 'kunci pas']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonFragment(['subjudul' => 'BRBT002'])
        ->assertJsonFragment(['url' => route('alat.show', $alatLain)]);

    expect(Tool::query()->cari('mata bor')->pluck('id')->all())->toBe([$this->alat->id]);
});

test('teknisi dapat memakai endpoint saran management tools', function () {
    $teknisi = Technician::create([
        'name'        => 'Teknisi Cari',
        'nik'         => 'CRI001',
        'status'      => 'active',
        'telegram_id' => '12001',
    ]);

    $akun = User::create([
        'name'          => 'Akun Cari',
        'email'         => 'cari@oleochemical.pro',
        'password'      => bcrypt('rahasia'),
        'role'          => 'mekanik',
        'technician_id' => $teknisi->id,
    ]);

    $this->actingAs($akun)
        ->getJson(route('tools.cari', ['q' => 'rak a']))
        ->assertOk()
        ->assertJsonFragment(['judul' => 'Rak A']);
});
