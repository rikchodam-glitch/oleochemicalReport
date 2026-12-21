# Tanggal Laporan Telegram: Konfirmasi Tanggal Hari Ini dan Deskripsi Bersih

## Ringkasan

- **Konfirmasi tanggal hari ini**: saat teknisi menulis tanggal hari ini secara
  eksplisit di laporan awal (mis. `21/12/2026 laporan teknisi` atau `hari ini
  laporan teknisi`), wizard menampilkan pertanyaan:
  "Apakah anda ingin menggunakan tanggal Senin 21/12/2026 atau yang lain?
  Silahkan tulis tanggal yang anda inginkan" dengan tombol **Ya, Senin
  21/12/2026**, **Kembali**, dan **Batal**.
  - Ya → menyimpan tanggal hari ini lalu lanjut ke klasifikasi pekerjaan.
  - Kembali → menampilkan ulang pertanyaan; Batal → alur pembatalan standar.
  - Mengetik tanggal lain → memakai tanggal tersebut lalu lanjut klasifikasi;
    input tidak valid memunculkan alasan dan bertanya ulang.
- **Tanggal selain hari ini** tetap langsung dipakai tanpa pertanyaan.
- **Tanggal tidak ikut di deskripsi**: penulisan tanggal dibuang dari teks
  laporan sebelum disimpan (state, website `work_description`, pesan sukses
  Telegram, dan broadcast kolaborasi), sehingga `21/12/2026 laporan teknisi`
  menjadi `laporan teknisi`. Pembersihan yang sama juga dijalankan sebagai
  jaring pengaman di `saveReport()`.

## Berkas

- `app/Services/Telegram/ReportWizardService.php`
- `app/Services/Telegram/Traits/WizardStepHandlerTrait.php`
- `app/Services/Telegram/Traits/WizardCallbackHandlerTrait.php`
- `app/Services/Telegram/Traits/WizardUtilityTrait.php`
- `app/Services/Telegram/Traits/WizardReportSaverTrait.php`
- `tests/Feature/TelegramTanggalLaporanTest.php` (baru)
- `docs/37-tanggal-laporan-telegram.md` (baru)

## Bukti uji

- `php artisan test` — **977 test hijau, 5.538 assertions**.
- `TelegramTanggalLaporanTest`: pertanyaan konfirmasi tanggal hari ini beserta
  tombol Ya/Kembali/Batal; tombol Ya; input tanggal lain dan input tidak
  terbaca; tanggal selain hari ini langsung dipakai; pembersihan berbagai
  format tanggal; deskripsi tersimpan dan broadcast bersih dari tanggal.

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
