# Rapikan Tombol Header Assets dengan Menu Collapse

## Ringkasan

- Tombol non-prioritas di header **Asset Management** dikelompokkan ke dropdown
  collapse **Lainnya** (`data-menu-lainnya`, `data-toggle-menu-lainnya`,
  `#menu-aksi-lainnya`):
  - Filter (tombol `toggleFilter()` plus badge filter aktif)
  - Belum Punya Lokasi (plus badge jumlah)
  - Sinkronisasi CM (form POST plus badge jumlah)
  - Export Excel (Import)
  - Export Excel Lengkap
  - Export CSV
  - Import Excel
- Dropdown memakai `aria-expanded`, chevron berputar saat terbuka, menutup saat
  klik di luar / Escape / memilih item.
- Tombol **Equipment Type** (Bank Equipment Type) dan **Tambah Asset** tetap
  tampil langsung di header di luar menu collapse.

## Berkas

- `resources/views/assets/index.blade.php`
- `tests/Feature/AssetHeaderMenuTest.php` (baru)
- `docs/28-assets-management.md`

## Bukti uji

- `php artisan test` — **972 test hijau, 5.534 assertions**.
- `php artisan view:cache` sukses.
- Uji baru: `AssetHeaderMenuTest` memastikan menu collapse berisi seluruh
  tombol non-prioritas di header, tombol Bank Equipment Type & Tambah Asset
  tetap berada di header di luar menu, dan script buka/tutup tersedia.

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
