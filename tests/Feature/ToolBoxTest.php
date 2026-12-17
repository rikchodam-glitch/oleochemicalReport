<?php

use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolBoxLoan;
use App\Models\ToolGroup;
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

    $this->lokasi = ToolLocation::create(['name' => 'Lemari Box']);
    $this->rak    = ToolRack::create(['tool_location_id' => $this->lokasi->id, 'name' => 'Rak 1']);
    $this->grup   = ToolGroup::create(['name' => 'Kelompok Box']);

    $this->alat1 = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Alat Box 1',
        'code'          => 'BOX001',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);
    $this->alat2 = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Alat Box 2',
        'code'          => 'BOX002',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);
    $this->teknisi = Technician::create([
        'name'   => 'Teknisi Box',
        'nik'    => 'BOX-TK-1',
        'status' => 'active',
    ]);

    $this->pinjamCheckout = function (array $tools, array $payload) {
        foreach ($tools as $alat) {
            $this->actingAs($this->admin)
                ->post(route('tools.checkout.tool', $alat))
                ->assertRedirect();
        }

        $this->actingAs($this->admin)
            ->post(route('tools.checkout.pinjam'), $payload)
            ->assertRedirect(route('tools.loans.index'));
    };

    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200)]);
});

test('checkout meminjamkan beberapa alat sekaligus sebagai satu transaksi', function () {
    ($this->pinjamCheckout)([$this->alat1, $this->alat2], [
        'borrower_type' => ToolLoan::BORROWER_TEKNISI,
        'technician_id' => $this->teknisi->id,
    ]);

    $boxLoan = ToolBoxLoan::firstOrFail();

    expect($boxLoan->name)->toStartWith('Checkout ')
        ->and($boxLoan->tool_box_id)->toBeNull()
        ->and($boxLoan->loans()->count())->toBe(2)
        ->and(ToolLoan::where('tool_box_loan_id', $boxLoan->id)->count())->toBe(2)
        ->and($this->alat1->fresh()->status)->toBe(Tool::STATUS_DIPAKAI)
        ->and($this->alat2->fresh()->status)->toBe(Tool::STATUS_DIPAKAI);
});

test('dashboard menampilkan semua alat dan checkout meminjamkan beberapa alat', function () {
    $tambahan = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Alat Tambahan',
        'code'          => 'BOX003',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('BOX001')
        ->assertSee('BOX002')
        ->assertSee('BOX003');

    foreach ([$this->alat1, $this->alat2, $tambahan] as $alat) {
        $this->actingAs($this->admin)
            ->post(route('tools.checkout.tool', $alat))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    $this->actingAs($this->admin)
        ->get(route('tools.checkout.index'))
        ->assertOk()
        ->assertSee('Isi Checkout')
        ->assertSee('Alat Box 1')
        ->assertSee('Alat Box 2')
        ->assertSee('Alat Tambahan')
        ->assertSee('3 alat')
        ->assertDontSee('Tambah Box')
        ->assertDontSee('Pilih Tools Box');

    $this->actingAs($this->admin)->post(route('tools.checkout.pinjam'), [
        'borrower_type' => ToolLoan::BORROWER_TEKNISI,
        'technician_id' => $this->teknisi->id,
    ])->assertRedirect(route('tools.loans.index'));

    $boxLoan = ToolBoxLoan::firstOrFail();

    expect($boxLoan->loans()->count())->toBe(3)
        ->and(ToolLoan::where('tool_box_loan_id', $boxLoan->id)->count())->toBe(3)
        ->and($this->alat1->fresh()->status)->toBe(Tool::STATUS_DIPAKAI)
        ->and($this->alat2->fresh()->status)->toBe(Tool::STATUS_DIPAKAI)
        ->and($tambahan->fresh()->status)->toBe(Tool::STATUS_DIPAKAI);
});

test('checkout menolak alat yang sedang tidak tersedia', function () {
    $this->alat2->update(['status' => Tool::STATUS_DIPAKAI]);

    $this->actingAs($this->admin)
        ->post(route('tools.checkout.tool', $this->alat2))
        ->assertSessionHasErrors('tool');

    $this->actingAs($this->admin)
        ->post(route('tools.checkout.pinjam'), [
            'borrower_type' => ToolLoan::BORROWER_TEKNISI,
            'technician_id' => $this->teknisi->id,
        ])
        ->assertSessionHasErrors('checkout');

    expect(ToolBoxLoan::query()->count())->toBe(0);
});

test('pengembalian checklist menutup transaksi checkout dan dokumen non-teknisi dapat dibuka', function () {
    ($this->pinjamCheckout)([$this->alat1, $this->alat2], [
        'borrower_type'            => ToolLoan::BORROWER_NON_TEKNISI,
        'borrower_name'            => 'Tamu Box',
        'borrower_department_nama' => 'Produksi CES',
    ]);

    $boxLoan = ToolBoxLoan::firstOrFail();
    $ids     = ToolLoan::where('tool_box_loan_id', $boxLoan->id)->pluck('id')->all();

    $this->actingAs($this->admin)->post(route('tools.loans.kembalikan-banyak'), [
        'loan_ids' => $ids,
    ])->assertRedirect();

    expect($boxLoan->fresh()->returned_at)->not->toBeNull()
        ->and($this->alat1->fresh()->status)->toBe(Tool::STATUS_TERSEDIA)
        ->and($this->alat2->fresh()->status)->toBe(Tool::STATUS_TERSEDIA);

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index', ['status' => 'selesai']))
        ->assertOk()
        ->assertSee('Tamu Box (Produksi CES) - Non Teknisi')
        ->assertSee('2 alat')
        ->assertSee('Bukti Kembali')
        ->assertDontSee('Bukti Pinjam')
        ->assertDontSee('Tanpa Tools Box')
        ->assertDontSee('Box Servis');

    $this->actingAs($this->admin)
        ->get(route('tools.loans.dokumen', $boxLoan))
        ->assertOk()
        ->assertSee('Bukti Pengembalian Alat')
        ->assertSee('Departement Maintenance')
        ->assertSee('No. Bukti')
        ->assertSee('Lengkap/Normal')
        ->assertSee('seperti semula')
        ->assertDontSee('Tools Box:')
        ->assertDontSee('Diterima Oleh')
        ->assertSee('Head of Dept. Maintenance');
});

test('bukti pengembalian memuat semua alat checkout dengan kondisi dan catatan meski kembali bertahap', function () {
    $alat3 = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Alat Box 3',
        'code'          => 'BOX003',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    ($this->pinjamCheckout)([$this->alat1, $this->alat2, $alat3], [
        'borrower_type' => ToolLoan::BORROWER_NON_TEKNISI,
        'borrower_name' => 'Tamu Box',
    ]);

    $boxLoan = ToolBoxLoan::firstOrFail();
    $loans   = ToolLoan::where('tool_box_loan_id', $boxLoan->id)->orderBy('id')->get();

    expect($loans)->toHaveCount(3);

    $this->actingAs($this->admin)->post(route('tools.loans.kembalikan-banyak'), [
        'loan_ids'   => [$loans[0]->id],
        'conditions' => [$loans[0]->id => ToolLoan::KONDISI_LENGKAP],
    ])->assertRedirect();

    $this->actingAs($this->admin)->post(route('tools.loans.kembalikan-banyak'), [
        'loan_ids'   => [$loans[1]->id],
        'conditions' => [$loans[1]->id => ToolLoan::KONDISI_TIDAK_LENGKAP],
        'notes'      => [$loans[1]->id => 'Mata bor patah'],
    ])->assertRedirect();

    $this->actingAs($this->admin)->post(route('tools.loans.kembalikan-banyak'), [
        'loan_ids'   => [$loans[2]->id],
        'conditions' => [$loans[2]->id => ToolLoan::KONDISI_RUSAK],
        'notes'      => [$loans[2]->id => 'Gagang retak'],
    ])->assertRedirect();

    expect($loans[0]->fresh()->tool_box_loan_id)->toBeNull()
        ->and($loans[1]->fresh()->tool_box_loan_id)->toBeNull()
        ->and($loans[2]->fresh()->tool_box_loan_id)->toBe($boxLoan->id)
        ->and($boxLoan->fresh()->returned_at)->not->toBeNull();

    $this->actingAs($this->admin)
        ->get(route('tools.loans.dokumen', $boxLoan))
        ->assertOk()
        ->assertSee('Alat Box 1')
        ->assertSee('Alat Box 2')
        ->assertSee('Alat Box 3')
        ->assertSee('Mata bor patah')
        ->assertSee('Gagang retak')
        ->assertSee('Tidak Lengkap')
        ->assertSee('Rusak')
        ->assertSee('hilang')
        ->assertSee('Head of Dept. Maintenance')
        ->assertSee('Tanda tangan')
        ->assertSee('<strong>Tidak Lengkap</strong>', false)
        ->assertSee('<strong>Alat Box 2</strong>', false)
        ->assertSee('<strong>Rusak</strong>', false)
        ->assertSee('<strong>Alat Box 3</strong>', false)
        ->assertDontSee('seperti semula')
        ->assertSee('size: A4', false);

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index', ['status' => 'selesai']))
        ->assertOk()
        ->assertSee('Tamu Box - Non Teknisi')
        ->assertSee('Alat Box 1')
        ->assertSee('Alat Box 2')
        ->assertSee('Alat Box 3')
        ->assertSee('3 alat')
        ->assertDontSee('Tanpa Tools Box');
});

test('pengembalian tiga alat sekaligus menyimpan kondisi dan catatan tiap alat', function () {
    $alat3 = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Alat Box 3',
        'code'          => 'BOX003',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    ($this->pinjamCheckout)([$this->alat1, $this->alat2, $alat3], [
        'borrower_type' => ToolLoan::BORROWER_NON_TEKNISI,
        'borrower_name' => 'Tamu Box',
    ]);

    $boxLoan = ToolBoxLoan::firstOrFail();
    $loans   = ToolLoan::where('tool_box_loan_id', $boxLoan->id)->orderBy('id')->get();
    $ids     = $loans->pluck('id')->all();

    $this->actingAs($this->admin)->post(route('tools.loans.kembalikan-banyak'), [
        'loan_ids'   => $ids,
        'conditions' => [
            $ids[0] => ToolLoan::KONDISI_LENGKAP,
            $ids[1] => ToolLoan::KONDISI_TIDAK_LENGKAP,
            $ids[2] => ToolLoan::KONDISI_RUSAK,
        ],
        'notes' => [
            $ids[1] => 'Mata bor patah',
            $ids[2] => 'Gagang retak',
        ],
    ])->assertRedirect();

    expect($loans[0]->fresh()->returned_at)->not->toBeNull()
        ->and($loans[1]->fresh()->returned_at)->not->toBeNull()
        ->and($loans[2]->fresh()->returned_at)->not->toBeNull()
        ->and($loans[1]->fresh()->return_condition)->toBe(ToolLoan::KONDISI_TIDAK_LENGKAP)
        ->and($loans[2]->fresh()->return_condition)->toBe(ToolLoan::KONDISI_RUSAK)
        ->and($boxLoan->fresh()->returned_at)->not->toBeNull();

    $this->actingAs($this->admin)
        ->get(route('tools.loans.dokumen', $boxLoan))
        ->assertOk()
        ->assertSee('Alat Box 3')
        ->assertSee('Mata bor patah')
        ->assertSee('Gagang retak');
});

test('migrasi memulihkan penaut box untuk alat yang sudah dilepas dari grup', function () {
    $alat3 = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Alat Box 3',
        'code'          => 'BOX003',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $boxLoan = ToolBoxLoan::create([
        'name'                     => 'Box Lama',
        'borrower_type'            => ToolLoan::BORROWER_NON_TEKNISI,
        'borrower_name'            => 'Tamu Lama',
        'borrower_department_nama' => 'Produksi CES',
        'borrowed_at'              => '2026-12-12 01:04:04',
        'handled_by_type'          => ToolLoan::HANDLED_ADMIN,
        'handled_by_user_id'       => $this->admin->id,
        'returned_at'              => '2026-12-12 01:04:37',
    ]);

    $dataLama = [
        'borrower_type'            => ToolLoan::BORROWER_NON_TEKNISI,
        'borrower_name'            => 'Tamu Lama',
        'borrower_department_nama' => 'Produksi CES',
        'borrowed_at'              => '2026-12-12 01:04:04',
        'returned_at'              => '2026-12-12 01:04:37',
        'handled_by_type'          => ToolLoan::HANDLED_ADMIN,
        'handled_by_user_id'       => $this->admin->id,
        'return_condition'         => ToolLoan::KONDISI_LENGKAP,
    ];

    $lama = [];

    foreach ([$this->alat1, $this->alat2, $alat3] as $urutan => $alat) {
        $lama[] = ToolLoan::create($dataLama + [
            'kode'                  => 'PJM-LAMA-' . ($urutan + 1),
            'tool_id'               => $alat->id,
            'tool_name'             => $alat->name,
            'tool_code'             => $alat->code,
            'tool_box_loan_id'      => $urutan === 2 ? $boxLoan->id : null,
            'tool_box_loan_id_asal' => $urutan === 2 ? $boxLoan->id : null,
        ]);
    }

    $migrasi = require database_path(
        'migrations/2026_12_12_000002_backfill_tool_box_loan_id_asal_for_legacy_loans.php'
    );
    $migrasi->up();

    expect($lama[0]->fresh()->tool_box_loan_id_asal)->toBe($boxLoan->id)
        ->and($lama[1]->fresh()->tool_box_loan_id_asal)->toBe($boxLoan->id)
        ->and($lama[2]->fresh()->tool_box_loan_id_asal)->toBe($boxLoan->id);

    $this->actingAs($this->admin)
        ->get(route('tools.loans.dokumen', $boxLoan))
        ->assertOk()
        ->assertSee('Alat Box 1')
        ->assertSee('Alat Box 2')
        ->assertSee('Alat Box 3')
        ->assertSee('Lengkap/Normal')
        ->assertSee('seperti semula')
        ->assertDontSee('Tools Box:');
});

test('riwayat memakai nama peminjam dan pengembalian sebagian melepas alat dari grup', function () {
    ($this->pinjamCheckout)([$this->alat1, $this->alat2], [
        'borrower_type' => ToolLoan::BORROWER_TEKNISI,
        'technician_id' => $this->teknisi->id,
    ]);

    $boxLoan = ToolBoxLoan::firstOrFail();
    $loans   = ToolLoan::where('tool_box_loan_id', $boxLoan->id)->orderBy('id')->get();

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index'))
        ->assertOk()
        ->assertSee('Teknisi Box - Teknisi')
        ->assertSee('2 alat')
        ->assertDontSee('Box Servis')
        ->assertDontSee('Tanpa Tools Box')
        ->assertDontSee('Bukti Pinjam')
        ->assertDontSee('Bukti Kembali')
        ->assertSee('Pilih box')
        ->assertSee('data-detail-pinjaman', false)
        ->assertSee('Tanggal Pinjam')
        ->assertSee('Tanggal Kembali');

    $this->actingAs($this->admin)->post(route('tools.loans.kembalikan-banyak'), [
        'loan_ids' => [$loans->first()->id],
    ])->assertRedirect();

    expect($loans->first()->fresh()->tool_box_loan_id)->toBeNull()
        ->and($loans->last()->fresh()->tool_box_loan_id)->toBe($boxLoan->id)
        ->and($boxLoan->fresh()->returned_at)->toBeNull();

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index'))
        ->assertOk()
        ->assertSee('Teknisi Box - Teknisi')
        ->assertSee('Alat Box 1')
        ->assertSee('Alat Box 2')
        ->assertSee('2 alat')
        ->assertDontSee('Tanpa Tools Box');
});

test('checkout memakai daftar departemen non-teknisi terbaru', function () {
    $this->actingAs($this->admin)
        ->get(route('tools.checkout.index'))
        ->assertOk()
        ->assertSee('Checkout')
        ->assertSee('Produksi CES')
        ->assertSee('QC CES')
        ->assertSee('Produksi EPE')
        ->assertSee('QC EPE')
        ->assertSee('Logistik EPE')
        ->assertSee('Office EPE')
        ->assertSee('Produksi NPA')
        ->assertSee('QC NPA')
        ->assertSee('Logistik NPA')
        ->assertDontSee('HRGA EPE')
        ->assertDontSee('QCRD')
        ->assertDontSee('MTCE')
        ->assertDontSee('Tambah Box')
        ->assertDontSee('Pilih Tools Box');
});

test('modal pinjam non-teknisi memakai daftar departemen terbaru', function () {
    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertSee('QC CES')
        ->assertSee('Office EPE')
        ->assertDontSee('HRGA EPE');

    $this->actingAs($this->admin)
        ->get(route('alat.show', $this->alat1->id))
        ->assertOk()
        ->assertSee('QC CES')
        ->assertSee('Office EPE')
        ->assertDontSee('HRGA EPE');
});

test('pinjaman satuan tidak menampilkan bukti pinjam dan bukti kembali', function () {
    $layanan = app(ToolLendingService::class);
    $pinjaman = $layanan->pinjamkan(
        $this->alat1,
        $layanan->dataPeminjamTeknisi($this->teknisi),
        ToolLoan::HANDLED_ADMIN,
        null,
        $this->admin
    );

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index'))
        ->assertOk()
        ->assertDontSee('Bukti Pinjam')
        ->assertDontSee('Bukti Kembali');

    $layanan->terimaKembali($pinjaman, ToolLoan::HANDLED_ADMIN, null, $this->admin);

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index', ['status' => 'selesai']))
        ->assertOk()
        ->assertDontSee('Bukti Pinjam')
        ->assertDontSee('Bukti Kembali');
});

test('riwayat selesai dapat dihapus lewat tombol bak sampah dan checkbox', function () {
    ($this->pinjamCheckout)([$this->alat1], [
        'borrower_type' => ToolLoan::BORROWER_TEKNISI,
        'technician_id' => $this->teknisi->id,
    ]);
    $selesai = ToolLoan::firstOrFail();
    $boxSelesai = ToolBoxLoan::firstOrFail();

    $this->actingAs($this->admin)->post(route('tools.loans.kembalikan-banyak'), [
        'loan_ids' => [$selesai->id],
    ])->assertRedirect();

    ($this->pinjamCheckout)([$this->alat2], [
        'borrower_type' => ToolLoan::BORROWER_TEKNISI,
        'technician_id' => $this->teknisi->id,
    ]);
    $aktif = ToolLoan::query()->aktif()->firstOrFail();

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index'))
        ->assertOk()
        ->assertSee('toggle-hapus-riwayat', false)
        ->assertSee('Hapus Riwayat')
        ->assertSee('form-hapus-riwayat', false)
        ->assertSee('data-hapus-item', false)
        ->assertSee('value="' . $selesai->id . '" data-hapus-item', false)
        ->assertDontSee('value="' . $aktif->id . '" data-hapus-item', false);

    $this->actingAs($this->admin)
        ->delete(route('tools.loans.hapus-banyak'), [
            'loan_ids' => [$selesai->id, $aktif->id],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(ToolLoan::query()->whereKey($selesai->id)->exists())->toBeFalse()
        ->and(ToolLoan::query()->whereKey($aktif->id)->exists())->toBeTrue()
        ->and(ToolBoxLoan::query()->whereKey($boxSelesai->id)->exists())->toBeFalse();

    $this->actingAs($this->admin)
        ->delete(route('tools.loans.hapus-banyak'), [
            'loan_ids' => [$aktif->id],
        ])
        ->assertSessionHasErrors('riwayat');

    expect(ToolLoan::query()->whereKey($aktif->id)->exists())->toBeTrue();
});

test('teknisi biasa tidak dapat menghapus riwayat', function () {
    $teknisi = Technician::create([
        'name'   => 'Teknisi Biasa',
        'nik'    => 'BOX-TK-2',
        'status' => 'active',
    ]);

    $akun = User::create([
        'name'          => 'Akun Teknisi Biasa',
        'email'         => 'teknisi-biasa-box@oleochemical.pro',
        'password'      => bcrypt('rahasia'),
        'role'          => 'mekanik',
        'technician_id' => $teknisi->id,
    ]);

    ($this->pinjamCheckout)([$this->alat1], [
        'borrower_type' => ToolLoan::BORROWER_TEKNISI,
        'technician_id' => $this->teknisi->id,
    ]);

    $pinjaman = ToolLoan::firstOrFail();

    $this->actingAs($akun)
        ->delete(route('tools.loans.hapus-banyak'), [
            'loan_ids' => [$pinjaman->id],
        ])
        ->assertForbidden();

    expect(ToolLoan::query()->whereKey($pinjaman->id)->exists())->toBeTrue();
});
