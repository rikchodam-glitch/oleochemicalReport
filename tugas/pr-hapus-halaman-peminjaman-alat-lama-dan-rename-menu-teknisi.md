# Hapus halaman Peminjaman Alat lama dan rename menu teknisi

## Ringkasan

- Menghapus halaman lama **Peminjaman Alat** (`/alat`) beserta view
  `alat/index.blade.php`, route `alat.index`, dan endpoint saran `alat.cari`.
- Pada sidebar akun teknisi (bukan admin/supervisor/tool keeper), menu
  **Management Tools** kini berlabel **Peminjaman Alat** dan tetap mengarah ke
  `/tools` (dashboard read-only + History). Judul halaman `/tools` dan
  `/tools/history` untuk teknisi juga menjadi "Peminjaman Alat"; breadcrumb
  detail alat menyesuaikan.
- Admin/keeper tetap melihat label **Management Tools**; menu lama Peminjaman
  Alat dihapus dari sidebar.
- Halaman detail alat (`/alat/{tool}`), aksi keeper (pinjamkan/kembali), dan
  halaman Barang Kembali (`/alat/kembali`) tetap tersedia; tautan yang menunjuk
  halaman lama diarahkan ke `tools.index`.
- `AlatSayaController::index` beserta helper yang hanya dipakai halaman lama
  dihapus; `ToolSearchController` selalu memakai basis saran `tools`.

## Berkas

- `resources/views/layouts/app.blade.php`
- `resources/views/tools/index.blade.php`
- `resources/views/tools/history.blade.php`
- `resources/views/alat/show.blade.php`
- `resources/views/tools/returns.blade.php`
- `resources/views/alat/index.blade.php` (dihapus)
- `routes/web.php`, `config/akses.php`
- `app/Http/Controllers/AlatSayaController.php`
- `app/Http/Controllers/ToolSearchController.php`
- `tests/Feature/AlatSayaTest.php`, `tests/Feature/ToolCatalogSearchTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **947 test hijau, 5.094 assertions**.
- `php artisan view:clear` dan `php artisan view:cache` sukses.
- Uji khusus: `/alat` mengembalikan 404; menu teknisi berlabel "Peminjaman Alat"
  tanpa "Management Tools"/tautan lama; admin tetap "Management Tools";
  endpoint `alat.cari` diganti `tools.cari`; detail alat tetap read-only untuk
  teknisi.

## Catatan deploy

- Tidak ada migrasi database dan tidak ada dependensi baru.
- `view:clear` + `view:cache` dijalankan saat deploy.
