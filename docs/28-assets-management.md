# Rekonstruksi Assets Management

Dokumen ini mencatat perubahan halaman Assets Management (22/10/2026).

## Daftar asset

- Pencarian memakai kotak utama di atas halaman: multi-kata, saran aset/tipe/
  lokasi, dan Enter untuk mencari. Panel Filter tidak lagi memuat input
  pencarian; kata kunci dibawa sebagai isian tersembunyi saat filter
  diterapkan. Rincian: `docs/35-pencarian-asset-dan-it.md`.
- Kolom **Status** dan **Aksi** dihapus dari tabel.
- Baris tabel dapat diklik (atau tekan Enter) untuk membuka detail.
- Kode alat juga berupa tautan langsung ke detail.
- Filter Status dihapus dari panel; filter lokasi/tipe tetap.
- Opsi PT/Dept/Area/SubArea diturunkan dari hierarki Functional Location
  (bukan tabel master departments/areas yang lama).
- Tombol **Sinkronisasi CM** menampilkan jumlah equipment CM yang belum punya
  asset.

## Detail asset

- Tombol **Edit Asset** dan **Hapus Asset** berdampingan di header.
- Status asset tidak lagi ditampilkan.
- Foto equipment ditampilkan dalam galeri; pengelolaan foto ada di halaman
  edit.
- Ringkasan Equipment (CM) ditampilkan bila ada `cm_equipment.equipment_tag`
  yang sama dengan `assets.tech_ident_no`:
  total readings, findings open/closed, last reading + kondisi, vibrasi maks,
  temperatur maks, tipe lubrikasi, dan tautan ke halaman CM.
- Data Source `cm_sync` ditampilkan sebagai "Sinkron CM".

## Foto equipment

- Kolom `assets.photos` (JSON) menyimpan banyak path.
- Upload baru di halaman edit: dropzone **drag & drop** multi-foto (atau klik
  untuk memilih beberapa file), preview thumbnail, dan hapus per file sebelum
  disimpan. Input tetap `photos[]` multiple; batas 10 MB per foto.
- Foto lama dapat dihapus dengan checkbox `hapus_foto[]`; file fisik ikut
  dihapus dari disk `public`.
- Foto disimpan di `assets/photos/{asset_id}`.
- Menghapus asset ikut menghapus seluruh file fotonya.
- Import massal dokumentasi dari folder (dry-run/apply, laporan, pencocokan
  tag) dijelaskan di `docs/31-import-dokumentasi-asset.md`.

## Sinkronisasi CM ke Assets

Tombol **Sinkronisasi CM** (`POST /assets/sync-cm`) membuat asset untuk setiap
`cm_equipment` yang belum punya asset dengan `tech_ident_no` sama
(case-insensitive, trim):

- `tech_ident_no` = `equipment_tag`
- `description` = `equipment_tag`
- lokasi diambil dari FuncLoc dengan `code` = `pt_location`/`plant`; jika tidak
  ada, memakai FuncLoc level 0 pertama
- `data_source = cm_sync`, status `active`
- asset yang sudah ada dilewati
- equipment tanpa FuncLoc yang bisa dipakai dilewati dan dihitung di pesan.

Sinkronisasi ini hanya membuat asset baru; tidak menimpa data asset yang sudah
ada.

## Berkas

- `app/Http/Controllers/AssetController.php`
- `app/Models/Asset.php`
- `resources/views/assets/index.blade.php`
- `resources/views/assets/show.blade.php`
- `resources/views/assets/edit.blade.php`
- `resources/views/assets/partials/_cm-ringkasan.blade.php`
- `database/migrations/2026_10_22_000002_add_photos_to_assets_table.php`
- `database/migrations/2026_10_22_000003_add_cm_sync_to_assets_data_source.php`
- `routes/web.php`
- `tests/Feature/AssetManagementTest.php`

## Uji

- `AssetManagementTest`: 6 test hijau, 26 assertion.
- Seluruh suite: 722 test hijau, 3.540 assertion.
- `view:cache` sukses.

## INTEGRASI ASSETS MANAGEMENT ↔ CM EQUIPMENT + GALERI FOTO — 23/10/2026

Latar: user meminta detail Assets Management dan halaman CM Equipment
terhubung lebih jelas, foto equipment menyatu dengan Informasi Asset /
Ringkasan Equipment dalam bentuk slideshow, dan foto yang ditambahkan di
Assets Management ikut tampil di halaman CM.

Aturan yang dikerjakan:

- **Satu sumber foto** tetap `assets.photos` (JSON). Halaman CM membaca
  `photo_urls` dari asset yang bertaut (`cm_equipment.equipment_tag` =
  `assets.tech_ident_no`); tidak ada tabel/salinan foto baru. Foto yang
  ditambahkan lewat Edit Asset muncul di halaman CM setelah halaman dimuat
  ulang.
- **Detail asset**:
  - Preview CM tetap menampilkan statistik (readings, findings, last reading,
    vibrasi/temp maks, lubrikasi) dan kini punya tombol **Buka Halaman CM**
    yang jelas di header serta di kartu ringkasan.
  - Foto equipment dipindah ke dalam kartu **Informasi Asset** memakai partial
    `assets/partials/_foto-equipment.blade.php`.
- **Halaman CM Equipment**:
  - Deskripsi asset di header menjadi tautan ke detail Asset Management.
  - Foto equipment tampil di kartu **Foto Equipment** yang menempel langsung
    di bawah kartu **Ringkasan Equipment**, dengan tautan **Buka Asset
    Management**.
  - Asset manual (`data_source = 'manual'`) tetap menyembunyikan spek SAP,
    tetapi foto dan tautan Asset Management TETAP ditampilkan. Caranya:
    `CmController::equipmentShow()` menyimpan `$assetTerkait` sebelum relasi
    asset manual di-null-kan.
- **CM Equipment Status**: nama equipment yang punya asset menjadi tautan ke
  detail Asset Management; bila belum ada asset, tautan tetap menuju halaman
  CM equipment.
- **Galeri foto** (`partials/_galeri-foto-aset.blade.php` + komponen Alpine
  `galeriFotoAset`): tampilan seperti dokumentasi report (foto besar,
  sebelumnya/berikutnya, keyboard kiri/kanan, swipe, strip thumbnail, dan
  penghitung posisi). Galeri bersifat **lihat saja**; upload/hapus tetap di
  halaman Edit Asset.
- **Tanpa migrasi baru**. Di DEV, migration lama
  `2026_10_21_000001_add_active_status_to_cm_equipment` sempat tertunda
  sehingga halaman CM Equipment Status 500; migration itu dijalankan di DEV
  (bukan PROD) sebelum verifikasi.
- Berkas: `app/Http/Controllers/CmController.php`,
  `resources/views/assets/show.blade.php`,
  `resources/views/assets/partials/_cm-ringkasan.blade.php`,
  `resources/views/assets/partials/_foto-equipment.blade.php` (baru),
  `resources/views/partials/_galeri-foto-aset.blade.php` (baru),
  `resources/views/cm/equipment-show.blade.php`,
  `resources/views/cm/equipment-status.blade.php`.
- Uji baru `tests/Feature/AssetCmIntegrationTest.php` (4 test, 21 assertion):
  preview CM + galeri di detail asset, foto + tautan di halaman CM, foto yang
  diunggah lewat Edit Asset muncul di CM, dan nama equipment di CM Equipment
  Status menaut ke detail asset.
- Uji: `php artisan test` **738 test hijau, 3.668 assertions**;
  `php artisan view:cache` sukses.

## PENYEMPURNAAN FOTO: CAROUSEL DI SAMPING DETAIL — 23/10/2026

Latar: user meminta foto equipment tampil dalam SATU kotak yang berganti
otomatis dan bisa digeser manual, lalu klik foto membuka mode geser
maximized. Posisi foto harus tepat di samping detail: pada **Informasi Asset**
di samping Deskripsi dll, dan pada **Ringkasan Equipment** CM di samping
Company dll.

Perubahan:

- `assets/partials/_foto-equipment.blade.php` tidak lagi berupa grid thumbnail;
  kini berupa **satu kotak carousel**:
  - foto berganti otomatis tiap 5 detik (berhenti saat kursor di atas kotak
    atau saat galeri maximized dibuka),
  - tombol panah kiri/kanan, titik navigasi, dan geser (swipe) untuk manual,
  - klik foto membuka galeri maximized di posisi foto yang sedang tampil,
  - `baruGeser` mencegah klik palsu setelah swipe supaya galeri tidak
    terbuka tanpa sengaja.
- Detail Asset Management: kartu Informasi Asset dibagi
  **3/5 detail + 2/5 foto** pada layar lebar, sehingga foto berada tepat di
  samping Deskripsi/Tech Ident/Type dll.
- Halaman CM Equipment: grid Ringkasan Equipment menjadi
  **1/4 spek + 1/4 foto + 2/4 statistik**, sehingga foto berada tepat di
  samping Company/Equipment No/Tech Ident dll. Kartu foto terpisah di bawah
  Ringkasan Equipment dihapus.
- `partials/_galeri-foto-aset.blade.php`: state carousel (`indeksSlide`,
  `slideTimer`, `baruGeser`) dan galeri maximized memakai sumber foto yang
  sama; auto-slide berhenti saat galeri dibuka dan lanjut lagi setelah ditutup.
- Uji `AssetCmIntegrationTest` ditambah assertion `x-init="mulaiSlide()"` dan
  `aspect-[4/3]` (4 test, 25 assertion).
- Uji: `php artisan test` (seluruh suite) **738 test hijau, 3.672 assertions**;
  `php artisan view:cache` sukses.

## PERBAIKAN POSISI FOTO: KIRI DETAIL — 23/10/2026

- Foto dipindahkan ke **KIRI** detail dengan ukuran tetap seperti sebelumnya:
  - Detail Asset Management: **2/5 foto + 3/5 detail** (foto di kiri
    Deskripsi/Tech Ident/Type dll).
  - CM Equipment: **1/4 foto + 1/4 spek + 2/4 statistik** (foto di kiri
    Company/Equipment No/Tech Ident dll).
- Verifikasi DEV: pada `/assets/2071` posisi `Foto Equipment` muncul sebelum
  `Deskripsi`; pada `/cm/equipment/6400P5` muncul sebelum `Company`. Keduanya
  HTTP 200.
- Ukuran kotak foto memakai rasio **persegi (`aspect-square`)**, sama seperti
  thumbnail preview dokumentasi report, bukan rasio 4:3.
- Uji: seluruh suite **738 test hijau, 3.672 assertions**; `view:cache` sukses.

## FINALISASI FOTO: UKURAN SAMA DENGAN CM, TOMBOL DIHAPUS — 23/10/2026

- Detail Asset Management disamakan dengan CM: **1/4 foto + 3/4 detail**
  (sebelumnya 2/5 foto + 3/5 detail), foto tetap di kiri Deskripsi dll.
- Tombol **Lihat semua** dan **Buka Asset Management** dihapus dari bagian
  foto. Pada halaman aset, tautan **Kelola foto** tetap ada; pada halaman CM
  tidak ada tautan tambahan di bagian foto.
- Empty state di halaman CM hanya menampilkan "Belum ada foto equipment."
  tanpa tautan; di halaman aset tetap ada tautan "Tambahkan foto".
- Klik foto tetap membuka galeri maximized; auto-slide/swipe tidak berubah.
- Uji: `AssetCmIntegrationTest` **4 test hijau, 26 assertions**; seluruh suite
  **738 test hijau, 3.673 assertions**; `view:cache` sukses.

## RAPIKAN FOTO: HAPUS PETUNJUK DAN PINDAHKAN KELOLA FOTO — 24/10/2026

- Teks "Berganti otomatis tiap 5 detik. Geser foto atau klik untuk membuka
  ukuran penuh." dihapus dari bawah kotak foto; perilaku slideshow tidak
  berubah.
- Tautan **Kelola foto** dipindah dari kepala kotak foto ke header galeri
  fullsize. Galeri menerima `$kelolaUrl` dari partial `_foto-equipment`.
- Tautan hanya dirender di halaman Assets Management (`$bisaKelola = true`);
  halaman CM Equipment tetap lihat-saja.
- Uji: `AssetCmIntegrationTest` **4 test hijau, 30 assertions**; seluruh suite
  **738 test hijau, 3.677 assertions**; `view:cache` sukses.

## EXPORT EXCEL LENGKAP MENGIKUTI FILTER + SNAPSHOT - 28/10/2026

- Tombol baru **Export Excel Lengkap** di halaman Assets Management memakai
  seluruh filter aktif (pencarian, status, PT, departemen, area, sub area,
  equipment type). Berbeda dari tombol lama **Export Excel (Import)**, export
  lengkap ikut menyertakan baris cermin IT Assets (data_source = it_sync),
  sehingga filter CCTV, switch, PC, dan perangkat IT lain tidak kosong.
- Kolom tambahan mengikuti kategori filter:
  - **CCTV/NVR**: NVR (Show), Channel, Pointing, Header, PIC, Connect To,
    snapshot, waktu snapshot, dan tautan snapshot.
  - **Switch managed/unmanaged**: Connect To, VLAN, Port.
  - **PC/Laptop**: Monitor Model/Serial, CPU Model/Serial, Processor, RAM,
    Penyimpanan.
  - Semua kategori: identitas IT (device type, nama, brand, model, serial, IP),
    plant/departemen/lokasi IT, spesifikasi, status ping, latency, laporan,
    teknisi, tanggal import/update, link foto equipment, dan koordinat.
- Snapshot/foto disematkan sebagai thumbnail JPEG di kolom terakhir. Sumber
  utama snapshot CCTV adalah `it_assets.last_snapshot_path` (disk
  `cctv_snapshots`); bila tidak ada, dipakai foto pertama `assets.photos`.
  Tautan snapshot/foto tetap ditulis sebagai teks. Untuk verifikasi DEV,
  pembaca file memakai fallback baca-saja ke `D:\storage\app\public` bila file
  tidak ada di storage DEV.
- Realisasi DEV: export filter CCTV menghasilkan 95 asset, 90 gambar snapshot,
  file sekitar 923 KB (thumbnail, bukan gambar asli).
- Berkas: `app/Http/Controllers/Traits/AssetExportLengkapTrait.php` (baru),
  `app/Http/Controllers/Traits/AssetExportTrait.php`,
  `app/Http/Controllers/AssetController.php`, `routes/web.php`,
  `resources/views/assets/index.blade.php`,
  `tests/Feature/AssetExportLengkapTest.php` (baru).
- Uji: `AssetExportLengkapTest` **3 test hijau, 32 assertions**; seluruh suite
  **777 test hijau, 3.908 assertions**; `view:cache` sukses (28/10/2026).
- Tidak ada migrasi baru dan tidak ada perubahan data.

## PENCARIAN UTAMA DI ATAS HALAMAN (23/11/2026)

Halaman Assets kini memakai kotak pencarian global di atas halaman
(multi-kata, saran aset/tipe/lokasi, prioritas kode alat). Input pencarian di
panel Filter dihapus; menerapkan filter lokasi/tipe membawa kata kunci lewat
isian tersembunyi. Halaman IT Assets mendapat kotak yang sama dengan saran
perangkat/tipe/plant/lokasi/VLAN. Aturan lengkap ada di
docs/35-pencarian-asset-dan-it.md.
## BANK EQUIPMENT TYPE DAN POPUP TAMBAH ASSET (18/12/2026)

- **Bank Equipment Type**: tabel baru `equipment_types` (`id`, `name` unik,
  timestamps) dengan model `EquipmentType`. Migrasi
  `2026_12_18_000001_create_equipment_types_table.php` membuat tabel sekaligus
  mengisi tipe yang sudah ada di `assets.equipment_type` (dibersihkan spasi dan
  dedupe tanpa membedakan huruf besar/kecil).
  - `EquipmentType::temukanAtauBuat()` mencari case-insensitive atau membuat
    baru; `sinkronkanDariAssets()`/`daftarTersinkron()` menjaga bank tetap
    memuat tipe dari data asset lama/import.
  - Endpoint `POST /assets/equipment-types`
    (`assets.equipment-types.store`, `EquipmentTypeController::store`) menolak
    duplikat case-insensitive. Request JSON/AJAX mendapat balasan 201/422 JSON;
    submit biasa redirect ke halaman Assets dengan pesan sukses dan membuka
    kembali popup bank.
- **Popup Bank Equipment Type**: tombol **Equipment Type** di header halaman
  Assets membuka popup berisi daftar tipe (tersinkron), kotak **Cari Equipment
  Type** (filter langsung di daftar), dan form **Tambah** tipe baru via fetch
  tanpa reload. Tipe baru langsung ditambahkan ke pilihan picker di halaman dan
  ke dropdown filter.
- **Equipment Type picker searchable**: komponen
  `x-equipment-type-picker` (Alpine) memakai input pencarian + daftar pilihan
  dari Bank dan hidden input `name="equipment_type"` — tidak ada lagi input
  teks bebas. Bisa diketik untuk mencari, panah atas/bawah + Enter, opsi
  "— Tanpa Equipment Type —", dan tautan **Kelola Bank Equipment Type**.
  Dipakai di form Tambah Asset (popup & halaman `/assets/create`) dan Edit
  Asset. Saat menyimpan/mengubah asset, server mengkanonikkan tipe ke nama bank
  yang ada (case-insensitive) atau menambah tipe baru ke bank.
- **Tambah Asset popup**: tombol **Tambah Asset** di halaman Assets kini
  membuka popup `#modal-tambah-asset` (partial `_form-tambah-asset` yang sama
  dengan halaman `/assets/create`), lengkap dengan pratinjau Equipment No
  otomatis, funcloc picker, dan Equipment Type picker. Halaman `/assets/create`
  tetap tersedia sebagai fallback langsung. Jika validasi gagal, popup terbuka
  kembali dengan old input.
- Berkas: `database/migrations/2026_12_18_000001_create_equipment_types_table.php`,
  `app/Models/EquipmentType.php`, `app/Http/Controllers/EquipmentTypeController.php`,
  `app/Http/Controllers/AssetController.php`, `routes/web.php`,
  `resources/views/components/equipment-type-picker.blade.php`,
  `resources/views/assets/index.blade.php`, `create.blade.php`, `edit.blade.php`,
  `resources/views/assets/partials/_form-tambah-asset.blade.php`,
  `_modal-tambah-asset.blade.php`, `_modal-bank-equipment-type.blade.php`,
  `tests/Feature/EquipmentTypeBankTest.php`.
- Uji: **971 test hijau, 5.492 assertion**; `php artisan view:cache` sukses.
  Migrasi baru wajib dijalankan saat deploy.
## RAPIKAN TOMBOL ASSETS, POPUP EXPORT/IMPORT, DAN TABEL MOBILE - 22/12/2026

- **Header Assets lebih ringkas**: tombol di header sekarang hanya **Filter**,
  **Sinkronisasi CM**, **Export / Import**, dan **Tambah Asset**.
  - Tombol **Export Excel (Import)**, **Export Excel Lengkap**, **Export CSV**,
    dan **Import Excel** digabung ke satu tombol **Export / Import** yang
    membuka popup `#modal-export-import` (partial
    `resources/views/assets/partials/_modal-export-import.blade.php`).
  - Pilihan export di popup tetap membawa query/filter/pencarian aktif
    (`request()->query()`), sama seperti tombol sebelumnya.
  - Tombol **Equipment Type** di header dihapus; pengelolaan Bank Equipment
    Type sekarang dilakukan dari tautan **Kelola Bank Equipment Type** pada
    picker Equipment Type di dalam popup **Tambah Asset** (popup bank tetap
    muncul di atas popup tambah asset dan tidak membuka kunci scroll halaman
    selama popup tambah masih terbuka).
  - Tombol **Belum Punya Lokasi** dipindahkan ke dalam panel **Filter** sebagai
    pintasan berwarna kuning beserta jumlah asset belum tertaut; tautan menuju
    halaman rekonsiliasi `assets.unlinked-funcloc` tetap sama.
- **Tampilan tabel smartphone**:
  - Pada layar `md` ke atas, tabel 4 kolom lama (Kode Alat, Deskripsi, Tipe,
    Lokasi) tetap tampil (`data-tabel-asset-desktop`, `hidden md:block`).
  - Pada smartphone (< `md`), tabel diganti daftar card ramping
    (`data-tabel-asset-mobile`, `md:hidden`) yang tetap memuat seluruh informasi:
    Kode Alat, Equipment No, badge Tipe/Tanpa Tipe, Deskripsi, hierarki lokasi
    (Company/Departemen/Area/Sub Area), dan Functional Loc.
  - Baris mobile tetap dapat diklik/Enter dan mendukung klik tengah
    (`data-buka-tab`) seperti tabel desktop.
- **Berkas**: `resources/views/assets/index.blade.php`,
  `resources/views/assets/partials/_modal-export-import.blade.php` (baru),
  `resources/views/assets/partials/_modal-bank-equipment-type.blade.php`,
  `tests/Feature/AssetManagementTest.php`.
- **Uji**: `AssetManagementTest`: 9 test hijau, 71 assertion; seluruh suite:
  **987 test hijau, 5.678 assertion**; `php artisan view:cache` sukses.
  Tidak ada migrasi/dependensi baru.
