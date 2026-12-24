# Penyesuaian CM: Batas Alarm/Danger, Pencarian Finding, dan Export (24/12/2026)

Permintaan user 24/12/2026:

- Halaman detail equipment bagian **Trend & Analisa**: **Alarm 4.5**, **Danger 7.1**.
- Halaman **Finding CM**: search bar dan filter dioptimalkan seperti pencarian
  halaman Assets Management.
- Halaman **Report & Analysis**: export dipindah sesuai fungsi, desain export
  mengikuti standar system, dan klik Export membuka popup pengaturan + rentang
  tanggal.

## 1. Batas vibrasi Alarm 4.5 / Danger 7.1

- Sumber tunggal: `config('cm.vibration_insight.thresholds')` → `alarm 4.5`,
  `danger 7.1` (`config/cm.php`).
- Dipakai di seluruh modul CM:
  - garis bantu, legenda, dan insight/proyeksi `detectVibrationTrend` pada
    halaman detail equipment (`CmController::equipmentShow`);
  - ambang vibrasi tinggi halaman Report & Analysis serta export Analisa
    Vibrasi (`$vibThreshold` dari batas Alarm);
  - klasifikasi kondisi saat import Excel (`ProcessCmExcelImport::computeStatusCondition`).
- Operator klasifikasi import tidak diubah agar tetap sama dengan formula kolom
  "Status Condition" sheet Data CM: danger `> 7.1`, alarm `>= 4.5`.
- `detectVibrationTrend` sebelumnya membaca kunci usang `alarm_threshold` /
  `danger_threshold` (tidak ada di config) sehingga jatuh ke default 4.5/10.0;
  kini membaca `thresholds.alarm` / `thresholds.danger`.

## 2. Pencarian pintar dan filter Finding CM

- Endpoint saran: `GET /cm/findings/cari?q=...` (`cm.findings.cari`), throttle
  120/menit, WAJIB terdaftar sebelum wildcard `/cm/findings/{kodeFinding}`.
- `App\Services\PencarianFindingCmService` adalah satu sumber aturan pencarian
  daftar dan saran:
  - kata kunci dipecah per kata, semua kata harus cocok (AND), satu kata boleh
    cocok di kolom/relasi mana pun (OR);
  - kolom: kode finding, deskripsi, kategori, severity, status, PIC, analisa,
    tindakan, remark;
  - relasi: equipment (tag, PT, plant) dan asset equipment (deskripsi, model,
    equipment no);
  - urutan hasil memakai skor relevansi (`relevansi`, pola sama dengan
    `PencarianAsetService`) lalu tanggal temuan terbaru;
  - saran dikelompokkan: Finding (maks 5), Equipment (maks 3), PIC (maks 3),
    Kategori (maks 3); setiap item membawa URL tujuan.
- Halaman Finding CM memakai komponen kotak cari halaman Assets
  (`partials._pencarian-entitas`, Alpine `pencarianEntitas`):
  - kotak cari utama global (hanya mengirim `search`);
  - panel filter membawa hidden `search` agar kombinasi tetap jalan;
  - filter PT, Status, PIC, **Severity**; daftar tetap refresh via AJAX;
  - chip filter aktif (search/PT/status/PIC/severity) + "Hapus semua".

## 3. Penempatan export dan popup

| Export | Halaman |
|---|---|
| Export Readings | Equipment Status (`cm.equipment-status`) |
| Export Findings | Finding CM (`cm.findings`) |
| Export Monitoring | CM Monitoring (`cm.monitoring`) |
| Export Analisa Vibrasi | Report & Analysis (`cm.report-analysis`) |

- Tiga tombol export di Report & Analysis dihapus; halaman tersebut hanya
  menyisakan **Export Analisa Vibrasi**.
- Semua tombol Export membuka popup pengaturan (gaya popup standar system:
  kartu putih, header judul + deskripsi, seksi label uppercase, footer
  Batal/Download Excel) yang sudah terisi filter halaman aktif.
- Isi popup:
  - **Readings**: rentang tanggal reading + pilihan cepat (Hari ini, 7 hari
    terakhir, Bulan ini, Bulan lalu, Seluruh data), PT, kondisi reading
    (checkbox multi), cari equipment.
  - **Findings**: rentang tanggal temuan + pilihan cepat, PT, status, PIC,
    severity, cari.
  - **Monitoring**: tahun, PT, rentang bulan (data bulanan, tanpa date picker).
  - **Analisa Vibrasi**: tahun, bulan, PT, rentang tanggal reading + pilihan
    cepat.
- Centang "Seluruh data" mengosongkan tanggal; tanggal terbalik ditukar
  otomatis di browser dan di server (`CmController::rentangTanggal`).
- Format berkas hanya Excel.

## 4. Desain Excel standar

- Helper baru `App\Support\GayaExportExcel` mengikuti gaya `ToolsExport`:
  blok judul baris 1–3 (judul teal, diekspor oleh siapa/waktu, ringkasan
  saringan + jumlah), header tabel baris 4 (putih tebal di atas `#0E9E8E`),
  border tipis, zebra `#F1F5F9`, freeze pane, autofilter, A4 landscape,
  fit lebar 1 halaman, baris judul/header diulang, print area, margin standar.
- `CmReadingsExport`, `CmFindingsExport`, `CmMonitoringExport`, dan dua sheet
  `exportAnalysis` (Per PT, Ranking Bulanan) memakai helper tersebut.
- Kolom data lama dipertahankan; perubahan utama = gaya standar, ringkasan
  filter, dan parameter filter baru.
- Filter baru: `date_from`/`date_to` (readings: `tanggal`; findings:
  `tanggal_temuan`; analisa: `cm_readings.tanggal`), `status[]` multi (readings),
  `severity` + `search` multi-kata (findings), `bulan_dari`/`bulan_sampai`
  (monitoring). Filter `tahun`/`bulan` lama tetap didukung.
- Nama berkas tetap: `cm-readings-*.xlsx`, `cm-findings-*.xlsx`,
  `cm-monitoring-*.xlsx`, `analisa-vibrasi-*.xlsx`.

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
- `docs/04-keputusan-arsitektur-01-10.md` (keputusan no. 5)

## Uji

- `php artisan test` — **1.014 test hijau, 5.921 assertions**.
- `php artisan view:cache` sukses.
- Tidak ada migrasi database dan tidak ada dependensi baru.
