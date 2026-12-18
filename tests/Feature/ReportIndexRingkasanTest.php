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
 * Ambil angka pada kartu ringkasan halaman laporan.
 *
 * Kartu ditandai atribut data-kartu (mis. "jenis-IT", "status-continue",
 * "total") supaya pengujian tidak bergantung pada kelas CSS/tata letak.
 *
 * @param  string  $html   Isi halaman
 * @param  string  $kartu  Penanda kartu
 * @return int
 */
function angkaKartuRingkasan(string $html, string $kartu): int
{
    preg_match('/data-kartu="' . preg_quote($kartu, '/') . '"[^>]*>([\d.,]+)</', $html, $cocok);

    return (int) str_replace([',', '.'], '', $cocok[1] ?? '0');
}

/**
 * Ambil angka jumlah laporan pada chip tanggal di panel navigasi tanggal.
 *
 * @param  string  $html     Isi halaman
 * @param  string  $tanggal  Format Y-m-d
 * @return int  -1 bila chip tanggal itu tidak ditemukan
 */
function angkaChipTanggalRingkasan(string $html, string $tanggal): int
{
    preg_match(
        '/data-chip-tanggal="' . preg_quote($tanggal, '/') . '"[^>]*data-chip-jumlah="(\d+)"/',
        $html,
        $cocok
    );

    return isset($cocok[1]) ? (int) $cocok[1] : -1;
}

/**
 * Buat laporan uji pada tanggal uji (nilai bawaan: pekerjaan selesai).
 *
 * @param  int                   $teknisiId  ID teknisi pemilik laporan
 * @param  string                $tanggal    Tanggal laporan (Y-m-d)
 * @param  array<string, mixed>  $kolom      Kolom tambahan/penimpa
 * @return Report
 */
function laporanRingkasanUji(int $teknisiId, string $tanggal, array $kolom = []): Report
{
    return Report::create(array_merge([
        'technician_id'    => $teknisiId,
        'creator_id'       => $teknisiId,
        'report_date'      => $tanggal,
        'work_description' => 'Pekerjaan uji ringkasan',
        'status'           => 'completed',
    ], $kolom));
}

beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->teknisiReguler = Technician::create([
        'name'   => 'Teknisi Reguler Ringkasan',
        'nik'    => 'REG901',
        'group'  => 'reguler',
        'status' => 'active',
    ]);

    $this->teknisiGrubD = Technician::create([
        'name'   => 'Teknisi Grub D Ringkasan',
        'nik'    => 'GRUPD901',
        'group'  => 'grub_d',
        'status' => 'active',
    ]);

    $this->tanggal = now()->subDay()->toDateString();
});

test('kartu jenis pekerjaan memuat IT dan bisa diklik untuk memfilter tabel', function () {
    laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'UJI-IT-01',
        'work_description' => 'Perbaikan jaringan IT uji',
        'jenis_pekerjaan'  => 'IT',
    ]);

    laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'UJI-MEK-01',
        'work_description' => 'Ganti bearing mekanik uji',
        'jenis_pekerjaan'  => 'Mekanik',
    ]);

    $html = $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $this->tanggal)
        ->assertStatus(200)
        ->assertSee('data-kartu="jenis-IT"', false)
        ->assertSee('jenis_pekerjaan=IT', false)
        ->getContent();

    // Angka kartu dihitung sebagai facet: kartu lain tidak menjadi nol.
    expect(angkaKartuRingkasan($html, 'jenis-IT'))->toBe(1)
        ->and(angkaKartuRingkasan($html, 'jenis-Mekanik'))->toBe(1)
        ->and(angkaKartuRingkasan($html, 'total'))->toBe(2);

    $htmlIT = $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $this->tanggal . '&jenis_pekerjaan=IT')
        ->assertStatus(200)
        ->assertSee('Perbaikan jaringan IT uji', false)
        ->assertDontSee('Ganti bearing mekanik uji', false)
        ->getContent();

    // Tabel terfilter ke IT: kartu total mengikuti baris yang tampil.
    expect(angkaKartuRingkasan($htmlIT, 'total'))->toBe(1)
        ->and(angkaKartuRingkasan($htmlIT, 'jenis-Mekanik'))->toBe(1);
});

test('kartu status Continue dan Done tampil di samping filter Reguler/Shift', function () {
    laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'UJI-CONT-01',
        'work_description' => 'Pekerjaan belum tuntas uji',
        'jenis_pekerjaan'  => 'CM',
        'status'           => 'continue',
    ]);

    laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'UJI-DONE-01',
        'work_description' => 'Pekerjaan tuntas uji',
        'jenis_pekerjaan'  => 'CM',
        'status'           => 'completed',
    ]);

    $html = $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $this->tanggal)
        ->assertStatus(200)
        ->assertSee('data-kartu="status-continue"', false)
        ->assertSee('data-kartu="status-completed"', false)
        ->assertSee('status=continue', false)
        ->assertSee('status=completed', false)
        ->getContent();

    expect(angkaKartuRingkasan($html, 'status-continue'))->toBe(1)
        ->and(angkaKartuRingkasan($html, 'status-completed'))->toBe(1)
        ->and(angkaKartuRingkasan($html, 'total'))->toBe(2)
        // Kartu status dirender setelah tab Reguler/Shift (di sebelahnya).
        ->and(strpos($html, 'data-kartu="status-continue"'))
        ->toBeGreaterThan(strpos($html, 'Shift'));

    $htmlContinue = $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $this->tanggal . '&status=continue')
        ->assertStatus(200)
        ->assertSee('Pekerjaan belum tuntas uji', false)
        ->assertDontSee('Pekerjaan tuntas uji', false)
        ->getContent();

    expect(angkaKartuRingkasan($htmlContinue, 'total'))->toBe(1)
        // Chip tanggal ikut memakai filter status yang sedang aktif.
        ->and(angkaChipTanggalRingkasan($htmlContinue, $this->tanggal))->toBe(1);
});

test('total dan chip tanggal menghitung kolaborasi serta salinan multi alat sekali', function () {
    $induk = laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'UJI-INDUK-01',
        'work_description' => 'Pekerjaan induk uji',
        'jenis_pekerjaan'  => 'CM',
    ]);

    // Salinan kolaborasi (untuk teknisi shift) dan salinan multi alat.
    laporanRingkasanUji($this->teknisiGrubD->id, $this->tanggal, [
        'report_code'      => 'UJI-KOLAB-01',
        'work_description' => 'Pekerjaan induk uji',
        'jenis_pekerjaan'  => 'CM',
        'collaborator_of'  => $induk->id,
    ]);

    laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'UJI-MULTI-01',
        'work_description' => 'Pekerjaan induk uji',
        'jenis_pekerjaan'  => 'CM',
        'multi_of'         => $induk->id,
    ]);

    $respons = $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $this->tanggal . '&tampilan=shift&grub=grub_d')
        ->assertStatus(200)
        ->assertSee('Berkolaborasi dengan:', false)
        ->assertDontSee('UJI-KOLAB-01', false)
        ->assertDontSee('UJI-MULTI-01', false);

    $html = $respons->getContent();

    // Satu laporan = satu baris: kartu total, info paginasi, dan chip tanggal
    // harus sama-sama bernilai 1 walau ada 2 baris salinan di database.
    expect(angkaKartuRingkasan($html, 'total'))->toBe(1)
        ->and(angkaChipTanggalRingkasan($html, $this->tanggal))->toBe(1)
        ->and(preg_match('/dari\s*<span[^>]*>1<\/span>\s*pekerjaan/u', $html))->toBe(1);
});

test('panel filter lanjutan berada tepat sebelum tabel dan mempertahankan tanggal', function () {
    laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'UJI-URUT-01',
        'work_description' => 'Pekerjaan uji urutan panel',
        'jenis_pekerjaan'  => 'CM',
    ]);

    $html = $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $this->tanggal)
        ->assertStatus(200)
        ->assertSee('Filter Lanjutan', false)
        ->assertSee('Terapkan Filter', false)
        ->getContent();

    $posisiFilter = strpos($html, 'Terapkan Filter');
    $posisiTabel  = strpos($html, '<table');

    expect($posisiFilter)->not->toBeFalse()
        ->and($posisiTabel)->not->toBeFalse()
        ->and($posisiFilter)->toBeLessThan($posisiTabel);

    // Panel filter mengirim tanggal aktif supaya tidak melompat ke hari ini.
    preg_match('/<details[^>]*id="filter-lanjutan".*?<\/details>/s', $html, $cocok);

    expect($cocok[0] ?? '')->toContain('name="tanggal"');
});

test('tabel memuat kolom Status dengan lencana Done dan Continue', function () {
    // Dua laporan pada tanggal yang sama dengan status berbeda.
    laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'UJI-STS-CONT',
        'work_description' => 'Pekerjaan berstatus continue uji',
        'jenis_pekerjaan'  => 'CM',
        'status'           => 'continue',
    ]);

    laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'UJI-STS-DONE',
        'work_description' => 'Pekerjaan berstatus selesai uji',
        'jenis_pekerjaan'  => 'CM',
        'status'           => 'completed',
    ]);

    $html = $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $this->tanggal)
        ->assertStatus(200)
        // Judul kolom Status ada di thead (label filter bernama "Status Pekerjaan").
        ->assertSee('>Status<', false)
        // Lencana status per baris memakai penanda data-status (hanya ada di kolom ini).
        ->assertSee('data-status="continue"', false)
        ->assertSee('data-status="completed"', false)
        ->getContent();

    // Lencana menampilkan kata Done / Continue, bukan nilai mentah kolom.
    expect(preg_match('/data-status="completed"[^>]*>\s*Done\s*<\/a>/', $html))->toBe(1)
        ->and(preg_match('/data-status="continue"[^>]*>\s*Continue\s*<\/a>/', $html))->toBe(1)
        // Dua laporan = tepat dua lencana status pada tabel.
        ->and(substr_count($html, 'data-status='))->toBe(2);

    // Kolom Status berada di antara kolom Jenis dan Lokasi / Alat.
    $posisiJenis  = strpos($html, '>Jenis<');
    $posisiStatus = strpos($html, '>Status<');
    $posisiLokasi = strpos($html, '>Lokasi / Alat<');

    expect($posisiJenis)->not->toBeFalse()
        ->and($posisiStatus)->not->toBeFalse()
        ->and($posisiLokasi)->not->toBeFalse()
        ->and($posisiJenis)->toBeLessThan($posisiStatus)
        ->and($posisiStatus)->toBeLessThan($posisiLokasi);

    // Lencana memakai tautan filter status yang sama dengan kartu ringkasan.
    expect($html)->toContain('status=continue')->toContain('status=completed');
});

test('filter lokasi hierarki PT departemen area memfilter laporan', function () {
    $ptA = Company::create(['code' => 'PTA', 'name' => 'PT Alfa']);
    $ptB = Company::create(['code' => 'PTB', 'name' => 'PT Beta']);

    $deptA = Department::create(['company_id' => $ptA->id, 'code' => 'DA', 'name' => 'Dept Alfa']);
    $deptB = Department::create(['company_id' => $ptB->id, 'code' => 'DB', 'name' => 'Dept Beta']);

    $areaA1 = Area::create(['department_id' => $deptA->id, 'code' => 'AA1', 'name' => 'Area Alfa Satu']);
    $areaA2 = Area::create(['department_id' => $deptA->id, 'code' => 'AA2', 'name' => 'Area Alfa Dua']);
    $areaB1 = Area::create(['department_id' => $deptB->id, 'code' => 'AB1', 'name' => 'Area Beta Satu']);

    laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'LOK-A1',
        'work_description' => 'Pekerjaan area alfa satu',
        'area_id'          => $areaA1->id,
        'jenis_pekerjaan'  => 'CM',
    ]);
    laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'LOK-A2',
        'work_description' => 'Pekerjaan area alfa dua',
        'area_id'          => $areaA2->id,
        'jenis_pekerjaan'  => 'CM',
    ]);
    laporanRingkasanUji($this->teknisiReguler->id, $this->tanggal, [
        'report_code'      => 'LOK-B1',
        'work_description' => 'Pekerjaan area beta satu',
        'area_id'          => $areaB1->id,
        'jenis_pekerjaan'  => 'CM',
    ]);

    $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $this->tanggal)
        ->assertOk()
        ->assertSee('>Lokasi</p>', false)
        ->assertSee('id="filter-pt-id"', false)
        ->assertSee('name="pt_id"', false)
        ->assertSee('Semua PT')
        ->assertSee('PT PTA - PT Alfa')
        ->assertSee('PT PTB - PT Beta')
        ->assertSee('Pilih PT terlebih dahulu untuk menampilkan pilihan departemen dan area.')
        ->assertDontSee('id="filter-department-id"', false)
        ->assertDontSee('id="filter-area-id"', false)
        ->assertSee('Semua Lokasi')
        ->assertSee('Pekerjaan area alfa satu')
        ->assertSee('Pekerjaan area beta satu');

    $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $this->tanggal . '&pt_id=' . $ptA->id)
        ->assertOk()
        ->assertSee('PT PTA - PT Alfa')
        ->assertSee('id="filter-department-id"', false)
        ->assertSee('DA - Dept Alfa')
        ->assertDontSee('DB - Dept Beta')
        ->assertSee('Pilih departemen untuk menampilkan pilihan area.')
        ->assertDontSee('id="filter-area-id"', false)
        ->assertSee('Pekerjaan area alfa satu')
        ->assertSee('Pekerjaan area alfa dua')
        ->assertDontSee('Pekerjaan area beta satu');

    $htmlDept = $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $this->tanggal . '&department_id=' . $deptA->id)
        ->assertOk()
        ->assertSee('PTA / DA - Dept Alfa')
        ->assertSee('id="filter-area-id"', false)
        ->assertSee('AA1 - Area Alfa Satu')
        ->assertSee('AA2 - Area Alfa Dua')
        ->assertSee('Pekerjaan area alfa satu')
        ->assertDontSee('Pekerjaan area beta satu')
        ->getContent();

    preg_match('/<select name="area_id" id="filter-area-id".*?<\/select>/s', $htmlDept, $selectAreaDept);

    expect($selectAreaDept[0] ?? '')->not->toBe('')
        ->and($selectAreaDept[0])->not->toContain('AB1 - Area Beta Satu');

    $this->actingAs($this->admin)
        ->get('/reports?tanggal=' . $this->tanggal . '&area_id=' . $areaA1->id)
        ->assertOk()
        ->assertSee('PTA / DA / AA1 - Area Alfa Satu')
        ->assertSee('Pekerjaan area alfa satu')
        ->assertDontSee('Pekerjaan area alfa dua')
        ->assertDontSee('Pekerjaan area beta satu');
});


