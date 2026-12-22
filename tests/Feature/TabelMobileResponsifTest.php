<?php

use App\Models\CutiTeknisi;
use App\Models\FunctionalLocation;
use App\Models\Report;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Tampilan tabel responsif: desktop tetap tabel, smartphone memakai daftar
 * card ramping dengan seluruh informasi tetap ditampilkan.
 */
beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->funcLoc = FunctionalLocation::create([
        'code'      => 'MOB-PT',
        'segment'   => 'MOB-PT',
        'name'      => 'PT Mobile Uji',
        'level'     => 0,
        'is_active' => true,
    ]);

    $this->teknisi = Technician::create([
        'name'    => 'Teknisi Mobile Uji',
        'nik'     => 'MOB-TK-01',
        'group'   => 'reguler',
        'section' => 'mekanik',
        'status'  => 'active',
    ]);

    $this->akunTeknisi = User::create([
        'name'          => 'Akun Teknisi Mobile',
        'username'      => 'akun-mobile-teknisi',
        'email'         => 'akun-mobile-teknisi@oleochemical.pro',
        'password'      => bcrypt('rahasia123'),
        'role'          => 'mekanik',
        'technician_id' => $this->teknisi->id,
    ]);

    $this->cuti = CutiTeknisi::create([
        'technician_id'   => $this->teknisi->id,
        'tanggal_mulai'   => now()->toDateString(),
        'tanggal_selesai' => now()->toDateString(),
        'jenis'           => 'tahunan',
        'alasan'          => 'Keperluan keluarga mobile',
    ]);

    $this->laporan = Report::create([
        'technician_id'    => $this->teknisi->id,
        'creator_id'       => $this->teknisi->id,
        'report_date'      => now()->toDateString(),
        'report_code'      => 'MOB-RPT-01',
        'work_description' => 'Pekerjaan Mobile Uji',
        'jenis_pekerjaan'  => 'PM',
        'status'           => 'completed',
    ]);
});

test('halaman Functional Location memakai pohon responsif dan card mobile saat difilter', function () {
    $this->actingAs($this->admin)
        ->get('/func-locs')
        ->assertOk()
        ->assertSee('func-tree-row', false)
        ->assertSee('md:contents', false)
        ->assertSee('--indent:', false)
        ->assertSee('MOB-PT')
        ->assertSee('PT Mobile Uji');

    $this->actingAs($this->admin)
        ->get('/func-locs?level=0')
        ->assertOk()
        ->assertSee('data-tabel-funcloc-mobile', false)
        ->assertSee('md:hidden', false)
        ->assertSee('hidden md:block', false)
        ->assertSee('MOB-PT')
        ->assertSee('PT Mobile Uji')
        ->assertSee('Tambah Anak');
});

test('halaman Teknisi memiliki card mobile dengan informasi lengkap', function () {
    $html = $this->actingAs($this->admin)
        ->get(route('technicians.index'))
        ->assertOk()
        ->assertSee('data-tabel-teknisi-desktop', false)
        ->assertSee('data-tabel-teknisi-mobile', false)
        ->assertSee('md:hidden', false)
        ->getContent();

    $posMobile = strpos($html, 'data-tabel-teknisi-mobile');

    expect($posMobile)->not->toBeFalse();

    $mobile = substr($html, $posMobile);

    expect($mobile)
        ->toContain('Teknisi Mobile Uji')
        ->toContain('NIK MOB-TK-01')
        ->toContain('Mekanik')
        ->toContain('Jam Kerja')
        ->toContain(route('technicians.show', $this->teknisi))
        ->not->toContain('>Detail</a>')
        ->not->toContain('Tangguhkan');
});

test('tombol Detail dan Tangguhkan hilang dari daftar teknisi, Tangguhkan tersedia di halaman detail', function () {
    $this->teknisi->update(['status' => 'active']);

    $html = $this->actingAs($this->admin)
        ->get(route('technicians.index'))
        ->assertOk()
        ->assertSee('title="Klik untuk membuka detail ' . $this->teknisi->name . '"', false)
        ->assertSee("window.location='" . route('technicians.show', $this->teknisi) . "'", false)
        ->getContent();

    expect($html)
        ->not->toContain('>Detail</a>')
        ->not->toContain(route('technicians.suspend', $this->teknisi))
        ->not->toContain('Tangguhkan');

    $this->actingAs($this->admin)
        ->get(route('technicians.show', $this->teknisi))
        ->assertOk()
        ->assertSee(route('technicians.suspend', $this->teknisi), false)
        ->assertSee('Tangguhkan');
});

test('tabel Laporan responsif tanpa menduplikasi penanda baris laporan', function () {
    $html = $this->actingAs($this->admin)
        ->get(route('reports.index', ['tanggal' => now()->toDateString()]))
        ->assertOk()
        ->assertSee('data-tabel-laporan', false)
        ->assertSee('md:table', false)
        ->assertSee('md:table-header-group', false)
        ->assertSee('>Teknisi</span>', false)
        ->assertSee('>Jenis</span>', false)
        ->assertSee('>Status</span>', false)
        ->assertSee('>Lokasi / Alat</span>', false)
        ->assertSee('Pekerjaan Mobile Uji')
        ->assertSee('Teknisi Mobile Uji')
        ->getContent();

    // Baris tetap satu markup (tidak diduplikasi) sehingga hitungan baris
    // laporan dan penanda data-laporan-id tetap satu per laporan.
    expect(substr_count($html, 'data-laporan-id="' . $this->laporan->id . '"'))->toBe(1);
});

test('seluruh halaman cuti memiliki card mobile dengan informasi lengkap', function () {
    $semua = $this->actingAs($this->admin)
        ->get(route('cuti.semua'))
        ->assertOk()
        ->assertSee('data-tabel-cuti-semua-desktop', false)
        ->assertSee('data-tabel-cuti-semua-mobile', false)
        ->assertSee('Teknisi Mobile Uji')
        ->assertSee('Keperluan keluarga mobile')
        ->getContent();

    $posSemua = strpos($semua, 'data-tabel-cuti-semua-mobile');
    expect($posSemua)->not->toBeFalse();
    expect(substr($semua, $posSemua))->toContain('Teknisi Mobile Uji')
        ->toContain('Keperluan keluarga mobile');

    $kelola = $this->actingAs($this->admin)
        ->get(route('cuti.kelola.index'))
        ->assertOk()
        ->assertSee('data-tabel-cuti-kelola-desktop', false)
        ->assertSee('data-tabel-cuti-kelola-mobile', false)
        ->getContent();

    $posKelola = strpos($kelola, 'data-tabel-cuti-kelola-mobile');
    expect($posKelola)->not->toBeFalse();
    expect(substr($kelola, $posKelola))
        ->toContain('Teknisi Mobile Uji')
        ->toContain('Keperluan keluarga mobile')
        ->toContain(route('cuti.kelola.edit', $this->cuti))
        ->toContain(route('cuti.kelola.destroy', $this->cuti));

    $saya = $this->actingAs($this->akunTeknisi)
        ->get(route('cuti.saya'))
        ->assertOk()
        ->assertSee('data-tabel-cuti-saya-desktop', false)
        ->assertSee('data-tabel-cuti-saya-mobile', false)
        ->getContent();

    $posSaya = strpos($saya, 'data-tabel-cuti-saya-mobile');
    expect($posSaya)->not->toBeFalse();
    expect(substr($saya, $posSaya))
        ->toContain('Keperluan keluarga mobile')
        ->not->toContain(route('cuti.kelola.edit', $this->cuti));
});
