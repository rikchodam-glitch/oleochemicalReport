# Tabel Mobile Responsif: FuncLoc, Teknisi, Laporan, dan Cuti

## Ringkasan

- Menerapkan pola tampilan tabel **Assets Management** ke modul lain: desktop
  tetap tabel, smartphone memakai daftar card/baris ringkas dengan seluruh
  informasi tetap lengkap.
- **Functional Location** (`/func-locs`):
  - Pohon hierarki responsif: header kolom tersembunyi di mobile, baris node
    menjadi card bertingkat dengan indentasi lebih kecil, badge level/asset/
    laporan/status, dan aksi tetap berfungsi.
  - Tampilan datar hasil filter memakai card mobile (`data-tabel-funcloc-mobile`)
    dengan kode, nama, level, jumlah asset, jumlah laporan, status, dan aksi.
- **Teknisi** (`/technicians`): card mobile (`data-tabel-teknisi-mobile`) memuat
  nama, NIK, Group, Bagian, Departemen, blok Jam Kerja (realisasi/target,
  progress, target j/minggu), serta aksi Detail/Setujui/Tangguhkan/Aktifkan.
- **Laporan** (`/reports`): tetap satu markup tabel (tidak menduplikasi
  `data-laporan-id`); di mobile berubah menjadi grid card dengan label kecil
  untuk Teknisi, Jenis, Status, Lokasi/Alat, Waktu & Foto, dan Tanggal.
- **Seluruh halaman cuti**:
  - `/cuti-kelola`: card mobile dengan data teknisi, periode, jenis, alasan,
    dicatat, aksi Edit/Hapus.
  - `/cuti-semua`: card mobile dengan data teknisi lengkap, periode, jenis,
    alasan, dicatat, dan sumber.
  - `/cuti-saya`: card mobile dengan periode, jumlah hari, jenis, alasan, dan
    waktu dicatat tanpa aksi Edit/Hapus.
- Tidak ada perubahan route, data, atau migrasi.

## Berkas

- `resources/views/func-locs/index.blade.php`
- `resources/views/func-locs/partials/_tree-node.blade.php`
- `resources/views/technicians/index.blade.php`
- `resources/views/reports/index.blade.php`
- `resources/views/cuti/kelola.blade.php`
- `resources/views/cuti/semua.blade.php`
- `resources/views/cuti/saya-index.blade.php`
- `tests/Feature/TabelMobileResponsifTest.php` (baru)
- `docs/38-tabel-mobile-responsif.md` (baru)
- `AGENTS.md` (peta dokumen)

## Bukti uji

- `php artisan test` -> **991 test hijau, 5.735 assertion**.
- `TabelMobileResponsifTest`: 4 test hijau, 57 assertion (pohon/card FuncLoc,
  card Teknisi, tabel Laporan tanpa duplikasi `data-laporan-id`, dan ketiga
  halaman cuti).
- `php artisan view:cache` sukses.
- `npm run build` sukses.

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
