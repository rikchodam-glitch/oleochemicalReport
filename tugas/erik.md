# Papan Klaim: erik

Diperbarui: 2026-12-18 08:27 WIB

- Cabang aktif: `tugas/erik/ubah-filter-lanjutan-laporan`
- Mulai: 2026-12-18 08:27
- Status: SEDANG DIKERJAKAN
- Modul/berkas yang disentuh:
  - app/Http/Controllers/ReportController.php
  - app/Http/Controllers/Traits/ReportExportTrait.php
  - resources/views/reports/index.blade.php
  - resources/views/reports/partials/_popup-export.blade.php
  - tests/Feature/ReportIndexRingkasanTest.php
  - tests/Feature/ReportFilterLanjutanBaruTest.php (baru)
  - docs/20-filter-laporan-dan-total-pekerjaan.md
  - tugas/pr-ubah-filter-lanjutan-laporan.md (baru)
- Catatan: Filter Lanjutan pakai Cari pekerjaan (work_description), lokasi bertingkat PT>Dept>Area ala Asset, tanpa Tanggal Dari/Sampai; Filter Lanjutan & Filter Tanggal collapsible dengan localStorage; Filter Tanggal jadi rentang dari/sampai opsional dan terpisah dari switch Reguler/Shift + kartu Total/Continue/Done.

## Riwayat
- tugas/erik/export-excel-tools-a4 (mulai 2026-12-17 14:27) -> dilanjutkan 2026-12-18 08:27
