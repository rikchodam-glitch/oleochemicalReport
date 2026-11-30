# Drag & drop multi-foto pada form edit Asset

## Ringkasan

- Form Edit Asset kini memiliki dropzone untuk **drag & drop beberapa foto
  sekaligus**, atau klik untuk membuka pemilih file.
- File yang dipilih/di-drop ditambahkan ke daftar (bukan menimpa pilihan
  sebelumnya), ditampilkan sebagai thumbnail, dan bisa dihapus satu per satu
  sebelum form disimpan.
- Validasi sisi browser: hanya gambar, maksimal 10 MB per file; duplikat file
  yang sama dilewati. Input tetap `photos[]` multiple sehingga controller
  menerima semua foto.
- Foto lama dan checkbox `hapus_foto[]` tidak berubah.
- Text dropzone dan input tetap dapat diakses lewat keyboard.

## Berkas

- `resources/views/assets/edit.blade.php`
- `tests/Feature/AssetManagementTest.php`
- `docs/28-assets-management.md`

## Bukti uji

- `AssetManagementTest`: **7 test hijau, 31 assertions** (termasuk test markup
  dropzone).
- Seluruh suite: **895 test hijau, 4.621 assertions**.
- `php artisan view:cache` dan `npm run build` sukses.

## Catatan deploy

- Tidak ada migrasi baru.
- Perubahan hanya di Blade/JavaScript form edit asset.
- Berkas kotor sesi lain di copy DEV tidak ikut di-commit.
