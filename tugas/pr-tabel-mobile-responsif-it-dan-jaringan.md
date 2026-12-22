# Tabel Mobile Responsif Halaman IT & Jaringan

## Ringkasan

- Menerapkan pola tabel mobile dari Assets ke seluruh halaman ber-tabel di
  menu **IT & Jaringan**:
  - **IT Assets** (`/it-assets`, mode tabel): satu markup tabel berubah
    menjadi grid card di smartphone dengan susunan rapi (Tipe + Status Ping,
    Perangkat, Brand/Model + IP Address, Lokasi, Aksi). `id="ping-badge-..."`
    tidak diduplikasi sehingga update ping tetap bekerja. Mode layout CCTV
    yang sudah berupa card grid responsif tidak diubah.
  - **Monitoring IT Assets** (`/it-assets/notifications`): tabel "Perlu
    Perhatian" menjadi grid card dengan Perangkat, Tipe, IP, Masalah, Latency,
    Terakhir Dicek, dan Aksi.
  - **Daftar IP** (`/it-assets/ip-addresses`): tabel subnet menjadi grid card
    (VLAN, Network, Netmask, Broadcast, IP Tersedia, IP Terpakai, Aksi); baris
    detail IP tetap bisa dibuka dan tampil penuh di mobile.
  - **Service IT** (`/it-service`): tabel menjadi grid card dengan Perangkat,
    Lokasi, Tanggal Masuk/Selesai, Status + sumber, Catatan, dan Aksi.
- Desktop (`md` ke atas) tetap menampilkan tabel seperti sebelumnya. Tidak ada
  perubahan route, data, atau migrasi.

## Berkas

- `resources/views/it-assets/index.blade.php`
- `resources/views/it-assets/monitoring.blade.php`
- `resources/views/it-assets/ip-addresses/index.blade.php`
- `resources/views/it-service/index.blade.php`
- `tests/Feature/TabelMobileItJaringanTest.php` (baru)
- `docs/38-tabel-mobile-responsif.md` (diperbarui)
- `AGENTS.md` (peta dokumen)

## Bukti uji

- `php artisan test` -> **995 test hijau, 5.778 assertion**.
- `TabelMobileItJaringanTest`: 4 test hijau, 43 assertion (IT Assets,
  Monitoring, Daftar IP, Service IT).
- `php artisan view:cache` sukses.
- `npm run build` sukses.

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
