# Export Excel A4 Tools dengan Popup Pengaturan

## Ringkasan

- Menambahkan tombol **Export Excel** di dashboard Management Tools yang membuka
  popup pengaturan export.
- **Kolom wajib** selalu ada: **Kelompok**, **Tagging** (kode unit), **Nama
  Alat**, dan **Lokasi**.
- **Variabel opsional** berupa checklist: Status, Rak, Deskripsi, Kelengkapan,
  Keterangan, Peminjam Aktif, Peminjam Terakhir, Tanggal Pinjam Aktif, dan
  Terakhir Diperbarui.
- **Pilihan pengelompokan**:
  - Berdasarkan **Kelompok**: baris diurutkan per Kelompok lalu Lokasi; urutan
    kolom Kelompok, Tagging, Nama Alat, Lokasi, lalu kolom opsional.
  - Berdasarkan **Lokasi**: baris diurutkan per Lokasi lalu Kelompok; kolom
    **Lokasi pertama** dan **Kelompok terakhir** (setelah kolom opsional).
- Export mengikuti pencarian & filter dashboard aktif (search/q, lokasi, rak,
  grup, status), dengan ringkasan filter di baris keterangan berkas.
- Berkas Excel memakai tata cetak **A4 landscape**, fit lebar 1 halaman, baris
  judul/header diulang di setiap halaman, autofilter, freeze pane, border,
  zebra row, dan print area.
- Route baru: `GET /tools/export` (`tools.export`) →
  `ToolController::exportExcel()` dengan `App\Exports\ToolsExport`.

## Berkas

- `app/Exports/ToolsExport.php` (baru)
- `app/Http/Controllers/ToolController.php`
- `routes/web.php`
- `resources/views/tools/index.blade.php`
- `resources/views/tools/partials/_popup-export.blade.php` (baru)
- `tests/Feature/ToolExportTest.php` (baru)
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **962 test hijau, 5.334 assertions**.
- `php artisan view:cache` sukses.
- Uji baru: `ToolExportTest` mencakup kertas A4 & landscape, kolom wajib, urutan
  kelompok, `group_by=lokasi` (Lokasi pertama, Kelompok terakhir), kolom
  opsional beserta nilainya, filter aktif, validasi `group_by`, serta tombol dan
  popup export di dashboard.

## Catatan deploy

- Tidak ada migrasi baru dan tidak ada dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
