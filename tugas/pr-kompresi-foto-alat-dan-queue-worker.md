# Kompresi foto alat dan log queue:work

## Ringkasan

- Foto alat lama dan unggahan baru dikompres otomatis menjadi JPEG kualitas 75
  **tanpa mengubah dimensi piksel**; orientasi EXIF diperbaiki dan PNG
  transparan diratakan putih. Unggahan tambah/ubah alat memakai
  `ToolPhotoService` dengan fallback ke penyimpanan asli bila gagal.
- Command baru `php artisan tools:kompres-foto` untuk foto lama, dengan opsi
  `--uji` (simulasi), `--cadangkan` (simpan asli di
  `storage/app/private/tools-foto-asli`), dan `--semua`.
- Simulasi pada 81 foto PROD: **69,1 MB -> 7,5 MB (hemat 89,2%)**, dimensi
  tetap; contoh terbesar 1600x900 1,99 MB -> 0,19 MB.
- `queue:work` kini menulis log ke `storage/logs/queue-work.out.log` dan
  `queue-work.err.log`; `jaga-service-prod.ps1` memverifikasi worker masih
  hidup 2 detik setelah dinyalakan. `deploy-prod.ps1` ikut mengalihkan log.
- 44 job lama (notifikasi Telegram 12-14/12/2026) sudah dihapus atas
  persetujuan user; worker akan dinyalakan lagi lewat `start-report.bat`.
- Kebijakan akses tidak berubah: kantor `ws-epe-mtc-it:8000` / IP:8000, luar
  `https://oleomtc.com`.

## Berkas

- `app/Services/ToolPhotoService.php` (baru)
- `app/Console/Commands/KompresFotoTool.php` (baru)
- `app/Http/Controllers/ToolController.php`
- `tests/Feature/ToolPhotoCompressionTest.php` (baru)
- `tools/jaga-service-prod.ps1`, `tools/deploy-prod.ps1`
- `docs/33-management-tools.md`, `docs/01-ikhtisar-dev-prod-dan-deploy.md`

## Bukti uji

- `php artisan test` — **940 test hijau, 4.969 assertions**.
- Parser PowerShell: `jaga-service-prod.ps1` dan `deploy-prod.ps1` OK.
- Simulasi kompresi 81 foto PROD berhasil tanpa kegagalan.

## Catatan deploy

- Tidak ada migrasi database.
- Setelah merge + `Deploy-Laporan.bat`, jalankan sekali di PROD:
  `php artisan tools:kompres-foto --cadangkan`
- Setelah itu jalankan `start-report.bat` agar `queue:work` hidup; periksa
  `storage/logs/queue-work.err.log` bila worker berhenti lagi.
- Cloudflare dapat menyajikan foto lama (URL lama) hingga cache 4 jam; foto
  yang sudah menjadi `.jpg` memakai URL baru sehingga langsung terpakai.
