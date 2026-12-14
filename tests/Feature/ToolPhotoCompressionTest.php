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
 * Buat PNG uji dengan latar transparan dan blok warna acak di bagian tengah.
 *
 * @param  int    $lebar  Lebar gambar (piksel)
 * @param  int    $tinggi Tinggi gambar (piksel)
 * @return string Path berkas sementara
 */
function buatGambarUjiKompresiTool(int $lebar, int $tinggi): string
{
    $gambar = imagecreatetruecolor($lebar, $tinggi);

    imagealphablending($gambar, false);
    imagesavealpha($gambar, true);

    $transparan = imagecolorallocatealpha($gambar, 0, 0, 0, 127);
    imagefill($gambar, 0, 0, $transparan);

    for ($y = 20; $y < $tinggi - 20; $y += 8) {
        for ($x = 20; $x < $lebar - 20; $x += 8) {
            $warna = imagecolorallocatealpha(
                $gambar,
                random_int(0, 255),
                random_int(0, 255),
                random_int(0, 255),
                random_int(0, 20)
            );

            imagefilledrectangle(
                $gambar,
                $x,
                $y,
                min($x + 7, $lebar - 21),
                min($y + 7, $tinggi - 21),
                $warna
            );
        }
    }

    $path = tempnam(sys_get_temp_dir(), 'alat_uji_');
    imagepng($gambar, $path);
    imagedestroy($gambar);

    return $path;
}

/**
 * Buat JPEG uji (tanpa transparansi) untuk mensimulasikan foto lama
 * hasil konversi JPEG berlatar putih.
 *
 * @param  int    $lebar  Lebar gambar (piksel)
 * @param  int    $tinggi Tinggi gambar (piksel)
 * @return string Path berkas sementara
 */
function buatGambarOpaqueUjiTool(int $lebar, int $tinggi): string
{
    $gambar = imagecreatetruecolor($lebar, $tinggi);
    imagefill($gambar, 0, 0, imagecolorallocate($gambar, 255, 255, 255));
    imagefilledrectangle($gambar, 20, 20, $lebar - 20, $tinggi - 20, imagecolorallocate($gambar, 30, 120, 200));

    $path = tempnam(sys_get_temp_dir(), 'alat_opaque_');
    imagejpeg($gambar, $path, 90);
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

test('upload foto alat otomatis dikompres ke webp transparan tanpa ubah dimensi', function () {
    Storage::fake('public');

    $pathAsal = buatGambarUjiKompresiTool(800, 500);

    try {
        $this->actingAs($this->admin)->post(route('tools.items.store'), [
            'tool_rack_id'  => $this->rak->id,
            'tool_group_id' => $this->grup->id,
            'name'          => 'Alat Foto Uji',
            'code'          => 'FOTO-001',
            'status'        => Tool::STATUS_TERSEDIA,
            'photo'         => new UploadedFile($pathAsal, 'alat.png', 'image/png', null, true),
        ])->assertRedirect();

        $alat = Tool::query()->where('code', 'FOTO-001')->firstOrFail();
        $disk = Storage::disk('public');

        expect($alat->photo_path)->toEndWith('.webp')
            ->and($disk->exists($alat->photo_path))->toBeTrue();

        [$lebar, $tinggi] = getimagesize($disk->path($alat->photo_path));

        expect($lebar)->toBe(800)->and($tinggi)->toBe(500);

        $gambar = imagecreatefromwebp($disk->path($alat->photo_path));
        $warna  = imagecolorat($gambar, 0, 0);
        $alpha  = ($warna >> 24) & 0x7F;

        expect($alpha)->toBeGreaterThan(0);

        imagedestroy($gambar);
    } finally {
        @unlink($pathAsal);
    }
});

test('command kompres foto menghasilkan webp transparan dan mencadangkan aslinya', function () {
    Storage::fake('public');
    Storage::fake('local');

    $pathAsal = buatGambarUjiKompresiTool(640, 400);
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

    $this->artisan('tools:kompres-foto', ['--cadangkan' => true, '--semua' => true])->assertSuccessful();

    $alat->refresh();
    $disk = Storage::disk('public');

    expect($alat->photo_path)->toBe('tools/photos/lama.webp')
        ->and($disk->exists('tools/photos/lama.png'))->toBeFalse()
        ->and($disk->exists('tools/photos/lama.webp'))->toBeTrue()
        ->and(Storage::disk('local')->exists('tools-foto-asli/tools/photos/lama.png'))->toBeTrue();

    [$lebar, $tinggi] = getimagesize($disk->path('tools/photos/lama.webp'));

    expect($lebar)->toBe(640)->and($tinggi)->toBe(400);

    $gambar = imagecreatefromwebp($disk->path('tools/photos/lama.webp'));
    $warna  = imagecolorat($gambar, 0, 0);

    expect(($warna >> 24) & 0x7F)->toBeGreaterThan(0);

    imagedestroy($gambar);

    @unlink($pathAsal);
});

test('opsi dari cadangan memulihkan transparansi foto yang sudah menjadi jpg', function () {
    Storage::fake('public');
    Storage::fake('local');

    $pathOpaque = buatGambarOpaqueUjiTool(800, 500);
    $pathAsli   = buatGambarUjiKompresiTool(640, 400);

    Storage::disk('public')->put('tools/photos/pulih.jpg', (string) file_get_contents($pathOpaque));
    Storage::disk('local')->put('tools-foto-asli/tools/photos/pulih.png', (string) file_get_contents($pathAsli));

    $alat = Tool::create([
        'tool_rack_id'  => $this->rak->id,
        'tool_group_id' => $this->grup->id,
        'name'          => 'Alat Foto Pulih',
        'code'          => 'FOTO-003',
        'photo_path'    => 'tools/photos/pulih.jpg',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $this->artisan('tools:kompres-foto', ['--dari-cadangan' => true])->assertSuccessful();

    $alat->refresh();
    $disk = Storage::disk('public');

    expect($alat->photo_path)->toBe('tools/photos/pulih.webp')
        ->and($disk->exists('tools/photos/pulih.jpg'))->toBeFalse()
        ->and($disk->exists('tools/photos/pulih.webp'))->toBeTrue()
        ->and(Storage::disk('local')->exists('tools-foto-asli/tools/photos/pulih.png'))->toBeTrue();

    [$lebar, $tinggi] = getimagesize($disk->path('tools/photos/pulih.webp'));

    expect($lebar)->toBe(640)->and($tinggi)->toBe(400);

    $gambar = imagecreatefromwebp($disk->path('tools/photos/pulih.webp'));
    $warna  = imagecolorat($gambar, 0, 0);

    expect(($warna >> 24) & 0x7F)->toBeGreaterThan(0);

    imagedestroy($gambar);

    @unlink($pathOpaque);
    @unlink($pathAsli);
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
        'code'          => 'FOTO-004',
        'photo_path'    => 'tools/photos/uji.png',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $this->artisan('tools:kompres-foto', ['--uji' => true, '--semua' => true])->assertSuccessful();

    expect($alat->fresh()->photo_path)->toBe('tools/photos/uji.png');

    Storage::disk('public')->assertExists('tools/photos/uji.png');

    @unlink($pathAsal);
});
