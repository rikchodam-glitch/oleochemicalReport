<?php

use App\Models\SpMaterial;
use App\Services\Sparepart\SparepartImportService;
use App\Services\Sparepart\SparepartPantauService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Batas reorder: stok sama dengan minimum/safety masih AMAN; reorder hanya
 * bila stok benar-benar lebih kecil.
 */
beforeEach(function () {
    $this->seed();

    $this->berkas = spUjiBerkas();
    app(SparepartPantauService::class)->imporDariBerkas($this->berkas['pantau']);
    app(SparepartImportService::class)->import([
        SparepartImportService::SUMBER_STOK => $this->berkas['stok'],
        SparepartImportService::SUMBER_PR => $this->berkas['pr'],
        SparepartImportService::SUMBER_PO => $this->berkas['po'],
        SparepartImportService::SUMBER_MRP => $this->berkas['mrp'],
    ]);
});

test('stok sama dengan stok minimum masih aman, stok lebih kecil baru reorder', function () {
    // 30000003 memiliki Safety Stk/Min = 1. Stok tepat 1 harus aman.
    $stokSama = spUjiXlsx('stok-sama-minimum.xlsx', [
        'G001' => [
            ['S. Loc', 'Kode', 'Nama Item', 'Stok Awal', 'Masuk', 'Keluar', 'Sisa Stok', 'UN'],
            ['A1.2', '30000003', 'BEARING UJI', 1, 0, 0, 1, 'PCS'],
        ],
        'MASUK 1' => [['Tanggal', 'Kode', 'Nama Item', 'Qty', 'Uom', 'No. PO', 'Request by']],
        'KELUAR 1' => [['Tanggal', 'Kode', 'Nama Item', 'Jumlah', 'Uom', 'User', 'MvT']],
    ]);

    app(SparepartImportService::class)->import([SparepartImportService::SUMBER_STOK => $stokSama]);

    $material = SpMaterial::query()->where('kode_material', '30000003')->firstOrFail();

    expect((float) $material->stok_tersedia)->toBe(1.0)
        ->and((float) $material->stok_min)->toBe(1.0)
        ->and((bool) $material->reorder)->toBeFalse();

    // Stok 0 (< minimum 1) harus reorder.
    $stokKurang = spUjiXlsx('stok-bawah-minimum.xlsx', [
        'G001' => [
            ['S. Loc', 'Kode', 'Nama Item', 'Stok Awal', 'Masuk', 'Keluar', 'Sisa Stok', 'UN'],
            ['A1.2', '30000003', 'BEARING UJI', 0, 0, 0, 0, 'PCS'],
        ],
        'MASUK 1' => [['Tanggal', 'Kode', 'Nama Item', 'Qty', 'Uom', 'No. PO', 'Request by']],
        'KELUAR 1' => [['Tanggal', 'Kode', 'Nama Item', 'Jumlah', 'Uom', 'User', 'MvT']],
    ]);

    app(SparepartImportService::class)->import([SparepartImportService::SUMBER_STOK => $stokKurang]);

    expect((bool) SpMaterial::query()->where('kode_material', '30000003')->value('reorder'))->toBeTrue();
});

test('perhitungan ulang daftar pantau juga menganggap stok sama minimum aman', function () {
    $material = SpMaterial::query()->where('kode_material', '30000003')->firstOrFail();
    $material->update(['stok_tersedia' => 1.0, 'reorder' => true]);

    app(SparepartPantauService::class)->hitungUlang(['30000003']);

    expect((bool) $material->fresh()->reorder)->toBeFalse()
        ->and((float) $material->fresh()->stok_min)->toBe(1.0);
});

test('migrasi backfill memperbaiki data lama stok sama minimum', function () {
    $material = SpMaterial::create([
        'kode_material' => '39999999',
        'deskripsi'     => 'UJI BACKFILL',
        'stok_min'      => 2.0,
        'stok_tersedia' => 2.0,
        'reorder'       => true,
        'ket'           => 'REORDER - belum ada PR/PO',
        'pr_line'       => 0,
        'po_line'       => 0,
    ]);

    $migrasi = require database_path('migrations/2026_12_01_000001_perbaiki_reorder_stok_sama_minimum.php');
    $migrasi->up();

    expect((bool) $material->fresh()->reorder)->toBeFalse()
        ->and((string) $material->fresh()->ket)->toBe('AMAN');
});
