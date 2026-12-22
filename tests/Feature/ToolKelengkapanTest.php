<?php

use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolKelengkapan;
use App\Models\ToolKeterangan;
use App\Models\ToolLoan;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Models\User;
use App\Services\ToolLendingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->lokasi = ToolLocation::create(['name' => 'Lemari Kelengkapan']);
    $this->rak    = ToolRack::create(['tool_location_id' => $this->lokasi->id, 'name' => 'Rak 1']);

    $this->alat = Tool::create([
        'tool_rack_id' => $this->rak->id,
        'name'         => 'Bor Kelengkapan',
        'code'         => 'KLG001',
        'status'       => Tool::STATUS_TERSEDIA,
        'note'         => 'Bor listrik untuk baut kayu',
    ]);

    $this->teknisi = Technician::create([
        'name'   => 'Teknisi Kelengkapan',
        'nik'    => 'KLG-TK-1',
        'status' => 'active',
    ]);

    config(['services.telegram.bot_token' => 'token-uji-kelengkapan']);
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
    ]);
});

test('form tambah dan edit alat menyimpan daftar kelengkapan dinamis', function () {
    $grup = \App\Models\ToolGroup::create(['name' => 'Bor']);

    $this->actingAs($this->admin)
        ->post(route('tools.items.store'), [
            'tool_rack_id'  => $this->rak->id,
            'tool_group_id' => $grup->id,
            'name'          => 'Bor Baru',
            'code'          => 'BRU001',
            'status'        => Tool::STATUS_TERSEDIA,
            'note'          => 'Deskripsi bor baru',
            'kelengkapan'   => ['Mata Bor', 'Charger', ''],
        ])
        ->assertRedirect();

    $alat = Tool::where('code', 'BRU001')->firstOrFail();

    expect($alat->kelengkapans()->pluck('nama')->all())->toBe(['Mata Bor', 'Charger']);

    $this->actingAs($this->admin)
        ->put(route('tools.items.update', $alat->id), [
            'tool_rack_id'  => $this->rak->id,
            'tool_group_id' => $grup->id,
            'name'          => 'Bor Baru',
            'code'          => 'BRU001',
            'status'        => Tool::STATUS_TIDAK_LENGKAP,
            'note'          => 'Deskripsi bor baru diperbarui',
            'kelengkapan'   => ['Mata Bor', 'Chuck', 'Kunci'],
        ])
        ->assertRedirect();

    $alat->refresh();

    expect($alat->status)->toBe(Tool::STATUS_TIDAK_LENGKAP)
        ->and($alat->kondisi)->toBe(Tool::KONDISI_TIDAK_LENGKAP)
        ->and($alat->note)->toBe('Deskripsi bor baru diperbarui')
        ->and($alat->kelengkapans()->pluck('nama')->all())->toBe(['Mata Bor', 'Chuck', 'Kunci']);

    $this->actingAs($this->admin)
        ->get(route('alat.show', $alat))
        ->assertOk()
        ->assertSee('id="tombol-tambah-kelengkapan"', false)
        ->assertSee('name="kelengkapan[]"', false)
        ->assertSee('data-kelengkapan=', false)
        ->assertSee('data-buka-popup-kelengkapan', false)
        ->assertSee('data-buka-popup-keterangan', false)
        ->assertSee('Chuck')
        ->assertSee('Kunci');
});

test('edit alat menyimpan kondisi dan keterangan kelengkapan dengan default otomatis', function () {
    $grup = \App\Models\ToolGroup::create(['name' => 'Bor Kondisi Kelengkapan']);

    $this->actingAs($this->admin)
        ->put(route('tools.items.update', $this->alat->id), [
            'tool_rack_id'  => $this->rak->id,
            'tool_group_id' => $grup->id,
            'name'          => $this->alat->name,
            'code'          => $this->alat->code,
            'status'        => Tool::STATUS_TERSEDIA,
            'note'          => 'Deskripsi bor',
            'kelengkapan'   => ['Mata Bor', 'Charger', 'Kunci', ''],
            'kelengkapan_kondisi' => ['tidak_lengkap', 'tidak_tersedia', 'lengkap', 'tidak_lengkap'],
            'kelengkapan_keterangan' => ['', 'hilang di lapangan', 'tidak dipakai', ''],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $items = $this->alat->fresh()->kelengkapans()->get();

    expect($items)->toHaveCount(3)
        ->and($items[0]->nama)->toBe('Mata Bor')
        ->and($items[0]->kondisi)->toBe(ToolKelengkapan::KONDISI_TIDAK_LENGKAP)
        ->and($items[0]->keterangan)->toBe('barang tidak utuh')
        ->and($items[1]->nama)->toBe('Charger')
        ->and($items[1]->kondisi)->toBe(ToolKelengkapan::KONDISI_TIDAK_TERSEDIA)
        ->and($items[1]->keterangan)->toBe('hilang di lapangan')
        ->and($items[2]->nama)->toBe('Kunci')
        ->and($items[2]->kondisi)->toBe(ToolKelengkapan::KONDISI_LENGKAP)
        ->and($items[2]->keterangan)->toBeNull();

    // Edit ulang dengan daftar lebih pendek: item yang dihapus ikut terhapus
    // dan kondisi Tidak Tersedia tanpa keterangan memakai default.
    $this->actingAs($this->admin)
        ->put(route('tools.items.update', $this->alat->id), [
            'tool_rack_id'  => $this->rak->id,
            'tool_group_id' => $grup->id,
            'name'          => $this->alat->name,
            'code'          => $this->alat->code,
            'status'        => Tool::STATUS_TERSEDIA,
            'note'          => 'Deskripsi bor',
            'kelengkapan'   => ['Charger'],
            'kelengkapan_kondisi' => ['tidak_tersedia'],
            'kelengkapan_keterangan' => [''],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $items = $this->alat->fresh()->kelengkapans()->get();

    expect($items)->toHaveCount(1)
        ->and($items[0]->nama)->toBe('Charger')
        ->and($items[0]->kondisi)->toBe(ToolKelengkapan::KONDISI_TIDAK_TERSEDIA)
        ->and($items[0]->keterangan)->toBe('barang tidak ditemukan');
});

test('edit alat menerima kelengkapan bentuk terstruktur dengan kondisi', function () {
    $grup = \App\Models\ToolGroup::create(['name' => 'Bor Struktur Kelengkapan']);

    $this->actingAs($this->admin)
        ->put(route('tools.items.update', $this->alat->id), [
            'tool_rack_id'  => $this->rak->id,
            'tool_group_id' => $grup->id,
            'name'          => $this->alat->name,
            'code'          => $this->alat->code,
            'status'        => Tool::STATUS_TERSEDIA,
            'note'          => 'Deskripsi bor',
            'kelengkapan'   => [
                ['nama' => 'Mata Bor', 'kondisi' => 'tidak_lengkap', 'keterangan' => ''],
                ['nama' => 'Charger', 'kondisi' => 'tidak_tersedia', 'keterangan' => 'tidak ditemukan di rak'],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $items = $this->alat->fresh()->kelengkapans()->get();

    expect($items)->toHaveCount(2)
        ->and($items[0]->kondisi)->toBe(ToolKelengkapan::KONDISI_TIDAK_LENGKAP)
        ->and($items[0]->keterangan)->toBe('barang tidak utuh')
        ->and($items[1]->kondisi)->toBe(ToolKelengkapan::KONDISI_TIDAK_TERSEDIA)
        ->and($items[1]->keterangan)->toBe('tidak ditemukan di rak');
});

test('detail alat menampilkan warna dan keterangan kondisi kelengkapan serta dapat dihapus', function () {
    $this->alat->kelengkapans()->create([
        'nama'       => 'Mata Bor',
        'kondisi'    => ToolKelengkapan::KONDISI_TIDAK_LENGKAP,
        'keterangan' => 'barang tidak utuh',
    ]);
    $this->alat->kelengkapans()->create([
        'nama'       => 'Charger',
        'kondisi'    => ToolKelengkapan::KONDISI_TIDAK_TERSEDIA,
        'keterangan' => 'barang tidak ditemukan',
    ]);
    $mataBor = $this->alat->kelengkapans()->where('nama', 'Mata Bor')->firstOrFail();
    $charger = $this->alat->kelengkapans()->where('nama', 'Charger')->firstOrFail();

    $response = $this->actingAs($this->admin)
        ->get(route('alat.show', $this->alat))
        ->assertOk()
        ->assertSee('Tidak Lengkap')
        ->assertSee('Tidak Tersedia')
        ->assertSee('barang tidak utuh')
        ->assertSee('barang tidak ditemukan')
        ->assertSee('bg-amber-100 text-amber-700', false)
        ->assertSee('bg-red-100 text-red-700', false)
        ->assertSee('name="kelengkapan_kondisi[]"', false)
        ->assertSee('name="kelengkapan_keterangan[]"', false)
        ->assertSee('data-kelengkapan=', false)
        ->assertSee('action="' . route('tools.kelengkapan.destroy', $mataBor) . '"', false)
        ->assertSee('action="' . route('tools.kelengkapan.destroy', $charger) . '"', false);

    $html = html_entity_decode((string) $response->getContent(), ENT_QUOTES, 'UTF-8');

    expect($html)
        ->toContain('"kondisi":"tidak_lengkap"')
        ->toContain('"keterangan":"barang tidak utuh"')
        ->toContain('"kondisi":"tidak_tersedia"')
        ->toContain('barang tidak ditemukan');

    $this->actingAs($this->admin)
        ->delete(route('tools.kelengkapan.destroy', $charger))
        ->assertRedirect();

    expect(ToolKelengkapan::query()->whereKey($charger->id)->exists())->toBeFalse()
        ->and(ToolKelengkapan::query()->whereKey($mataBor->id)->exists())->toBeTrue();
});

test('detail alat menampilkan tombol popup kelengkapan dan keterangan yang redup saat kosong', function () {
    $this->actingAs($this->admin)
        ->get(route('alat.show', $this->alat))
        ->assertOk()
        ->assertSee('Kelengkapan')
        ->assertSee('Keterangan')
        ->assertSee('Deskripsi:')
        ->assertSee('Bor listrik untuk baut kayu')
        ->assertSee('modal-kelengkapan-alat', false)
        ->assertSee('modal-keterangan-alat', false)
        ->assertSee('opacity-60', false)
        ->assertSee('Belum ada data kelengkapan.')
        ->assertSee('Belum ada keterangan kondisi.');

    $this->alat->kelengkapans()->create(['nama' => 'Mata Bor']);
    $this->alat->keterangans()->create([
        'kondisi'    => ToolLoan::KONDISI_TIDAK_LENGKAP,
        'keterangan' => 'Kurang satu mata bor',
    ]);

    $response = $this->actingAs($this->admin)->get(route('alat.show', $this->alat))->assertOk();
    $html = (string) $response->getContent();

    expect($html)
        ->toContain('Mata Bor')
        ->toContain('Kurang satu mata bor')
        ->not->toContain('border-slate-200 bg-slate-50 text-slate-400 opacity-60');
});

test('pengembalian tidak lengkap menambah keterangan otomatis dan hapus keterangan mengubah status tersedia', function () {
    $layanan = app(ToolLendingService::class);
    $loan    = $layanan->pinjamkan(
        $this->alat,
        $layanan->dataPeminjamTeknisi($this->teknisi),
        ToolLoan::HANDLED_ADMIN,
        null,
        $this->admin
    );

    $this->actingAs($this->admin)->post(route('tools.loans.kembalikan-banyak'), [
        'loan_ids'   => [$loan->id],
        'conditions' => [$loan->id => ToolLoan::KONDISI_TIDAK_LENGKAP],
        'notes'      => [$loan->id => 'Kurang satu mata bor'],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $keterangan = ToolKeterangan::firstOrFail();

    expect($this->alat->fresh()->status)->toBe(Tool::STATUS_TIDAK_LENGKAP)
        ->and($this->alat->fresh()->kondisi)->toBe(Tool::KONDISI_TIDAK_LENGKAP)
        ->and($this->alat->fresh()->note)->toBe('Bor listrik untuk baut kayu')
        ->and($keterangan->tool_id)->toBe($this->alat->id)
        ->and($keterangan->tool_loan_id)->toBe($loan->id)
        ->and($keterangan->kondisi)->toBe(ToolLoan::KONDISI_TIDAK_LENGKAP)
        ->and($keterangan->keterangan)->toBe('Kurang satu mata bor');

    $this->actingAs($this->admin)
        ->get(route('alat.show', $this->alat))
        ->assertOk()
        ->assertSee('Tidak Lengkap')
        ->assertSee('Kurang satu mata bor')
        ->assertSee('bg-amber-100 text-amber-700', false)
        ->assertSee('action="' . route('tools.keterangan.destroy', $keterangan) . '"', false);

    $this->actingAs($this->admin)
        ->delete(route('tools.keterangan.destroy', $keterangan))
        ->assertRedirect();

    expect(ToolKeterangan::query()->count())->toBe(0)
        ->and($this->alat->fresh()->status)->toBe(Tool::STATUS_TERSEDIA)
        ->and($this->alat->fresh()->kondisi)->toBe(Tool::KONDISI_LENGKAP)
        ->and($this->alat->fresh()->note)->toBe('Bor listrik untuk baut kayu');
});

test('pengembalian rusak menyimpan keterangan rusak dan status rusak', function () {
    $layanan = app(ToolLendingService::class);
    $loan    = $layanan->pinjamkan(
        $this->alat,
        $layanan->dataPeminjamTeknisi($this->teknisi),
        ToolLoan::HANDLED_ADMIN,
        null,
        $this->admin
    );

    $this->actingAs($this->admin)->post(route('tools.loans.kembalikan-banyak'), [
        'loan_ids'   => [$loan->id],
        'conditions' => [$loan->id => ToolLoan::KONDISI_RUSAK],
        'notes'      => [$loan->id => 'Housing retak'],
    ])->assertRedirect();

    $keterangan = ToolKeterangan::firstOrFail();

    expect($this->alat->fresh()->status)->toBe(Tool::STATUS_RUSAK)
        ->and($keterangan->kondisi)->toBe(ToolLoan::KONDISI_RUSAK)
        ->and($keterangan->keterangan)->toBe('Housing retak');

    $this->actingAs($this->admin)
        ->get(route('alat.show', $this->alat))
        ->assertOk()
        ->assertSee('Rusak')
        ->assertSee('Housing retak');

    $this->actingAs($this->admin)
        ->delete(route('tools.keterangan.destroy', $keterangan))
        ->assertRedirect();

    expect($this->alat->fresh()->status)->toBe(Tool::STATUS_TERSEDIA)
        ->and($this->alat->fresh()->kondisi)->toBe(Tool::KONDISI_LENGKAP);
});

test('teknisi dapat melihat keterangan tetapi tidak dapat menghapusnya', function () {
    $akun = User::create([
        'name'          => 'Akun Teknisi Kelengkapan',
        'email'         => 'teknisi-kelengkapan@oleochemical.pro',
        'password'      => bcrypt('rahasia'),
        'role'          => 'mekanik',
        'technician_id' => $this->teknisi->id,
    ]);

    $this->alat->update(['status' => Tool::STATUS_TIDAK_LENGKAP]);

    $item = $this->alat->keterangans()->create([
        'kondisi'    => ToolLoan::KONDISI_TIDAK_LENGKAP,
        'keterangan' => 'Kurang charger',
    ]);
    $kelengkapan = $this->alat->kelengkapans()->create([
        'nama'       => 'Charger',
        'kondisi'    => ToolKelengkapan::KONDISI_TIDAK_TERSEDIA,
        'keterangan' => 'barang tidak ditemukan',
    ]);

    $this->actingAs($akun)
        ->get(route('alat.show', $this->alat))
        ->assertOk()
        ->assertSee('Kelengkapan')
        ->assertSee('Keterangan')
        ->assertSee('Kurang charger')
        ->assertSee('barang tidak ditemukan')
        ->assertDontSee('action="' . route('tools.keterangan.destroy', $item) . '"', false)
        ->assertDontSee('action="' . route('tools.kelengkapan.destroy', $kelengkapan) . '"', false);

    $this->actingAs($akun)
        ->delete(route('tools.keterangan.destroy', $item))
        ->assertForbidden();

    $this->actingAs($akun)
        ->delete(route('tools.kelengkapan.destroy', $kelengkapan))
        ->assertForbidden();

    expect(ToolKeterangan::query()->count())->toBe(1)
        ->and(ToolKelengkapan::query()->count())->toBe(1)
        ->and($this->alat->fresh()->status)->toBe(Tool::STATUS_TIDAK_LENGKAP);
});
