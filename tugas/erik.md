# Papan Klaim: erik

Diperbarui: 2026-12-02 10:15 WIB

- Cabang aktif: `tugas/erik/selaraskan-data-cm-dengan-spreadsheet`
- Mulai: 2026-12-01 16:41
- Status: SEDANG DIKERJAKAN (menunggu PR/merge)
- Modul/berkas yang disentuh:
  - `app/Http/Controllers/CmController.php` — Overview menghitung semua baris reading aktif
  - `app/Jobs/SyncGoogleSheetsJob.php` — tombol sync memaksa import inline
  - `app/Jobs/ProcessCmFindingsImport.php` — equipment placeholder untuk tag di luar Master + hapus finding stale
  - `app/Jobs/ProcessCmExcelImport.php` — hapus reading aktif stale + key reader untuk baris asosiatif FastExcel
  - `tests/Feature/CmSyncImportModeTest.php` — tes inline, placeholder, hapus stale, key reading
  - `tests/Feature/CmOverviewVisualBadTest.php` — tes reading tanpa angka pengukuran
  - `docs/32-tampilan-riwayat-pembacaan-dan-temuan.md`
- Catatan: `php artisan test` 908 passed (4664 assertions). Sync DEV 2 Des 2026 menghasilkan 604 finding (141 open, 463 closed, 477 foto) dan Overview November 437 reading. PROD perlu deploy PR ini lalu klik Sync; worker queue PROD sedang mati (job #142/#143 stuck processing), tetapi sync baru berjalan inline.

## Riwayat
- tugas/erik/reorder-dan-pencarian-sparepart (mulai 2026-12-01 08:51) -> dilanjutkan 2026-12-01 16:41
- tugas/erik/selaraskan-data-cm-dengan-spreadsheet (mulai 2026-12-01 16:41)
