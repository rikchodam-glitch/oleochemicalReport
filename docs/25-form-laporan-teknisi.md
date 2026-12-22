# Form Laporan Web Teknisi

Dokumen ini menjelaskan form laporan web berbasis token Telegram (21/10/2026).

## Alur `/laporan`

1. Teknisi mengirim `/laporan` atau `/laporan <deskripsi>`.
2. Bot membuat token 30 menit, sekali pakai, terikat `technician_id` dan
   `telegram_id`; deskripsi disimpan sebagai prefill.
3. Bot membalas tautan form dengan preview dimatikan.
4. Form terbuka tanpa login; identitas dari token.
5. Teknisi mengisi satu atau beberapa laporan lalu menekan **Kirim semua**.
6. Semua laporan disimpan dalam satu transaksi; token ditandai terpakai.

Perintah `/laporan` ditangani di dua jalur: poller
(`TelegramMessageHandlerTrait`) dan `TelegramWebhookController`. Jalur login
`/laporan-saya/buat` membuat token lalu mengarahkan ke form yang sama.

## Form

- Klasifikasi wajib lebih dulu; pilihan jenis mengikuti klasifikasi:
  - ZPM 1/6 -> EI, Mekanik, IT
  - ZPM 3 -> CM/PM
  - ZPM 5 -> Fabrikasi
  - ZPM 7 -> Sipil
  - ZPM 8 -> Project
  - UMUM -> UMUM
- Server memvalidasi ulang pasangan klasifikasi-jenis.
- **Daftar Equipment** berbentuk list:
  - Awalnya hanya tombol **+ Tambah Equipment**.
  - Menekan tombol membuka popup **Pilih Equipment** dengan dua tab:
    - **Cari Equipment**: pencarian global lintas area seperti halaman Asset
      Management (multi-kata, sinonim, relevansi; minimal 2 huruf), endpoint
      `GET /laporan/{token}/cari-equipment?q=...`.
    - **Hirarki Lokasi**: pemilih bertingkat PT -> Departemen -> Area ->
      Section, penyaring equipment pada lokasi terpilih, dan tombol **Pakai
      lokasi ini** untuk pekerjaan area, endpoint
      `GET /laporan/{token}/hirarki?parent_id=...&q=...`.
  - Setelah memilih equipment, nama equipment tampil sebagai baris list
    (beserta kode/tipe/lokasi); tombol **+ Tambah Equipment** tetap tersedia
    untuk menambah equipment berikutnya sampai maksimal 5 item per laporan.
  - Setiap baris dapat dihapus; equipment/lokasi yang sama tidak boleh dipilih
    dua kali. Item pertama menjadi alat utama laporan; item berikutnya dibuat
    salinan `multi_of`.
  - Tanpa alat = pekerjaan area (dipilih lewat **Pakai lokasi ini** di tab
    Hirarki Lokasi); dengan alat = perbaikan equipment.
- API lama `laporan.api.tipe` dan `laporan.api.alat` tetap tersedia untuk
  kompatibilitas, tetapi form memakai popup equipment di atas.
- Durasi memakai jam mulai/selesai dan dihitung server menjadi menit.
- Kolaborator otomatis group ditampilkan tercentang per laporan dan dapat
  dilepas; server mengikuti pilihan checkbox masing-masing laporan.
- Kolaborasi multi-alat memakai `equipment_tag` alat tambahan, bukan alat utama.
- Foto dokumentasi/hygiene memakai beberapa baris input; tombol **+ Tambah
  foto** menambah baris, dan setiap baris bisa memilih beberapa file sekaligus.
  Semua file dipreview sebelum kirim.
- Status on/off: on = `completed`, off = `continue`.
- **Tambah laporan** membuat kartu baru; **Kirim** mengirim maksimal 5 laporan
  dalam satu POST atomik.

## Keamanan dan konsistensi

- Token hanya disimpan sebagai hash SHA-256.
- Tautan lama yang belum dibuka dibatalkan saat token baru dibuat; tautan yang
  sudah dibuka tetap berlaku sampai kedaluwarsa.
- Token dikunci selama transaksi agar double-submit tidak membuat laporan ganda.
- Validasi server memeriksa: jenis sesuai klasifikasi, alat berada dalam subtree
  lokasi, tipe alat sesuai, jam selesai > mulai, minimal satu item, maksimal
  item/laporan, dan file image.
- Endpoint pencarian/hirarki form memvalidasi token yang sama dan hanya
  mengembalikan asset yang memiliki Functional Location.
- Foto disimpan ke disk/folder yang sama dengan Telegram; file dibersihkan bila
  transaksi gagal.
- Salinan kolaborator dan multi-alat memakai `ReportCopyService`; man hour hanya
  menghitung laporan induk (baris `multi_of` dikecualikan).
- Setelah commit, `KirimNotifikasiLaporanDiterima` dan
  `KirimBroadcastKolaborasi` masuk queue. Response form tidak menunggu Telegram.
- Foto lebih dari 1,5 MB dikompres di browser sebelum upload; tombol Kirim
  berubah menjadi "Mengirim..." dan mencegah klik ganda.

## Batasan

- Belum ada AI classification/klarifikasi bertahap.
- Belum ada wizard lanjutan laporan (`continue` dari laporan lama).
- Maksimal 5 laporan dan 5 item per laporan per sesi.

## Berkas

- `database/migrations/2026_10_21_000002_create_report_tokens_table.php`
- `app/Models/ReportToken.php`
- `app/Services/ReportFormService.php`
- `app/Http/Controllers/ReportFormController.php`
- `app/Console/Commands/Traits/TelegramMessageHandlerTrait.php`
- `app/Http/Controllers/TelegramWebhookController.php`
- `resources/views/reports/form-teknisi.blade.php`,
  `form-selesai.blade.php`, `form-kadaluarsa.blade.php`
- `routes/web.php`, `config/akses.php`
- `tests/Feature/ReportFormTest.php`

## Uji

- `ReportFormTest`: 20 test hijau, 96 assertion.
- Seluruh suite: **982 test hijau, 5.590 assertion**.
- `view:cache` sukses.
