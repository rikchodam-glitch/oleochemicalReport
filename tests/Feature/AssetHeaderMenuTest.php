<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();
});

test('tombol header assets dikelompokkan di menu Lainnya sementara Equipment Type dan Tambah Asset tetap tampil', function () {
    $html = $this->actingAs($this->admin)
        ->get(route('assets.index'))
        ->assertOk()
        ->assertSee('data-menu-lainnya', false)
        ->assertSee('data-toggle-menu-lainnya', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('id="menu-aksi-lainnya"', false)
        ->assertSee('Lainnya')
        ->assertSee('Equipment Type')
        ->assertSee('Tambah Asset')
        ->getContent();

    $posMenu    = strpos($html, 'id="menu-aksi-lainnya"');
    $posBank    = strpos($html, 'data-buka-bank-equipment-type');
    $posTambah  = strpos($html, 'data-buka-modal-tambah-asset');
    $posKonten  = strpos($html, 'id="filterPanel"');

    expect($posMenu)->not->toBeFalse()
        ->and($posBank)->not->toBeFalse()
        ->and($posTambah)->not->toBeFalse()
        ->and($posKonten)->not->toBeFalse()
        // Menu collapse berada di header sebelum tombol prioritas, dan kedua
        // tombol prioritas tetap berada di header (sebelum konten halaman).
        ->and($posMenu)->toBeLessThan($posBank)
        ->and($posBank)->toBeLessThan($posTambah)
        ->and($posTambah)->toBeLessThan($posKonten);

    $header = substr($html, 0, $posKonten);

    expect($header)->toContain('class="hidden absolute right-0 z-40')
        ->and($header)->toContain('onclick="toggleFilter()"')
        ->and($header)->toContain('Belum Punya Lokasi')
        ->and($header)->toContain('Sinkronisasi CM')
        ->and($header)->toContain('Export Excel (Import)')
        ->and($header)->toContain('Export Excel Lengkap')
        ->and($header)->toContain('Export CSV')
        ->and($header)->toContain('Import Excel')
        ->and($header)->toContain(route('assets.sync-cm'))
        ->and($header)->toContain(route('assets.unlinked-funcloc'))
        ->and($header)->toContain(route('assets.export-excel'))
        ->and($header)->toContain(route('assets.export-excel-lengkap'))
        ->and($header)->toContain(route('assets.export-csv'))
        ->and($header)->toContain(route('assets.import'))
        // Tombol Bank Equipment Type & Tambah Asset tidak ikut masuk menu collapse.
        ->and($header)->toMatch('/<\/div>\s*<button type="button" data-buka-bank-equipment-type/s')
        ->and($header)->toMatch('/data-buka-bank-equipment-type.*data-buka-modal-tambah-asset/s');

    // Semua item menu berada sebelum penutup wadah menu (sebelum tombol bank).
    $menuHtml = substr($html, $posMenu, $posBank - $posMenu);

    expect($menuHtml)->toContain('Filter')
        ->and($menuHtml)->toContain('Belum Punya Lokasi')
        ->and($menuHtml)->toContain('Sinkronisasi CM')
        ->and($menuHtml)->toContain('Export Excel (Import)')
        ->and($menuHtml)->toContain('Export Excel Lengkap')
        ->and($menuHtml)->toContain('Export CSV')
        ->and($menuHtml)->toContain('Import Excel')
        ->and($html)->toContain('data-chevron-menu-lainnya', false)
        ->and($html)->toContain("aturMenu(menu.classList.contains('hidden'))", false);
});
