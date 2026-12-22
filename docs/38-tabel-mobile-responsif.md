# Tabel Mobile Responsif Lintas Modul (22/12/2026)

Pola tampilan tabel pada halaman **Assets Management** diterapkan ke modul lain
agar di smartphone informasi tetap lengkap tetapi tampil lebih ramping, tanpa
mengubah tampilan desktop.

## Pola umum

- Desktop (`md` ke atas) tetap menampilkan tabel seperti sebelumnya.
- Smartphone (`< md`) menampilkan daftar card/baris ringkas dengan seluruh
  informasi penting tetap ada (label kecil, badge, dan aksi).
- Aksi klik baris, tautan, formulir aksi, dan klik tengah (`data-buka-tab`) tetap
  berfungsi.
- Tidak ada perubahan data, route, atau migrasi.

## Functional Location (`/func-locs`)

- **Tampilan pohon**: baris `_tree-node` menjadi flex-column di mobile dengan
  indentasi lebih kecil (CSS `.func-tree-row`), header kolom disembunyikan di
  mobile (`hidden md:flex`), dan kolom Level/Asset/Laporan/Status tetap tampil
  sebagai badge/meta yang membungkus rapi. Tombol buka/tutup subtree tetap
  bekerja.
- **Tampilan datar hasil filter**: tabel `x-data-table` tetap untuk desktop
  (`hidden md:block`); mobile memakai card `data-tabel-funcloc-mobile` berisi
  kode, nama, level, jumlah asset, jumlah laporan, status, serta aksi Tambah
  Anak/Pindah/Edit/Nonaktifkan/Hapus.

## Teknisi (`/technicians`)

- Tabel desktop (`data-tabel-teknisi-desktop`) tidak berubah.
- Mobile memakai card `data-tabel-teknisi-mobile`: nama, NIK, Group, Bagian,
  Departemen, blok **Jam Kerja** (realisasi/target, progress bar, target
  j/minggu), dan aksi Detail/Setujui/Tangguhkan/Aktifkan.
- Klik card membuka detail teknisi; area aksi memakai `stopPropagation`.

## Laporan (`/reports`)

- Tetap satu markup tabel (tidak diduplikasi) agar hitungan baris dan
  `data-laporan-id` tetap satu per laporan.
- Di mobile tabel berubah menjadi grid card (`block`/`grid` + `md:table`):
  Pekerjaan, Teknisi, Jenis + Status berdampingan, Lokasi/Alat, Waktu & Foto,
  dan Tanggal (bila kolom tanggal aktif) dengan label kecil `md:hidden`.
- Seluruh tautan status/lokasi/alat, tombol kolaborasi, dan klik baris tetap
  berfungsi.

## Halaman Cuti

- **Kelola Cuti** (`/cuti-kelola`): tabel desktop
  (`data-tabel-cuti-kelola-desktop`) + card mobile
  (`data-tabel-cuti-kelola-mobile`) berisi teknisi/NIK/group, periode + jumlah
  hari, jenis, alasan, waktu dicatat, dan aksi Edit/Hapus.
- **Semua Cuti** (`/cuti-semua`): tabel desktop
  (`data-tabel-cuti-semua-desktop`) + card mobile
  (`data-tabel-cuti-semua-mobile`) dengan data teknisi lengkap, periode, jenis,
  alasan, waktu dicatat, dan sumber.
- **Cuti Saya** (`/cuti-saya`): tabel desktop
  (`data-tabel-cuti-saya-desktop`) + card mobile
  (`data-tabel-cuti-saya-mobile`) berisi periode + jumlah hari, jenis, alasan,
  dan waktu dicatat; tanpa aksi Edit/Hapus.

## Berkas

- `resources/views/func-locs/index.blade.php`
- `resources/views/func-locs/partials/_tree-node.blade.php`
- `resources/views/technicians/index.blade.php`
- `resources/views/reports/index.blade.php`
- `resources/views/cuti/kelola.blade.php`
- `resources/views/cuti/semua.blade.php`
- `resources/views/cuti/saya-index.blade.php`
- `tests/Feature/TabelMobileResponsifTest.php` (baru)

## Uji

- `TabelMobileResponsifTest`: 4 test hijau, 57 assertion.
- Seluruh suite: **991 test hijau, 5.735 assertion**.
- `php artisan view:cache` dan `npm run build` sukses.
- Tidak ada migrasi/dependensi baru.
