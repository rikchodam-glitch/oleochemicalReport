# Laporan Web: Equipment Tanpa Batas, Redirect Dashboard, dan Urutan Temuan

## Ringkasan

- **Equipment tanpa batas**: batas maksimal 5 item pada form laporan web
  dihapus, baik di frontend (tombol `+ Tambah Equipment` tidak lagi nonaktif
  setelah 5 item) maupun di validasi server (`reports.*.items` cukup `min:1`,
  `ReportFormService::MAKS_ITEM` dihapus). Semua item tetap tersimpan; item
  pertama menjadi alat utama dan item berikutnya menjadi salinan `multi_of`.
- **Redirect setelah kirim**: token yang dibuat dari menu **Buat Laporan** web
  (`/laporan-saya/buat`, pengguna login) ditandai di session. Setelah laporan
  berhasil disimpan, pengguna diarahkan ke **Dashboard** dengan pesan sukses
  (`"<n> laporan berhasil dikirim."`). Token yang dibuka dari tautan Telegram
  tidak memiliki penanda tersebut dan tetap diarahkan ke halaman
  `laporan.selesai` seperti sebelumnya.
- **Urutan Temuan dan Root cause**: field **Temuan** dipindah lebih dulu dan
  tampil di kiri pada desktop; **Root cause** di kanan.

## Berkas

- `app/Services/ReportFormService.php`
- `app/Http/Controllers/ReportFormController.php`
- `resources/views/reports/form-teknisi.blade.php`
- `tests/Feature/ReportFormTest.php`
- `docs/25-form-laporan-teknisi.md` (diperbarui)

## Bukti uji

- `php artisan test` -> **1019 test hijau, 5.948 assertion**.
- `ReportFormTest`: 24 test hijau, 116 assertion (termasuk 6 equipment dalam
  satu laporan, posisi Temuan sebelum Root cause, redirect dashboard untuk
  token dari menu web, dan token Telegram tetap ke halaman selesai).
- `php artisan view:cache` sukses.
- Pemeriksaan sintaks JavaScript inline form dengan `node --check` sukses.

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
