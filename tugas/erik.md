# Papan Klaim: erik

Diperbarui: 2026-12-18 09:37 WIB

- Cabang aktif: `tugas/erik/bank-equipment-type-dan-popup-tambah-asset`
- Mulai: 2026-12-18 09:37
- Status: SEDANG DIKERJAKAN
- Modul/berkas yang disentuh:
  - database/migrations/2026_12_18_000001_create_equipment_types_table.php (baru)
  - app/Models/EquipmentType.php (baru)
  - app/Http/Controllers/EquipmentTypeController.php (baru)
  - app/Http/Controllers/AssetController.php
  - routes/web.php
  - resources/views/components/equipment-type-picker.blade.php (baru)
  - resources/views/assets/index.blade.php, create.blade.php, edit.blade.php
  - resources/views/assets/partials/_form-tambah-asset.blade.php, _modal-tambah-asset.blade.php, _modal-bank-equipment-type.blade.php (baru)
  - tests/Feature/EquipmentTypeBankTest.php (baru)
  - docs/28-assets-management.md
  - tugas/pr-bank-equipment-type-dan-popup-tambah-asset.md (baru)
- Catatan: Bank Equipment Type (list, cari, tambah di popup, unik case-insensitive, sinkron dari assets); field Equipment Type jadi searchable picker dari bank di create/edit; Tambah Asset dari halaman Assets berupa popup.

## Riwayat
- tugas/erik/pencarian-tools-dari-kelengkapan (mulai 2026-12-18 08:58) -> dilanjutkan 2026-12-18 09:37
