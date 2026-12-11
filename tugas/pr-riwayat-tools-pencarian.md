# Pencarian, filter, dan pagination riwayat peminjaman alat

## Ringkasan

- **Sub-tab Barang Kembali dihapus** dari halaman Riwayat. Halaman Barang
  Kembali tetap bisa dibuka dari halaman Peminjaman Alat.
- **Pagination**: riwayat menampilkan 25 transaksi per halaman; nomor halaman
  1, 2, 3, dst. muncul bila hasil lebih dari 25.
- **Filter bulan/tahun**: filter lanjutan mendapat pilihan Bulan dan Tahun.
  Tahun saja memfilter satu tahun penuh; bulan + tahun memfilter satu bulan;
  bulan saja memakai tahun berjalan.
- **Pencarian riwayat pintar**: kotak pencarian dengan dropdown saran seperti
  pencarian tools. Saran dikelompokkan menjadi Kode Pinjaman, Alat, Peminjam,
  dan Tools Box. Pencarian mencakup kode pinjaman, nama/kode alat, nama/NIK
  peminjam, departemen, lemari/rak, petugas, serta catatan pinjam/pengembalian.
- Endpoint saran baru: `GET /tools/riwayat/cari` (`tools.loans.cari`).

## Berkas

- `app/Services/PencarianRiwayatToolService.php` (baru)
- `app/Http/Controllers/ToolLoanSearchController.php` (baru)
- `app/Http/Controllers/ToolLoanController.php`
- `routes/web.php`
- `resources/views/tools/riwayat.blade.php`
- `resources/views/tools/returns.blade.php`
- `resources/views/tools/partials/_tabs-riwayat.blade.php` (dihapus)
- `resources/views/partials/_pencarian-entitas.blade.php`
- `tests/Feature/ToolRiwayatTest.php` (baru)
- `tests/Feature/ManagementToolsTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- Seluruh suite: **934 test hijau, 4.885 assertions**.
- `php artisan view:cache` sukses.
- `npm run build` sukses.

## Catatan deploy

- Tidak ada migrasi database baru.
- Setelah merge, jalankan `Deploy-Laporan.bat` di komputer integrator.
- Berkas kotor sesi lain di copy DEV tidak ikut di-commit.
