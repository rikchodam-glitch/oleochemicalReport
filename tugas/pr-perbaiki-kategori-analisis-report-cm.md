# Perbaiki kategori analisis Report & Analysis CM

## Ringkasan

Report & Analysis menampilkan grup **"Vibration Min : 13 mm/s"** untuk
7831-SC05A walaupun reading terbaru (Desember 2026) tidak punya analisis.
Penyebabnya: laporan mengambil analisis terakhir yang tidak kosong dari
reading lama (April 2026), bukan analisis dari reading yang dipilih.

Perubahan:

- Analisis memakai reading yang dipilih (latest, atau reading alarm/danger
  terakhir untuk fallback). Tidak ada lagi fallback ke analisis lama dari
  reading lain.
- Reading tanpa analisis masuk grup **Belum dianalisis** di daftar per PT.
  Ranking dan insight bulanan hanya menghitung kategori yang terisi.
- Catatan non-kategori (mengandung "Vibration Min" atau "mm/s") tidak menjadi
  kategori. Typo `Cavitaton` digabung menjadi `Cavitation`.
- Semua badge equipment per kategori ditampilkan (tidak dipotong 10 lagi)
  supaya equipment pada grup Belum dianalisis tidak hilang.
- Export Analisa Vibrasi memakai normalisasi yang sama.

## Uji

- `php artisan test`: **913 passed (4754 assertions)**.
- `php artisan view:cache`: sukses.
- Cek halaman DEV: "Vibration Min" dan "Cavitaton" tidak ada; "Cavitation" dan
  "Belum dianalisis" tampil; 7831-SC05A tetap ada.

## Berkas

- `app/Http/Controllers/CmController.php`
- `resources/views/cm/report-analysis.blade.php`
- `tests/Feature/CmReportAnalysisCategoryTest.php`
- `docs/32-tampilan-riwayat-pembacaan-dan-temuan.md`

## Setelah merge

1. Deploy `main` ke PROD.
2. Muat ulang halaman Report & Analysis PROD. Tidak perlu perubahan data untuk
   perbaikan kategori ini.
3. Jika data PROD belum sinkron dengan sheet, klik Sync Google Sheets /
   jalankan sync di PROD lebih dulu.
