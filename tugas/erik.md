# Papan Klaim: erik

Diperbarui: 2026-12-17 10:30 WIB

- Cabang aktif: `tugas/erik/checkout-riwayat-kelengkapan-dan-departemen-tools`
- Mulai: 2026-12-17 10:30
- Status: SEDANG DIKERJAKAN
- Modul/berkas yang disentuh:
  - app/Support/DepartemenNonTeknisi.php (baru)
  - app/Http/Controllers/ToolCheckoutController.php
  - app/Http/Controllers/ToolLoanController.php
  - app/Http/Controllers/ToolController.php
  - app/Http/Controllers/AlatSayaController.php
  - app/Http/Controllers/ToolFormController.php
  - app/Http/Controllers/ToolBoxController.php (dihapus)
  - app/Http/Controllers/ToolKelengkapanController.php (baru)
  - app/Services/ToolCheckoutService.php
  - app/Models/Tool.php
  - app/Models/ToolKelengkapan.php (baru)
  - database/migrations/2026_12_17_000001_create_tool_kelengkapans_table.php (baru)
  - routes/web.php
  - resources/views/tools/checkout.blade.php
  - resources/views/tools/riwayat.blade.php
  - resources/views/tools/boxes.blade.php (dihapus)
  - resources/views/tools/katalog.blade.php
  - resources/views/tools/partials/_tabs.blade.php, _tabs-setting.blade.php, _modal-pinjam.blade.php, _form-pinjam.blade.php
  - resources/views/alat/show.blade.php
  - tests/Feature/ToolBoxTest.php, ManagementToolsTest.php, AlatSayaTest.php, ToolLendingTest.php, ToolFormTest.php
  - docs/33-management-tools.md
  - tugas/pr-checkout-riwayat-kelengkapan-dan-departemen-tools.md (baru)
- Catatan: rename Tools Box/keranjang menjadi Checkout, hapus Tools Box Setting & pilihan box di checkout, header Riwayat pakai nama peminjam + jenis, fitur hapus riwayat (mode checkbox + tombol bak sampah), tabel Kelengkapan per alat (CRUD + tampil detail), daftar departemen Non-Teknisi baru.

## Riwayat
- tugas/erik/hapus-halaman-peminjaman-alat-lama-dan-rename-menu-teknisi (mulai 2026-12-16 14:13) -> dilanjutkan 2026-12-17 10:30
