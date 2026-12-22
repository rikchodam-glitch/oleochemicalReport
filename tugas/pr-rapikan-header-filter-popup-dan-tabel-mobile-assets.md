# Rapikan Tombol Assets, Popup Export/Import, dan Tabel Mobile

## Ringkasan

- **Header Assets lebih ringkas**:
  - Tombol **Export Excel (Import)**, **Export Excel Lengkap**, **Export CSV**,
    dan **Import Excel** digabung menjadi satu tombol **Export / Import**.
    Klik tombol membuka popup `#modal-export-import` berisi keempat pilihan
    tersebut (link export tetap membawa filter/pencarian aktif).
  - Tombol **Equipment Type** di header dihapus; pengelolaan Bank Equipment
    Type kini diakses dari tautan **Kelola Bank Equipment Type** di picker
    Equipment Type pada popup **Tambah Asset**.
  - Tombol **Belum Punya Lokasi** dipindahkan ke dalam panel **Filter** sebagai
    pintasan dengan badge jumlah asset belum tertaut.
- **Tabel mobile lebih ramping**:
  - Desktop (`md` ke atas) tetap memakai tabel 4 kolom: Kode Alat, Deskripsi,
    Tipe, Lokasi.
  - Smartphone (`< md`) memakai daftar card ringkas (`md:hidden`) yang tetap
    menampilkan semua informasi: kode alat, Equipment No, tipe, deskripsi,
    lokasi (Company/Departemen/Area/Sub Area), dan Functional Loc.
  - Klik baris dan klik tengah (`data-buka-tab`) tetap bekerja di kedua tampilan.
- Popup Bank Equipment Type tetap muncul di atas popup Tambah Asset dan tidak
  membuka kunci scroll halaman selama popup Tambah Asset masih terbuka.

## Berkas

- `resources/views/assets/index.blade.php`
- `resources/views/assets/partials/_modal-export-import.blade.php` (baru)
- `resources/views/assets/partials/_modal-bank-equipment-type.blade.php`
- `tests/Feature/AssetManagementTest.php`
- `docs/28-assets-management.md` (diperbarui)

## Bukti uji

- `php artisan test` -> **987 test hijau, 5.678 assertion**.
- `AssetManagementTest`: 9 test hijau, 71 assertion (termasuk header ringkas,
  popup export/import, pintasan Belum Punya Lokasi di Filter, posisi tombol
  Equipment Type di popup tambah, dan tampilan mobile dengan informasi lengkap).
- `php artisan view:cache` sukses.

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
