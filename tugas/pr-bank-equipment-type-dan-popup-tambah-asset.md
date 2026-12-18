# Bank Equipment Type dan Popup Tambah Asset

## Ringkasan

1. **Bank Equipment Type**
   - Tabel baru `equipment_types` (`id`, `name` unik, timestamps), model
     `EquipmentType`, migrasi `2026_12_18_000001_create_equipment_types_table.php`
     yang juga mengisi tipe dari `assets.equipment_type` yang sudah ada
     (trim + dedupe case-insensitive).
   - `EquipmentType::temukanAtauBuat()` mencari case-insensitive atau membuat
     baru; `sinkronkanDariAssets()` menjaga bank tetap memuat tipe dari asset
     lama/import.
   - Endpoint `POST /assets/equipment-types`
     (`assets.equipment-types.store`, `EquipmentTypeController::store`) menolak
     duplikat tanpa membedakan huruf besar/kecil; membalas JSON 201/422 untuk
     AJAX/fetch dan redirect + pesan sukses (sekaligus membuka kembali popup)
     untuk submit biasa.
   - Tombol **Equipment Type** di header Assets membuka popup berisi daftar tipe,
     pencarian langsung (`Cari Equipment Type`), dan form tambah tipe baru via
     fetch; tipe baru langsung masuk daftar, pilihan picker, dan dropdown filter.
2. **Equipment Type berupa pilih & cari**
   - Komponen `x-equipment-type-picker` (Alpine): input pencarian + daftar opsi
     dari Bank + hidden input `name="equipment_type"` (tidak ada lagi input teks
     bebas), keyboard navigasi, opsi tanpa tipe, dan tautan buka Bank.
   - Dipakai di form Tambah Asset (popup & `/assets/create`) dan Edit Asset.
   - Server mengkanonikkan `equipment_type` yang disimpan ke nama bank yang ada
     (case-insensitive) atau menambah tipe baru ke bank, sehingga tidak dobel.
3. **Popup Tambah Asset**
   - Tombol **Tambah Asset** di halaman Assets kini membuka popup
     `#modal-tambah-asset` dengan partial form yang sama dengan halaman
     `/assets/create` (yang tetap tersedia sebagai fallback langsung).
   - Popup memuat pratinjau Equipment No otomatis, funcloc picker, Equipment
     Type picker, dan terbuka kembali otomatis jika validasi gagal.

## Berkas

- `database/migrations/2026_12_18_000001_create_equipment_types_table.php` (baru)
- `app/Models/EquipmentType.php` (baru)
- `app/Http/Controllers/EquipmentTypeController.php` (baru)
- `app/Http/Controllers/AssetController.php`
- `routes/web.php`
- `resources/views/components/equipment-type-picker.blade.php` (baru)
- `resources/views/assets/index.blade.php`, `create.blade.php`, `edit.blade.php`
- `resources/views/assets/partials/_form-tambah-asset.blade.php`,
  `_modal-tambah-asset.blade.php`, `_modal-bank-equipment-type.blade.php` (baru)
- `tests/Feature/EquipmentTypeBankTest.php` (baru)
- `docs/28-assets-management.md`

## Bukti uji

- `php artisan test` — **971 test hijau, 5.492 assertions**.
- `php artisan view:cache` sukses.
- Uji baru: tombol & popup Bank Equipment Type, popup Tambah Asset, picker
  Equipment Type (bukan teks bebas), tambah tipe via JSON & tolak duplikat
  case-insensitive, tipe kanonik saat asset disimpan, edit asset memakai
  picker, dan sinkronisasi bank dari assets tanpa duplikat.

## Catatan deploy

- **Ada migrasi baru** `2026_12_18_000001_create_equipment_types_table.php`;
  jalankan `php artisan migrate` saat deploy.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
