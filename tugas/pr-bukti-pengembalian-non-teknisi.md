# Bukti pengembalian khusus Non-Teknisi lewat checkout

## Ringkasan

- Tombol **Bukti Pinjam** dan **Bukti Kembali** di Riwayat dihapus.
- **Bukti Kembali** dipertahankan hanya untuk peminjaman **Non-Teknisi** yang
  dilakukan lewat **Tools Box/checkout**. Dokumen berlaku **per transaksi box**,
  bukan per alat, dan baru tersedia setelah seluruh isi box dikembalikan.
- Pinjaman satuan dan peminjaman teknisi tidak lagi memiliki tombol bukti.
- Route dokumen tunggal (`loans.dokumen-tunggal`) dan method `dokumenTunggal`
  dihapus. Route `tools.loans.dokumen` sekarang hanya menghasilkan Bukti
  Pengembalian untuk box Non-Teknisi yang sudah selesai; akses lain ditolak.
- Pengujian `ToolBoxTest` disesuaikan: Bukti Kembali Non-Teknisi tetap dapat
  dibuka, sedangkan tombol Bukti Pinjam/Bukti Kembali lain tidak tampil.

## Berkas

- `resources/views/tools/riwayat.blade.php`
- `app/Http/Controllers/ToolLoanController.php`
- `routes/web.php`
- `tests/Feature/ToolBoxTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- Seluruh suite: **934 test hijau, 4.883 assertions**.
- `php artisan view:cache` sukses.
- `npm run build` sukses.

## Catatan deploy

- Tidak ada migrasi database baru.
- Setelah merge, jalankan `Deploy-Laporan.bat` di komputer integrator.
- Berkas kotor sesi lain di copy DEV tidak ikut di-commit.
