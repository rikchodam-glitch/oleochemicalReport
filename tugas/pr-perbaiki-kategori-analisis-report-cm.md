# Perbaiki kategori analisis Report & Analysis CM

## Ringkasan

Report & Analysis menampilkan grup **"Vibration Min : 13 mm/s"** untuk
7831-SC05A walaupun reading terbaru (Desember 2026) tidak punya analisis.
Penyebabnya: laporan mengambil analisis terakhir yang tidak kosong dari
reading lama (April 2026), bukan analisis dari reading yang dipilih.

Perubahan:

- Analisis memakai **reading terakhir yang bukan STOP** per equipment. Baris
  STOP diabaikan saat menentukan kondisi/tanggal. Contoh: April danger,
  Mei-November STOP → equipment tetap tampil dengan danger April. April
  danger, Mei-Oktober STOP, November GOOD → equipment hilang karena sudah
  dikoreksi.
- Equipment yang reading terpilihnya **tidak punya hasil analisa di-skip**,
  tidak ditampilkan sebagai "Belum dianalisis".
- Catatan non-kategori (mengandung "Vibration Min" atau "mm/s") tidak menjadi
  kategori. Typo `Cavitaton` digabung menjadi `Cavitation`.
- Semua badge equipment per kategori ditampilkan (tidak dipotong 10).
- Badge equipment menampilkan plant (tooltip), status ALR/DGR, bulan, Max
  Vibration (mm/s), dan Max Temp (°C).
- Export Analisa Vibrasi memakai normalisasi dan aturan skip yang sama.

## Uji

- `php artisan test`: **914 passed (4760 assertions)**.
- `php artisan view:cache`: sukses.
- Cek halaman DEV: "Vibration Min" dan "Cavitaton" tidak ada; "Cavitation"
  tampil; equipment tanpa analisa terbaru tidak ditampilkan.

## Berkas

- `app/Http/Controllers/CmController.php`
- `resources/views/cm/report-analysis.blade.php`
- `tests/Feature/CmReportAnalysisCategoryTest.php`
- `docs/32-tampilan-riwayat-pembacaan-dan-temuan.md`

## Setelah merge

1. Deploy `main` ke PROD.
2. Muat ulang halaman Report & Analysis PROD; kode .test dan PROD akan sama.
3. Reading April yang sudah dihapus dari sheet baru hilang dari database
   setelah sync memakai aturan hapus reading aktif (PR selaraskan data CM).
   Halaman report tidak lagi memakai analisis lama dari reading tersebut.
