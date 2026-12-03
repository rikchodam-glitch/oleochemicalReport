# Rapikan tampilan Management Tools

## Ringkasan

- **Modal edit alat diperbaiki**: panel lebih lebar (`max-w-2xl`), header/footer
  menempel, isi dapat discroll sendiri, dan posisi scroll direset setiap modal
  dibuka. Field bawah tidak lagi terpotong pada layar pendek.
- **Navigasi dirapikan**:
  - Tab utama: **Dashboard Tools**, **Setting**, **Riwayat**.
  - **Setting** kini satu halaman berisi **Kelompok** dan **Lemari & Rak**;
    master **Jenis dihapus dari UI**. Tool Keeper tetap di Setting.
  - **Riwayat** menyatukan **Peminjaman** dan **Barang Kembali**.
- **Setting dibuat minimal**: form tambah/ubah langsung di halaman, tanpa
  popover, tanpa kolom keterangan yang tidak perlu.
- **Dashboard Tools**:
  - Dikelompokkan berdasarkan **Lemari** lalu **Nomor Rak**.
  - Lemari menjadi pemisah; collapse berfokus pada **Nomor Rak** dan
    **Kelompok**. Urutan memakai natural sort (Lemari 2 sebelum Lemari 10,
    Rak 2 sebelum Rak 10).
  - Semua rak tampil dalam satu halaman; satu rak tidak terpecah ke halaman
    berikutnya.
  - Tampilan awal semua rak/kelompok tertutup. Status buka/tutup disimpan di
    browser sehingga bertahan setelah refresh, ganti filter, peminjaman, atau
    edit alat.
  - Card diubah menjadi grid katalog/ecommerce yang ringkas (2-6 kolom).
- **Gambar default alat**: alat tanpa foto memakai
  `public/images/tools/default-tool.svg` di dashboard, detail, form
  pinjam/kembali, daftar pinjaman, dan Barang Kembali.
- **Foto alat tidak lagi terpotong**: semua thumbnail memakai
  `object-contain`, jadi seluruh bagian foto tetap terlihat.
- **Setiap unit alat punya nama sendiri** (diisi saat tambah/edit). Nama unit
  tidak lagi disamakan dengan nama kelompok; mengganti nama kelompok tidak
  mengubah nama unit.
- **Rak baru langsung muncul** di pilihan rak pada form tambah/edit alat,
  termasuk rak yang belum punya alat.
- **Selesai edit alat diarahkan ke dashboard** (`/tools`) dengan data terbaru,
  bukan kembali ke halaman detail. Filter yang sedang aktif ikut dipertahankan.
- Pencarian tidak lagi menampilkan saran/master Jenis.

## Berkas

- `app/Http/Controllers/ToolController.php`
- `app/Http/Controllers/AlatSayaController.php`
- `app/Services/PencarianToolService.php`
- `resources/views/tools/index.blade.php`
- `resources/views/tools/katalog.blade.php`
- `resources/views/tools/lokasi-rak.blade.php` (dihapus; digabung ke katalog)
- `resources/views/tools/partials/_tabs-setting.blade.php`
- `resources/views/tools/partials/_kartu-ringkas.blade.php`
- `resources/views/tools/partials/_modal-alat.blade.php`
- `resources/views/tools/partials/_form-pinjam.blade.php`
- `resources/views/tools/partials/_foto-alat.blade.php`
- `public/images/tools/default-tool.svg`
- `resources/views/tools/keeper.blade.php`
- `resources/views/tools/riwayat.blade.php`
- `resources/views/tools/returns.blade.php`
- `resources/views/alat/index.blade.php`
- `resources/views/alat/show.blade.php`
- `tests/Feature/ManagementToolsTest.php`
- `tests/Feature/ToolCatalogSearchTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test --filter=Tool`: **50 test hijau, 270 assertions**.
- Seluruh suite: **909 test hijau, 4.691 assertions**.
- `php artisan view:cache` dan `npm run build` sukses.

## Catatan deploy

- Tidak ada migrasi database.
- Setelah merge, jalankan `Deploy-Laporan.bat` di komputer integrator.
- Berkas kotor sesi lain di copy DEV tidak ikut di-commit.
