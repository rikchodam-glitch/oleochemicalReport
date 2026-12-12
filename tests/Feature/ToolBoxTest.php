<?php

use App\Models\Tool;
use App\Models\ToolBox;
use App\Models\ToolBoxLoan;
use App\Models\ToolGroup;
use App\Models\ToolLoan;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Models\Technician;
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

    $this->box = ToolBox::create(['name' => 'Box Servis', 'is_active' => true]);
    $this->box->tools()->sync([$this->alat1->id, $this->alat2->id]);

    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200)]);
});

test('halaman tools box memiliki pencarian alat dan box', function () {
    $this->actingAs($this->admin)
        ->get(route('tools.boxes.index'))
        ->assertOk()
        ->assertSee('data-cari-alat-box', false)
        ->assertSee('data-cari-box', false)
        ->assertSee('id="cari-box"', false)
        ->assertSee('data-buka-tools-box', false);
});

test('tools box dapat dibuat dan dipinjam sekaligus', function () {
    $this->actingAs($this->admin)->post(route('tools.boxes.pinjam'), [
        'tool_box_id'   => $this->box->id,
        'borrower_type' => ToolLoan::BORROWER_TEKNISI,
        'technician_id' => $this->teknisi->id,
    ])->assertRedirect();

    $boxLoan = ToolBoxLoan::firstOrFail();

    expect($boxLoan->name)->toBe('Box Servis')
        ->and($boxLoan->loans()->count())->toBe(2)
        ->and(ToolLoan::where('tool_box_loan_id', $boxLoan->id)->count())->toBe(2)
        ->and($this->alat1->fresh()->status)->toBe(Tool::STATUS_DIPAKAI)
        ->and($this->alat2->fresh()->status)->toBe(Tool::STATUS_DIPAKAI);
});

test('peminjaman box ditolak bila ada alat tidak tersedia', function () {
    $this->alat2->update(['status' => Tool::STATUS_DIPAKAI]);

    $this->actingAs($this->admin)->post(route('tools.boxes.pinjam'), [
        'tool_box_id'   => $this->box->id,
        'borrower_type' => ToolLoan::BORROWER_TEKNISI,
        'technician_id' => $this->teknisi->id,
    ])->assertSessionHasErrors('tool_ids');

    expect(ToolBoxLoan::query()->count())->toBe(0);
});

test('pengembalian checklist menutup box dan dokumen non-teknisi dapat dibuka', function () {
    $this->actingAs($this->admin)->post(route('tools.boxes.pinjam'), [
        'tool_box_id'   => $this->box->id,
        'borrower_type' => ToolLoan::BORROWER_NON_TEKNISI,
        'borrower_name' => 'Tamu Box',
    ])->assertRedirect();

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
        ->assertSee('Bukti Kembali')
        ->assertDontSee('Bukti Pinjam');

    $this->actingAs($this->admin)
        ->get(route('tools.loans.dokumen', $boxLoan))
        ->assertOk()
        ->assertSee('Bukti Pengembalian Alat')
        ->assertSee('Departement Maintenance')
        ->assertSee('No. Bukti')
        ->assertSee('Lengkap/Normal')
        ->assertSee('seperti semula')
        ->assertSee('Tools Box:')
        ->assertDontSee('Diterima Oleh')
        ->assertSee('Head of Dept. Maintenance');
});

test('bukti pengembalian memuat semua alat box dengan kondisi dan catatan meski kembali bertahap', function () {
    $alat3 = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Alat Box 3',
        'code'          => 'BOX003',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $this->box->tools()->sync([$this->alat1->id, $this->alat2->id, $alat3->id]);

    $this->actingAs($this->admin)->post(route('tools.boxes.pinjam'), [
        'tool_box_id'   => $this->box->id,
        'borrower_type' => ToolLoan::BORROWER_NON_TEKNISI,
        'borrower_name' => 'Tamu Box',
    ])->assertRedirect();

    $boxLoan = ToolBoxLoan::firstOrFail();
    $loans   = ToolLoan::where('tool_box_loan_id', $boxLoan->id)->orderBy('id')->get();

    expect($loans)->toHaveCount(3);

    // Kembalikan satu per satu dengan kondisi berbeda; alat yang kembali lebih
    // dulu dilepas dari grup box, jadi bukti harus memakai penaut box asal.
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
        ->assertSee('Box Servis')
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

    $this->box->tools()->sync([$this->alat1->id, $this->alat2->id, $alat3->id]);

    $this->actingAs($this->admin)->post(route('tools.boxes.pinjam'), [
        'tool_box_id'   => $this->box->id,
        'borrower_type' => ToolLoan::BORROWER_NON_TEKNISI,
        'borrower_name' => 'Tamu Box',
    ])->assertRedirect();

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
        'borrower_department_nama' => 'PRODUKSI CES',
        'borrowed_at'              => '2026-12-12 01:04:04',
        'handled_by_type'          => ToolLoan::HANDLED_ADMIN,
        'handled_by_user_id'       => $this->admin->id,
        'returned_at'              => '2026-12-12 01:04:37',
    ]);

    $dataLama = [
        'borrower_type'            => ToolLoan::BORROWER_NON_TEKNISI,
        'borrower_name'            => 'Tamu Lama',
        'borrower_department_nama' => 'PRODUKSI CES',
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

test('riwayat dikelompokkan per box dan pengembalian sebagian melepas alat dari box', function () {
    $this->actingAs($this->admin)->post(route('tools.boxes.pinjam'), [
        'tool_box_id'   => $this->box->id,
        'borrower_type' => ToolLoan::BORROWER_TEKNISI,
        'technician_id' => $this->teknisi->id,
    ])->assertRedirect();

    $boxLoan = ToolBoxLoan::firstOrFail();
    $loans   = ToolLoan::where('tool_box_loan_id', $boxLoan->id)->orderBy('id')->get();

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index'))
        ->assertOk()
        ->assertSee('Box Servis')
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

    // Alat yang sudah kembali tetap tampil dalam satu grup box di Riwayat.
    $this->actingAs($this->admin)
        ->get(route('tools.loans.index'))
        ->assertOk()
        ->assertSee('Box Servis')
        ->assertSee('Alat Box 1')
        ->assertSee('Alat Box 2')
        ->assertSee('2 alat')
        ->assertDontSee('Tanpa Tools Box');
});

test('checkout memakai pilihan departemen produksi dan tanpa daftar alat tambahan', function () {
    $this->actingAs($this->admin)
        ->get(route('tools.checkout.index'))
        ->assertOk()
        ->assertSee('PRODUKSI EPE')
        ->assertSee('NPA')
        ->assertSee('CES')
        ->assertDontSee('Tambah Alat Tambahan')
        ->assertDontSee('QCRD')
        ->assertDontSee('MTCE');
});

test('checkout menggabungkan tools box dan alat tambahan lalu meminjamkan', function () {
    $tambahan = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Alat Tambahan',
        'code'          => 'BOX003',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    // Alat box tidak tampil sebagai unit lepas di dashboard.
    $this->actingAs($this->admin)
        ->get(route('tools.index'))
        ->assertOk()
        ->assertDontSee('BOX001');

    $this->actingAs($this->admin)->post(route('tools.checkout.box'), [
        'tool_box_id' => $this->box->id,
    ])->assertRedirect(route('tools.checkout.index'));

    $this->actingAs($this->admin)->post(route('tools.checkout.tool', $tambahan))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($this->admin)
        ->get(route('tools.checkout.index'))
        ->assertOk()
        ->assertSee('Box Servis')
        ->assertSee('Alat Box 1')
        ->assertSee('Alat Box 2')
        ->assertSee('Alat Tambahan');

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

test('peminjaman custom dapat disimpan sebagai tools box', function () {
    $this->actingAs($this->admin)->post(route('tools.boxes.pinjam'), [
        'tool_ids'      => [$this->alat1->id],
        'box_name'      => 'Box Custom Uji',
        'simpan_box'    => '1',
        'borrower_type' => ToolLoan::BORROWER_TEKNISI,
        'technician_id' => $this->teknisi->id,
    ])->assertRedirect();

    expect(ToolBox::where('name', 'Box Custom Uji')->exists())->toBeTrue()
        ->and(ToolBoxLoan::firstOrFail()->name)->toBe('Box Custom Uji');
});
