# Editor foto alat: zoom, rotasi, simetri, dan pratinjau

## Ringkasan

- Bagian foto pada modal Tambah/Edit Alat tidak hanya menerima upload, tetapi
  memiliki editor foto (vanilla JS + Canvas, tanpa library tambahan):
  - kotak pratinjau dengan latar kotak-kotak agar transparansi terlihat dan
    garis bantu tengah + sepertiga sebagai acuan simetri;
  - **Zoom** 50%-300%;
  - **Kemiringan/Rotasi** -180 sampai 180 derajat + tombol putar -90/+90;
  - **Cermin Horizontal** dan **Cermin Vertikal**;
  - geser foto dengan seret (drag), **Reset Transformasi**, dan centang
    **Panduan simetri** untuk menampilkan/menyembunyikan garis bantu.
- Saat disimpan, hasil edit diekspor ke WebP (fallback PNG) lalu dikirim
  sebagai berkas `photo`; server tetap mengompres melalui `ToolPhotoService`
  (WebP transparan q85). Jika foto lama tidak diubah, tidak ada unggahan baru.
- Foto lama dapat dimuat ke editor saat Edit Alat melalui `data-foto-url`;
  checkbox hapus foto tetap berjalan seperti sebelumnya.

## Berkas

- `resources/views/tools/partials/_modal-alat.blade.php`
- `resources/views/alat/show.blade.php`
- `tests/Feature/ManagementToolsTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **946 test hijau, 5.092 assertions**.
- `php artisan view:cache` sukses.
- Uji view: modal di halaman detail alat dan dashboard memuat elemen editor
  (canvas, panduan simetri, zoom, rotasi, putar -90/+90, cermin H/V, reset)
  dan tombol Edit Alat membawa `data-foto-url`.

## Catatan deploy

- Tidak ada migrasi database dan tidak ada dependensi baru (npm/composer).
- Setelah merge + deploy, `npm run build` tetap dijalankan deploy seperti biasa
  untuk memastikan aset terbaru.
