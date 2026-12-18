# Ubah Filter Lanjutan Laporan: Lokasi Bertingkat, Cari Pekerjaan, Rentang Tanggal, dan Panel Collapsible

## Ringkasan

1. **Filter Lokasi** di Filter Lanjutan kini memakai mekanisme dropdown
   bertingkat seperti halaman Asset: pilih **PT** → dropdown **Departemen**
   muncul → pilih departemen → dropdown **Area** muncul. Nilai tetap
   `pt_id`/`department_id`/`area_id`; induk dilengkapi otomatis untuk URL lama
   yang hanya membawa child. Posisinya tepat di bawah baris Cari pekerjaan dan
   Teknisi.
2. **Cari pekerjaan**: field **Kode Laporan** dan **Kode Alat** dihapus dari
   Filter Lanjutan dan diganti `work_description` (placeholder "Cari
   pekerjaan..."); pencarian kode laporan tetap ada di kotak pencarian utama
   atas. Nilai `work_description` diteruskan ke popup/berkas export.
3. **Tanggal Dari/Sampai dihapus** dari Filter Lanjutan.
4. **Filter Lanjutan dapat di-collapse dan mengingat posisi buka** setelah
   refresh melalui localStorage (`laporan-ui:reports-filter-lanjutan`); bila ada
   filter aktif server tetap membukanya.
5. **Switch Reguler/Shift + Total Pekerjaan + Continue + Done dipisah** dari
   **Filter Tanggal**; Filter Tanggal menjadi `<details>` yang dapat di-collapse
   dan statusnya disimpan di localStorage (`laporan-ui:reports-filter-tanggal`).
6. **Filter tanggal menjadi rentang**: Tanggal Dari (`date_from`) dan Tanggal
   Sampai (`date_to`, opsional). Navigasi harian/chip tanggal terakhir hanya
   tampil saat bukan mode rentang; Filter Lanjutan membawa `date_from`/`date_to`
   saat rentang aktif.

## Berkas

- `app/Http/Controllers/ReportController.php`
- `app/Http/Controllers/Traits/ReportExportTrait.php`
- `resources/views/reports/index.blade.php`
- `resources/views/reports/partials/_popup-export.blade.php`
- `tests/Feature/ReportIndexRingkasanTest.php`
- `tests/Feature/ReportFilterLanjutanBaruTest.php` (baru)
- `docs/20-filter-laporan-dan-total-pekerjaan.md`

## Bukti uji

- `php artisan test` — **965 test hijau, 5.418 assertions**.
- `php artisan view:cache` sukses.
- Uji baru: `ReportFilterLanjutanBaruTest` (Cari pekerjaan + hilangnya field
  lama & tanggal di Filter Lanjutan, filter lokasi bertingkat, rentang
  `date_from`/`date_to` opsional, pemisahan switch/kartu dari Filter Tanggal,
  dan penanda persistensi buka/tutup).

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
