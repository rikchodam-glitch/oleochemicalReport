<?php

use App\Models\Tool;
use App\Models\ToolGroup;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();
});

/**
 * Baca berkas xlsx hasil export tools menjadi sheet dan daftar header.
 *
 * @return array{sheet: \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet, headers: array<int, string>}
 */
function bacaExportToolsExcel(string $isi): array
{
    $path = tempnam(sys_get_temp_dir(), 'tools-export-') . '.xlsx';
    file_put_contents($path, $isi);

    $spreadsheet = IOFactory::load($path);
    $sheet       = $spreadsheet->getActiveSheet();
    $jumlahKolom = Coordinate::columnIndexFromString($sheet->getHighestColumn());
    $headers     = [];

    for ($i = 1; $i <= $jumlahKolom; $i++) {
        $headers[$i] = (string) $sheet->getCell(Coordinate::stringFromColumnIndex($i) . '4')->getValue();
    }

    unlink($path);

    return ['sheet' => $sheet, 'headers' => $headers];
}

/**
 * @param  \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet
 * @param  array<int, string>                             $headers
 * @return array<string, string>
 */
function nilaiBarisExportTools($sheet, array $headers, int $baris): array
{
    $hasil = [];

    foreach ($headers as $kolom => $judul) {
        $hasil[$judul] = (string) $sheet->getCell(Coordinate::stringFromColumnIndex($kolom) . $baris)->getValue();
    }

    return $hasil;
}

test('export excel tools memakai A4, kolom wajib, dan urutan kelompok', function () {
    $lokasiBeta  = ToolLocation::create(['name' => 'Lemari Beta']);
    $rakBeta     = ToolRack::create(['tool_location_id' => $lokasiBeta->id, 'name' => 'Rak 1']);
    $lokasiAlpha = ToolLocation::create(['name' => 'Lemari Alpha']);
    $rakAlpha    = ToolRack::create(['tool_location_id' => $lokasiAlpha->id, 'name' => 'Rak 2']);

    $grupZeta  = ToolGroup::create(['name' => 'Grup Zeta']);
    $grupAlpha = ToolGroup::create(['name' => 'Grup Alpha']);

    Tool::create([
        'tool_rack_id'  => $rakBeta->id,
        'tool_group_id' => $grupZeta->id,
        'name'          => 'Bor Zeta',
        'code'          => 'TAG-002',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    Tool::create([
        'tool_rack_id'  => $rakAlpha->id,
        'tool_group_id' => $grupAlpha->id,
        'name'          => 'Kunci Alpha',
        'code'          => 'TAG-001',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    Tool::create([
        'tool_rack_id'  => $rakBeta->id,
        'tool_group_id' => $grupAlpha->id,
        'name'          => 'Tang Alpha',
        'code'          => 'TAG-003',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('tools.export', ['group_by' => 'kelompok']))
        ->assertOk();

    expect($response->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    ['sheet' => $sheet, 'headers' => $headers] = bacaExportToolsExcel($response->streamedContent());

    expect(array_values($headers))->toBe(['Kelompok', 'Tagging', 'Nama Alat', 'Lokasi'])
        ->and((string) $sheet->getCell('A1')->getValue())->toContain('DAFTAR ALAT')
        ->and((string) $sheet->getCell('A3')->getValue())->toContain('Dikelompokkan berdasarkan: Kelompok')
        ->and((string) $sheet->getCell('A3')->getValue())->toContain('Jumlah: 3 alat')
        ->and($sheet->getPageSetup()->getPaperSize())->toBe(PageSetup::PAPERSIZE_A4)
        ->and($sheet->getPageSetup()->getOrientation())->toBe(PageSetup::ORIENTATION_LANDSCAPE)
        ->and($sheet->getPageSetup()->getFitToWidth())->toBe(1)
        ->and($sheet->getPageSetup()->getFitToHeight())->toBe(0);

    $baris5 = nilaiBarisExportTools($sheet, $headers, 5);
    $baris6 = nilaiBarisExportTools($sheet, $headers, 6);
    $baris7 = nilaiBarisExportTools($sheet, $headers, 7);

    expect($baris5['Kelompok'])->toBe('Grup Alpha')
        ->and($baris5['Nama Alat'])->toBe('Kunci Alpha')
        ->and($baris5['Lokasi'])->toBe('Lemari Alpha')
        ->and($baris6['Kelompok'])->toBe('Grup Alpha')
        ->and($baris6['Nama Alat'])->toBe('Tang Alpha')
        ->and($baris6['Lokasi'])->toBe('Lemari Beta')
        ->and($baris7['Kelompok'])->toBe('Grup Zeta')
        ->and($baris7['Nama Alat'])->toBe('Bor Zeta');
});

test('export group_by lokasi menaruh Lokasi pertama, Kelompok terakhir, dan kolom opsional terpilih', function () {
    $lokasiBeta  = ToolLocation::create(['name' => 'Lemari Beta']);
    $rakBeta     = ToolRack::create(['tool_location_id' => $lokasiBeta->id, 'name' => 'Rak Beta']);
    $lokasiAlpha = ToolLocation::create(['name' => 'Lemari Alpha']);
    $rakAlpha    = ToolRack::create(['tool_location_id' => $lokasiAlpha->id, 'name' => 'Rak Alpha']);

    $grupZeta  = ToolGroup::create(['name' => 'Grup Zeta']);
    $grupAlpha = ToolGroup::create(['name' => 'Grup Alpha']);

    $alatBeta = Tool::create([
        'tool_rack_id'  => $rakBeta->id,
        'tool_group_id' => $grupAlpha->id,
        'name'          => 'Bor Beta',
        'code'          => 'TAG-B02',
        'status'        => Tool::STATUS_TIDAK_LENGKAP,
        'kondisi'       => Tool::KONDISI_TIDAK_LENGKAP,
        'note'          => 'Deskripsi Beta',
    ]);
    $alatBeta->kelengkapans()->createMany([
        ['nama' => 'Mata Bor'],
        ['nama' => 'Charger'],
    ]);
    $alatBeta->keterangans()->create([
        'kondisi'    => 'tidak_lengkap',
        'keterangan' => 'Kurang charger',
    ]);

    Tool::create([
        'tool_rack_id'  => $rakAlpha->id,
        'tool_group_id' => $grupZeta->id,
        'name'          => 'Gergaji Alpha',
        'code'          => 'TAG-A01',
        'status'        => Tool::STATUS_TERSEDIA,
        'note'          => 'Deskripsi Alpha',
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('tools.export', [
            'group_by' => 'lokasi',
            'kolom'    => ['status', 'rak', 'deskripsi', 'kelengkapan', 'keterangan'],
        ]))
        ->assertOk();

    ['sheet' => $sheet, 'headers' => $headers] = bacaExportToolsExcel($response->streamedContent());

    expect(array_values($headers))->toBe([
        'Lokasi', 'Tagging', 'Nama Alat', 'Status', 'Rak', 'Deskripsi', 'Kelengkapan', 'Keterangan', 'Kelompok',
    ]);

    $baris5 = nilaiBarisExportTools($sheet, $headers, 5);
    $baris6 = nilaiBarisExportTools($sheet, $headers, 6);

    expect($baris5['Lokasi'])->toBe('Lemari Alpha')
        ->and($baris5['Nama Alat'])->toBe('Gergaji Alpha')
        ->and($baris5['Kelompok'])->toBe('Grup Zeta')
        ->and($baris6['Lokasi'])->toBe('Lemari Beta')
        ->and($baris6['Tagging'])->toBe('TAG-B02')
        ->and($baris6['Status'])->toBe('Tidak Lengkap')
        ->and($baris6['Rak'])->toBe('Rak Beta')
        ->and($baris6['Deskripsi'])->toBe('Deskripsi Beta')
        ->and($baris6['Kelengkapan'])->toBe('Mata Bor, Charger')
        ->and($baris6['Keterangan'])->toBe('Kurang charger')
        ->and($baris6['Kelompok'])->toBe('Grup Alpha');
});

test('export excel tools mengikuti filter aktif dan memvalidasi pilihan kelompokan', function () {
    $lokasi = ToolLocation::create(['name' => 'Lemari Filter']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Filter']);
    $grup   = ToolGroup::create(['name' => 'Grup Filter']);

    Tool::create([
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Bor Rusak',
        'code'          => 'FLT-001',
        'status'        => Tool::STATUS_RUSAK,
    ]);

    Tool::create([
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Bor Tersedia',
        'code'          => 'FLT-002',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('tools.export', ['status' => 'rusak']))
        ->assertOk();

    ['sheet' => $sheet, 'headers' => $headers] = bacaExportToolsExcel($response->streamedContent());

    expect((string) $sheet->getCell('A3')->getValue())->toContain('Status: Rusak')
        ->and((string) $sheet->getCell('A3')->getValue())->toContain('Jumlah: 1 alat')
        ->and(nilaiBarisExportTools($sheet, $headers, 5)['Nama Alat'])->toBe('Bor Rusak');

    $this->actingAs($this->admin)
        ->from(route('tools.index'))
        ->get(route('tools.export', ['group_by' => 'ngawur']))
        ->assertRedirect(route('tools.index'))
        ->assertSessionHasErrors('group_by');
});

test('dashboard menampilkan tombol export dan popup pengaturan export', function () {
    $this->actingAs($this->admin)
        ->get(route('tools.index', ['search' => 'bor', 'status' => 'rusak']))
        ->assertOk()
        ->assertSee('data-buka-export-tools', false)
        ->assertSee('id="modal-export-tools"', false)
        ->assertSee('name="group_by"', false)
        ->assertSee('value="kelompok"', false)
        ->assertSee('value="lokasi"', false)
        ->assertSee('name="kolom[]"', false)
        ->assertSee('value="deskripsi"', false)
        ->assertSee('value="kelengkapan"', false)
        ->assertSee('Kelompok')
        ->assertSee('Tagging')
        ->assertSee('Nama Alat')
        ->assertSee('Lokasi')
        ->assertSee('Download Excel')
        ->assertSee('name="search" value="bor"', false)
        ->assertSee('name="status" value="rusak"', false);
});
