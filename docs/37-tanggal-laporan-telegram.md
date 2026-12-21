# Tanggal Laporan pada Wizard Telegram (21/12/2026)

Perubahan pada sistem laporan Telegram (wizard `ReportWizardService`):

## Perilaku baru

- **Konfirmasi tanggal efektif**: setiap laporan yang tanggal efektifnya
  hari ini wajib dikonfirmasi lebih dulu di langkah `date_confirmation`:
  - laporan **tanpa mencantumkan tanggal** (mis. `Perbaikan pompa transfer`),
  - laporan dengan **tanggal hari ini ditulis eksplisit** (mis.
    `21/12/2026 laporan teknisi` atau `hari ini laporan teknisi`),
  - laporan dengan **tanggal tidak valid** (masa depan, terlalu lama, atau
    tidak ada di kalender).
  - Wizard menampilkan pertanyaan: "Apakah anda ingin menggunakan tanggal
    Senin 21/12/2026 atau yang lain? Silahkan tulis tanggal yang anda
    inginkan".
  - Tombol inline: **Ya, Senin 21/12/2026** (`wizard:confirm:tanggal_hari_ini`),
    **Kembali** (`wizard:back`), **Batal** (`wizard:cancel_wizard`).
  - Menekan **Ya** memakai tanggal hari ini dan lanjut ke pemilihan klasifikasi
    pekerjaan; **Kembali** menampilkan ulang pertanyaan; **Batal** memakai alur
    konfirmasi pembatalan standar.
  - Mengetik tanggal lain (mis. `kemarin`, `20/12/2026`) memakai tanggal itu
    lalu lanjut ke klasifikasi; tanggal tidak terbaca/masa depan/terlalu lama
    membuat pertanyaan ditampilkan ulang dengan alasan.
- **Tombol "Buat Laporan" dari `/info`** (`startWizardForAsset`) juga meminta
  konfirmasi tanggal lebih dulu sebelum klasifikasi. Label aset
  ("Laporan untuk *<kode>* dimulai.") tetap tampil pada pertanyaan tanggal dan
  prompt klasifikasi setelah konfirmasi.
- **Tanggal selain hari ini yang valid** (mis. `kemarin` atau tanggal lampau
  valid) tetap langsung dipakai tanpa pertanyaan tambahan.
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
  `STEP_DATE_CONFIRMATION`, trigger konfirmasi di `startWizard` dan
  `startWizardForAsset`, parsing + pembersihan teks, routing input/callback)
- `app/Services/Telegram/Traits/WizardStepHandlerTrait.php`
  (`buildDateConfirmationPrompt`, `handleDateConfirmationInput`, prefix label
  aset pada prompt klasifikasi/tanggal)
- `app/Services/Telegram/Traits/WizardCallbackHandlerTrait.php` (callback
  `tanggal_hari_ini` + rebuild prompt)
- `app/Services/Telegram/Traits/WizardUtilityTrait.php`
  (`formatIndonesianDayDate`, `stripDateFromText`)
- `app/Services/Telegram/Traits/WizardReportSaverTrait.php` (deskripsi bersih
  saat simpan + pesan sukses)
- `tests/Feature/TelegramTanggalLaporanTest.php`
- `tests/Feature/ReportProjectWorkTypeTest.php`,
  `tests/Feature/ReportUmumWorkTypeTest.php`,
  `tests/Feature/TelegramAssetInfoTest.php`,
  `tests/Feature/TelegramPhotoAndCancelTest.php` (sesuaikan alur: konfirmasi
  tanggal sebelum klasifikasi)

## Uji

- `TelegramTanggalLaporanTest`: 8 test hijau, 67 assertion.
- Seluruh suite: **979 test hijau, 5.563 assertion**.
- Tidak ada migrasi/dependensi baru.
