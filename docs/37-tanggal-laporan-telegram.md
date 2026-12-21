# Tanggal Laporan pada Wizard Telegram (21/12/2026)

Perubahan pada sistem laporan Telegram (wizard `ReportWizardService`):

## Perilaku baru

- **Tanggal hari ini ditulis eksplisit** (mis. `21/12/2026 laporan teknisi`
  atau `hari ini laporan teknisi`):
  - Wizard berhenti di langkah `date_confirmation` dan menampilkan pertanyaan:
    "Apakah anda ingin menggunakan tanggal Senin 21/12/2026 atau yang lain?
    Silahkan tulis tanggal yang anda inginkan".
  - Tombol inline: **Ya, Senin 21/12/2026** (`wizard:confirm:tanggal_hari_ini`),
    **Kembali** (`wizard:back`), **Batal** (`wizard:cancel_wizard`).
  - Menekan **Ya** memakai tanggal hari ini dan lanjut ke pemilihan klasifikasi
    pekerjaan; **Kembali** menampilkan ulang pertanyaan; **Batal** memakai alur
    konfirmasi pembatalan standar.
  - Mengetik tanggal lain (mis. `kemarin`, `20/12/2026`) memakai tanggal itu
    lalu lanjut ke klasifikasi; tanggal tidak terbaca/masa depan/terlalu lama
    membuat pertanyaan ditampilkan ulang dengan alasan.
- **Tanggal selain hari ini** (mis. `kemarin` atau tanggal lampau valid) tetap
  langsung dipakai tanpa pertanyaan tambahan.
- **Tanggal dibuang dari deskripsi laporan**:
  - `stripDateFromText()` membuang penulisan tanggal (numerik `d/m/Y`/`d-m-Y`,
    nama bulan Indonesia, `kemarin`, `hari ini`) dari teks awal sebelum teks
    disimpan di state, sehingga `work_description` di website, pesan sukses
    Telegram, dan broadcast kolaborasi hanya memuat isi pekerjaan (contoh
    `21/12/2026 laporan teknisi` menjadi `laporan teknisi`).
  - `WizardReportSaverTrait::saveReport()` menjalankan pembersihan yang sama
    sebagai jaring pengaman untuk sesi lama.

## Berkas

- `app/Services/Telegram/ReportWizardService.php` (konstanta
  `STEP_DATE_CONFIRMATION`, parsing + pembersihan teks di `startWizard`,
  routing input/callback)
- `app/Services/Telegram/Traits/WizardStepHandlerTrait.php`
  (`buildDateConfirmationPrompt`, `handleDateConfirmationInput`)
- `app/Services/Telegram/Traits/WizardCallbackHandlerTrait.php` (callback
  `tanggal_hari_ini` + rebuild prompt)
- `app/Services/Telegram/Traits/WizardUtilityTrait.php`
  (`formatIndonesianDayDate`, `stripDateFromText`)
- `app/Services/Telegram/Traits/WizardReportSaverTrait.php` (deskripsi bersih
  saat simpan + pesan sukses)
- `tests/Feature/TelegramTanggalLaporanTest.php`

## Uji

- `TelegramTanggalLaporanTest`: 6 test hijau, 46 assertion.
- Seluruh suite: **977 test hijau, 5.538 assertion**.
- Tidak ada migrasi/dependensi baru.
