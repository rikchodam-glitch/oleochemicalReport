<?php

use App\Models\Company;
use App\Models\Department;
use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolLoan;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Models\User;
use App\Services\ToolLendingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/**
 * Halaman web peminjaman alat untuk akun teknisi/keeper dan halaman log alat.
 */
beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->lokasi = ToolLocation::create(['name' => 'Workshop']);
    $this->rak    = ToolRack::create(['tool_location_id' => $this->lokasi->id, 'name' => 'Rak A']);

    $this->alat = Tool::create([
        'tool_rack_id' => $this->rak->id,
        'name'         => 'Bor Batrai',
        'code'         => 'BRBT001',
        'status'       => Tool::STATUS_TERSEDIA,
    ]);

    $this->teknisi = Technician::create([
        'name'        => 'Teknisi Web',
        'nik'         => 'WEB001',
        'group'       => 'reguler',
        'section'     => 'mekanik',
        'status'      => 'active',
        'telegram_id' => '44001',
    ]);

    $this->akunTeknisi = User::create([
        'name'         => 'Akun Teknisi Web',
        'email'        => 'teknisi-web@oleochemical.pro',
        'password'     => bcrypt('rahasia'),
        'role'         => 'mekanik',
        'technician_id'=> $this->teknisi->id,
    ]);

    $this->keeper = Technician::create([
        'name'           => 'Keeper Web',
        'nik'            => 'WEB002',
        'group'          => 'reguler',
        'section'        => 'mekanik',
        'status'         => 'active',
        'is_tool_keeper' => true,
        'telegram_id'    => '44002',
    ]);

    $this->akunKeeper = User::create([
        'name'         => 'Akun Keeper Web',
        'email'        => 'keeper-web@oleochemical.pro',
        'password'     => bcrypt('rahasia'),
        'role'         => 'mekanik',
        'technician_id'=> $this->keeper->id,
    ]);

    $this->perusahaan = Company::create(['code' => 'WEB', 'name' => 'PT Web Uji']);
    $this->departemen = Department::create([
        'company_id' => $this->perusahaan->id,
        'code'       => 'PRD',
        'name'       => 'Produksi',
    ]);

    config(['services.telegram.bot_token' => 'token-uji-alat-web']);

    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
    ]);
});

test('halaman peminjaman alat lama dihapus dan detail alat read only untuk teknisi', function () {
    $this->actingAs($this->akunTeknisi)
        ->get('/alat')
        ->assertNotFound();

    $this->actingAs($this->akunTeknisi)
        ->post(route('alat.pinjam', $this->alat->id))
        ->assertForbidden();

    expect(ToolLoan::query()->count())->toBe(0);

    // Pinjaman yang sudah ada tetap tidak bisa diajukan kembali oleh teknisi.
    $layanan  = app(ToolLendingService::class);
    $pinjaman = $layanan->pinjamkan(
        $this->alat,
        $layanan->dataPeminjamTeknisi($this->teknisi),
        ToolLoan::HANDLED_ADMIN,
        null,
        $this->admin
    );

    $this->actingAs($this->akunTeknisi)
        ->get(route('alat.show', $this->alat->id))
        ->assertOk()
        ->assertSee('Log Peminjaman')
        ->assertDontSee('Pinjam Alat Ini')
        ->assertDontSee('Ajukan Kembali')
        ->assertDontSee('Edit Alat')
        ->assertDontSee('action="' . route('alat.kembali', $pinjaman->id) . '"', false);

    $this->actingAs($this->akunTeknisi)
        ->post(route('alat.kembali', $pinjaman->id))
        ->assertForbidden();

    expect($pinjaman->fresh()->return_requested_at)->toBeNull()
        ->and($pinjaman->fresh()->returned_at)->toBeNull()
        ->and($this->alat->fresh()->status)->toBe(Tool::STATUS_DIPAKAI);
});

test('teknisi dapat membuka dashboard management tools read only tanpa aksi tulis', function () {
    // Bagian mekanik tanpa modul tools (kondisi normal di PROD): akses hanya
    // lewat pengecualian dashboard read-only untuk teknisi aktif.
    \App\Models\BagianAccess::query()->updateOrCreate(
        ['bagian' => 'mekanik', 'grup' => null],
        ['permissions' => ['dashboard', 'assets', 'reports']]
    );

    $akunTeknisi = $this->akunTeknisi->fresh();

    expect($akunTeknisi->menuTerlarangUrls())->not->toContain(route('tools.index'));

    $this->actingAs($akunTeknisi)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('Peminjaman Alat')
        ->assertDontSee('Management Tools')
        ->assertSee('BRBT001')
        ->assertSee('History')
        ->assertSee('href="' . route('tools.history') . '"', false)
        ->assertDontSee('href="' . url('alat') . '"', false)
        ->assertSee('data-href-card="' . route('alat.show', $this->alat->id) . '"', false)
        ->assertDontSee('Dashboard Tools')
        ->assertDontSee('Ketik minimal 2 huruf')
        ->assertDontSee('Pencarian mencakup kelompok')
        ->assertDontSee('Mode lihat saja')
        ->assertDontSee('Mode hanya baca')
        ->assertDontSee('Tambah Alat')
        ->assertDontSee('Checkout')
        ->assertDontSee('Pinjamkan')
        ->assertDontSee(route('tools.catalog.index'), false)
        ->assertDontSee(route('tools.loans.index'), false)
        ->assertDontSee(route('tools.checkout.index'), false);

    $this->actingAs($akunTeknisi)
        ->getJson(route('tools.cari', ['q' => 'brbt']))
        ->assertOk()
        ->assertJsonPath('total', 1);

    $this->actingAs($akunTeknisi)->get(route('tools.catalog.index'))->assertForbidden();
    $this->actingAs($akunTeknisi)->get(route('tools.loans.index'))->assertForbidden();
    $this->actingAs($akunTeknisi)
        ->post(route('tools.locations.store'), ['name' => 'Tidak Boleh'])
        ->assertForbidden();

    $this->actingAs($akunTeknisi)
        ->get(route('alat.show', $this->alat->id))
        ->assertOk()
        ->assertSee('Log Peminjaman')
        ->assertDontSee('Pinjam Alat Ini')
        ->assertDontSee('Ajukan Kembali')
        ->assertDontSee('Edit Alat');
});

test('teknisi dapat membuka history peminjaman sendiri dengan pencarian', function () {
    \App\Models\BagianAccess::query()->updateOrCreate(
        ['bagian' => 'mekanik', 'grup' => null],
        ['permissions' => ['dashboard', 'assets', 'reports']]
    );

    $alatRiwayat = Tool::create([
        'tool_rack_id' => $this->rak->id,
        'name'         => 'Gergaji Lama',
        'code'         => 'GRG001',
        'status'       => Tool::STATUS_TERSEDIA,
    ]);

    $alatOrangLain = Tool::create([
        'tool_rack_id' => $this->rak->id,
        'name'         => 'Kunci Orang Lain',
        'code'         => 'KNC001',
        'status'       => Tool::STATUS_TERSEDIA,
    ]);

    $teknisiLain = Technician::create([
        'name'   => 'Teknisi Lain',
        'nik'    => 'WEB009',
        'status' => 'active',
    ]);

    $layanan = app(ToolLendingService::class);

    $layanan->pinjamkan(
        $this->alat,
        $layanan->dataPeminjamTeknisi($this->teknisi),
        ToolLoan::HANDLED_ADMIN,
        null,
        $this->admin
    );

    $lama = $layanan->pinjamkan(
        $alatRiwayat,
        $layanan->dataPeminjamTeknisi($this->teknisi),
        ToolLoan::HANDLED_ADMIN,
        null,
        $this->admin
    );

    $layanan->terimaKembali(
        $lama,
        ToolLoan::HANDLED_KEEPER,
        $this->keeper,
        null,
        false,
        ToolLoan::KONDISI_RUSAK,
        'Gigi patah'
    );

    $layanan->pinjamkan(
        $alatOrangLain,
        $layanan->dataPeminjamTeknisi($teknisiLain),
        ToolLoan::HANDLED_ADMIN,
        null,
        $this->admin
    );

    $akun = $this->akunTeknisi->fresh();

    $this->actingAs($akun)
        ->get(route('tools.history'))
        ->assertOk()
        ->assertSee('Sedang Dipinjam')
        ->assertSee('Riwayat Peminjaman')
        ->assertSee('BRBT001')
        ->assertSee('GRG001')
        ->assertSee('Gigi patah')
        ->assertSee('data-history-detail', false)
        ->assertSee('Klik untuk lihat detail')
        ->assertSee('Tanggal Pinjam')
        ->assertSee('Tanggal Kembali')
        ->assertSee('Tool Keeper')
        ->assertSee('Keeper Web')
        ->assertDontSee('KNC001')
        ->assertDontSee('Mode hanya baca');

    $this->actingAs($akun)
        ->get(route('tools.history', ['q' => 'gergaji']))
        ->assertOk()
        ->assertSee('GRG001')
        ->assertDontSee('BRBT001')
        ->assertDontSee('KNC001');

    $this->actingAs($akun)
        ->get(route('tools.history', ['q' => 'brbt']))
        ->assertOk()
        ->assertSee('BRBT001')
        ->assertDontSee('GRG001');

    $this->actingAs($akun)
        ->get(route('tools.history', ['q' => 'rusak']))
        ->assertOk()
        ->assertSee('GRG001')
        ->assertDontSee('BRBT001');

    $this->actingAs($akun)->get(route('tools.loans.index'))->assertForbidden();
});

test('history teknisi dikelompokkan per tanggal dan dapat difilter kalender', function () {
    \App\Models\BagianAccess::query()->updateOrCreate(
        ['bagian' => 'mekanik', 'grup' => null],
        ['permissions' => ['dashboard']]
    );

    $alatA = Tool::create([
        'tool_rack_id' => $this->rak->id,
        'name'         => 'Alat Tanggal Satu',
        'code'         => 'TGL001',
        'status'       => Tool::STATUS_TERSEDIA,
    ]);

    $alatB = Tool::create([
        'tool_rack_id' => $this->rak->id,
        'name'         => 'Alat Tanggal Dua',
        'code'         => 'TGL002',
        'status'       => Tool::STATUS_TERSEDIA,
    ]);

    $layanan = app(ToolLendingService::class);

    $pertama = $layanan->pinjamkan(
        $alatA,
        $layanan->dataPeminjamTeknisi($this->teknisi),
        ToolLoan::HANDLED_ADMIN,
        null,
        $this->admin
    );
    $layanan->terimaKembali($pertama, ToolLoan::HANDLED_ADMIN, null, $this->admin, false);
    $pertama->update([
        'borrowed_at' => '2026-12-01 08:00:00',
        'returned_at' => '2026-12-01 10:00:00',
    ]);

    $kedua = $layanan->pinjamkan(
        $alatB,
        $layanan->dataPeminjamTeknisi($this->teknisi),
        ToolLoan::HANDLED_ADMIN,
        null,
        $this->admin
    );
    $layanan->terimaKembali($kedua, ToolLoan::HANDLED_ADMIN, null, $this->admin, false);
    $kedua->update([
        'borrowed_at' => '2026-12-10 09:00:00',
        'returned_at' => '2026-12-10 11:00:00',
    ]);

    $akun = $this->akunTeknisi->fresh();

    $this->actingAs($akun)
        ->get(route('tools.history'))
        ->assertOk()
        ->assertSee('name="dari"', false)
        ->assertSee('name="sampai"', false)
        ->assertSee('type="date"', false)
        ->assertSee('01 Desember 2026')
        ->assertSee('10 Desember 2026')
        ->assertSee('TGL001')
        ->assertSee('TGL002');

    $this->actingAs($akun)
        ->get(route('tools.history', ['dari' => '2026-12-05', 'sampai' => '2026-12-11']))
        ->assertOk()
        ->assertSee('10 Desember 2026')
        ->assertSee('TGL002')
        ->assertDontSee('01 Desember 2026')
        ->assertDontSee('TGL001');

    $this->actingAs($akun)
        ->get(route('tools.history', ['dari' => '2026-12-10', 'sampai' => '2026-12-01']))
        ->assertSessionHasErrors('sampai');
});

test('teknisi biasa tidak boleh meminjamkan alat', function () {
    $this->actingAs($this->akunTeknisi)
        ->post(route('alat.pinjamkan'), [
            'tool_id'       => $this->alat->id,
            'borrower_type' => ToolLoan::BORROWER_TEKNISI,
            'technician_id' => $this->teknisi->id,
        ])
        ->assertForbidden();

    expect(ToolLoan::query()->count())->toBe(0);
});

test('keeper dapat meminjamkan alat lewat web dan mengembalikannya', function () {
    $this->actingAs($this->akunKeeper)
        ->post(route('alat.pinjamkan'), [
            'tool_id'       => $this->alat->id,
            'borrower_type' => ToolLoan::BORROWER_TEKNISI,
            'technician_id' => $this->teknisi->id,
        ])
        ->assertRedirect();

    $pinjaman = ToolLoan::firstOrFail();

    expect($pinjaman->technician_id)->toBe($this->teknisi->id)
        ->and($pinjaman->handled_by_type)->toBe(ToolLoan::HANDLED_KEEPER)
        ->and($pinjaman->handled_by_technician_id)->toBe($this->keeper->id)
        ->and($this->alat->fresh()->status)->toBe(Tool::STATUS_DIPAKAI);

    $this->actingAs($this->akunKeeper)
        ->post(route('alat.kembali', $pinjaman->id))
        ->assertRedirect();

    expect($pinjaman->fresh()->returned_at)->not->toBeNull()
        ->and($this->alat->fresh()->status)->toBe(Tool::STATUS_TERSEDIA);
});

test('keeper dapat meminjamkan ke non-teknisi dengan departemen pilihan', function () {
    $this->actingAs($this->akunKeeper)
        ->post(route('alat.pinjamkan'), [
            'tool_id'                  => $this->alat->id,
            'borrower_type'            => ToolLoan::BORROWER_NON_TEKNISI,
            'borrower_name'            => 'Tamu Kontraktor',
            'borrower_department_nama' => 'QC CES',
        ])
        ->assertRedirect();

    $pinjaman = ToolLoan::firstOrFail();

    expect($pinjaman->borrower_type)->toBe(ToolLoan::BORROWER_NON_TEKNISI)
        ->and($pinjaman->borrower_name)->toBe('Tamu Kontraktor')
        ->and($pinjaman->borrower_department_id)->toBeNull()
        ->and($pinjaman->borrower_department_nama)->toBe('QC CES')
        ->and($pinjaman->peminjamLabel())->toContain('QC CES');
});

test('teknisi tidak boleh mengembalikan pinjaman teknisi lain lewat web', function () {
    $teknisiLain = Technician::create([
        'name'   => 'Teknisi Lain',
        'nik'    => 'WEB003',
        'status' => 'active',
    ]);

    $layanan = app(ToolLendingService::class);
    $pinjaman = $layanan->pinjamkan(
        $this->alat,
        $layanan->dataPeminjamTeknisi($teknisiLain),
        ToolLoan::HANDLED_ADMIN,
        null,
        $this->admin
    );

    $this->actingAs($this->akunTeknisi)
        ->post(route('alat.kembali', $pinjaman->id))
        ->assertForbidden();

    expect($pinjaman->fresh()->returned_at)->toBeNull();
});

test('halaman log alat menampilkan durasi dan filter tanggal', function () {
    $layanan = app(ToolLendingService::class);

    $lama = $layanan->pinjamkan($this->alat, $layanan->dataPeminjamTeknisi($this->teknisi), ToolLoan::HANDLED_SELF, $this->teknisi);
    $layanan->kembalikan($lama, ToolLoan::HANDLED_SELF, $this->teknisi);
    $lama->update([
        'borrowed_at' => now()->subDays(20),
        'returned_at' => now()->subDays(20)->addMinutes(90),
    ]);

    $baru = $layanan->pinjamkan($this->alat, $layanan->dataPeminjamTeknisi($this->keeper), ToolLoan::HANDLED_SELF, $this->keeper);
    $layanan->kembalikan($baru, ToolLoan::HANDLED_SELF, $this->keeper);
    $baru->update([
        'borrowed_at' => now()->subDay(),
        'returned_at' => now()->subDay()->addHours(2),
    ]);

    $this->actingAs($this->akunTeknisi)
        ->get(route('alat.show', $this->alat->id))
        ->assertOk()
        ->assertSee('Log Peminjaman')
        ->assertSee('1 jam 30 menit')
        ->assertSee('2 jam');

    $dari = now()->subDays(5)->toDateString();

    $this->actingAs($this->akunTeknisi)
        ->get(route('alat.show', ['tool' => $this->alat->id, 'dari' => $dari]))
        ->assertOk()
        ->assertSee($baru->kode)
        ->assertDontSee($lama->kode);
});

test('durasi pinjaman aktif dihitung sampai sekarang', function () {
    $pinjaman = new ToolLoan(['borrowed_at' => now()->subHours(2)]);

    expect($pinjaman->durasiMenit())->toBeGreaterThanOrEqual(119)
        ->and($pinjaman->durasiTeks())->toContain('masih dipinjam');
});

test('card alat dapat diklik dan rak dapat di-collapse', function () {
    $this->actingAs($this->akunTeknisi)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('data-href-card="' . route('alat.show', $this->alat->id) . '"', false)
        ->assertSee('data-buka-tab="' . route('alat.show', $this->alat->id) . '"', false)
        ->assertSee('window.__bukaTabTengahTerpasang', false)
        ->assertSee('aria-controls="rak-' . $this->rak->id . '"', false)
        ->assertSee('data-collapse-toggle', false)
        ->assertSee('Tutup semua');
});

test('halaman detail alat menampilkan edit hanya untuk administrator', function () {
    $this->actingAs($this->admin)
        ->get(route('alat.show', $this->alat->id))
        ->assertOk()
        ->assertSee('Edit Alat')
        ->assertSee('data-id="' . $this->alat->id . '"', false);

    $this->actingAs($this->akunTeknisi)
        ->get(route('alat.show', $this->alat->id))
        ->assertOk()
        ->assertDontSee('Edit Alat');
});

test('riwayat peminjaman admin punya tombol menuju log alat', function () {
    $layanan = app(ToolLendingService::class);
    $layanan->pinjamkan($this->alat, $layanan->dataPeminjamTeknisi($this->teknisi), ToolLoan::HANDLED_SELF, $this->teknisi);

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index'))
        ->assertOk()
        ->assertSee(route('alat.show', $this->alat->id), false);

    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee(route('alat.show', $this->alat->id), false);
});

test('akun tanpa teknisi tidak dapat meminjam alat lewat web', function () {
    $akun = User::create([
        'name'     => 'Akun Tanpa Teknisi',
        'email'    => 'tanpa-teknisi@oleochemical.pro',
        'password' => bcrypt('rahasia'),
        'role'     => 'mekanik',
    ]);

    $this->actingAs($akun)->get('/alat')->assertNotFound();
    $this->actingAs($akun)->post(route('alat.pinjam', $this->alat->id))
        ->assertForbidden();

    expect(ToolLoan::query()->count())->toBe(0);
});

test('sidebar teknisi memakai label Peminjaman Alat dan admin tetap Management Tools', function () {
    $akunTeknisi = $this->akunTeknisi->fresh();

    $this->actingAs($akunTeknisi)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('Peminjaman Alat')
        ->assertDontSee('Management Tools')
        ->assertDontSee('href="' . url('alat') . '"', false);

    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('Management Tools');
});
