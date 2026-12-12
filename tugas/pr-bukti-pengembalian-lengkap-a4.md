# Bukti pengembalian Non-Teknisi lengkap, kondisi per alat, dan cetak A4

## Ringkasan

- Bukti pengembalian Non-Teknisi memuat **seluruh alat transaksi Tools Box**,
  termasuk alat yang dikembalikan bertahap. Sebelumnya alat yang sudah
  dilepas dari grup box tidak lagi tercantum di bukti.
- Tabel bukti memuat **kondisi kembali per alat** (label kondisi + keterangan
  Normal/Tidak Normal) dan **catatan/remarks** untuk kondisi Tidak Lengkap,
  Rusak, atau Hilang; ringkasan jumlah alat normal/tidak normal ditampilkan.
- Dokumen memuat **pernyataan tanggung jawab** alat yang hilang/rusak serta
  **kotak tanda tangan** jelas untuk Peminjam, Tool Keeper, dan Head of Dept.
  Maintenance.
- Cetak memakai ukuran **A4 portrait** dengan kop formal dan nomor bukti.

## Berkas

- `database/migrations/2026_12_12_000001_add_tool_box_loan_id_asal_to_tool_loans_table.php`
- `app/Models/ToolLoan.php`
- `app/Services/ToolLendingService.php`
- `app/Http/Controllers/ToolLoanController.php`
- `resources/views/tools/dokumen-peminjaman.blade.php`
- `tests/Feature/ToolBoxTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **935 test hijau, 4.904 assertions**.
- `php artisan view:cache` sukses.

## Catatan deploy

- Migrasi baru menambah `tool_loans.tool_box_loan_id_asal` dan mengisi data
  lama dari `tool_box_loan_id`; berjalan otomatis lewat `Deploy-Laporan.bat`.
- Tidak ada perubahan alur bisnis pengembalian; hanya penaut riwayat box dan
  tampilan dokumen.
