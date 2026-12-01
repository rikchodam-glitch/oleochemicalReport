<?php

use App\Models\User;
use App\Services\Sparepart\SparepartImportService;
use App\Services\Sparepart\SparepartPantauService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Pencarian pintar halaman Spare Part: token, saran material/vendor/tipe MRP.
 */
beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $berkas = spUjiBerkas();
    app(SparepartPantauService::class)->imporDariBerkas($berkas['pantau']);
    app(SparepartImportService::class)->import([
        SparepartImportService::SUMBER_STOK => $berkas['stok'],
        SparepartImportService::SUMBER_PR => $berkas['pr'],
        SparepartImportService::SUMBER_PO => $berkas['po'],
        SparepartImportService::SUMBER_MRP => $berkas['mrp'],
    ]);
});

test('halaman sparepart memakai kotak pencarian pintar', function () {
    $this->actingAs($this->admin)
        ->get(route('sparepart.index'))
        ->assertOk()
        ->assertSee('id="sparepartSearch"', false)
        ->assertSee('name="q"', false);
});

test('pencarian material memakai semua token dan menampilkan saran', function () {
    $this->actingAs($this->admin)
        ->getJson(route('sparepart.cari', ['q' => 'seal']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonFragment(['judul' => '30000002'])
        ->assertJsonFragment(['subjudul' => 'SEAL UJI']);

    // Dua token harus cocok semua (AND), bukan satu frasa LIKE.
    $this->actingAs($this->admin)
        ->get(route('sparepart.index', ['q' => 'seal uji']))
        ->assertOk()
        ->assertSee('data-kode-material="30000002"', false);
});

test('saran vendor dan tipe MRP tersedia', function () {
    $this->actingAs($this->admin)
        ->getJson(route('sparepart.cari', ['q' => 'vendor uji']))
        ->assertOk()
        ->assertJsonFragment(['judul' => 'VENDOR UJI', 'subjudul' => 'Vendor']);

    $this->actingAs($this->admin)
        ->getJson(route('sparepart.cari', ['q' => 'VB']))
        ->assertOk()
        ->assertJsonFragment(['judul' => 'VB', 'subjudul' => 'Tipe MRP']);
});

test('kata kunci terlalu pendek tidak menjalankan pencarian', function () {
    $this->actingAs($this->admin)
        ->getJson(route('sparepart.cari', ['q' => 'a']))
        ->assertOk()
        ->assertJsonPath('total', 0)
        ->assertJsonPath('kelompok', []);
});
