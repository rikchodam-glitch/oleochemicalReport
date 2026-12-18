# Pencarian Tools dari Kelengkapan

## Ringkasan

- Pencarian Management Tools (`PencarianToolService`) kini ikut mencocokkan
  nama item pada daftar **Kelengkapan** setiap alat (`tool_kelengkapans.nama`).
- Aturan pencarian tetap sama: kata kunci dipecah per token, semua token harus
  cocok (AND), dan satu token boleh cocok pada kode, nama unit, deskripsi,
  kelompok, lokasi, rak, atau salah satu item kelengkapan (OR).
- Pencarian dashboard (`/tools?search=...`) dan endpoint saran (`/tools/cari`)
  sama-sama memunculkan alat yang memiliki kelengkapan cocok.
- Urutan relevansi menambahkan bobot 300 untuk kecocokan kelengkapan
  (`terapkanUrutan`), dan `Tool::scopeCari()` ikut mencari relasi kelengkapan.
- Placeholder pencarian dashboard diperbarui agar menyebut kelengkapan.

## Berkas

- `app/Services/PencarianToolService.php`
- `app/Models/Tool.php`
- `resources/views/tools/index.blade.php`
- `tests/Feature/ToolCatalogSearchTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **966 test hijau, 5.439 assertions**.
- Uji baru: `ToolCatalogSearchTest` mencari alat lewat "mata bor", "charger",
  "kunci pas", multi-kata lintas item kelengkapan ("mata charger"), hasil
  dashboard, hasil saran `/tools/cari`, dan `Tool::scopeCari()`.

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
