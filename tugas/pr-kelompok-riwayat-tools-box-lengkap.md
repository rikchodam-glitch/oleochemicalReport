# Riwayat menampilkan seluruh alat dalam satu grup Tools Box

## Ringkasan

- Sebelumnya halaman **Riwayat** mengelompokkan pinjaman hanya berdasarkan
  `tool_box_loan_id`. Alat yang lebih dulu dikembalikan dilepas dari grup
  (`tool_box_loan_id` menjadi null), sehingga grup box hanya menampilkan satu
  alat terakhir dan sisanya muncul sebagai entri terpisah/Tanpa Tools Box.
- Pengelompokan sekarang memakai `tool_box_loan_id` dengan fallback
  `tool_box_loan_id_asal`. Satu transaksi box tampil utuh, mis. **"3 alat"**,
  lengkap dengan nama box, peminjam, tanggal, dan tombol **Bukti Kembali**.
- Deteksi grup memakai relasi `boxLoan` atau `asalBoxLoan`; relasi box asal ikut
  di-eager-load agar tidak menambah query per baris.

## Berkas

- `app/Http/Controllers/ToolLoanController.php`
- `resources/views/tools/riwayat.blade.php`
- `tests/Feature/ToolBoxTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **937 test hijau, 4.936 assertions**.
- `php artisan view:cache` sukses.
- Uji khusus: pengembalian bertahap 3 alat tetap tampil satu grup "3 alat";
  pengembalian sebagian tetap melepas alat dari grup di data, tetapi Riwayat
  menampilkannya dalam satu grup box.

## Catatan deploy

- Tidak ada migrasi baru. Data transaksi lama sudah memiliki
  `tool_box_loan_id_asal` dari deploy sebelumnya.
