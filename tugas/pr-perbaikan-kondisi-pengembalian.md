# Perbaiki pengembalian alat dan ringkasan dashboard

## Ringkasan

- **Perbaikan aksi Kembalikan**: popup pengembalian kini mengirim
  `loan_ids[]` sehingga tidak lagi gagal dengan pesan
  "The loan ids field is required".
- **Dashboard Tools**: status bar Total / Tersedia / Dipakai / Rusak / Kembali
  dihapus.
- **Setting**: jumlah **Total Alat** dipindah dan ditampilkan di halaman Setting.
- **Riwayat**: ditambahkan hitungan alat **Tidak Lengkap** dan **Rusak**.
- Test baru memastikan form popup membawa `loan_ids[]`.

## Berkas

- `resources/views/tools/partials/_modal-kembali.blade.php`
- `app/Http/Controllers/ToolController.php`
- `app/Http/Controllers/ToolLoanController.php`
- `resources/views/tools/index.blade.php`
- `resources/views/tools/katalog.blade.php`
- `resources/views/tools/riwayat.blade.php`
- `tests/Feature/ToolReturnConditionTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- Seluruh suite: **930 test hijau, 4.858 assertions**.
- `php artisan view:cache` sukses.
- `npm run build` sukses.

## Catatan deploy

- Tidak ada migrasi baru pada PR ini.
- Setelah merge, jalankan `Deploy-Laporan.bat` di komputer integrator.
- Berkas kotor sesi lain di copy DEV tidak ikut di-commit.
