# Reorder batas minimum dan pencarian pintar Sparepart

## Ringkasan

- **Batas reorder**: stok yang **sama dengan** stok minimum/Safety Stk MRP kini
  **AMAN**; material baru berstatus **REORDER** bila stok benar-benar **lebih
  kecil** dari minimum. Perubahan diterapkan pada jalur import dan perhitungan
  ulang daftar pantau.
- **Pencarian seperti Asset Management**: kotak pencarian Sparepart diganti
  komponen pencarian bersama dengan dropdown saran:
  - **Material** (kode, deskripsi, nomor PR/PO, vendor, purchaser, tipe MRP);
  - **Vendor**;
  - **Tipe MRP**.
- Kata kunci dipecah menjadi token; semua token harus cocok (AND). Pencarian
  tabel utama memakai aturan yang sama, jadi `seal uji` tidak lagi gagal hanya
  karena spasi.
- Migrasi data **`2026_12_01_000001_perbaiki_reorder_stok_sama_minimum`**
  memperbaiki baris lama yang masih tersimpan REORDER padahal stok sudah sama
  dengan minimum; status langsung benar setelah migrasi, tanpa menunggu import.

## Berkas

- `app/Services/Sparepart/SparepartImportService.php`
- `app/Services/Sparepart/SparepartPantauService.php`
- `app/Services/Sparepart/Concerns/SparepartHitungTrait.php`
- `app/Services/Sparepart/SparepartSearchService.php` (baru)
- `app/Http/Controllers/Traits/SparepartExportTrait.php`
- `app/Http/Controllers/SparepartController.php`
- `app/Http/Controllers/SparepartSearchController.php` (baru)
- `resources/views/partials/_pencarian-entitas.blade.php`
- `resources/views/sparepart/index.blade.php`
- `routes/web.php`
- `tests/Feature/SparepartReorderBatasTest.php` (baru)
- `tests/Feature/SparepartSearchTest.php` (baru)
- `database/migrations/2026_12_01_000001_perbaiki_reorder_stok_sama_minimum.php` (baru)
- `docs/15-modul-spare-part.md`

## Bukti uji

- `php artisan test --filter=Sparepart`: **78 test hijau, 454 assertions**.
- Seluruh suite: **902 test hijau, 4.647 assertions**.
- `php artisan view:cache` dan `npm run build` sukses.

## Catatan deploy

- Ada migrasi data; `Deploy-Laporan.bat` menjalankan migrasi sehingga data lama
  langsung memakai aturan baru.
- Setelah merge, jalankan `Deploy-Laporan.bat` di komputer integrator.
- Berkas kotor sesi lain di copy DEV tidak ikut di-commit.
