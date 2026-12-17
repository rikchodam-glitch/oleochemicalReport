<?php

use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolKelengkapan;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $lokasi = ToolLocation::create(['name' => 'Lemari Kelengkapan']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak 1']);

    $this->alat = Tool::create([
        'tool_rack_id' => $rak->id,
        'name'         => 'Bor Kelengkapan',
        'code'         => 'KLG001',
        'status'       => Tool::STATUS_TERSEDIA,
    ]);
});

test('administrator dapat menambah, mengedit, dan menghapus kelengkapan alat', function () {
    $this->actingAs($this->admin)
        ->post(route('tools.kelengkapan.store', $this->alat), [
            'nama'       => 'Mata Bor',
            'keterangan' => 'Ukuran 8 mm',
        ])
        ->assertRedirect();

    $item = ToolKelengkapan::firstOrFail();

    expect($item->tool_id)->toBe($this->alat->id)
        ->and($item->nama)->toBe('Mata Bor')
        ->and($item->keterangan)->toBe('Ukuran 8 mm');

    $this->actingAs($this->admin)
        ->get(route('alat.show', $this->alat))
        ->assertOk()
        ->assertSee('Kelengkapan')
        ->assertSee('Mata Bor')
        ->assertSee('Ukuran 8 mm')
        ->assertSee('Tambah Kelengkapan')
        ->assertSee('tombol-edit-kelengkapan', false);

    $this->actingAs($this->admin)
        ->put(route('tools.kelengkapan.update', $item), [
            'nama'       => 'Mata Bor Set',
            'keterangan' => 'Ukuran 8-10 mm',
        ])
        ->assertRedirect();

    expect($item->fresh()->nama)->toBe('Mata Bor Set')
        ->and($item->fresh()->keterangan)->toBe('Ukuran 8-10 mm');

    $this->actingAs($this->admin)
        ->delete(route('tools.kelengkapan.destroy', $item))
        ->assertRedirect();

    expect(ToolKelengkapan::query()->count())->toBe(0);

    $this->actingAs($this->admin)
        ->get(route('alat.show', $this->alat))
        ->assertOk()
        ->assertSee('Belum ada data kelengkapan.');
});

test('nama kelengkapan wajib diisi', function () {
    $this->actingAs($this->admin)
        ->post(route('tools.kelengkapan.store', $this->alat), [
            'nama'       => '',
            'keterangan' => 'Tanpa nama',
        ])
        ->assertSessionHasErrors('nama');

    expect(ToolKelengkapan::query()->count())->toBe(0);
});

test('teknisi dapat melihat kelengkapan tetapi tidak dapat mengubahnya', function () {
    $teknisi = Technician::create([
        'name'   => 'Teknisi Kelengkapan',
        'nik'    => 'KLG-TK-1',
        'status' => 'active',
    ]);

    $akun = User::create([
        'name'          => 'Akun Teknisi Kelengkapan',
        'email'         => 'teknisi-kelengkapan@oleochemical.pro',
        'password'      => bcrypt('rahasia'),
        'role'          => 'mekanik',
        'technician_id' => $teknisi->id,
    ]);

    $item = $this->alat->kelengkapans()->create([
        'nama'       => 'Charger',
        'keterangan' => '20V',
    ]);

    $this->actingAs($akun)
        ->get(route('alat.show', $this->alat))
        ->assertOk()
        ->assertSee('Kelengkapan')
        ->assertSee('Charger')
        ->assertSee('20V')
        ->assertDontSee('Tambah Kelengkapan')
        ->assertDontSee('tombol-edit-kelengkapan', false);

    $this->actingAs($akun)
        ->post(route('tools.kelengkapan.store', $this->alat), [
            'nama' => 'Tidak Boleh',
        ])
        ->assertForbidden();

    $this->actingAs($akun)
        ->delete(route('tools.kelengkapan.destroy', $item))
        ->assertForbidden();

    expect(ToolKelengkapan::query()->count())->toBe(1);
});
