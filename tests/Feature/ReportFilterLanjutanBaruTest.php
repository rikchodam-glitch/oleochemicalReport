<?php

use App\Models\Area;
use App\Models\Company;
use App\Models\Department;
use App\Models\Report;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Buat laporan uji untuk filter lanjutan Laporan.
 *
 * @param  int                   $teknisiId
 * @param  string                $tanggal
 * @param  array<string, mixed>  $kolom
 */
function rflBuatLaporan(int $teknisiId, string $tanggal, array $kolom = []): Report
{
    return Report::create(array_merge([
        'technician_id'    => $teknisiId,
        'creator_id'       => $teknisiId,
        'report_date'      => $tanggal,
        'report_code'      => 'RFL-' . uniqid(),
        'work_description' => 'Pekerjaan uji filter lanjutan',
        'jenis_pekerjaan'  => 'CM',
        'status'           => 'completed',
    ], $kolom));
}

/**
 * Ambil markup panel Filter Lanjutan dari HTML halaman.
 */
function rflDetailsFilterLanjutan(string $html): string
{
    preg_match('/<details[^>]*id="filter-lanjutan".*?<\/details>/s', $html, $cocok);

    return $cocok[0] ?? '';
}

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->teknisi = Technician::create([
        'name'   => 'Teknisi Filter Baru',
        'nik'    => 'RFLE001',
        'group'  => 'reguler',
        'status' => 'active',
    ]);
});

test('filter lanjutan memakai cari pekerjaan dan tidak lagi punya kode laporan, kode alat, serta tanggal dari/sampai', function () {
    $tanggal = now()->subDay()->toDateString();

    rflBuatLaporan($this->teknisi->id, $tanggal, [
        'work_description' => 'Ganti bearing pompa utama',
    ]);
    rflBuatLaporan($this->teknisi->id, $tanggal, [
        'work_description' => 'Pemeriksaan panel listrik',
    ]);

    $html = $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $tanggal)
        ->assertOk()
        ->getContent();

    $filter = rflDetailsFilterLanjutan($html);

    expect($filter)->not->toBe('')
        ->and($filter)->toContain('name="work_description"')
        ->and($filter)->toContain('placeholder="Cari pekerjaan..."')
        ->and($filter)->not->toContain('name="report_code"')
        ->and($filter)->not->toContain('name="asset_code"')
        ->and($filter)->not->toContain('name="date_from"')
        ->and($filter)->not->toContain('name="date_to"')
        ->and($filter)->not->toContain('Kode Laporan')
        ->and($filter)->not->toContain('Kode Alat')
        ->and(strpos($filter, 'name="work_description"'))->not->toBeFalse()
        ->and(strpos($filter, 'name="technician_id"'))->not->toBeFalse()
        ->and(strpos($filter, 'name="pt_id"'))->not->toBeFalse()
        ->and(strpos($filter, 'name="work_description"'))->toBeLessThan(strpos($filter, 'name="pt_id"'))
        ->and(strpos($filter, 'name="technician_id"'))->toBeLessThan(strpos($filter, 'name="pt_id"'));

    $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $tanggal . '&work_description=bearing')
        ->assertOk()
        ->assertSee('Ganti bearing pompa utama')
        ->assertDontSee('Pemeriksaan panel listrik');

    // Filter lokasi tetap bertingkat PT -> Departemen -> Area.
    $pt   = Company::create(['code' => 'RFLPT', 'name' => 'PT Filter Baru']);
    $dept = Department::create(['company_id' => $pt->id, 'code' => 'RFLDP', 'name' => 'Dept Filter Baru']);
    $area = Area::create(['department_id' => $dept->id, 'code' => 'RFLAR', 'name' => 'Area Filter Baru']);

    rflBuatLaporan($this->teknisi->id, $tanggal, [
        'work_description' => 'Pekerjaan lokasi filter baru',
        'area_id'          => $area->id,
    ]);

    $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $tanggal . '&work_description=pekerjaan&pt_id=' . $pt->id)
        ->assertOk()
        ->assertSee('id="filter-department-id"', false)
        ->assertSee('RFLDP - Dept Filter Baru')
        ->assertSee('Pekerjaan lokasi filter baru');
});

test('filter tanggal memakai rentang dari dan sampai opsional', function () {
    $hariIni = now();
    $t5       = $hariIni->copy()->subDays(5)->toDateString();
    $t4       = $hariIni->copy()->subDays(4)->toDateString();
    $t2       = $hariIni->copy()->subDays(2)->toDateString();
    $t1       = $hariIni->copy()->subDay()->toDateString();

    rflBuatLaporan($this->teknisi->id, $t5, ['work_description' => 'Kerja lima hari lalu']);
    $kerjaT2 = rflBuatLaporan($this->teknisi->id, $t2, ['work_description' => 'Kerja dua hari lalu']);
    $kerjaT1 = rflBuatLaporan($this->teknisi->id, $t1, ['work_description' => 'Kerja satu hari lalu']);

    $respons = $this->actingAs($this->admin)
        ->get('/reports?date_from=' . $t4)
        ->assertOk()
        ->assertSee('Sedang memakai rentang tanggal')
        ->assertSee('Kerja dua hari lalu')
        ->assertSee('Kerja satu hari lalu')
        ->assertDontSee('Kerja lima hari lalu');

    $html = $respons->getContent();

    expect($html)->toContain('id="filter-date-from"')
        ->and($html)->toContain('id="filter-date-to"')
        ->and($html)->toContain('name="date_from"')
        ->and($html)->toContain('name="date_to"')
        ->and($html)->toContain('Tanggal Sampai')
        ->and($html)->toContain('(opsional)');

    // Sampai tanggal diisi: hanya laporan dalam rentang.
    $this->actingAs($this->admin)
        ->get('/reports?date_from=' . $t4 . '&date_to=' . $t2)
        ->assertOk()
        ->assertSee('data-laporan-id="' . $kerjaT2->id . '"', false)
        ->assertDontSee('data-laporan-id="' . $kerjaT1->id . '"', false)
        ->assertDontSee('Kerja lima hari lalu');

    // Hanya tanggal sampai (dari opsional/terisi) tetap bekerja.
    $this->actingAs($this->admin)
        ->get('/reports?date_from=' . $t5 . '&date_to=' . $t2)
        ->assertOk()
        ->assertSee('Kerja lima hari lalu')
        ->assertSee('Kerja dua hari lalu')
        ->assertDontSee('Kerja satu hari lalu');

    // Mode tanggal tunggal tetap menampilkan navigasi harian.
    $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $t2)
        ->assertOk()
        ->assertSee('data-chip-tanggal="' . $t2 . '"', false)
        ->assertDontSee('Sedang memakai rentang tanggal');

    // Filter Lanjutan membawa rentang tanggal yang aktif, bukan tanggal tunggal.
    $filterRange = rflDetailsFilterLanjutan(
        $this->actingAs($this->admin)
            ->get('/reports?date_from=' . $t4 . '&date_to=' . $t2 . '&work_description=kerja')
            ->assertOk()
            ->getContent()
    );

    expect($filterRange)->toContain('name="date_from" value="' . $t4 . '"')
        ->and($filterRange)->toContain('name="date_to" value="' . $t2 . '"')
        ->and($filterRange)->not->toContain('name="tanggal"');
});

test('switch dan kartu ringkasan terpisah dari filter tanggal yang dapat di-collapse', function () {
    $tanggal = now()->subDay()->toDateString();
    rflBuatLaporan($this->teknisi->id, $tanggal, [
        'work_description' => 'Pekerjaan pemisahan panel',
    ]);

    $html = $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $tanggal)
        ->assertOk()
        ->getContent();

    expect($html)->toContain('id="panel-filter-tanggal"')
        ->and($html)->toContain('data-persist-key="reports-filter-tanggal"')
        ->and($html)->toContain('data-persist-key="reports-filter-lanjutan"')
        ->and($html)->toContain('Filter Tanggal')
        ->and($html)->toContain('Tanggal Dari')
        ->and($html)->toContain('Tanggal Sampai')
        ->and($html)->toContain('data-kartu="total"')
        ->and($html)->toContain('data-kartu="status-continue"')
        ->and($html)->toContain('data-kartu="status-completed"')
        // Simpan status buka/tutup di localStorage untuk refresh.
        ->and($html)->toContain("details[data-persist-key]")
        ->and($html)->toContain("laporan-ui:");

    $posTotal   = strpos($html, 'data-kartu="total"');
    $posDone    = strpos($html, 'data-kartu="status-completed"');
    $posTanggal = strpos($html, 'id="panel-filter-tanggal"');
    $posShift   = strpos($html, 'Shift');
    $posLanjutan = strpos($html, 'id="filter-lanjutan"');

    expect($posTotal)->not->toBeFalse()
        ->and($posShift)->not->toBeFalse()
        ->and($posTanggal)->not->toBeFalse()
        ->and($posLanjutan)->not->toBeFalse()
        // Switch dan kartu ringkasan berada di panel terpisah sebelum Filter Tanggal.
        ->and($posTotal)->toBeLessThan($posTanggal)
        ->and($posDone)->toBeLessThan($posTanggal)
        ->and($posShift)->toBeLessThan($posTanggal)
        ->and($posTanggal)->toBeLessThan($posLanjutan);

    // Filter tanggal dapat ditutup (details) dan Filter Lanjutan terbuka saat
    // ada filter aktif, serta tertutup secara bawaan saat tidak ada filter.
    expect($html)->toMatch('/<details[^>]*id="panel-filter-tanggal"[^>]*\bopen\b/s')
        ->and($html)->not->toMatch('/<details[^>]*id="filter-lanjutan"[^>]*\bopen\b/s');

    $htmlFilterAktif = $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $tanggal . '&work_description=pemisahan')
        ->assertOk()
        ->getContent();

    expect($htmlFilterAktif)->toMatch('/<details[^>]*id="filter-lanjutan"[^>]*\bopen\b/s');
});
