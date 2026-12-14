# Foto alat tetap transparan memakai WebP

## Ringkasan

- Seluruh 81 foto alat asli adalah **PNG transparan**. Konversi JPEG sebelumnya
  meratakan latar menjadi putih dan menghilangkan transparansi.
- Output kompresi diganti menjadi **WebP kualitas 85** yang mempertahankan
  alpha/transparansi dan dimensi piksel; fallback PNG level 9 bila GD tidak
  mendukung WebP.
- Hasil ukur 81 foto: **69,1 MB -> 6,7 MB (hemat 90,3%)**. PNG level 9 hanya
  hemat 23,7%; JPEG 7,3 MB tetapi tidak transparan.
- Command `tools:kompres-foto` mendapat opsi **`--dari-cadangan`**: memulihkan
  foto dari `storage/app/private/tools-foto-asli`, mencocokkan nama berkas tanpa
  ekstensi, menulis `.webp`, menghapus `.jpg` lama, dan memperbarui
  `tools.photo_path`.
- Unggahan baru otomatis menjadi WebP transparan.

## Berkas

- `app/Services/ToolPhotoService.php`
- `app/Console/Commands/KompresFotoTool.php`
- `tests/Feature/ToolPhotoCompressionTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **941 test hijau, 4.978 assertions**.
- Uji khusus: upload PNG transparan menghasilkan `.webp` dengan alpha > 0 dan
  dimensi tetap; mode `--dari-cadangan` memulihkan JPEG putih menjadi WebP
  transparan serta menghapus berkas lama.

## Catatan deploy

- Setelah merge + `Deploy-Laporan.bat`, jalankan sekali di PROD:
  `php artisan tools:kompres-foto --dari-cadangan`
- Cadangan asli tetap tersimpan di `storage/app/private/tools-foto-asli`.
- Cloudflare memakai URL `.webp` baru sehingga langsung terpakai; URL `.jpg`
  lama tidak dipakai lagi.
