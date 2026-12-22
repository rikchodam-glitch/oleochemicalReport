# Hapus Tombol Detail dan Tangguhkan dari Daftar Teknisi

## Ringkasan

- Menghapus tombol **Detail** dan **Tangguhkan** dari halaman daftar teknisi
  (`/technicians`), baik pada tabel desktop maupun card mobile.
- Detail teknisi tetap dapat dibuka dengan mengklik **nama teknisi** atau area
  baris/card.
- Tombol **Tangguhkan** untuk teknisi aktif kini tersedia di header halaman
  detail teknisi (`/technicians/{id}`), sesuai alur yang diminta.
- Tombol **Setujui** (status pending) dan **Aktifkan** (status suspended) tetap
  tersedia di daftar teknisi.

## Berkas

- `resources/views/technicians/index.blade.php`
- `resources/views/technicians/show.blade.php`
- `tests/Feature/TabelMobileResponsifTest.php`
- `docs/38-tabel-mobile-responsif.md` (diperbarui)

## Bukti uji

- `php artisan test` -> **996 test hijau, 5.788 assertion**.
- `TabelMobileResponsifTest`: 5 test hijau (termasuk verifikasi tombol Detail/
  Tangguhkan hilang dari daftar dan Tangguhkan tersedia di halaman detail).
- `php artisan view:cache` sukses.

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
