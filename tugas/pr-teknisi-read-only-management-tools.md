# Teknisi read-only pada halaman Management Tools

## Ringkasan

- Teknisi aktif (bukan admin/supervisor/tool keeper) kini dapat membuka
  **Dashboard Management Tools** (`/tools`) dan endpoint saran pencarian
  (`/tools/cari`) tanpa harus diberi modul `tools`. Menu Management Tools di
  sidebar tidak lagi disembunyikan untuk teknisi aktif.
- Tampilan teknisi berupa dashboard read-only yang mirip dashboard keeper:
  pencarian, filter Lemari/Rak/Kelompok/Status, kartu alat dengan kondisi dan
  ketersediaan, serta klik kartu membuka halaman detail (read-only).
  Tab Tools Box/Checkout, Setting, dan Riwayat disembunyikan; tombol Tambah
  Alat, Checkout, Pinjamkan, dan Kembalikan tidak dirender; modal aksi tidak
  dimuat.
- Mekanisme web dibuat read-only untuk teknisi biasa:
  - `POST /alat/{tool}/pinjam` ditolak 403.
  - `POST /alat/pinjaman/{loan}/kembali` ditolak 403.
  - Halaman `/alat` menampilkan mode lihat saja tanpa tombol Pinjam/Kembalikan.
  - Halaman detail alat menampilkan kondisi, ketersediaan, catatan, dan log
    pinjaman tanpa tombol Pinjam/Ajukan Kembali/Edit/Hapus.
- Tool keeper dan administrator tidak berubah: tetap dapat meminjamkan,
  menerima pengembalian, mengedit alat, dan membuka semua tab.
- Optimasi: `ToolController::index` tidak memuat daftar teknisi/departemen
  untuk modal Pinjamkan bila akun tidak boleh menulis.

## Berkas

- `app/Models/User.php`
- `app/Http/Middleware/AksesMiddleware.php`
- `app/Http/Controllers/ToolController.php`
- `app/Http/Controllers/AlatSayaController.php`
- `resources/views/tools/index.blade.php`
- `resources/views/alat/index.blade.php`
- `resources/views/alat/show.blade.php`
- `tests/Feature/AlatSayaTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **942 test hijau, 5.005 assertions**.
- `php artisan view:cache` sukses.
- Uji khusus: teknisi membuka `tools.index` (OK, tanpa tab/aksi tulis),
  `tools.cari` (OK), `tools.catalog.index`/`tools.loans.index`/POST lokasi
  (403), tombol pinjam/kembali tidak ada, POST pinjam/kembali teknisi 403;
  keeper tetap dapat meminjamkan dan mengembalikan.

## Catatan deploy

- Tidak ada migrasi database.
- Keeper/administrator tidak terpengaruh; alur bot/form token tetap seperti
  sebelumnya.
