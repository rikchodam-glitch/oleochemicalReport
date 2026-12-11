<?php

use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolGroup;
use App\Models\ToolLoan;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Models\User;
use App\Services\ToolLendingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/**
 * Kondisi pengembalian alat: per barang, catatan wajib untuk tidak lengkap
 * atau rusak, warna status, catatan di detail alat, dan reset kondisi lewat
 * Edit Alat.
 */
beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->lokasi = ToolLocation::create(['name' => 'Workshop Kondisi']);
    $this->rak    = ToolRack::create(['tool_location_id' => $this->lokasi->id, 'name' => 'Rak Kondisi']);
    $this->grup   = ToolGroup::create(['name' => 'Kelompok Kondisi']);

    $this->teknisi = Technician::create([
        'name'   => 'Teknisi Kondisi',
        'nik'    => 'KND001',
        'group'  => 'reguler',
        'status' => 'active',
    ]);

    $this->alat1 = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Bor Kondisi Satu',
        'code'          => 'KND-T01',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $this->alat2 = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Bor Kondisi Dua',
        'code'          => 'KND-T02',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    config(['services.telegram.bot_token' => 'token-uji-kondisi']);

    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
    ]);
});

test('pengembalian terpilih memakai kondisi per barang dan menyimpan catatan', function () {
    $layanan = app(ToolLendingService::class);
    $loan1   = $layanan->pinjamkan($this->alat1, $layanan->dataPeminjamTeknisi($this->teknisi), ToolLoan::HANDLED_ADMIN, null, $this->admin);
    $loan2   = $layanan->pinjamkan($this->alat2, $layanan->dataPeminjamTeknisi($this->teknisi), ToolLoan::HANDLED_ADMIN, null, $this->admin);

    $this->actingAs($this->admin)
        ->post(route('tools.loans.kembalikan-banyak'), [
            'loan_ids'   => [$loan1->id, $loan2->id],
            'conditions' => [
                $loan1->id => ToolLoan::KONDISI_TIDAK_LENGKAP,
                $loan2->id => ToolLoan::KONDISI_RUSAK,
            ],
            'notes' => [
                $loan1->id => 'Kurang satu mata bor',
                $loan2->id => 'Housing retak',
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($loan1->fresh()->return_condition)->toBe(ToolLoan::KONDISI_TIDAK_LENGKAP)
        ->and($loan1->fresh()->return_note)->toBe('Kurang satu mata bor')
        ->and($this->alat1->fresh()->status)->toBe(Tool::STATUS_TERSEDIA)
        ->and($this->alat1->fresh()->kondisi)->toBe(Tool::KONDISI_TIDAK_LENGKAP)
        ->and($this->alat1->fresh()->note)->toBe('Kurang satu mata bor')
        ->and($loan2->fresh()->return_condition)->toBe(ToolLoan::KONDISI_RUSAK)
        ->and($loan2->fresh()->return_note)->toBe('Housing retak')
        ->and($this->alat2->fresh()->status)->toBe(Tool::STATUS_RUSAK)
        ->and($this->alat2->fresh()->note)->toBe('Housing retak');
});

test('kondisi tidak lengkap dan rusak wajib menulis catatan', function () {
    $layanan = app(ToolLendingService::class);
    $loan    = $layanan->pinjamkan($this->alat1, $layanan->dataPeminjamTeknisi($this->teknisi), ToolLoan::HANDLED_ADMIN, null, $this->admin);

    $this->actingAs($this->admin)
        ->post(route('tools.loans.kembalikan-banyak'), [
            'loan_ids'   => [$loan->id],
            'conditions' => [$loan->id => ToolLoan::KONDISI_TIDAK_LENGKAP],
        ])
        ->assertSessionHasErrors('notes');

    expect($loan->fresh()->returned_at)->toBeNull()
        ->and($this->alat1->fresh()->status)->toBe(Tool::STATUS_DIPAKAI);
});

test('card alat yang dipinjam menampilkan tombol kembalikan dan modal kondisi', function () {
    $layanan = app(ToolLendingService::class);
    $loan    = $layanan->pinjamkan($this->alat1, $layanan->dataPeminjamTeknisi($this->teknisi), ToolLoan::HANDLED_ADMIN, null, $this->admin);

    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('data-kembalikan-card', false)
        ->assertSee('data-loan-id="' . $loan->id . '"', false)
        ->assertSee('id="modal-kembali"', false)
        ->assertSee('name="loan_ids[]"', false)
        ->assertSee('window.__modalKembaliTerpasang', false);
});

test('detail alat menampilkan tersedia berwarna kuning, catatan kondisi, dan edit mereset kondisi', function () {
    $this->alat1->update([
        'kondisi' => Tool::KONDISI_TIDAK_LENGKAP,
        'note'    => 'Kurang baut pengunci',
    ]);

    $this->actingAs($this->admin)
        ->get(route('alat.show', $this->alat1->id))
        ->assertOk()
        ->assertSee('Tersedia')
        ->assertSee('bg-amber-100 text-amber-700', false)
        ->assertSee('Kurang baut pengunci')
        ->assertSee('Catatan kondisi');

    $this->actingAs($this->admin)
        ->put(route('tools.items.update', $this->alat1->id), [
            'tool_rack_id'  => $this->rak->id,
            'tool_group_id' => $this->grup->id,
            'name'          => $this->alat1->name,
            'code'          => $this->alat1->code,
            'status'        => Tool::STATUS_TERSEDIA,
            'note'          => 'Sudah diperbaiki keeper',
        ])
        ->assertRedirect();

    expect($this->alat1->fresh()->kondisi)->toBe(Tool::KONDISI_LENGKAP)
        ->and($this->alat1->fresh()->note)->toBe('Sudah diperbaiki keeper');
});

test('riwayat menampilkan status kuning dan catatan pengembalian', function () {
    $layanan = app(ToolLendingService::class);
    $loan    = $layanan->pinjamkan($this->alat1, $layanan->dataPeminjamTeknisi($this->teknisi), ToolLoan::HANDLED_ADMIN, null, $this->admin);

    $this->actingAs($this->admin)
        ->post(route('tools.loans.kembalikan-banyak'), [
            'loan_ids'   => [$loan->id],
            'conditions' => [$loan->id => ToolLoan::KONDISI_TIDAK_LENGKAP],
            'notes'      => [$loan->id => 'Kurang satu mata bor'],
        ])
        ->assertRedirect();

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index'))
        ->assertOk()
        ->assertSee('bg-amber-100 text-amber-700', false)
        ->assertSee('Kurang satu mata bor')
        ->assertSee('tombol-kembalikan-terpilih', false)
        ->assertSee('id="modal-kembali"', false);
});

test('pengembalian lengkap setelah tidak lengkap membersihkan catatan kondisi lama', function () {
    $layanan = app(ToolLendingService::class);

    $this->alat1->update([
        'kondisi' => Tool::KONDISI_TIDAK_LENGKAP,
        'note'    => 'Catatan kondisi lama',
    ]);

    $loan = $layanan->pinjamkan($this->alat1, $layanan->dataPeminjamTeknisi($this->teknisi), ToolLoan::HANDLED_ADMIN, null, $this->admin);

    $this->actingAs($this->admin)
        ->post(route('tools.loans.kembalikan-banyak'), [
            'loan_ids'   => [$loan->id],
            'conditions' => [$loan->id => ToolLoan::KONDISI_LENGKAP],
        ])
        ->assertRedirect();

    expect($this->alat1->fresh()->kondisi)->toBe(Tool::KONDISI_LENGKAP)
        ->and($this->alat1->fresh()->note)->toBeNull();
});
