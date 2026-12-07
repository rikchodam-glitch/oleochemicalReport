# Perbaiki kategori analisis Report & Analysis CM

## Ringkasan

Report & Analysis memakai reading Data AppSheet yang belum masuk sheet
Status CM (mis. Desember 2026) sehingga status/analisa November tertimpa dan
equipment seperti PT. NPA hanya tampil 2. Report juga sempat menampilkan
analisis lama April "Vibration Min : 13 mm/s" dan "Belum dianalisis".

Perubahan:

- Report & Analysis sekarang **hanya memakai reading yang ada di sheet
  Status CM** (`cm_readings.status_cm = true`). Reading Data AppSheet yang
  belum masuk Status CM diabaikan. Ini khusus halaman report; halaman
  Overview/Equipment Status tidak diubah.
- Sync menandai ulang `status_cm`: baris yang ada di Status CM menjadi true,
  baris yang tidak ada menjadi false. Data AppSheet-only tidak menimpa status.
- Kondisi memakai **reading terakhir yang bukan STOP** per equipment. Baris
  STOP diabaikan. Contoh: April danger, Mei-November STOP → tetap danger April.
  April danger, Mei-Oktober STOP, November GOOD → hilang karena sudah
  dikoreksi.
- Equipment tanpa hasil analisa di-skip (tidak ada "Belum dianalisis").
- Catatan non-kategori ("Vibration Min"/"mm/s") tidak menjadi kategori; typo
  `Cavitaton` → `Cavitation`.
- Badge equipment menampilkan plant (tooltip), status ALR/DGR, bulan, Max
  Vibration (mm/s), dan Max Temp (°C).

## Hasil DEV (7 Des 2026)

- Equipment yang dianalisa: **PT. CES 20, PT. EPE 20, PT. NPA 9**.
- NPA: 23 equipment alarm/danger; 14 tanpa analisa di-skip; 9 tampil.
- Halaman berisi data Status CM terbaru (sampai November 2026).

## Uji

- `php artisan test`: **915 passed (4764 assertions)**.
- `php artisan view:cache`: sukses.
- `php artisan migrate` DEV: kolom `status_cm` ditambahkan; sync DEV log
  #138/#139 completed.

## Berkas

- `app/Http/Controllers/CmController.php`
- `app/Jobs/ProcessCmExcelImport.php`
- `app/Models/CmReading.php`
- `database/migrations/2026_12_07_000002_add_status_cm_to_cm_readings_table.php`
- `resources/views/cm/report-analysis.blade.php`
- `tests/Feature/CmReportAnalysisCategoryTest.php`
- `docs/32-tampilan-riwayat-pembacaan-dan-temuan.md`

## Setelah merge

1. Deploy `main` ke PROD (migrasi `status_cm` ikut berjalan).
2. Setelah deploy, klik **Sync Google Sheets** sekali di PROD agar
   `status_cm` terisi dari sheet Status CM. Tanpa sync, report PROD kosong
   karena semua baris lama masih `status_cm=false`.
3. Muat ulang Report & Analysis; hasilnya akan sama dengan `.test`:
   CES 20, EPE 20, NPA 9.
