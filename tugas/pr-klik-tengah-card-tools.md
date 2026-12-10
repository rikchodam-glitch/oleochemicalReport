# Klik tengah pada card tools membuka detail di tab baru

## Ringkasan

- Card alat di **Dashboard Tools** (`/tools`) dan **Peminjaman Alat** (`/alat`)
  kini mendukung **klik tengah** (tekan roda gulir) untuk membuka halaman detail
  alat di tab baru.
- Perilaku **klik kiri tetap sama**: membuka detail di tab yang sama.
- Tombol **Pinjamkan** dan tombol **+** (tambah ke Checkout Tools Box) tetap
  berperilaku seperti sekarang; klik tengah pada tombol tersebut tidak
  mengalihkan ke halaman detail.
- Memakai partial klik tengah yang sudah ada
  (`resources/views/partials/_buka-tab-tengah.blade.php`) dengan atribut
  `data-buka-tab` pada card.

## Berkas

- `resources/views/tools/partials/_kartu-ringkas.blade.php`
- `resources/views/tools/index.blade.php`
- `resources/views/alat/index.blade.php`
- `tests/Feature/AlatSayaTest.php`
- `tests/Feature/ManagementToolsTest.php`
- `docs/36-klik-tengah-baris.md`

## Bukti uji

- Seluruh suite: **924 test hijau, 4.820 assertions**.
- `php artisan view:cache` sukses.

## Catatan deploy

- Tidak ada migrasi database dan tidak ada perubahan data.
- Setelah merge, jalankan `Deploy-Laporan.bat` di komputer integrator.
- Berkas kotor sesi lain di copy DEV tidak ikut di-commit.
