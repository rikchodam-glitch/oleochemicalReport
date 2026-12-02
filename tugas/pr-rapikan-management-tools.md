# Rapikan tampilan Management Tools

## Ringkasan

- **Modal edit alat diperbaiki**: panel lebih lebar (`max-w-2xl`), header/footer
  menempel, isi dapat discroll sendiri, dan posisi scroll direset setiap modal
  dibuka. Field bawah tidak lagi terpotong pada layar pendek.
- **Navigasi dirapikan**:
  - Tab utama kini **Dashboard Tools**, **Setting**, dan **Riwayat**.
  - **Setting** menyatukan sub-tab **Jenis & Kelompok**, **Lokasi & Rak**, dan
    **Tool Keeper**.
  - **Riwayat** menyatukan sub-tab **Peminjaman** dan **Barang Kembali**.
- **Gambar default alat**: alat tanpa foto memakai
  `public/images/tools/default-tool.svg` pada dashboard, detail alat, form
  pinjam/kembali, daftar pinjaman, dan halaman Barang Kembali.
- Popover edit pada halaman Setting tidak lagi terpotong oleh `overflow-hidden`
  card.

## Berkas

- `resources/views/tools/partials/_tabs.blade.php`
- `resources/views/tools/partials/_tabs-setting.blade.php` (baru)
- `resources/views/tools/partials/_tabs-riwayat.blade.php` (baru)
- `resources/views/tools/partials/_foto-alat.blade.php` (baru)
- `public/images/tools/default-tool.svg` (baru)
- `resources/views/tools/partials/_modal-alat.blade.php`
- `resources/views/tools/katalog.blade.php`
- `resources/views/tools/lokasi-rak.blade.php`
- `resources/views/tools/keeper.blade.php`
- `resources/views/tools/riwayat.blade.php`
- `resources/views/tools/returns.blade.php`
- `resources/views/tools/partials/_kartu-ringkas.blade.php`
- `resources/views/tools/partials/_form-pinjam.blade.php`
- `resources/views/tools/partials/_form-kembali.blade.php`
- `resources/views/alat/index.blade.php`
- `resources/views/alat/show.blade.php`
- `tests/Feature/ManagementToolsTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `ManagementToolsTest`: **11 test hijau, 79 assertions**.
- Seluruh suite: **905 test hijau, 4.673 assertions**.
- `php artisan view:cache` dan `npm run build` sukses.

## Catatan deploy

- Tidak ada migrasi database.
- Setelah merge, jalankan `Deploy-Laporan.bat` di komputer integrator.
- Berkas kotor sesi lain di copy DEV tidak ikut di-commit.
