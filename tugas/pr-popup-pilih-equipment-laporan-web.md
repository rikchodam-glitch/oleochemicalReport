# Popup Pilih Equipment pada Form Laporan Web

## Ringkasan

- Mengoptimalkan bagian **Alat / Area** pada form laporan web `/laporan` menjadi
  daftar equipment:
  - Kondisi awal hanya menampilkan tombol **+ Tambah Equipment**.
  - Menekan tombol membuka popup **Pilih Equipment** dengan dua tab:
    - **Cari Equipment**: pencarian global lintas area seperti halaman Asset
      Management (kode alat, deskripsi, tipe, lokasi; multi-kata dan relevansi;
      minimal 2 huruf).
    - **Hirarki Lokasi**: pemilih bertingkat PT -> Departemen -> Area -> Section,
      penyaring equipment pada lokasi terpilih, dan tombol **Pakai lokasi ini**
      untuk pekerjaan area.
  - Setelah memilih equipment, nama equipment tampil sebagai baris list
    (dengan kode/tipe/lokasi) dan tombol **+ Tambah Equipment** tetap tersedia
    untuk menambah equipment berikutnya sampai maksimal 5 item per laporan;
    setiap baris dapat dihapus dan pilihan duplikat ditolak.
- Endpoint token baru:
  - `GET /laporan/{token}/cari-equipment?q=...` memakai `PencarianAsetService`
    (aturan sama dengan halaman Assets), hanya asset yang memiliki Functional
    Location.
  - `GET /laporan/{token}/hirarki?parent_id=...&q=...` mengembalikan node anak,
    daftar equipment, dan jumlah equipment seperti pemilih hierarki laporan.
- Endpoint lama `laporan.api.tipe` dan `laporan.api.alat` tetap dipertahankan
  agar kompatibel; keduanya sudah masuk daftar route bebas modul, route baru
  juga ditambahkan ke `config/akses.php`.
- Item pertama tetap menjadi alat utama laporan; item berikutnya dibuat salinan
  `multi_of` oleh `ReportFormService` seperti sebelumnya.

## Berkas

- `app/Services/ReportFormService.php`
- `app/Http/Controllers/ReportFormController.php`
- `routes/web.php`
- `config/akses.php`
- `resources/views/reports/form-teknisi.blade.php`
- `tests/Feature/ReportFormTest.php`
- `docs/25-form-laporan-teknisi.md` (diperbarui)

## Bukti uji

- `php artisan test` -> **982 test hijau, 5.590 assertion**.
- `ReportFormTest`: 20 test hijau, 96 assertion (termasuk markup tombol/popup,
  API pencarian equipment global dengan token, API hirarki lokasi + equipment,
  token tidak valid 410, dan alur simpan laporan yang sudah ada).
- `php artisan view:cache` sukses.
- Pemeriksaan sintaks JavaScript inline form dengan `node --check` sukses.

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
