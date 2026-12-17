<?php

use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolGroup;
use App\Models\ToolLoan;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Halaman admin Management Tools: master lokasi/rak/alat, foto, dan aturan
 * hapus. Transaksi peminjaman diuji terpisah di ToolLendingTest.
 */
beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    Storage::fake('public');
});

test('halaman management tools dapat dibuka administrator', function () {
    $this->actingAs($this->admin)->get(route('tools.index'))->assertOk()->assertSee('Management Tools');
    $this->actingAs($this->admin)->get(route('tools.locations.index'))->assertOk()->assertSee('Lemari & Rak');
    $this->actingAs($this->admin)->get(route('tools.loans.index'))->assertOk()->assertSee('Riwayat Peminjaman');
    $this->actingAs($this->admin)->get(route('tools.checkout.index'))->assertOk()->assertSee('Checkout');
    $this->actingAs($this->admin)->get(route('tools.keepers.index'))->assertOk()->assertSee('Tool Keeper')->assertSee('data-buka-keeper', false);
});

test('halaman tools box lama dan pilihan box di checkout sudah dihapus', function () {
    $this->actingAs($this->admin)->get('/tools/box')->assertNotFound();

    expect(\Illuminate\Support\Facades\Route::has('tools.boxes.index'))->toBeFalse()
        ->and(\Illuminate\Support\Facades\Route::has('tools.boxes.store'))->toBeFalse()
        ->and(\Illuminate\Support\Facades\Route::has('tools.boxes.pinjam'))->toBeFalse()
        ->and(\Illuminate\Support\Facades\Route::has('tools.checkout.box'))->toBeFalse();

    $this->actingAs($this->admin)
        ->get(route('tools.checkout.index'))
        ->assertOk()
        ->assertSee('Isi Checkout')
        ->assertDontSee('Tambah Box')
        ->assertDontSee('Pilih Tools Box')
        ->assertDontSee('Kelola Tools Box');
});

test('menu management tools menggabungkan setting dan riwayat', function () {
    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('Dashboard Tools')
        ->assertSee('Checkout')
        ->assertSee('Setting')
        ->assertSee('Riwayat')
        ->assertDontSee('Tools Box');

    $this->actingAs($this->admin)
        ->get(route('tools.catalog.index'))
        ->assertOk()
        ->assertSee('Kelompok & Lemari')
        ->assertSee('Kelompok')
        ->assertSee('Lemari & Rak')
        ->assertSee('Tool Keeper')
        ->assertDontSee('Tools Box');

    $this->actingAs($this->admin)
        ->get(route('tools.locations.index'))
        ->assertOk()
        ->assertSee('Lemari & Rak')
        ->assertSee('Kelompok');

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index'))
        ->assertOk()
        ->assertSee('Riwayat Peminjaman')
        ->assertSee('Peminjaman')
        ->assertDontSee('Barang Kembali');

    $this->actingAs($this->admin)
        ->get(route('tools.returns.index'))
        ->assertOk()
        ->assertSee('Barang Kembali');
});

test('rak baru langsung muncul di pilihan form tambah alat', function () {
    $lokasi = ToolLocation::create(['name' => 'Workshop Rak Baru']);

    $this->actingAs($this->admin)->post(route('tools.racks.store'), [
        'tool_location_id' => $lokasi->id,
        'name'             => 'Rak Baru',
    ])->assertRedirect();

    $rak = ToolRack::firstOrFail();

    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('data-rak-id="' . $rak->id . '"', false)
        ->assertSee('Rak Baru');
});

test('modal edit alat memakai panel lebar dan dapat discroll', function () {
    $lokasi = ToolLocation::create(['name' => 'Workshop Modal']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Modal']);
    $alat   = Tool::create([
        'tool_rack_id' => $rak->id,
        'name'         => 'Bor Modal',
        'code'         => 'MDL001',
        'status'       => Tool::STATUS_TERSEDIA,
    ]);

    $this->actingAs($this->admin)
        ->get(route('alat.show', $alat->id))
        ->assertOk()
        ->assertSee('max-w-2xl', false)
        ->assertSee('max-h-[calc(100vh-3rem)]', false)
        ->assertSee('sticky top-0', false)
        ->assertSee('id="alat-nama"', false)
        ->assertSee('name="name"', false);
});

test('modal tambah dan edit alat memiliki editor foto zoom rotasi simetri', function () {
    $lokasi = ToolLocation::create(['name' => 'Workshop Editor Foto']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Editor']);
    $grup   = ToolGroup::create(['name' => 'Grup Editor']);
    $alat   = Tool::create([
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Alat Editor Foto',
        'code'          => 'EDT001',
        'status'        => Tool::STATUS_TERSEDIA,
        'photo_path'    => 'tools/photos/editor.webp',
    ]);

    $this->actingAs($this->admin)
        ->get(route('alat.show', $alat->id))
        ->assertOk()
        ->assertSee('id="alat-foto-editor"', false)
        ->assertSee('id="alat-foto-canvas"', false)
        ->assertSee('id="alat-foto-guide"', false)
        ->assertSee('id="alat-foto-zoom"', false)
        ->assertSee('id="alat-foto-rotasi"', false)
        ->assertSee('id="alat-foto-putar-kiri"', false)
        ->assertSee('id="alat-foto-putar-kanan"', false)
        ->assertSee('id="alat-foto-flip-h"', false)
        ->assertSee('id="alat-foto-flip-v"', false)
        ->assertSee('Panduan simetri')
        ->assertSee('data-foto-url="/storage/tools/photos/editor.webp"', false);

    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('id="alat-foto-editor"', false)
        ->assertSee('id="alat-foto-zoom"', false);
});

test('alat tanpa foto memakai gambar default', function () {
    $lokasi = ToolLocation::create(['name' => 'Workshop Foto']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Foto']);
    $alat   = Tool::create([
        'tool_rack_id' => $rak->id,
        'name'         => 'Tang Tanpa Foto',
        'code'         => 'FTD001',
        'status'       => Tool::STATUS_TERSEDIA,
    ]);

    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee(asset('images/tools/default-tool.svg'), false);

    $this->actingAs($this->admin)
        ->get(route('alat.show', $alat->id))
        ->assertOk()
        ->assertSee(asset('images/tools/default-tool.svg'), false);
});

test('dashboard admin menandai card dapat diklik dan rak dapat di-collapse', function () {
    $lokasi = ToolLocation::create(['name' => 'Workshop Klik']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Klik']);
    $grup   = ToolGroup::create(['name' => 'Bor Batrai']);
    $alat   = Tool::create([
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Bor Unit Klik',
        'code'          => 'KLK001',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('Bor Unit Klik')
        ->assertSee('data-href-card="' . route('alat.show', $alat->id) . '"', false)
        ->assertSee('data-buka-tab="' . route('alat.show', $alat->id) . '"', false)
        ->assertSee('window.__bukaTabTengahTerpasang', false)
        ->assertSee('aria-controls="rak-' . $rak->id . '"', false)
        ->assertDontSee('aria-controls="kelompok-', false)
        ->assertSee('data-collapse-all="tutup"', false);
});

test('dashboard mengurutkan lemari dan nomor rak secara alami', function () {
    $grup = ToolGroup::create(['name' => 'Urut Uji']);

    $lokasi10 = ToolLocation::create(['name' => 'Lemari 10']);
    $lokasi2  = ToolLocation::create(['name' => 'Lemari 2']);
    $rak10    = ToolRack::create(['tool_location_id' => $lokasi10->id, 'name' => 'Rak 10']);
    $rak2     = ToolRack::create(['tool_location_id' => $lokasi2->id, 'name' => 'Rak 2']);

    foreach ([[$rak10, 'U10'], [$rak2, 'U2']] as [$rak, $kode]) {
        Tool::create([
            'tool_rack_id'  => $rak->id,
            'tool_group_id' => $grup->id,
            'name'          => 'Unit ' . $kode,
            'code'          => $kode,
            'status'        => Tool::STATUS_TERSEDIA,
        ]);
    }

    $html = (string) $this->actingAs($this->admin)->get(route('tools.index'))->assertOk()->getContent();

    expect(strpos($html, 'data-grup-lokasi="' . $lokasi2->id . '"'))
        ->toBeLessThan(strpos($html, 'data-grup-lokasi="' . $lokasi10->id . '"'))
        ->and(strpos($html, 'data-grup-rak="' . $rak2->id . '"'))
        ->toBeLessThan(strpos($html, 'data-grup-rak="' . $rak10->id . '"'))
        ->and($html)->toContain('Lemari')
        ->and($html)->toContain('No. Rak');
});

test('satu rak tetap utuh dalam satu halaman', function () {
    $lokasi = ToolLocation::create(['name' => 'Lemari Besar']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak 1']);
    $grup   = ToolGroup::create(['name' => 'Kelompok Besar']);

    for ($i = 1; $i <= 40; $i++) {
        Tool::create([
            'tool_rack_id'  => $rak->id,
            'tool_group_id' => $grup->id,
            'name'          => 'Unit ' . $i,
            'code'          => 'RAK1-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            'status'        => Tool::STATUS_TERSEDIA,
        ]);
    }

    $response = $this->actingAs($this->admin)->get(route('tools.index'))->assertOk();
    $html     = (string) $response->getContent();

    expect(substr_count($html, 'data-grup-rak="' . $rak->id . '"'))->toBe(1)
        ->and($html)->toContain('RAK1-40')
        ->and($html)->toContain('id="rak-' . $rak->id . '" class="hidden');
});

test('edit alat kembali ke dashboard dengan filter aktif', function () {
    $lokasi = ToolLocation::create(['name' => 'Lemari Filter']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Filter']);
    $grup   = ToolGroup::create(['name' => 'Kelompok Filter']);
    $alat   = Tool::create([
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Unit Filter',
        'code'          => 'FLT001',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $kembali = '/tools?search=filter&status=tersedia';

    $this->actingAs($this->admin)->put(route('tools.items.update', $alat->id), [
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Unit Filter Baru',
        'code'          => 'FLT001',
        'status'        => Tool::STATUS_TERSEDIA,
        'kembali'       => $kembali,
    ])->assertRedirect($kembali);
});

test('lokasi, rak, dan alat dapat ditambah diubah lalu dihapus', function () {
    $this->actingAs($this->admin)->post(route('tools.locations.store'), [
        'name'        => 'Workshop Mekanik',
        'description' => 'Gudang alat mekanik',
    ])->assertRedirect();

    $lokasi = ToolLocation::firstOrFail();
    expect($lokasi->name)->toBe('Workshop Mekanik');

    $this->actingAs($this->admin)->post(route('tools.racks.store'), [
        'tool_location_id' => $lokasi->id,
        'name'             => 'Rak A',
    ])->assertRedirect();

    $rak = ToolRack::firstOrFail();
    expect($rak->tool_location_id)->toBe($lokasi->id);

    $grup     = ToolGroup::create(['name' => 'Bor Batrai']);
    $grupBaru = ToolGroup::create(['name' => 'Bor Batrai 18V']);

    $this->actingAs($this->admin)->post(route('tools.items.store'), [
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Bor Cadangan',
        'code'          => 'brbt001',
        'status'        => Tool::STATUS_TERSEDIA,
        'note'          => 'Bor cadangan',
        'photo'         => UploadedFile::fake()->image('bor.jpg', 500, 500),
    ])->assertRedirect();

    $alat = Tool::firstOrFail();
    expect($alat->code)->toBe('BRBT001')
        ->and($alat->name)->toBe('Bor Cadangan')
        ->and($alat->status)->toBe(Tool::STATUS_TERSEDIA)
        ->and($alat->photo_path)->not->toBeNull();

    Storage::disk('public')->assertExists($alat->photo_path);
    $fotoLama = $alat->photo_path;

    $this->actingAs($this->admin)->put(route('tools.items.update', $alat->id), [
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grupBaru->id,
        'name'          => 'Bor Cadangan Baru',
        'code'          => 'BRBT001',
        'status'        => Tool::STATUS_RUSAK,
        'note'          => 'Perlu servis',
        'photo'         => UploadedFile::fake()->image('bor-baru.jpg', 500, 500),
    ])->assertRedirect(route('tools.index'));

    $alat->refresh();

    expect($alat->name)->toBe('Bor Cadangan Baru')
        ->and($alat->status)->toBe(Tool::STATUS_RUSAK)
        ->and($alat->photo_path)->not->toBe($fotoLama);

    Storage::disk('public')->assertMissing($fotoLama);
    Storage::disk('public')->assertExists($alat->photo_path);

    $this->actingAs($this->admin)->delete(route('tools.items.destroy', $alat->id))
        ->assertRedirect(route('tools.index'));
    $this->assertDatabaseMissing('tools', ['id' => $alat->id]);
    Storage::disk('public')->assertMissing($alat->photo_path);

    $this->actingAs($this->admin)->delete(route('tools.racks.destroy', $rak->id))->assertRedirect();
    $this->assertDatabaseMissing('tool_racks', ['id' => $rak->id]);

    $this->actingAs($this->admin)->delete(route('tools.locations.destroy', $lokasi->id))->assertRedirect();
    $this->assertDatabaseMissing('tool_locations', ['id' => $lokasi->id]);
});

test('lokasi dan rak yang masih berisi tidak boleh dihapus', function () {
    $lokasi = ToolLocation::create(['name' => 'Workshop']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak A']);
    Tool::create([
        'tool_rack_id' => $rak->id,
        'name'         => 'Tang',
        'code'         => 'TNG001',
        'status'       => Tool::STATUS_TERSEDIA,
    ]);

    $this->actingAs($this->admin)->delete(route('tools.locations.destroy', $lokasi->id))
        ->assertSessionHasErrors('lokasi');
    $this->assertDatabaseHas('tool_locations', ['id' => $lokasi->id]);

    $this->actingAs($this->admin)->delete(route('tools.racks.destroy', $rak->id))
        ->assertSessionHasErrors('rak');
    $this->assertDatabaseHas('tool_racks', ['id' => $rak->id]);
});

test('alat yang sedang dipinjam tidak boleh dihapus', function () {
    $lokasi = ToolLocation::create(['name' => 'Workshop']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak A']);
    $alat   = Tool::create([
        'tool_rack_id' => $rak->id,
        'name'         => 'Bor Batrai',
        'code'         => 'BRBT001',
        'status'       => Tool::STATUS_DIPAKAI,
    ]);

    ToolLoan::create([
        'kode'             => 'PJM-20261120-0001',
        'tool_id'          => $alat->id,
        'tool_name'        => $alat->name,
        'tool_code'        => $alat->code,
        'borrower_type'    => ToolLoan::BORROWER_NON_TEKNISI,
        'borrower_name'    => 'Tamu',
        'borrowed_at'      => now(),
        'handled_by_type'  => ToolLoan::HANDLED_ADMIN,
    ]);

    $this->actingAs($this->admin)->delete(route('tools.items.destroy', $alat->id))
        ->assertSessionHasErrors('alat');

    $this->assertDatabaseHas('tools', ['id' => $alat->id]);
});

test('kode alat wajib unik', function () {
    $lokasi = ToolLocation::create(['name' => 'Workshop']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak A']);

    Tool::create([
        'tool_rack_id' => $rak->id,
        'name'         => 'Bor Batrai',
        'code'         => 'BRBT001',
        'status'       => Tool::STATUS_TERSEDIA,
    ]);

    $this->actingAs($this->admin)->post(route('tools.items.store'), [
        'tool_rack_id' => $rak->id,
        'name'         => 'Bor Batrai Lain',
        'code'         => 'BRBT001',
        'status'       => Tool::STATUS_TERSEDIA,
    ])->assertSessionHasErrors('code');
});

test('akun non-administrator dengan akses modul tetap hanya bisa membaca', function () {
    \App\Models\BagianAccess::query()->updateOrCreate(
        ['bagian' => 'mekanik', 'grup' => null],
        ['permissions' => ['dashboard', 'tools']]
    );

    $akun = User::create([
        'name'     => 'Mekanik Pembaca',
        'email'    => 'mekanik-pembaca@oleochemical.pro',
        'password' => bcrypt('rahasia'),
        'role'     => 'mekanik',
    ]);

    $this->actingAs($akun)->get(route('tools.index'))->assertOk();

    $this->actingAs($akun)->post(route('tools.locations.store'), [
        'name' => 'Lokasi Tidak Boleh',
    ])->assertForbidden();

    $this->assertDatabaseMissing('tool_locations', ['name' => 'Lokasi Tidak Boleh']);
});

test('pengguna tanpa akses ditolak dan supervisor tidak boleh menunjuk keeper', function () {
    \App\Models\BagianAccess::query()->updateOrCreate(
        ['bagian' => 'mekanik', 'grup' => null],
        ['permissions' => ['dashboard']]
    );

    $tanpaAkses = User::create([
        'name'     => 'Teknisi Biasa',
        'email'    => 'teknisi-biasa@oleochemical.pro',
        'password' => bcrypt('rahasia'),
        'role'     => 'mekanik',
    ]);

    $this->actingAs($tanpaAkses)->get(route('tools.index'))->assertForbidden();

    $supervisor = User::create([
        'name'     => 'Supervisor Uji',
        'email'    => 'supervisor-uji@oleochemical.pro',
        'password' => bcrypt('rahasia'),
        'role'     => 'supervisor',
    ]);

    $teknisi = Technician::create([
        'name'        => 'Teknisi Keeper Uji',
        'nik'         => 'KPR001',
        'status'      => 'active',
        'telegram_id' => '88001',
    ]);

    $this->actingAs($supervisor)->get(route('tools.keepers.index'))->assertOk();
    $this->actingAs($supervisor)->post(route('tools.keepers.toggle', $teknisi->id))->assertForbidden();
});

test('form tambah alat memiliki prefix kode dan tombol tambah', function () {
    $lokasi = ToolLocation::create(['name' => 'Workshop Prefix']);
    ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Prefix']);
    ToolGroup::create(['name' => 'Grup Prefix']);

    $html = $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('value="EPE-MTC-"')
        ->toContain('Prefix')
        ->toContain('name="aksi" value="tambah"')
        ->toContain('name="aksi" value="simpan"')
        ->toContain('data-tutup-modal-alat');
});

test('tombol tambah menyimpan alat dan membuka form lagi dengan rak kelompok dan nama yang sama', function () {
    $lokasi = ToolLocation::create(['name' => 'Workshop Tambah']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Tambah']);
    $grup   = ToolGroup::create(['name' => 'Grup Tambah']);

    $respons = $this->actingAs($this->admin)->post(route('tools.items.store'), [
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Alat Tambah',
        'code'          => 'EPE-MTC-001',
        'status'        => Tool::STATUS_TERSEDIA,
        'aksi'          => 'tambah',
    ]);

    $respons->assertRedirect()
        ->assertSessionHas('buka_modal_alat', true)
        ->assertSessionHasInput('tool_rack_id', (string) $rak->id)
        ->assertSessionHasInput('tool_group_id', (string) $grup->id)
        ->assertSessionHasInput('name', 'Alat Tambah');

    expect(Tool::where('code', 'EPE-MTC-001')->exists())->toBeTrue();
});