# History teknisi: filter kalender, per tanggal, dan tabel ringkas

## Ringkasan

- Menambahkan filter kalender **Dari tanggal** dan **Sampai tanggal**
  (`<input type="date">`) pada halaman History teknisi (`/tools/history`) yang
  memfilter tanggal pinjam untuk tabel Sedang Dipinjam dan Riwayat Peminjaman;
  validasi `sampai >= dari`.
- Riwayat Peminjaman dikelompokkan **per tanggal pinjam** dengan header tanggal
  Indonesia (mis. "01 Desember 2026").
- Tabel dirapikan menjadi dua kolom:
  - **Sedang Dipinjam**: Alat | Status.
  - **Riwayat Peminjaman**: Alat | Kondisi.
- Indikator kondisi/status dapat diklik dan membuka popup detail berisi nama
  dan kode alat, status/kondisi, kode pinjaman, tanggal pinjam, tanggal kembali,
  durasi, catatan, dan **nama Tool Keeper**.
- `ToolLoan::toolKeeperLabel()` memilih keeper penerima pengembalian, lalu
  keeper penyerah, lalu akun web yang menangani. Relasi keeper di-eager-load
  agar tidak N+1.

## Berkas

- `app/Http/Controllers/ToolLoanController.php`
- `app/Models/ToolLoan.php`
- `resources/views/tools/history.blade.php`
- `tests/Feature/AlatSayaTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **944 test hijau, 5.052 assertions**.
- `php artisan view:cache` sukses.
- Uji khusus: pengelompokan per tanggal, filter kalender Dari/Sampai (termasuk
  validasi rentang terbalik), label kolom Alat/Kondisi, popup detail
  (`data-history-detail`, Tanggal Pinjam/Kembali, Tool Keeper, Catatan), dan
  nama keeper penerima muncul.

## Catatan deploy

- Tidak ada migrasi database.
