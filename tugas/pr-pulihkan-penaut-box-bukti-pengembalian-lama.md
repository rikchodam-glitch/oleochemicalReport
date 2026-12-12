# Pulihkan penaut box pada bukti pengembalian lama

## Ringkasan

- Menemukan penyebab bukti hanya menampilkan satu alat: pinjaman yang dibuat
  **sebelum** kolom `tool_box_loan_id_asal` ada tidak memiliki penaut box asal.
  Saat pengembalian bertahap, alat yang lebih dulu dikembalikan dilepas dari
  grup box sehingga tidak lagi ditemukan oleh bukti; hanya alat terakhir yang
  tampil.
- Migrasi data baru memulihkan penaut tersebut dengan mencocokkan pinjaman
  lepas ke pinjaman anchor box yang sama (peminjam, penangan, dan waktu pinjam
  dengan toleransi 5 detik). Hanya pencocokan dengan satu kandidat box yang
  diterapkan agar tidak salah taut.
- Menambah uji pengembalian tiga alat sekaligus dalam satu submit: seluruh
  kondisi dan catatan tersimpan serta tampil di bukti.

## Berkas

- `database/migrations/2026_12_12_000002_backfill_tool_box_loan_id_asal_for_legacy_loans.php`
- `tests/Feature/ToolBoxTest.php`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` — **937 test hijau, 4.923 assertions**.
- `ToolBoxTest` — 12 test hijau.
- Tidak menyentuh blade; `view:cache` tidak diperlukan (sudah sukses pada
  commit sebelumnya).

## Catatan deploy

- Migrasi berjalan otomatis lewat `Deploy-Laporan.bat` dan hanya memperbaiki
  data `tool_loans.tool_box_loan_id_asal`; tidak mengubah status pinjaman/alat.
- Setelah deploy, bukti pengembalian transaksi lama (termasuk box uji 3 alat)
  akan menampilkan seluruh alat beserta kondisi dan catatannya.
