# Penyesuaian CM: Threshold, Finding CM, dan Export

## Ringkasan

- **Trend & Analisa halaman detail equipment**: batas vibrasi menjadi
  **Alarm 4.5 mm/s** dan **Danger 7.1 mm/s** dari satu sumber config
  `cm.vibration_insight.thresholds`; dipakai juga oleh insight/proyeksi,
  Report & Analysis, dan klasifikasi kondisi saat import Excel.
- **Finding CM**: kotak pencarian pintar seperti halaman Assets Management
  (dropdown saran Finding/Equipment/PIC/Kategori, multi-kata AND lintas kolom &
  relasi) + filter lengkap PT, Status, PIC, Severity, chip filter aktif, daftar
  tetap AJAX.
- **Penempatan export**:
  - Export Readings → halaman Equipment Status;
  - Export Findings → halaman Finding CM;
  - Export Monitoring → halaman CM Monitoring;
  - Export Analisa Vibrasi tetap di halaman Report & Analysis.
  - Halaman Report & Analysis tidak lagi memuat tiga tombol export lainnya.
- **Popup export + rentang tanggal**: setiap tombol Export membuka popup
  pengaturan yang terisi filter halaman aktif. Readings/Findings/Analisa
  Vibrasi punya rentang tanggal + pilihan cepat (Hari ini, 7 hari terakhir,
  Bulan ini, Bulan lalu, Seluruh data); Monitoring memakai Tahun + rentang
  bulan. Tanggal terbalik ditukar otomatis.
- **Desain Excel standar** (`App\Support\GayaExportExcel`, mengikuti
  `ToolsExport`): blok judul baris 1–3, ringkasan filter, header teal baris 4,
  border, zebra, freeze pane, autofilter, cetak A4 landscape, dua sheet untuk
  Analisa Vibrasi.

## Commit

1. `Samakan batas Alarm 4.5 dan Danger 7.1 di seluruh modul CM`
2. `Pencarian pintar dan filter lengkap halaman Finding CM`
3. `Seragamkan desain Excel export CM dan tambah rentang tanggal`
4. `Pindahkan export CM ke halaman sesuai fungsi dan tambah popup`
5. `Catat penyesuaian CM trend, Finding, dan export`

## Berkas

- `config/cm.php`, `app/Http/Controllers/CmController.php`,
  `app/Jobs/ProcessCmExcelImport.php`
- `app/Services/PencarianFindingCmService.php` (baru)
- `app/Http/Controllers/CmFindingSearchController.php` (baru)
- `routes/web.php`
- `app/Support/GayaExportExcel.php` (baru)
- `app/Exports/CmReadingsExport.php`, `CmFindingsExport.php`,
  `CmMonitoringExport.php`
- `resources/views/cm/findings.blade.php`, `equipment-status.blade.php`,
  `monitoring.blade.php`, `report-analysis.blade.php`
- `resources/views/cm/partials/_popup-export-readings.blade.php`,
  `_popup-export-findings.blade.php`, `_popup-export-monitoring.blade.php`,
  `_popup-export-analysis.blade.php`, `_skrip-popup-export.blade.php` (baru)
- `tests/Feature/CmThresholdVibrationTest.php`,
  `CmFindingSearchTest.php`, `CmExportTest.php`,
  `CmExportPlacementTest.php` (baru)
- `docs/04-keputusan-arsitektur-01-10.md`,
  `docs/39-penyesuaian-cm-trend-temuan-export.md` (baru), `AGENTS.md`,
  `tugas/erik.md`, `tugas/pr-penyesuaian-cm-trend-finding-export.md` (baru)

## Bukti uji

- `php artisan test` — **1.014 test hijau, 5.921 assertions**.
- `php artisan view:cache` sukses.
- Uji baru:
  - `CmThresholdVibrationTest`: config 4.5/7.1, legenda chart, proyeksi
    insight, batas klasifikasi import (4.49 good, 4.5 alarm, 7.1 alarm,
    7.11 danger) dan perubahan config.
  - `CmFindingSearchTest`: multi-kata AND lintas kolom/relasi, filter severity,
    endpoint saran kelompok & URL, kata kunci pendek, AJAX.
  - `CmExportTest`: rentang tanggal, filter PT/status/severity/PIC/search,
    rentang bulan monitoring, dua sheet analisa vibrasi, tanggal terbalik,
    judul & nama berkas.
  - `CmExportPlacementTest`: penempatan tombol/popup export di tiap halaman dan
    Report & Analysis hanya menyisakan Export Analisa Vibrasi.

## Catatan deploy

- Tidak ada migrasi baru dan tidak ada dependensi baru.
- Setelah merge/deploy, jalankan `php artisan config:cache` (config threshold
  berubah) dan `php artisan view:cache`; jangan `php artisan optimize`.
- `php artisan config:clear` bila config lokal masih ter-cache sebelum uji.
