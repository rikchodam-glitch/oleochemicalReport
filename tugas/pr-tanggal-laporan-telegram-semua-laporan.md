# Tanggal Laporan Telegram: Semua Laporan Tanpa Tanggal Ikut Dikonfirmasi

## Ringkasan

- **Melengkapi PR #140** (sudah di-merge): pertanyaan konfirmasi tanggal kini
  juga muncul untuk laporan yang **tidak mencantumkan tanggal** dan laporan
  dengan **tanggal tidak valid** (masa depan, terlalu lama, atau tidak ada di
  kalender). Sebelumnya hanya tanggal hari ini yang ditulis eksplisit yang
  memicu pertanyaan.
- Laporan dengan tanggal efektif hari ini berhenti di `date_confirmation`:
  "Apakah anda ingin menggunakan tanggal Senin 21/12/2026 atau yang lain?
  Silahkan tulis tanggal yang anda inginkan" dengan tombol **Ya, Senin
  21/12/2026**, **Kembali**, dan **Batal**.
  - Ya -> memakai tanggal hari ini lalu lanjut ke klasifikasi pekerjaan.
  - Mengetik tanggal lain -> memakai tanggal tersebut lalu lanjut klasifikasi;
    input tidak valid memunculkan alasan dan bertanya ulang.
- **Tombol "Buat Laporan" dari `/info`** (`startWizardForAsset`) juga meminta
  konfirmasi tanggal lebih dulu sebelum klasifikasi; label aset
  "Laporan untuk *<kode>* dimulai." tetap tampil pada pertanyaan tanggal dan
  prompt klasifikasi.
- **Tanggal lampau valid** (mis. `kemarin`, `20/12/2026`) tetap langsung
  dipakai tanpa pertanyaan tambahan.
- Penulisan tanggal tetap dibuang dari deskripsi laporan (state, website
  `work_description`, pesan sukses Telegram, dan broadcast kolaborasi).

## Berkas

- `app/Services/Telegram/ReportWizardService.php`
- `app/Services/Telegram/Traits/WizardStepHandlerTrait.php`
- `tests/Feature/TelegramTanggalLaporanTest.php`
- `tests/Feature/ReportProjectWorkTypeTest.php`
- `tests/Feature/ReportUmumWorkTypeTest.php`
- `tests/Feature/TelegramAssetInfoTest.php`
- `tests/Feature/TelegramPhotoAndCancelTest.php`
- `docs/37-tanggal-laporan-telegram.md` (diperbarui)

## Bukti uji

- `php artisan test` -> **979 test hijau, 5.563 assertion**.
- `TelegramTanggalLaporanTest`: 8 test hijau, 67 assertion (termasuk laporan
  tanpa tanggal memunculkan pertanyaan, tombol Ya, ketik tanggal lain, dan
  tanggal tidak valid tetap memunculkan pertanyaan).
- `ReportProjectWorkTypeTest`, `ReportUmumWorkTypeTest`,
  `TelegramAssetInfoTest`, `TelegramPhotoAndCancelTest` disesuaikan untuk
  konfirmasi tanggal sebelum klasifikasi; seluruhnya hijau.

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
