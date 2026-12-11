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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/**
 * Riwayat peminjaman: pencarian pintar (nama peminjam dll), filter bulan/tahun,
 * dan pagination 25 transaksi per halaman.
 */
beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->lokasi = ToolLocation::create(['name' => 'Workshop Riwayat']);
    $this->rak    = ToolRack::create(['tool_location_id' => $this->lokasi->id, 'name' => 'Rak Riwayat']);
    $this->grup   = ToolGroup::create(['name' => 'Kelompok Riwayat']);

    $this->teknisi = Technician::create([
        'name'   => 'Budi Santoso',
        'nik'    => 'RWT001',
        'group'  => 'reguler',
        'status' => 'active',
    ]);

    config(['services.telegram.bot_token' => 'token-uji-riwayat']);

    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
    ]);
});

/**
 * Buat alat baru lalu catat peminjamannya untuk pengujian riwayat.
 */
function pinjamAlatRiwayatUji(
    ToolRack $rak,
    ToolGroup $grup,
    Technician $teknisi,
    User $admin,
    string $nama,
    string $kode,
    ?Carbon $waktu = null
): ToolLoan {
    $alat = Tool::create([
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => $nama,
        'code'          => $kode,
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $layanan = app(ToolLendingService::class);
    $pinjaman = $layanan->pinjamkan(
        $alat,
        $layanan->dataPeminjamTeknisi($teknisi),
        ToolLoan::HANDLED_ADMIN,
        null,
        $admin
    );

    if ($waktu !== null) {
        $pinjaman->update(['borrowed_at' => $waktu]);
    }

    return $pinjaman;
}

test('pencarian riwayat menemukan nama peminjam dan menampilkan saran', function () {
    $pinjaman = pinjamAlatRiwayatUji($this->rak, $this->grup, $this->teknisi, $this->admin, 'Bor Budi', 'RWT-B01');

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index', ['q' => 'Budi Santoso']))
        ->assertOk()
        ->assertSee('RWT-B01')
        ->assertSee('Budi Santoso');

    $this->actingAs($this->admin)
        ->getJson(route('tools.loans.cari', ['q' => 'Budi']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonFragment(['tipe' => 'peminjam', 'label' => 'Peminjam'])
        ->assertJsonFragment(['judul' => 'Budi Santoso']);

    $this->actingAs($this->admin)
        ->getJson(route('tools.loans.cari', ['q' => $pinjaman->kode]))
        ->assertOk()
        ->assertJsonFragment(['tipe' => 'kode', 'label' => 'Kode Pinjaman'])
        ->assertJsonFragment(['judul' => $pinjaman->kode]);
});

test('riwayat dapat difilter per bulan dan tahun', function () {
    $tahunIni  = (int) now()->year;
    $tahunLalu = $tahunIni - 1;

    $januariLalu = pinjamAlatRiwayatUji(
        $this->rak, $this->grup, $this->teknisi, $this->admin,
        'Bor Januari Lalu', 'RWT-AAA', Carbon::create($tahunLalu, 1, 15, 9, 0, 0)
    );
    $februariLalu = pinjamAlatRiwayatUji(
        $this->rak, $this->grup, $this->teknisi, $this->admin,
        'Bor Februari Lalu', 'RWT-BBB', Carbon::create($tahunLalu, 2, 10, 9, 0, 0)
    );
    $januariIni = pinjamAlatRiwayatUji(
        $this->rak, $this->grup, $this->teknisi, $this->admin,
        'Bor Januari Ini', 'RWT-CCC', Carbon::create($tahunIni, 1, 5, 9, 0, 0)
    );

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index', ['tahun' => $tahunLalu]))
        ->assertOk()
        ->assertSee('RWT-AAA')
        ->assertSee('RWT-BBB')
        ->assertDontSee('RWT-CCC');

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index', ['tahun' => $tahunLalu, 'bulan' => 1]))
        ->assertOk()
        ->assertSee('RWT-AAA')
        ->assertDontSee('RWT-BBB')
        ->assertDontSee('RWT-CCC');

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index', ['bulan' => 1]))
        ->assertOk()
        ->assertSee('RWT-CCC')
        ->assertDontSee('RWT-AAA')
        ->assertDontSee('RWT-BBB');
});

test('riwayat menampilkan pagination 25 transaksi per halaman', function () {
    foreach (range(1, 26) as $nomor) {
        pinjamAlatRiwayatUji(
            $this->rak,
            $this->grup,
            $this->teknisi,
            $this->admin,
            'Bor Halaman ' . $nomor,
            'RWT-P' . str_pad((string) $nomor, 2, '0', STR_PAD_LEFT)
        );
    }

    $this->actingAs($this->admin)
        ->get(route('tools.loans.index'))
        ->assertOk()
        ->assertSee('page=2', false);
});

test('sub tab barang kembali dihapus dari halaman riwayat', function () {
    $this->actingAs($this->admin)
        ->get(route('tools.loans.index'))
        ->assertOk()
        ->assertDontSee('Barang Kembali');
});
