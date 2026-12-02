# Selaraskan data CM dengan spreadsheet (finding, reading, Overview)

## Ringkasan

- Sync Google Sheets di tombol Overview sekarang **memaksa import inline**,
  termasuk di PROD, sehingga tidak bergantung pada service `queue:work`. Job
  PROD #142/#143 yang tertinggal `processing` karena worker mati tidak lagi
  membuat data diam.
- Finding CM dengan tag di luar Master Equipment tetap diimpor memakai
  **equipment placeholder nonaktif** (`in_master=false`, `is_active=false`).
  Finding muncul di halaman Finding CM, tetapi placeholder tidak masuk
  Equipment Status/Overview.
- Sync **menghapus finding** yang sudah tidak ada di sheet dan **reading
  equipment aktif** yang sudah tidak ada di sheet. Reading equipment nonaktif
  tetap disimpan sebagai histori.
- Overview menghitung **semua baris reading equipment aktif**, termasuk baris
  visual-only tanpa angka vibrasi, supaya total/komposisi kondisi sama dengan
  sheet `Status CM`.

## Hasil sync DEV (2 Des 2026)

- Finding: **604** (141 open, 463 closed, 477 foto).
- Overview November: **437 reading**.
- Equipment aktif tetap **434**; equipment placeholder tidak aktif.
- `import_logs` Data CM #116 completed, Finding CM #117 completed.

## Uji

- `php artisan test`: **908 passed (4664 assertions)**.
- Tes baru: force inline, placeholder finding, hapus finding stale, hapus
  reading aktif stale, key reading dari baris asosiatif FastExcel, Overview
  reading tanpa angka pengukuran.

## Berkas

- `app/Http/Controllers/CmController.php`
- `app/Jobs/SyncGoogleSheetsJob.php`
- `app/Jobs/ProcessCmFindingsImport.php`
- `app/Jobs/ProcessCmExcelImport.php`
- `tests/Feature/CmSyncImportModeTest.php`
- `tests/Feature/CmOverviewVisualBadTest.php`
- `docs/32-tampilan-riwayat-pembacaan-dan-temuan.md`

## Setelah merge

1. Deploy `main` ke PROD seperti biasa.
2. Di PROD, jalankan `tools\jaga-service-prod.ps1` agar worker lama hidup
   (opsional; sync baru sudah inline).
3. Buka Overview PROD lalu klik **Sync Google Sheets** sekali.
4. Cek: Finding CM 604 (141 open, 463 closed) dan Overview November 437
   reading. Jika sheet sudah bertambah lagi, klik Sync di `.test` dan PROD.
