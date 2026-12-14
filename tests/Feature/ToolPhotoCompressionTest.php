<?php

use App\Models\Tool;
use App\Models\ToolGroup;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Buat gambar uji berukuran tertentu dengan pola acak.
 *
 * Format JPEG kualitas 100 dipakai untuk menguji penurunan kualitas; format
 * PNG dipakai untuk menguji konversi path .png -> .jpg.
 *
 * @param  int    $lebar   Lebar gambar (piksel)
 * @param  int    $tinggi  Tinggi gambar (piksel)
 * @param  string $format  'jpg' atau 'png'
 * @return string Path berkas sementara
 */
function buatGambarUjiKompresiTool(int $lebar, int $tinggi, string $format = 'jpg'): string
{
    $gambar = imagecreatetruecolor($lebar, $tinggi);

    for ($y = 0; $y < $tinggi; $y += 8) {
        for ($x = 0; $x < $lebar; $x += 8) {
            $warna = imagecolorallocate(
                $gambar,
                random_int(0, 255),
                random_int(0, 255),
                random_int(0, 255)
            );

            imagefilledrectangle(
                $gambar,
                $x,
                $y,
                min($x + 7, $lebar - 1),
                min($y + 7, $tinggi - 1),
                $warna
            );
        }
    }

    $path = tempnam(sys_get_temp_dir(), 'alat_uji_');

    if ($format === 'png') {
        imagepng($gambar, $path);
    } else {
        imagejpeg($gambar, $path, 100);
    }

    imagedestroy($gambar);

    return $path;
}

beforeEach(function () {
    $this->seed();

    $this->admin  = User::where('email', 'admin@oleochemical.pro')->firstOrFail();
    $this->lokasi = ToolLocation::create(['name' => 'Lemari Foto']);
    $this->rak    = ToolRack::create([
        'tool_location_id' => $this->lokasi->id,
        'name'             => 'Rak Foto',
    ]);
    $this->grup   = ToolGroup::create(['name' => 'Kelompok Foto']);
});

test('upload foto alat otomatis dikompres tanpa mengubah dimensi', function () {
    Storage::fake('public');

    $pathAsal = buatGambarUjiKompresiTool(800, 500);
    $ukuranAsal = (int) filesize($pathAsal);

    try {
        $this->actingAs($this->admin)->post(route('tools.items.store'), [
            'tool_rack_id'  => $this->rak->id,
            'tool_group_id' => $this->grup->id,
            'name'          => 'Alat Foto Uji',
            'code'          => 'FOTO-001',
            'status'        => Tool::STATUS_TERSEDIA,
            'photo'         => new UploadedFile($pathAsal, 'alat.jpg', 'image/jpeg', null, true),
        ])->assertRedirect();

        $alat = Tool::query()->where('code', 'FOTO-001')->firstOrFail();

        expect($alat->photo_path)->toEndWith('.jpg');

        $disk = Storage::disk('public');

        expect($disk->exists($alat->photo_path))->toBeTrue();

        [$lebar, $tinggi] = getimagesize($disk->path($alat->photo_path));

        expect($lebar)->toBe(800)
            ->and($tinggi)->toBe(500)
            ->and($disk->size($alat->photo_path))->toBeLessThan($ukuranAsal);
    } finally {
        @unlink($pathAsal);
    }
});

test('command kompres foto mempertahankan dimensi dan mencadangkan aslinya', function () {
    Storage::fake('public');
    Storage::fake('local');

    $pathAsal = buatGambarUjiKompresiTool(640, 400, 'png');
    $isi      = (string) file_get_contents($pathAsal);

    Storage::disk('public')->put('tools/photos/lama.png', $isi);

    $alat = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Alat Foto Lama',
        'code'          => 'FOTO-002',
        'photo_path'    => 'tools/photos/lama.png',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $this->artisan('tools:kompres-foto', ['--cadangkan' => true])->assertSuccessful();

    $alat->refresh();
    $disk = Storage::disk('public');

    expect($alat->photo_path)->toBe('tools/photos/lama.jpg')
        ->and($disk->exists('tools/photos/lama.png'))->toBeFalse()
        ->and($disk->exists('tools/photos/lama.jpg'))->toBeTrue()
        ->and(Storage::disk('local')->exists('tools-foto-asli/tools/photos/lama.png'))->toBeTrue();

    [$lebar, $tinggi] = getimagesize($disk->path('tools/photos/lama.jpg'));

    expect($lebar)->toBe(640)->and($tinggi)->toBe(400);

    @unlink($pathAsal);
});

test('opsi uji command kompres tidak mengubah berkas foto', function () {
    Storage::fake('public');

    $pathAsal = buatGambarUjiKompresiTool(300, 200);
    $isi      = (string) file_get_contents($pathAsal);

    Storage::disk('public')->put('tools/photos/uji.png', $isi);

    $alat = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Alat Foto Uji Kering',
        'code'          => 'FOTO-003',
        'photo_path'    => 'tools/photos/uji.png',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $this->artisan('tools:kompres-foto', ['--uji' => true])->assertSuccessful();

    expect($alat->fresh()->photo_path)->toBe('tools/photos/uji.png');

    Storage::disk('public')->assertExists('tools/photos/uji.png');

    @unlink($pathAsal);
});
