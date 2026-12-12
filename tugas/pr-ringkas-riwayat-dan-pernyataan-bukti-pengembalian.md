# Ringkas Riwayat dan Pernyataan Bukti Pengembalian Dinamis

## Ringkasan

- **Halaman Riwayat**: baris per alat hanya menampilkan badge **Dikembalikan**
  (warna mengikuti kondisi) atau **Dipinjam**. Klik badge membuka popup detail
  berisi kode pinjaman, **Tanggal Pinjam**, **Tanggal Kembali**, durasi, kondisi
  kembali, catatan/remarks, dan lokasi/rak. Tanggal tidak lagi tampil permanen
  di baris.
- **Kop bukti pengembalian**: logo OM dihapus; judul **BUKTI PENGEMBALIAN
  ALAT**, di bawahnya **Departement Maintenance**, lalu No. Bukti dan tanggal,
  semuanya center.
- **Tabel identitas**: kolom Tools Box dan Diterima Oleh dihapus. Nama Tools Box
  yang non-custom dicantumkan pada bagian **Daftar Alat yang Dikembalikan**.
- **Pernyataan menyesuaikan kondisi**:
  - Semua normal: peminjam menyatakan seluruh alat kembali dengan kondisi
    **Lengkap/Normal** dan telah menyerahkan alat seperti semula.
  - Ada kondisi lain: pernyataan menyebut kondisi **Tidak Lengkap/Rusak** dalam
    huruf tebal beserta nama alat yang dimaksud, plus tanggung jawab penggantian
    untuk alat yang tidak lengkap/rusak/hilang.

## Berkas

- `resources/views/tools/riwayat.blade.php`
- `resources/views/tools/dokumen-peminjaman.blade.php`
- `tests/Feature/ToolBoxTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **937 test hijau, 4.953 assertions**.
- `php artisan view:cache` sukses.

## Catatan deploy

- Tidak ada migrasi baru; hanya perubahan tampilan dan teks.
