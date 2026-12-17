# Checkout, hapus Tools Box, Riwayat, Kelengkapan, dan Departemen Non-Teknisi

## Ringkasan

1. **Tools Box (keranjang) → Checkout**: tab, judul, breadcrumb, dan tombol tambah
   alat di dashboard memakai nama **Checkout**.
2. **Hapus fitur Tools Box**: sub-tab Tools Box di Setting, halaman
   `/tools/box`, route `tools.boxes.*`, pilihan/tambah box di Checkout, dan
   penyembunyian alat yang masuk box dari dashboard dihapus. Checkout kini hanya
   berisi alat yang ditambahkan dari kartu dashboard. Tabel/model lama tetap
   disimpan untuk riwayat/bukti transaksi lama.
3. **Header Riwayat**: judul box/Custom/Tanpa Tools Box dihapus; judul bold
   sekarang nama peminjam dengan akhiran `- Teknisi` atau `- Non Teknisi`.
4. **Hapus Riwayat**: tombol bak sampah di header mengaktifkan mode hapus
   (checkbox muncul pada riwayat selesai); pilih lalu tekan tombol bak sampah
   kembali atau tombol Hapus Terpilih di bar bawah. Hanya riwayat yang sudah
   dikembalikan yang dihapus; pinjaman aktif dilewati; transaksi Checkout induk
   dibersihkan bila tidak tersisa. Route `DELETE /tools/riwayat/hapus`
   (`tools.loans.hapus-banyak`).
5. **Kelengkapan alat**: tabel baru `tool_kelengkapans` (`tool_id`, `nama`,
   `keterangan`), model `ToolKelengkapan`, relasi `Tool::kelengkapans()`.
   Tabel di halaman detail alat bisa ditambah/edit/hapus oleh admin/tool keeper
   dan tampil read-only untuk teknisi. Route `tools.kelengkapan.store/update/destroy`.
6. **Departemen Non-Teknisi**: daftar tetap di
   `App\Support\DepartemenNonTeknisi::DAFTAR`: Produksi CES, QC CES, Produksi
   EPE, QC EPE, Logistik EPE, Office EPE, Produksi NPA, QC NPA, Logistik NPA.
   Dipakai di Checkout, modal Pinjamkan dashboard/detail alat, dan form token
   keeper; disimpan di `borrower_department_nama`.

## Berkas utama

- `app/Support/DepartemenNonTeknisi.php` (baru)
- `app/Http/Controllers/ToolCheckoutController.php`
- `app/Http/Controllers/ToolLoanController.php`
- `app/Http/Controllers/ToolKelengkapanController.php` (baru)
- `app/Http/Controllers/ToolController.php`, `AlatSayaController.php`, `ToolFormController.php`
- `app/Http/Controllers/ToolBoxController.php` (dihapus), `resources/views/tools/boxes.blade.php` (dihapus)
- `app/Services/ToolCheckoutService.php`, `ToolLoanNotifier.php`, `PencarianToolService.php`
- `app/Models/Tool.php`, `app/Models/ToolKelengkapan.php` (baru)
- `database/migrations/2026_12_17_000001_create_tool_kelengkapans_table.php` (baru)
- `routes/web.php`
- `resources/views/tools/checkout.blade.php`, `riwayat.blade.php`, partials
- `resources/views/alat/show.blade.php`
- `tests/Feature/ToolBoxTest.php`, `ToolKelengkapanTest.php` (baru),
  `ManagementToolsTest.php`, `AlatSayaTest.php`, `ToolLendingTest.php`, `ToolFormTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **953 test hijau, 5.211 assertions**.
- `php artisan view:cache` sukses.
- Uji khusus: `ToolBoxTest` 13 test hijau (Checkout, bukti pengembalian,
  riwayat, hapus riwayat, departemen); `ToolKelengkapanTest` 3 test hijau;
  ManagementTools/AlatSaya/ToolLending/ToolForm/ToolCatalogSearch hijau.

## Catatan deploy

- **Ada migrasi baru** `2026_12_17_000001_create_tool_kelengkapans_table.php`;
  jalankan `php artisan migrate` saat deploy.
- Tidak ada dependensi baru.
- Setelah deploy, jalankan `php artisan view:clear` lalu `php artisan view:cache`.
