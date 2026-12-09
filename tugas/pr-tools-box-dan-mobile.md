# Tools Box, keeper web, dan tampilan tools mobile

## Ringkasan

- **Dashboard Tools**: rak langsung menampilkan seluruh alat tanpa harus membuka
  collapse kelompok.
- **Tools Box / Checkout**:
  - Template box dibuat di Setting; alat yang sudah dipaketkan tidak tampil
    sebagai unit lepas di dashboard.
  - Dashboard memiliki tombol tambah ke checkout; tab **Tools Box** menjadi
    halaman checkout.
  - Checkout dapat menggabungkan satu Tools Box + alat tambahan yang sudah
    dimasukkan dari dashboard, lalu mengisi form peminjaman dan menekan
    Pinjamkan. Tidak ada lagi daftar tambah alat di halaman checkout.
  - Satu unit hanya boleh berada dalam satu Tools Box; memilih unit yang sudah
    ada di box lain akan memindahkannya.
  - Peminjaman box membuat satu transaksi `tool_box_loans` dan beberapa
    `tool_loans` sekaligus. Jika ada alat tidak tersedia, seluruh transaksi
    ditolak dan alat yang bermasalah disebutkan.
- **Riwayat**:
  - Dikelompokkan per **Tools Box** (dan “Tanpa Tools Box”).
  - Tampil per order/transaksi (Tools Box maupun tanpa box), default semua status agar transaksi baru langsung terlihat.
  - Filter disembunyikan dalam expand "Filter lanjutan"; pencarian memakai komponen pintar yang sama dengan dashboard.
  - Keeper/admin dapat mengembalikan alat lewat checklist per alat, pilih box,
    atau pilih semua.
  - Pengembalian sebagian melepas alat yang kembali dari grup box; jika semua
    kembali, transaksi box ditutup.
  - Riwayat menyediakan **Bukti Pinjam** dan **Bukti Kembali** siap
    cetak/simpan PDF untuk box maupun pinjaman satuan. Untuk non-teknisi,
    dokumen memuat kolom tanda tangan Head of Dept. Maintenance kosong.
- **Tool Keeper**:
  - Dipilih dari akun user yang terhubung ke teknisi aktif, **tanpa syarat
    Telegram**.
  - Akun keeper otomatis mendapat akses halaman Management Tools.
- **Telegram**:
  - Command `/pakai`, `/pinjam`, dan `/selesai` dihapus dari menu dan handler.
  - `/info` sekarang mencari kode, nama, kelompok, dan jenis alat; tahan typo
    (mis. "kuting wel" menjadi "Cutting Wheel"), menampilkan pilihan bila ada
    beberapa unit, serta detail lokasi dan ketersediaan. AI dipakai sebagai
    lapisan terakhir bila hasil lokal belum yakin.
- **Mobile**: dashboard, Setting, Tools Box, Riwayat, dan keeper dibuat
  responsif untuk smartphone. Navigasi 4 tab, tombol aksi utama, dan 5
  indikator ringkasan dipadatkan agar muat satu baris; pencarian tetap
  sebaris dengan tombol Cari.
- **Menu aplikasi**: rel desktop diciutkan lebih ramping (3,5 rem), sedangkan
  di smartphone menu dibuka sebagai drawer penuh layar. Tombol tiga garis
  diganti ikon aplikasi OM; pada halaman dashboard judul langsung
  "Management Tools" tanpa breadcrumb ganda.
- **Mobile modul lain**: header aksi Teknisi, Laporan, dan IT Assets dibuat
  membungkus rapi; filter/ringkasan dipadatkan; tabel lebar memakai scroll
  horizontal. Halaman CM dan Reliability Dashboard memakai spacing penuh layar
  yang benar, statistik 2 kolom, serta kontrol filter dua kolom. Halaman Cuti
  tidak lagi menampilkan judul ganda dan tabel/filter dibuat lebih ringkas.
- **Teknisi**: daftar teknisi memiliki filter bulan target (periode 26-25)
  sehingga persen target mengikuti periode yang dipilih. Detail teknisi
  memiliki filter bulan/tahun untuk Rincian Man Hour Harian, serta input
  kalender untuk Pekerjaan Harian. Tanpa filter, pekerjaan harian otomatis
  memakai tanggal laporan paling akhir pada bulan aktif.
- **Tambah alat cepat**: form alat memiliki tombol **Batal**, **Tambah**, dan
  **Simpan**. Tombol Tambah menyimpan alat lalu membuka lagi form dengan rak,
  kelompok, nama, dan status yang sama; kode unit direset. Prefix kode unit
  otomatis `EPE-MTC-`, teknisi cukup mengisi bagian belakangnya.
- **Checkout & UX**:
  - Tombol + di dashboard hanya menambah alat ke checkout dan menampilkan
    notifikasi; tidak langsung pindah halaman.
  - Checkout menampilkan isi box dengan foto dan dapat di-collapse; tidak ada
    daftar "Tambah Alat Tambahan" di halaman checkout.
  - Pilihan departemen non-teknisi: PRODUKSI CES, HRGA EPE, LOGISTIK EPE,
    PRODUKSI EPE, QC EPE, PRODUKSI NPA, LOGISTIK NPA, dan QC NPA.
  - Indikator dashboard dibuat minimalis dan responsif.
- **Setting**:
  - Kelompok dapat dicari, di-collapse untuk melihat alat, dan diedit lewat
    halaman detail kelompok; penambahan lewat popup “Tambah Kelompok”.
  - Tools Box berupa daftar; penambahan lewat popup dengan pencarian, foto,
    dan panel kelompok yang dapat di-collapse.
  - Lemari & Rak dapat di-expand bertingkat: Lemari → Rak → Kelompok → alat.
    Pengelolaan lemari/rak (tambah, ubah, hapus) tetap tersedia di dalam
    masing-masing tingkat.
  - Tool Keeper berupa daftar keeper; penambahan lewat popup dengan pencarian.
- **Pencarian**: form tambah/ubah Tools Box dan daftar box memiliki pencarian.
- **Notifikasi Telegram**: daftar alat yang dipinjam/dikembalikan dikirim
  sekali; tidak lagi menyuruh `/selesai`. Setelah deploy, sinkronkan menu bot
  agar command lama hilang.

## Berkas utama

- `app/Http/Controllers/ToolBoxController.php` (baru)
- `app/Http/Controllers/ToolCheckoutController.php` (baru)
- `app/Http/Controllers/ToolLoanController.php`
- `app/Http/Controllers/ToolKeeperController.php`
- `app/Services/ToolCheckoutService.php` (baru)
- `app/Services/ToolLendingService.php`
- `app/Models/ToolBox.php`, `ToolBoxLoan.php`, `ToolLoan.php`
- `database/migrations/2026_12_04_000001_create_tool_boxes_tables.php`
- `resources/views/tools/boxes.blade.php`
- `resources/views/tools/checkout.blade.php` (baru)
- `resources/views/tools/riwayat.blade.php`
- `resources/views/tools/dokumen-peminjaman.blade.php`
- `resources/views/tools/index.blade.php`
- `resources/views/tools/keeper.blade.php`
- `app/Services/TelegramService.php`
- `app/Console/Commands/Traits/TelegramMessageHandlerTrait.php`
- `app/Services/Telegram/AssetInfoService.php`
- `app/Services/Telegram/ToolInfoSearchService.php` (baru)
- `app/Services/Telegram/ToolInfoAiInterpreter.php` (baru)
- `tests/Feature/TelegramToolInfoTest.php`
- tests terkait Tools Box, keeper, Telegram, dan tools.

## Bukti uji

- Seluruh suite: **920 test hijau, 4.799 assertions**.
- `php artisan view:cache` dan `npm run build` sukses.

## Catatan deploy

- Ada migrasi baru `2026_12_04_000001_create_tool_boxes_tables`; jalankan
  `Deploy-Laporan.bat` setelah merge.
- Bukti pinjam/pengembalian dibuat sebagai halaman siap cetak; tombol
  **Cetak / Simpan PDF** memakai dialog print browser.
- Berkas kotor sesi lain di copy DEV tidak ikut di-commit.
