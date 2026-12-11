# Kondisi pengembalian alat Management Tools

## Ringkasan

- **Dashboard Tools**: card alat yang sedang dipinjam kini menampilkan tombol
  **Kembalikan** di posisi tombol Pinjamkan. Tombol Pinjamkan dan **+** tetap
  seperti sebelumnya untuk alat yang tersedia.
- **Popup kondisi pengembalian**: tombol Kembalikan pada card, detail alat, dan
  halaman **Barang Kembali** membuka pilihan **Lengkap / Tidak Lengkap /
  Rusak**. Popup yang sama dipakai dari **Riwayat** lewat tombol
  **Kembalikan terpilih**.
- **Riwayat**: kondisi dipilih per barang yang dicentang; catatan/remarks wajib
  diisi untuk kondisi Tidak Lengkap dan Rusak.
- **Status pengembalian**: label Dikembalikan berwarna **kuning** untuk Tidak
  Lengkap, **merah** untuk Rusak, dan hijau untuk Lengkap. Catatan pengembalian
  tampil di samping status pada Riwayat dan di log detail alat.
- **Dampak ke alat**: kembali Tidak Lengkap membuat alat tetap **Tersedia**
  dengan badge kuning dan catatan kondisi; kembali Rusak membuat alat berstatus
  **Rusak** dengan catatan. Catatan kondisi tampil di halaman detail alat.
- **Edit Alat**: tool keeper/administrator dapat memperbaiki catatan/status
  lewat Edit Alat yang sudah ada; menyimpan edit mereset penanda Tidak Lengkap.
- Menambah kolom `tool_loans.return_condition`, `tool_loans.return_note`, dan
  `tools.kondisi`. Pinjaman lama tanpa kondisi dianggap Lengkap.
- **Perbaikan popup pengembalian**: input `loan_ids` ikut terkirim sehingga aksi
  Kembalikan tidak lagi gagal dengan pesan "The loan ids field is required".
- **Ringkasan dashboard dipindah**: status bar Total/Tersedia/Dipakai/Rusak/
  Kembali dihapus dari Dashboard Tools. **Total Alat** tampil di halaman
  **Setting**; hitungan **Tidak Lengkap** dan **Rusak** tampil di halaman
  **Riwayat**.

## Berkas

- `database/migrations/2026_12_10_000001_add_return_condition_to_tool_loans_and_tools_table.php`
- `app/Models/Tool.php`
- `app/Models/ToolLoan.php`
- `app/Services/ToolLendingService.php`
- `app/Http/Controllers/ToolLoanController.php`
- `app/Http/Controllers/ToolController.php`
- `app/Http/Controllers/AlatSayaController.php`
- `resources/views/tools/partials/_modal-kembali.blade.php`
- `resources/views/tools/partials/_kartu-ringkas.blade.php`
- `resources/views/tools/index.blade.php`
- `resources/views/tools/katalog.blade.php`
- `resources/views/tools/riwayat.blade.php`
- `resources/views/tools/returns.blade.php`
- `resources/views/alat/show.blade.php`
- `resources/views/alat/partials/_modal-pinjaman.blade.php`
- `tests/Feature/ToolReturnConditionTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- Seluruh suite: **930 test hijau, 4.858 assertions**.
- `php artisan view:cache` sukses.
- `npm run build` sukses.

## Catatan deploy

- Ada migrasi baru; jalankan `Deploy-Laporan.bat` di komputer integrator agar
  migrasi berjalan otomatis.
- Setelah merge, lakukan uji pengembalian Lengkap, Tidak Lengkap, dan Rusak
  dari dashboard, Riwayat, detail alat, dan halaman Barang Kembali.
- Berkas kotor sesi lain di copy DEV tidak ikut di-commit.
