# Teknisi: switch Dashboard | History dan rapikan teks Management Tools

## Ringkasan

- Menghapus teks banner global **"Mode hanya baca"** (beserta kalimat
  "Akun Bagian ... hanya bisa melihat dan mengekspor data ...") dari layout;
  skrip penyembunyi tombol aksi tulis dan penolakan di server tetap berjalan.
- Menghapus teks **"Mode lihat saja"** di halaman `/alat` dan Management Tools.
- Menambahkan switch **Dashboard | History** untuk teknisi pada Management
  Tools:
  - **Dashboard**: kartu alat + pencarian/filter, tanpa judul "Dashboard Tools"
    dan tanpa teks petunjuk pencarian, sehingga kotak pencarian tepat di bawah
    tab/header.
  - **History** (`/tools/history`): tabel **Sedang Dipinjam** dan **Riwayat
    Peminjaman** milik teknisi yang login (alat, kode pinjaman, tanggal,
    kondisi, catatan), dengan pencarian nama/kode alat, kode pinjaman, catatan,
    kondisi (lengkap/tidak lengkap/rusak), dan status (dipinjam/menunggu).
- `AksesMiddleware` mengizinkan `tools.history` (GET) untuk teknisi aktif tanpa
  modul `tools`; route `tools.*` lain tetap ditolak.
- Partial `_pencarian-entitas` kini tidak menampilkan teks petunjuk bila
  `petunjuk` kosong.

## Berkas

- `resources/views/layouts/partials/mode-hanya-baca.blade.php`
- `resources/views/partials/_pencarian-entitas.blade.php`
- `resources/views/tools/index.blade.php`
- `resources/views/tools/history.blade.php` (baru)
- `resources/views/tools/partials/_tabs-teknisi.blade.php` (baru)
- `resources/views/alat/index.blade.php`, `resources/views/alat/show.blade.php`
- `routes/web.php`, `app/Http/Middleware/AksesMiddleware.php`,
  `app/Http/Controllers/ToolLoanController.php`
- `tests/Feature/AlatSayaTest.php`, `tests/Feature/AksesBagianUserTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **943 test hijau, 5.031 assertions**.
- `php artisan view:cache` sukses.
- Uji khusus: switch Dashboard | History tampil, History memuat pinjaman aktif
  + riwayat teknisi sendiri (tidak memuat teknisi lain), pencarian berdasarkan
  nama alat/kondisi berjalan, teks "Mode hanya baca"/"Mode lihat saja"/judul
  "Dashboard Tools"/hint pencarian tidak muncul untuk teknisi.

## Catatan deploy

- Tidak ada migrasi database.
- Keeper/administrator tetap melihat tab lengkap dan judul "Dashboard Tools"
  seperti sebelumnya.
