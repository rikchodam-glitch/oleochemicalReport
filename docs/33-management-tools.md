# Management Tools dan Peminjaman Alat

Fitur ini mencatat master alat beserta lokasi/rak penyimpanannya dan transaksi
peminjaman/pengembalian lewat bot Telegram. Aturan bisnis dikonfirmasi user
20/11/2026.

## Master data

- **Lokasi/Lemari** (`tool_locations`): nama lemari/lokasi fisik buatan
  administrator, terpisah dari `functional_locations`. Nama unik, punya
  keterangan dan status aktif. Di UI Management Tools disebut **Lemari**.
- **Rak** (`tool_racks`): selalu berada di bawah satu lokasi. Nama rak unik di
  dalam lokasinya.
- **Jenis** (`tool_types`) adalah data lama. Sejak UI disederhanakan, master
  Jenis tidak lagi ditampilkan atau dipilih pengguna; kolom `tool_type_id`
  dibiarkan untuk kompatibilitas data lama.
- **Kelompok** (`tool_groups`): menaungi beberapa unit; setiap unit punya
  **nama sendiri** (mis. kelompok Bor Batrai berisi unit â€œBor Cadangan 1â€,
  â€œBor Cadangan 2â€). Mengganti nama kelompok TIDAK mengubah nama unit.
- **Unit alat** (`tools`): satu baris = satu unit fisik, wajib punya nama
  sendiri dan memilih kelompok. `code` wajib unik per unit. Setiap unit punya
  satu foto utama opsional.

Status unit: `tersedia`, `dipakai`, `rusak`. Status `dipakai` hanya diubah oleh
layanan peminjaman; `rusak` diatur administrator saat unit tidak sedang
dipinjam.

Aturan hapus:

- Lemari tidak bisa dihapus bila masih punya rak.
- Rak tidak bisa dihapus bila masih berisi alat.
- Kelompok tidak bisa dihapus bila masih berisi unit.
- Unit alat tidak bisa dihapus bila masih dipinjam/menunggu diterima.
- Riwayat pinjaman menyimpan salinan nama/kode alat sehingga tetap terbaca
  setelah unit dihapus (`tool_id` menjadi null).

## Halaman web `/tools`

Modul hak akses `tools` (grup menu **Menu Utama**). Penulisan hanya untuk
administrator; akun lain yang diberi akses hanya bisa membaca (middleware
`hanya_baca`).

Tab utama:

1. **Dashboard Tools**
   - Ringkasan total/tersedia/dipakai/rusak/barang kembali.
   - Pencarian pintar dengan dropdown saran (kelompok, kode unit, lemari,
     nomor rak) serta filter Lemari, Nomor Rak, Kelompok, dan status. **Jenis
     tidak dipakai lagi di UI.**
   - Card ringkas gaya katalog/ecommerce: gambar di atas, teks minimal, grid
     rapat (2â€“6 kolom mengikuti lebar layar).
   - **Lemari menjadi pemisah**; yang dapat di-collapse hanya **Nomor Rak**.
     Saat rak dibuka, semua alat langsung tampil tanpa collapse kelompok.
     Urutan memakai natural sort (Lemari 2 sebelum Lemari 10, Rak 2 sebelum
     Rak 10). Tersedia **Buka semua/Tutup semua**.
   - Semua rak ditampilkan dalam satu halaman (tidak terpecah antar halaman).
   - Tampilan awal semua rak/kelompok tertutup. Status buka/tutup disimpan di
     browser, jadi tetap sama setelah refresh, ganti filter, peminjaman, atau
     edit alat. Filter dashboard juga dipertahankan setelah edit.
   - Seluruh area card dapat diklik menuju halaman detail alat. Tombol aksi di
     dalam card tidak memicu navigasi.
   - Card menampilkan **nama unit**, kode, kelompok, status, peminjam, dan
     tombol Pinjamkan untuk administrator.
   - Alat tanpa foto memakai gambar default `images/tools/default-tool.svg`.
   - Edit dan hapus alat dilakukan dari halaman detail alat.
2. **Setting** - satu halaman berisi **Kelompok**, **Lemari & Rak**, dan **Tools Box**
   (CRUD langsung di tempat), dengan sub-tab **Tool Keeper** untuk
   penunjukan keeper. Tidak ada master Jenis.
3. **Riwayat** - satu akses dengan sub-tab:
   - **Peminjaman** - filter status/tanggal/lokasi/rak dan pencarian, tombol
     Kembalikan per pinjaman.
   - **Barang Kembali** - daftar pengajuan pengembalian yang menunggu diterima,
     dengan tombol **Terima** dan filter.

Modal edit alat dibuat lebar (`max-w-2xl`), header/footer menempel, dan isi
dapat discroll agar field bawah tidak terpotong pada layar pendek. Form edit
pada halaman Setting berupa form inline (bukan popover) supaya tidak terpotong.

Form Pinjamkan di dashboard memakai pemilih peminjam:

- **Teknisi**: pencarian nama/NIK responsif dan daftar dikelompokkan per
  Bagian; hasil pencarian otomatis membuka grup.
- **Non-Teknisi**: nama bebas + departemen dari master `departments`.

## Halaman web teknisi/keeper `/alat`

Halaman ini bisa dibuka semua akun yang login. Hak aksi diperiksa controller:

- **Teknisi aktif** dapat meminjam satu unit untuk dirinya sendiri dari card
  alat atau halaman detail alat.
- **Tool keeper/administrator** dapat memakai tombol **Pinjamkan** dengan
  pemilih peminjam Teknisi/Non-Teknisi yang sama seperti dashboard admin.
- **Teknisi pemilik** menekan **Kembalikan/Ajukan Kembali** untuk mengajukan
  pengembalian; alat tetap `dipakai` sampai keeper menerimanya.
- **Keeper/administrator** dapat langsung menerima pengembalian dari halaman
  **Barang Kembali** atau dari aksi web.
- Bagian **Pinjaman Saya** menampilkan pinjaman aktif/pengajuan yang menunggu
  diterima; keeper/administrator juga melihat **Pinjaman Aktif (Semua)** dan
  tautan **Barang Kembali** dengan jumlah pengajuan.
- Halaman ini berada di luar modul hak akses dan middleware hanya-baca; hak
  aksi tidak bergantung pada modul `tools`.

## Log per alat `/alat/{id}`

Setiap unit alat punya halaman detail yang dapat dibuka dari card dashboard,
halaman `/alat`, atau tombol **Log Alat** di Riwayat Peminjaman admin. Halaman
ini menampilkan:

- identitas alat, foto, lokasi/rak, status, dan peminjam aktif/terakhir;
- aksi pinjam/pinjamkan/kembalikan sesuai hak akun;
- administrator dapat **Edit Alat** (modal yang sama dengan dashboard) dan
  **Hapus** selama alat tidak sedang dipinjam;
- log lengkap pinjaman dengan filter **dari tanggal** dan **sampai tanggal**,
  pagination 20 baris;
- **durasi** tiap pinjaman (hari/jam/menit); pinjaman aktif dihitung sampai
  waktu sekarang dan ditandai "(masih dipinjam)".

## Bot Telegram

### `/pinjam` (tool keeper)

1. Hanya teknisi aktif dengan `technicians.is_tool_keeper = true`.
2. Bot membuat token `keeper_borrow` berlaku 30 menit dan mengirim tautan form.
3. Tautan keeper bisa dipakai beberapa peminjaman sampai kedaluwarsa.
4. Keeper tetap teknisi, jadi boleh meminjam alat untuk dirinya sendiri lewat
   `/pakai` atau memilih dirinya pada form keeper.

### `/pakai "Nama Tools"` (semua teknisi)

1. Bot mencari nama/kode alat (LIKE). Hasil dikelompokkan per nama + rak,
   maksimal 3 grup, dan menampilkan:
   - foto unit (bila ada),
   - jumlah unit tersedia/total,
   - kode, status tiap unit,
   - peminjam terakhir (bila tersedia) atau pemakai aktif (bila dipakai),
   - tombol URL **Buka Dashboard Peminjaman**.
2. Bila tidak ditemukan, bot menawarkan hierarki tombol inline
   Lokasi > Rak > Alat. Tombol hierarki hanya dilayani jalur polling.
3. Tautan dashboard teknisi sekali pakai (30 menit). Form menampilkan card alat
   yang sama dengan dashboard admin dan memilih satu unit per transaksi.
4. Peminjaman self-service langsung tercatat (`handled_by_type = self`) dan
   unit langsung berstatus `dipakai`.

Jalur webhook tidak menerima callback; `/pakai` di webhook langsung mengirim
tautan dashboard.

### `/selesai`

- **Keeper**: bot mengirim tautan **Barang Kembali** (multi-pakai sampai
  kedaluwarsa) berisi pengajuan yang menunggu diterima serta pinjaman aktif.
- **Teknisi non-keeper**: bot menampilkan daftar pinjaman yang belum diajukan
  dengan tombol Kembalikan per alat dan Kembalikan semua. Aksi ini hanya
  **mengajukan** pengembalian; alat tetap dipakai sampai keeper menekan
  Terima.
- Bila pinjaman lebih dari 10 atau jalur webhook, bot mengirim tautan form
  sekali pakai.

Callback pengembalian memverifikasi pemilik pinjaman dari `callback.from.id`,
bukan dari chat.

### Notifikasi

- Peminjam teknisi menerima konfirmasi Telegram saat pinjaman dibuat (termasuk
  saat keeper meminjamkan untuknya) dan saat alat benar-benar diterima kembali.
- Saat teknisi mengajukan pengembalian, semua keeper aktif menerima notifikasi
  berisi tombol inline **Terima** dan tombol **Buka Dashboard** (token keeper).
- Kegagalan kirim Telegram hanya dicatat di log dan tidak membatalkan transaksi.

## Token form publik

Mengikuti pola form laporan:

- Token asli hanya ada di tautan; database menyimpan hash SHA-256.
- Masa berlaku 30 menit.
- `keeper_borrow` dan `keeper_return` multi-pakai; `technician_borrow` dan
  `technician_return` sekali pakai (`used_at` diisi setelah transaksi).
- Setiap aksi memeriksa ulang bahwa pemilik token masih teknisi aktif; token
  keeper juga memeriksa `is_tool_keeper` masih aktif.
- Identitas peminjam teknisi selalu dari token, bukan input form.
- Route publik memakai `throttle:60,1`.

## Aturan transaksi

- Satu unit hanya boleh punya satu pinjaman aktif (`returned_at` null).
  Pemeriksaan dilakukan dalam transaksi + `lockForUpdate()` pada baris alat.
- Unit `rusak` atau sudah dipakai ditolak.
- **Pengajuan pengembalian** mengisi `return_requested_at`; status unit tetap
  `dipakai`.
- **Penerimaan pengembalian** (keeper/admin) mengisi `returned_at` dan
  mengubah unit kembali `tersedia` (hanya bila status unit masih `dipakai`).
- Pengembalian kedua tidak mengubah waktu kembali.
- Kode pinjaman: `PJM-YYYYMMDD-XXXX`.

## Tabel

- `tool_types`, `tool_groups`, `tool_locations`, `tool_racks`, `tools`,
  `tool_loans`, `tool_tokens`.
- `tools.tool_group_id` (nullable, backfill dari nama alat lama).
- `technicians.is_tool_keeper` (boolean, default false).

`tool_loans` menyimpan snapshot `tool_name`/`tool_code`, data peminjam
(`borrower_type`, `technician_id`, `borrower_name`, `borrower_department_id`,
`borrower_department_nama`), waktu pinjam/kembali, pengajuan pengembalian
(`return_requested_at`, `return_requested_by_type`,
`return_requested_by_technician_id`, `return_requested_by_user_id`), pelaku
penyerahan dan penerimaan, serta catatan.

## Hak akses

- Modul `tools` pada `config/akses.php`, pola route `tools.*`, menu
  `tools.index`. Penulisan halaman master hanya administrator
  (`role_penulis`).
- Halaman `/alat`, `/alat/{id}`, `/alat/kembali`, dan endpoint saran `/alat/cari`
  sengaja berada di luar modul/hanya-baca; route-nya terdaftar di
  `route_bebas_modul` dan hak aksi diperiksa controller (teknisi aktif untuk
  meminjam, keeper/admin untuk meminjamkan dan menerima pengembalian).
- Keeper tidak butuh akun web; aksinya bisa lewat token Telegram atau halaman
  `/alat` bila akun web-nya terhubung ke teknisi keeper.
- Penunjukan keeper tetap memeriksa `User::isAdmin()` di controller, sehingga
  supervisor (akses penuh tetapi hanya baca) tidak bisa mengubah keeper.
- Route form token berada di luar middleware panel dan tidak butuh login.

## Berkas utama

- `database/migrations/2026_11_20_0000*_create_tool_*_table.php`
- `database/migrations/2026_11_20_000006_add_is_tool_keeper_to_technicians_table.php`
- `app/Models/ToolType.php`, `ToolGroup.php`, `ToolLocation.php`,
  `ToolRack.php`, `Tool.php`, `ToolLoan.php`, `ToolToken.php`
- `app/Services/PencarianToolService.php`, `ToolLendingService.php`,
  `ToolTokenService.php`, `ToolLoanNotifier.php`, `ToolTelegramService.php`
- `app/Http/Controllers/ToolController.php`, `ToolLoanController.php`,
  `ToolKeeperController.php`, `ToolFormController.php`, `AlatSayaController.php`,
  `ToolSearchController.php`
- `resources/views/tools/**` (termasuk `partials/_kartu-ringkas.blade.php`,
  `partials/_collapse-script.blade.php`, `partials/_card-klik-script.blade.php`,
  `tools/katalog.blade.php`, `tools/returns.blade.php`),
  `resources/views/alat/**`
- `app/Models/ToolLoan.php` (durasi peminjaman & status pengembalian)
- `config/pencarian_tools.php`
- `app/Services/TelegramService.php` (sendPhoto, editMessageText,
  answerCallbackQuery, menu command)
- `app/Console/Commands/Traits/TelegramMessageHandlerTrait.php`
- `app/Console/Commands/PollTelegramUpdates.php`
- `app/Http/Controllers/TelegramWebhookController.php`
- `config/akses.php`, `routes/web.php`, `resources/views/layouts/app.blade.php`
- `tests/Feature/ManagementToolsTest.php`, `ToolLendingTest.php`,
  `ToolFormTest.php`, `ToolTelegramTest.php`, `AlatSayaTest.php`,
  `ToolCatalogSearchTest.php`, `ToolReturnApprovalTest.php`

## Uji

- `ManagementToolsTest`, `ToolLendingTest`, `ToolFormTest`, `ToolTelegramTest`,
  `AlatSayaTest`, `ToolCatalogSearchTest`, `ToolReturnApprovalTest`,
  `TelegramMenuTest` hijau.
- Seluruh suite: 894 test hijau, 4.616 assertion.
- `php artisan view:cache` sukses dan `npm run build` sukses.

## Checklist deploy

1. Deploy lewat `Deploy-Laporan.bat`; migrasi baru berjalan otomatis.
2. Sinkronkan menu bot (`telegram:set-commands` atau tombol di halaman Bot
   Telegram) supaya menu Telegram bersih dari command lama `/pakai`, `/pinjam`,
   `/selesai`; poller juga menyinkronkan menu otomatis saat mulai.
3. Beri akses modul **Management Tools** pada halaman Hak Akses Bagian bila
   akun non-administrator perlu melihat dashboard.
4. Buat **Kelompok** di halaman Setting, lalu pilih kelompok pada setiap unit
   alat.
5. Tandai satu/lebih teknisi aktif sebagai **Tool Keeper** di Setting.
6. Pastikan `storage:link` ada dan `APP_URL` PROD memakai domain publik supaya
   foto/link form dapat dibuka dari Telegram.
7. Uji halaman `/alat`: keeper meminjamkan alat dan teknisi meminjam/mengajukan
   pengembalian lewat web (command lama tidak lagi ada di menu Telegram).
8. Uji pengembalian: teknisi menekan Kembalikan, keeper menerima lewat
   notifikasi Telegram atau halaman Barang Kembali.
9. Untuk pemakaian web: buka `/alat` dengan akun teknisi (pinjam/kembali) dan
   akun keeper (pinjamkan/menerima). Pastikan akun keeper terhubung ke teknisi
   yang masih ditandai keeper.

## Batasan versi ini

- Satu unit per submit pada form; untuk beberapa alat ulangi aksi (token keeper
  tetap berlaku, teknisi memakai halaman web Management Tools).
- Belum ada tenggat pengembalian/penanda terlambat.
- Peminjaman self-service langsung tercatat tanpa persetujuan keeper.
- Pengembalian oleh teknisi **wajib diterima keeper/administrator**; alat tetap
  `dipakai` selama menunggu penerimaan.
- Tautan dashboard keeper dibuat per notifikasi; notifikasi pengembalian baru
  dapat membatalkan tautan keeper lama yang belum dibuka.
- Tombol inline hanya berfungsi pada jalur polling; jalur webhook memakai
  tautan form.
- Bot belum mendukung alur khusus grup Telegram; dipakai di chat pribadi.

## TOOLS BOX, KEEPER WEB, DAN TELEGRAM — 04/12/2026

- **Tools Box** adalah template global berisi beberapa unit alat. Admin dan
  tool keeper dapat membuat/mengubah box. Isi box disimpan di
  `tool_box_items`; transaksi peminjaman box disimpan di `tool_box_loans`
  (snapshot peminjam) dan tiap unit di `tool_loans.tool_box_loan_id`.
- Peminjaman box memakai satu pintu: pilih box yang ada atau custom (pilih
  beberapa alat), lalu pilih teknisi/non-teknisi. Custom dapat langsung
  dipinjam atau disimpan sebagai box baru. Bila ada alat tidak tersedia,
  seluruh transaksi box ditolak dan alat yang bermasalah disebutkan.
- Riwayat dikelompokkan per Tools Box (dan “Tanpa Tools Box”). Checklist
  pengembalian bisa per alat, pilih box, atau pilih semua. Bila hanya sebagian
  isi box dikembalikan, alat yang kembali dilepas dari grup box; bila seluruh
  isi kembali, transaksi box ditutup.
- Pengembalian hanya diproses tool keeper/administrator. Riwayat menyediakan
  **Bukti Pinjam** dan **Bukti Kembali** siap cetak/simpan PDF untuk box
  maupun pinjaman satuan. Untuk non-teknisi, dokumen memuat kolom tanda
  tangan Head of Dept. Maintenance kosong.
- **Tool keeper sekarang dipilih dari akun user yang terhubung ke teknisi
  aktif, tanpa syarat Telegram.** Akun tersebut otomatis mendapat akses halaman
  Management Tools dan boleh melakukan transaksi web.
- **Telegram**: command /pakai, /pinjam, dan /selesai dihapus dari menu
  dan handler. /info tetap ada dan sekarang juga mencari nama/kode alat serta
  menampilkan status dan lemari/rak.
- Tampilan dashboard/Setting/Riwayat/Tools Box dibuat responsif untuk
  smartphone; rak di dashboard langsung menampilkan alat tanpa collapse
  kelompok.
- Migrasi baru: 2026_12_04_000001_create_tool_boxes_tables.

## CHECKOUT TOOLS BOX — 04/12/2026

- Alat yang sudah dipaketkan dalam Tools Box **tidak ditampilkan sebagai unit
  lepas** di Dashboard Tools dan /alat; alat tersebut muncul di dalam Tools
  Box pada halaman Setting.
- Alur peminjaman memakai **Checkout Tools Box**:
  1. Dari dashboard, klik tombol + pada card alat untuk memasukkan alat ke
     checkout. Halaman tetap di dashboard dan hanya menampilkan notifikasi.
  2. Buka tab **Tools Box**; tambahkan satu Tools Box yang sudah dibuat.
     Alat tambahan yang sudah dimasukkan dari dashboard tetap tampil di
     checkout, tanpa daftar “Tambah Alat Tambahan” di halaman checkout.
  3. Isi peminjam (teknisi/non-teknisi), lalu tekan **Pinjamkan**. Pilihan
     departemen non-teknisi hanya Produksi EPE, NPA, dan CES.
  4. Isi box dapat di-collapse dan menampilkan foto tiap alat.
  5. Setelah dipinjamkan, transaksi masuk **Riwayat → Peminjaman** dan dapat
     dipantau/dikembalikan lewat checklist.
- Satu unit hanya boleh berada dalam satu Tools Box. Memilih unit yang sudah
  ada di box lain akan memindahkannya.
- Bukti **Pinjam** dan **Kembali** tersedia dari Riwayat; dokumen non-teknisi
  memuat kolom tanda tangan Head of Dept. Maintenance.
## PENYEMPURNAAN RIWAYAT DAN SETTING — 04/12/2026

- Riwayat default menampilkan semua status dan dikelompokkan per order
  (Tools Box atau pinjaman satuan), dengan tombol Bukti Pinjam/Bukti Kembali.
  Filter lanjutan dapat dibuka-tutup; pencarian memakai widget pintar yang sama
  dengan dashboard.
- Indikator dashboard dibuat ringkas dan responsif.
- Pilihan departemen non-teknisi pada checkout: PRODUKSI CES, HRGA EPE,
  LOGISTIK EPE, PRODUKSI EPE, QC EPE, PRODUKSI NPA, LOGISTIK NPA, QC NPA.
- Setting Kelompok: pencarian + collapse daftar alat, tombol Tambah Kelompok
  berupa popup, dan edit melalui halaman detail kelompok.
- Setting Tools Box: daftar box + tombol Tambah Tools Box berupa popup dengan
  pencarian, foto alat, dan kelompok yang dapat di-collapse.
- Setting Tool Keeper: daftar keeper + tombol Tambahkan Tools Keeper berupa
  popup pencarian akun.
## PENCARIAN /INFO PINTAR - 09/12/2026

- /info alat mencari kode, nama unit, kelompok, dan jenis alat. Kata kunci
  kategori dapat ditulis langsung ("Cutting Wheel") atau dengan awalan
  "kategori"/"kelompok"/"jenis" (mis. "kategori Abrasive").
- Salah ketik ringan dikoreksi dengan kemiripan Levenshtein dan similar_text;
  contoh "kuting wel" dikenali sebagai "Cutting Wheel". Bila hasil lokal masih
  belum meyakinkan dan provider AI aktif, AI menafsirkan maksud pencarian
  sebagai lapisan terakhir. Hasil AI ditandai "bantuan AI".
- Bila satu kata kunci menghasilkan beberapa unit, bot menampilkan daftar
  pilihan beserta status dan lokasi. Tombol pilihan memakai callback
  info:tool:<id> dan membuka detail ketersediaan alat.
- Detail alat menampilkan kelompok, jenis, status tersedia/dipakai, peminjam
  aktif dan waktu pinjam, lemari/rak, Tools Box (bila ada), serta catatan.
- Implementasi: ToolInfoSearchService, ToolInfoAiInterpreter, dan
  AssetInfoService (method detailTool, candidatesMessageFromTools),
  diuji di `tests/Feature/TelegramToolInfoTest.php`.
## TAMBAH ALAT CEPAT - 09/12/2026

- Modal Tambah Alat memiliki tombol **Batal**, **Tambah**, dan **Simpan**.
- **Simpan** menyimpan lalu menutup modal seperti biasa.
- **Tambah** menyimpan lalu membuka kembali modal dengan Rak, Kelompok, Nama
  Alat, dan Status dipertahankan; Kode Unit direset. Berlaku untuk input
  beberapa unit sekaligus tanpa mengulang data.
- Prefix Kode Unit otomatis EPE-MTC-; pengguna cukup mengisi bagian belakang
  kode (mis. EPE-MTC-001 cukup diketik  01).
## LEMARI & RAK BERTINGKAT - 09/12/2026

- Panel Lemari & Rak memakai hierarki collapse: **Lemari -> Rak -> Kelompok ->
  alat**. Klik Lemari untuk membuka rak; klik Rak untuk membuka kelompok;
  klik Kelompok untuk melihat foto, nama, kode, dan status alat.
- Tambah/ubah/hapus Lemari dan Rak tetap tersedia di dalam panel masing-masing.
- Pencarian Lemari mencakup nama lemari, rak, kelompok, nama alat, dan kode
  alat; hasil yang cocok otomatis membuka lemari terkait.
## PENYEMPURNAAN HALAMAN DETAIL ALAT - 10/12/2026

- Judul halaman **Management Tools** dapat diklik untuk kembali ke dashboard
  utama.
- Breadcrumb halaman detail alat diubah menjadi **Management / Detail**; tautan
  Management menuju halaman Management Tools.
- Mode HP: foto tampil lebih dulu dan badge status menimpa pojok kiri atas foto.
  Nama, kode, lemari, nomor rak, kelompok, catatan, serta peminjam aktif/terakhir
  tampil setelah foto agar mudah dibaca.
- Log Peminjaman diringkas menjadi tiga kolom: **Nama Peminjam**, **Status**, dan
  **Dipinjam / Dikembalikan**. Klik baris membuka popup detail lengkap berisi
  kode, penanganan, petugas, pengajuan/penerimaan kembali, durasi, dan catatan.
- Tombol **Barang Kembali** dan **Kembali** di bagian atas halaman detail
  dihapus; aksi alat (Pinjam/Pinjamkan/Kembalikan/Edit/Hapus) tetap tersedia
  sesuai hak akun.
## KONDISI PENGEMBALIAN ALAT - 10/12/2026

- Dashboard Tools: card alat yang sedang dipinjam menampilkan tombol
  **Kembalikan** (menggantikan posisi tombol Pinjamkan). Tombol **Pinjamkan**
  dan **+** tetap berperilaku seperti sebelumnya untuk alat yang tersedia.
- Tombol Kembalikan pada card, detail alat, dan halaman **Barang Kembali**
  membuka popup kondisi **Lengkap / Tidak Lengkap / Rusak**. Popup yang sama
  dipakai saat mencentang barang di **Riwayat** lalu menekan
  **Kembalikan terpilih**.
- Pada pengembalian terpilih, kondisi dipilih **per barang**; catatan/remarks
  wajib diisi untuk kondisi Tidak Lengkap dan Rusak.
- Status pengembalian di Riwayat dan log detail alat memakai warna:
  **Dikembalikan** kuning untuk Tidak Lengkap, merah untuk Rusak, hijau untuk
  Lengkap. Catatan pengembalian tampil di samping/bawah status tersebut.
- Dampak ke unit alat: kembali Lengkap membuat alat `tersedia`; kembali Tidak
  Lengkap membuat alat `tersedia` dengan penanda kondisi (badge kuning) dan
  catatan kondisi; kembali Rusak membuat alat `rusak` dengan catatan.
- Catatan kondisi tampil di halaman detail alat. Tool keeper/administrator
  dapat menekan **Edit Alat** untuk memperbaiki catatan/status; menyimpan edit
  mereset penanda Tidak Lengkap.
- Kolom baru: `tool_loans.return_condition`, `tool_loans.return_note`, dan
  `tools.kondisi`. Pinjaman lama tanpa kondisi dianggap Lengkap.
## PINDAH RINGKASAN DASHBOARD - 11/12/2026

- Status bar **Total / Tersedia / Dipakai / Rusak / Kembali** di Dashboard Tools
  dihapus.
- **Total Alat** dipindah ke halaman **Setting**.
- Hitungan alat **Tidak Lengkap** dan **Rusak** ditampilkan di halaman
  **Riwayat**.
- Popup pengembalian kini ikut mengirim `loan_ids` sehingga aksi Kembalikan
  tidak lagi ditolak dengan pesan "The loan ids field is required".
## PENCARIAN, FILTER, DAN PAGINATION RIWAYAT - 11/12/2026

- Sub-tab **Barang Kembali** dihapus dari halaman Riwayat. Halaman Barang
  Kembali tetap dapat dibuka dari halaman Peminjaman Alat untuk keeper.
- Riwayat menampilkan **25 transaksi per halaman**; tombol nomor halaman
  (1, 2, 3, dst.) muncul otomatis bila hasil lebih dari 25.
- Filter riwayat mendapat pilihan **Bulan** dan **Tahun**:
  - hanya tahun: seluruh transaksi pada tahun tersebut;
  - bulan + tahun: transaksi pada bulan tersebut;
  - hanya bulan: memakai tahun berjalan.
- Pencarian riwayat memakai konsep yang sama dengan pencarian tools: kotak
  pencarian dengan dropdown saran. Saran dikelompokkan menjadi **Kode
  Pinjaman**, **Alat**, **Peminjam**, dan **Tools Box**. Pencarian mencakup kode
  pinjaman, nama/kode alat, nama/NIK peminjam, departemen, Tools Box, lemari,
  rak, petugas, serta catatan pinjam/pengembalian.
- Endpoint saran: `GET /tools/riwayat/cari` (`tools.loans.cari`), memakai
  `PencarianRiwayatToolService`.
## BUKTI PENGEMBALIAN NON-TEKNISI - 11/12/2026

- Tombol **Bukti Pinjam** dan **Bukti Kembali** di Riwayat dihapus.
- **Bukti Kembali** dipertahankan hanya untuk peminjaman **Non-Teknisi** yang
  dilakukan lewat **Tools Box/checkout**. Dokumen berlaku **per transaksi box**,
  bukan per alat, dan baru tersedia setelah seluruh isi box dikembalikan.
- Pinjaman satuan dan peminjaman teknisi tidak lagi memiliki tombol bukti.
- Route dokumen tunggal dihapus. Route `tools.loans.dokumen` sekarang hanya
  menghasilkan Bukti Pengembalian untuk box Non-Teknisi yang sudah selesai;
  akses lain ditolak.
## BUKTI PENGEMBALIAN NON-TEKNISI LENGKAP DAN SIAP CETAK A4 - 12/12/2026

- Bukti pengembalian Non-Teknisi menampilkan **seluruh alat dalam transaksi
  Tools Box**, termasuk alat yang sudah dikembalikan lebih dulu (bertahap).
  Penaut baru `tool_loans.tool_box_loan_id_asal` menyimpan box asal dan tidak
  ikut dikosongkan saat pengembalian sebagian melepas alat dari grup.
- Tabel bukti memuat kolom **Kondisi Kembali** (label kondisi + keterangan
  Normal/Tidak Normal) dan **Catatan/Keterangan** berisi remarks wajib untuk
  kondisi Tidak Lengkap/Rusak. Ringkasan jumlah alat, kembali normal, dan tidak
  normal tampil di bawah tabel.
- Dokumen memuat **pernyataan tanggung jawab**: alat yang dikembalikan tidak
  lengkap, rusak, atau hilang menjadi tanggung jawab peminjam untuk mengganti
  atau memperbaiki sesuai ketentuan perusahaan.
- Cetak memakai ukuran **A4 portrait** dengan kop formal, nomor bukti, serta
  **kotak tanda tangan** jelas untuk Peminjam, Tool Keeper, dan Head of Dept.
  Maintenance.
- Migrasi baru: `2026_12_12_000001_add_tool_box_loan_id_asal_to_tool_loans_table.php`
  (backfill dari `tool_box_loan_id`).
- Berkas: `app/Http/Controllers/ToolLoanController.php`,
  `resources/views/tools/dokumen-peminjaman.blade.php`,
  `app/Models/ToolLoan.php`, `app/Services/ToolLendingService.php`,
  `tests/Feature/ToolBoxTest.php`.
- Uji: `ToolBoxTest` hijau (10 test); seluruh suite **935 test hijau,
  4.904 assertion** dan `php artisan view:cache` sukses.
## PEMULIHAN PENAUT BOX BUKTI PENGEMBALIAN LAMA - 12/12/2026

- Pinjaman yang dibuat sebelum kolom `tool_box_loan_id_asal` ada tidak punya
  penaut box asal; alat yang lebih dulu dilepas dari grup saat pengembalian
  bertahap tidak muncul di bukti (hanya satu alat terakhir yang tampil).
- Migrasi data
  `2026_12_12_000002_backfill_tool_box_loan_id_asal_for_legacy_loans.php`
  memulihkan penaut itu. Pinjaman lepas dicocokkan dengan pinjaman anchor box
  yang sama memakai peminjam, penangan, dan waktu pinjam (toleransi 5 detik);
  hanya hasil dengan satu kandidat box yang diterapkan.
- Pengembalian beberapa alat sekaligus dalam satu submit diuji: seluruh kondisi
  dan catatan per alat tersimpan dan tampil di bukti.
- Berkas: migrasi di atas dan `tests/Feature/ToolBoxTest.php`.
- Uji: **937 test hijau, 4.923 assertion**; `ToolBoxTest` 12 test.
## RIWAYAT MENGELOMPOKKAN SELURUH ALAT BOX - 12/12/2026

- Halaman Riwayat mengelompokkan pinjaman memakai `tool_box_loan_id` dengan
  fallback `tool_box_loan_id_asal` untuk alat yang sudah dilepas dari grup saat
  dikembalikan bertahap. Satu transaksi box tetap tampil utuh (mis. "3 alat"),
  bukan hanya alat terakhir yang masih menempel.
- Header grup memakai transaksi box asal (`boxLoan` atau `asalBoxLoan`) sehingga
  nama box, peminjam, tanggal, dan tombol **Bukti Kembali** tetap tampil.
- Berkas: `app/Http/Controllers/ToolLoanController.php`,
  `resources/views/tools/riwayat.blade.php`, `tests/Feature/ToolBoxTest.php`.
- Uji: **937 test hijau, 4.936 assertion**; `ToolBoxTest` 12 test;
  `php artisan view:cache` sukses.
## RINGKAS RIWAYAT DAN PERNYATAAN BUKTI DINAMIS - 12/12/2026

- Baris Riwayat per alat kini hanya menampilkan badge **Dikembalikan**
  (hijau/kuning/merah mengikuti kondisi) atau **Dipinjam** (biru; amber bila
  menunggu diterima). Klik badge membuka popup detail berisi kode pinjaman,
  **Tanggal Pinjam**, **Tanggal Kembali**, durasi, kondisi, catatan, dan lokasi.
  Tanggal tidak lagi ditampilkan permanen di baris.
- Kop bukti pengembalian kini center tanpa logo: **BUKTI PENGEMBALIAN ALAT**,
  **Departement Maintenance**, lalu No. Bukti dan tanggal.
- Tabel identitas tidak lagi memuat Tools Box dan Diterima Oleh. Nama Tools Box
  non-custom dicantumkan di bagian **Daftar Alat yang Dikembalikan**.
- Pernyataan menyesuaikan kondisi: bila semua normal, peminjam menyatakan
  seluruh alat kembali dengan kondisi **Lengkap/Normal** dan telah diserahkan
  seperti semula; bila ada kondisi lain, pernyataan menyebut kondisi
  **Tidak Lengkap/Rusak** dalam huruf tebal beserta nama alat yang dimaksud.
- Berkas: `resources/views/tools/riwayat.blade.php`,
  `resources/views/tools/dokumen-peminjaman.blade.php`,
  `tests/Feature/ToolBoxTest.php`.
- Uji: **937 test hijau, 4.953 assertion**; `php artisan view:cache` sukses.
## KOMPRESI FOTO ALAT - 14/12/2026

- Foto alat lama dan unggahan baru dikompres otomatis menjadi JPEG kualitas 75
  **tanpa mengubah lebar/tinggi piksel**; orientasi EXIF tetap diperbaiki dan
  PNG transparan diratakan putih.
- Unggahan baru diproses `ToolPhotoService` di `ToolController` (tambah/ubah
  alat) dengan fallback ke penyimpanan asli bila kompresi gagal.
- Foto lama diproses sekali lewat `php artisan tools:kompres-foto`:
  `--uji` simulasi, `--cadangkan` menyimpan asli ke
  `storage/app/private/tools-foto-asli`, `--semua` memaksa JPEG kecil ikut.
  JPEG <= 250 KB dilewati secara bawaan.
- Hasil simulasi 81 foto PROD: **69,1 MB -> 7,5 MB (hemat 89,2%)**, dimensi
  tetap.
- Berkas: `app/Services/ToolPhotoService.php`,
  `app/Console/Commands/KompresFotoTool.php`,
  `app/Http/Controllers/ToolController.php`,
  `tests/Feature/ToolPhotoCompressionTest.php`.
- Uji: **940 test hijau, 4.969 assertion**.
## FOTO ALAT TETAP TRANSPARAN (WEBP) - 14/12/2026

- Seluruh 81 foto alat asli adalah PNG dengan latar transparan; konversi JPEG
  sebelumnya membuat latarnya putih dan menghilangkan transparansi.
- Output kompresi kini **WebP kualitas 85** dengan alpha dipertahankan (fallback
  PNG level 9 bila GD tanpa dukungan WebP). Dimensi piksel tetap.
- Hasil ukur 81 foto: **69,1 MB -> 6,7 MB (hemat 90,3%)**; PNG level 9 hanya
  hemat 23,7% dan JPEG menghilangkan transparansi.
- Opsi baru `php artisan tools:kompres-foto --dari-cadangan` memulihkan foto
  dari `storage/app/private/tools-foto-asli` (cocok berdasarkan nama berkas
  tanpa ekstensi), menulis `.webp`, menghapus `.jpg` lama, dan memperbarui
  `tools.photo_path`.
- Setelah deploy: jalankan `php artisan tools:kompres-foto --dari-cadangan`.
  Cadangan asli tetap disimpan; unggahan baru otomatis menjadi WebP.
- Berkas: `app/Services/ToolPhotoService.php`,
  `app/Console/Commands/KompresFotoTool.php`,
  `tests/Feature/ToolPhotoCompressionTest.php`.
- Uji: **941 test hijau, 4.978 assertion**.
## TEKNISI READ ONLY PADA MANAGEMENT TOOLS - 15/12/2026

- Teknisi aktif (bukan admin/supervisor/tool keeper) kini dapat membuka
  **Dashboard Management Tools** (`tools.index`) dan saran pencarian
  (`tools.cari`) tanpa perlu modul `tools`; menu Management Tools tidak lagi
  disembunyikan untuk mereka.
- Tampilan teknisi berupa dashboard read-only: tanpa tab Tools Box/Checkout,
  Setting, maupun Riwayat; tanpa tombol Tambah Alat/Checkout/Pinjamkan/
  Kembalikan dan tanpa modal aksi. Kartu tetap bisa diklik untuk membuka detail
  alat (`alat.show`) yang menampilkan kondisi, ketersediaan, dan log pinjaman.
- Peminjaman/pengembalian lewat web oleh teknisi biasa ditolak (403) di
  `AlatSayaController::pinjam` dan `kembalikan`; halaman `/alat` juga read-only
  (tombol Pinjam/Kembalikan hilang). Tool keeper/administrator tetap dapat
  meminjamkan dan menerima pengembalian.
- `ToolController::index` tidak memuat daftar teknisi/departemen untuk modal
  Pinjamkan bila akun tidak boleh menulis (lebih ringan untuk teknisi).
- Berkas: `app/Models/User.php`, `app/Http/Middleware/AksesMiddleware.php`,
  `app/Http/Controllers/ToolController.php`,
  `app/Http/Controllers/AlatSayaController.php`,
  `resources/views/tools/index.blade.php`, `resources/views/alat/index.blade.php`,
  `resources/views/alat/show.blade.php`, `tests/Feature/AlatSayaTest.php`.
- Uji: **942 test hijau, 5.005 assertion**; `php artisan view:cache` sukses.
## TEKNISI: SWITCH DASHBOARD | HISTORY DAN RAPIKAN TEKS - 15/12/2026

- Teks banner global **"Mode hanya baca"** dihapus dari layout (penyembunyi
  tombol aksi tulis tetap berjalan di server dan skrip); teks **"Mode lihat
  saja"** di halaman alat dan Management Tools juga dihapus.
- Teknisi pada Management Tools kini memiliki switch **Dashboard | History**:
  - **Dashboard**: pencarian/filter dan kartu alat tanpa judul "Dashboard Tools"
    dan tanpa teks petunjuk pencarian, sehingga kotak pencarian tepat di bawah
    tab/header.
  - **History** (`/tools/history`, route `tools.history`): tabel **Sedang
    Dipinjam** dan **Riwayat Peminjaman** milik teknisi yang login, menampilkan
    alat, kode pinjaman, tanggal, kondisi, dan catatan; tersedia pencarian
    berdasarkan nama/kode alat, kode pinjaman, catatan, kondisi (lengkap/tidak
    lengkap/rusak), dan status (dipinjam/menunggu).
- `AksesMiddleware` mengizinkan teknisi aktif membuka `tools.history` read-only.
  Endpoint `tools.*` lain tetap ditolak untuk teknisi tanpa modul `tools`.
- Partial `_pencarian-entitas` kini menyembunyikan teks petunjuk bila
  `petunjuk` kosong.
- Berkas: `resources/views/layouts/partials/mode-hanya-baca.blade.php`,
  `resources/views/partials/_pencarian-entitas.blade.php`,
  `resources/views/tools/index.blade.php`,
  `resources/views/tools/history.blade.php`,
  `resources/views/tools/partials/_tabs-teknisi.blade.php`,
  `resources/views/alat/index.blade.php`, `resources/views/alat/show.blade.php`,
  `routes/web.php`, `app/Http/Middleware/AksesMiddleware.php`,
  `app/Http/Controllers/ToolLoanController.php`,
  `tests/Feature/AlatSayaTest.php`, `tests/Feature/AksesBagianUserTest.php`.
- Uji: **943 test hijau, 5.031 assertion**; `php artisan view:cache` sukses.
## HISTORY TEKNISI: FILTER KALENDER, PER TANGGAL, TABEL RINGKAS - 15/12/2026

- Halaman History teknisi (`/tools/history`) kini memiliki filter kalender
  **Dari tanggal** dan **Sampai tanggal** (input tanggal) yang memfilter
  `borrowed_at` pada tabel Sedang Dipinjam dan Riwayat Peminjaman; validasi
  `sampai >= dari`.
- Riwayat Peminjaman dikelompokkan per tanggal pinjam (header tanggal Indonesia)
  dan tabelnya cukup dua kolom: **Alat** dan **Kondisi**.
- Tabel **Sedang Dipinjam** cukup dua kolom: **Alat** dan **Status**.
- Klik indikator kondisi/status membuka popup detail berisi nama/kode alat,
  status/kondisi, kode pinjaman, tanggal pinjam, tanggal kembali, durasi,
  catatan, dan **nama Tool Keeper** (`ToolLoan::toolKeeperLabel()`: prioritas
  keeper penerima, keeper penyerah, lalu akun web yang menangani).
- Relasi keeper (penyerah/penerima) di-eager-load agar tidak menambah query
  per baris.
- Berkas: `app/Http/Controllers/ToolLoanController.php`,
  `app/Models/ToolLoan.php`, `resources/views/tools/history.blade.php`,
  `tests/Feature/AlatSayaTest.php`.
- Uji: **944 test hijau, 5.052 assertion**; `php artisan view:cache` sukses.
## EDITOR FOTO PADA MODAL TAMBAH/EDIT ALAT - 16/12/2026

- Bagian foto pada modal Tambah/Edit Alat kini memiliki editor foto
  (tanpa library tambahan):
  - kotak pratinjau dengan latar kotak-kotak (transparansi terlihat) dan
    garis bantu tengah + sepertiga sebagai acuan simetri;
  - **zoom** 50%-300%, **kemiringan/rotasi** -180..180 derajat, tombol putar
    -90/+90 derajat, **cermin horizontal/vertikal**, geser foto dengan seret
    (drag), dan **Reset Transformasi**;
  - centang **Panduan simetri** untuk menampilkan/menyembunyikan garis bantu.
- Saat menyimpan, kanvas hasil edit diekspor menjadi berkas WebP (fallback PNG)
  dan dikirim melalui input `photo`; `ToolPhotoService` tetap mengompres ke
  WebP transparan q85. Bila foto lama tidak diubah, tidak ada unggahan baru.
- Tombol **Edit Alat** di halaman detail membawa `data-foto-url` sehingga foto
  lama dapat dimuat ke editor dan disesuaikan kembali; `hapus_foto` tetap
  berjalan seperti sebelumnya.
- Berkas: `resources/views/tools/partials/_modal-alat.blade.php`,
  `resources/views/alat/show.blade.php`, `tests/Feature/ManagementToolsTest.php`.
- Uji: **946 test hijau, 5.092 assertion**; `php artisan view:cache` sukses.
## HAPUS HALAMAN PEMINJAMAN ALAT LAMA DAN GANTI NAMA MENU TEKNISI - 16/12/2026

- Halaman lama **Peminjaman Alat** (`/alat`, `alat/index.blade.php`, route
  `alat.index`, dan endpoint saran `alat.cari`) dihapus.
- Pada sidebar teknisi (bukan admin/supervisor/tool keeper), menu **Management
  Tools** kini berlabel **Peminjaman Alat** dan tetap mengarah ke `/tools`
  (dashboard read-only + History). Judul halaman `/tools` dan `/tools/history`
  untuk teknisi menjadi "Peminjaman Alat"; breadcrumb detail alat menyesuaikan.
- Admin/keeper tetap melihat label **Management Tools**. Menu lama Peminjaman
  Alat dihapus dari sidebar; halaman detail alat (`/alat/{tool}`), aksi keeper
  (pinjamkan/kembali), dan halaman Barang Kembali (`/alat/kembali`) tetap ada.
- Tautan halaman Barang Kembali yang menunjuk halaman lama diarahkan ke
  `tools.index`; menu Management Tools tetap tersorot saat membuka detail alat.
- Berkas: `resources/views/layouts/app.blade.php`,
  `resources/views/tools/index.blade.php`,
  `resources/views/tools/history.blade.php`,
  `resources/views/alat/show.blade.php`,
  `resources/views/tools/returns.blade.php`,
  `resources/views/alat/index.blade.php` (dihapus), `routes/web.php`,
  `config/akses.php`, `app/Http/Controllers/AlatSayaController.php`,
  `app/Http/Controllers/ToolSearchController.php`,
  `tests/Feature/AlatSayaTest.php`, `tests/Feature/ToolCatalogSearchTest.php`.
- Uji: **947 test hijau, 5.094 assertion**; `php artisan view:clear` dan
  `php artisan view:cache` sukses.
## CHECKOUT, HAPUS TOOLS BOX, RIWAYAT, KELENGKAPAN, DAN DEPARTEMEN NON-TEKNISI - 17/12/2026

- Keranjang **Tools Box** diganti penamaannya menjadi **Checkout** (tab, judul,
  breadcrumb, tombol tambah di kartu alat). Fitur Tools Box di hapus: sub-tab
  Tools Box di Setting, halaman `/tools/box`, route `tools.boxes.*`, pilihan
  box/tambah box di Checkout, serta penyembunyian alat yang terdaftar di box
  dari dashboard dihapus. Tabel/model box lama tetap ada untuk kebutuhan
  riwayat/bukti transaksi lama.
- **Riwayat**: judul box/Custom/Tanpa Tools Box dihapus; baris judul sekarang
  nama peminjam (bold) dengan akhiran `- Teknisi` atau `- Non Teknisi`.
- **Hapus Riwayat**: tombol bak sampah di header Riwayat mengaktifkan mode
  hapus (checkbox pada riwayat selesai); memilih lalu menekan tombol bak sampah
  kembali (atau tombol Hapus Terpilih di bar bawah) menghapus riwayat terpilih.
  Hanya pinjaman yang sudah dikembalikan yang dapat dihapus; pinjaman aktif
  dilewati; transaksi Checkout induk ikut dibersihkan bila tidak tersisa.
  Route: `DELETE /tools/riwayat/hapus` (`tools.loans.hapus-banyak`).
- **Kelengkapan alat**: tabel baru `tool_kelengkapans` (`tool_id`, `nama`,
  `keterangan`) dengan model `ToolKelengkapan` dan relasi `Tool::kelengkapans()`.
  Di halaman detail alat ada tabel Kelengkapan yang dapat ditambah, diedit, dan
  dihapus oleh admin/tool keeper, serta tampil read-only untuk teknisi.
  Route: `tools.kelengkapan.store/update/destroy`; migrasi
  `2026_12_17_000001_create_tool_kelengkapans_table.php`.
- **Departemen Non-Teknisi**: daftar tetap baru di
  `App\Support\DepartemenNonTeknisi::DAFTAR` — Produksi CES, QC CES, Produksi
  EPE, QC EPE, Logistik EPE, Office EPE, Produksi NPA, QC NPA, Logistik NPA.
  Dipakai di Checkout, modal Pinjamkan dashboard/detail alat, dan form token
  keeper; disimpan di `borrower_department_nama` (tanpa department_id).
- Berkas: `app/Support/DepartemenNonTeknisi.php`,
  `app/Http/Controllers/ToolCheckoutController.php`,
  `app/Http/Controllers/ToolLoanController.php`,
  `app/Http/Controllers/ToolKelengkapanController.php`,
  `app/Http/Controllers/ToolController.php`, `app/Http/Controllers/AlatSayaController.php`,
  `app/Http/Controllers/ToolFormController.php`, `app/Services/ToolCheckoutService.php`,
  `app/Services/ToolLoanNotifier.php`, `app/Models/Tool.php`,
  `app/Models/ToolKelengkapan.php`, `database/migrations/2026_12_17_000001_create_tool_kelengkapans_table.php`,
  `routes/web.php`, `resources/views/tools/*`, `resources/views/alat/show.blade.php`,
  `tests/Feature/ToolBoxTest.php`, `ToolKelengkapanTest.php`,
  `ManagementToolsTest.php`, `AlatSayaTest.php`, `ToolLendingTest.php`,
  `ToolFormTest.php`.
- Uji: **953 test hijau, 5.211 assertion**; `php artisan view:cache` sukses.
  Migrasi baru wajib dijalankan saat deploy.
## KELENGKAPAN DINAMIS, KETERANGAN, STATUS TIDAK LENGKAP, DESKRIPSI, DAN /INFO TELEGRAM - 17/12/2026

- **Kelengkapan di modal Tambah/Edit Alat**: form alat memiliki daftar komponen
  dinamis (`kelengkapan[]`) yang dapat ditambah/dihapus barisnya tanpa batas;
  `ToolController::simpanTool/ubahTool` menyimpan daftar ke `tool_kelengkapans`.
  Endpoint lama `tools.kelengkapan.*` dan controller-nya dihapus; model/tabel
  kelengkapan tetap dipakai.
- **Detail alat**: diganti menjadi dua tombol **Kelengkapan** dan **Keterangan**
  yang membuka popup daftar. Saat daftar kosong tombol diberi warna lebih pudar
  (`opacity-60`); popup Keterangan menyediakan tombol `×` untuk menghapus item
  (admin/tool keeper).
- **Keterangan otomatis**: tabel baru `tool_keterangans` (`tool_id`,
  `tool_loan_id`, `kondisi`, `keterangan`) diisi otomatis saat pengembalian
  berkondisi Tidak Lengkap atau Rusak; `Tool::keterangans()` dan
  `ToolKeteranganController::destroy` (`DELETE /tools/keterangan/{id}`). Status
  alat disinkronkan dari daftar keterangan: ada keterangan Rusak → Rusak, ada
  keterangan lain → Tidak Lengkap, 0 keterangan → Tersedia (bila tidak sedang
  dipinjam). Menghapus item terakhir otomatis mengembalikan status Tersedia.
- **Status Tidak Lengkap**: `Tool::STATUS_TIDAK_LENGKAP` ditambahkan pada peta
  status, modal, filter dashboard/form, kartu, detail, dan Telegram. Status
  Tidak Lengkap **tetap bisa dipinjam** (`Tool::bisaDipinjam()`), berbeda dengan
  Rusak yang ditolak. Migrasi `2026_12_17_000003_ubah_status_tidak_lengkap_tools.php`
  memindahkan data lama (status tersedia + kondisi tidak_lengkap) menjadi status
  Tidak Lengkap.
- **Catatan → Deskripsi**: field `note` alat diberi label **Deskripsi** di modal
  dan detail; nilai lama tidak lagi ditimpa oleh pengembalian (catatan kembali
  masuk ke Keterangan). Pencarian Management Tools sudah mencakup `tools.note`
  (`PencarianToolService`) dan ditambah di `Tool::scopeCari()`; sudah diuji
  mencari alat dari deskripsi.
- **Telegram `/info`**: pencarian alat kini juga mencakup **Deskripsi** (entitas
  deskripsi + skor kandidat AI), detail menampilkan nama, Kelompok, Jenis, dan
  Deskripsi (label "Catatan" diganti "Deskripsi"), ketersediaan Tidak Lengkap
  ditandai bisa dipinjam; referensi Tools Box lama di detail dihapus.
- Berkas: `app/Http/Controllers/ToolController.php`,
  `app/Http/Controllers/ToolKeteranganController.php` (baru),
  `app/Http/Controllers/ToolKelengkapanController.php` (dihapus),
  `app/Models/Tool.php`, `app/Models/ToolKeterangan.php` (baru),
  `app/Services/ToolLendingService.php`,
  `app/Services/Telegram/ToolInfoSearchService.php`,
  `app/Services/Telegram/AssetInfoService.php`,
  `database/migrations/2026_12_17_000002_create_tool_keterangans_table.php`,
  `database/migrations/2026_12_17_000003_ubah_status_tidak_lengkap_tools.php`,
  `routes/web.php`, `resources/views/alat/show.blade.php`,
  `resources/views/tools/partials/_modal-alat.blade.php`,
  `resources/views/tools/partials/_kartu-ringkas.blade.php`,
  `resources/views/tools/partials/_form-pinjam.blade.php`,
  `resources/views/tools/index.blade.php`,
  `tests/Feature/ToolKelengkapanTest.php`, `ToolReturnConditionTest.php`,
  `ToolLendingTest.php`, `ToolCatalogSearchTest.php`, `TelegramToolInfoTest.php`.
- Uji: **958 test hijau, 5.279 assertion**; `php artisan view:cache` sukses.
  Dua migrasi baru wajib dijalankan saat deploy.
## EXPORT EXCEL A4 TOOLS DENGAN POPUP PENGATURAN - 17/12/2026

- Tombol **Export Excel** di dashboard Management Tools membuka popup
  pengaturan export (`resources/views/tools/partials/_popup-export.blade.php`).
- **Kolom wajib** selalu diekspor: **Kelompok**, **Tagging** (kode unit),
  **Nama Alat**, dan **Lokasi**. **Variabel opsional** dapat dicentang: Status,
  Rak, Deskripsi, Kelengkapan, Keterangan, Peminjam Aktif, Peminjam Terakhir,
  Tanggal Pinjam Aktif, dan Terakhir Diperbarui.
- **Pilihan pengelompokan**:
  - **Kelompok**: baris diurutkan per Kelompok lalu Lokasi; urutan kolom
    Kelompok, Tagging, Nama Alat, Lokasi, lalu kolom opsional.
  - **Lokasi**: baris diurutkan per Lokasi lalu Kelompok; urutan kolom
    Lokasi pertama, Tagging, Nama Alat, kolom opsional, dan **Kelompok di
    kolom terakhir**.
- Export mengikuti pencarian dan filter dashboard yang sedang aktif
  (search/q, lokasi, rak, grup, status). Berkas Excel memakai kertas **A4**,
  orientasi **landscape**, fit lebar 1 halaman, baris judul/header diulang tiap
  halaman cetak, autofilter, freeze pane, dan print area.
- Route: `GET /tools/export` (`tools.export`) →
  `ToolController::exportExcel()` memakai `App\Exports\ToolsExport`.
- Berkas: `app/Exports/ToolsExport.php`,
  `app/Http/Controllers/ToolController.php`, `routes/web.php`,
  `resources/views/tools/index.blade.php`,
  `resources/views/tools/partials/_popup-export.blade.php`,
  `tests/Feature/ToolExportTest.php`.
- Uji: **962 test hijau, 5.334 assertion**; `php artisan view:cache` sukses.
## PENCARIAN TOOLS DARI KELENGKAPAN - 18/12/2026

- Pencarian Management Tools (`PencarianToolService`) kini mencocokkan juga
  nama item pada relasi `kelengkapans` tiap alat (`tool_kelengkapans.nama`).
  Aturan token tetap: semua kata kunci harus cocok (AND), dan satu kata boleh
  cocok pada kode, nama, deskripsi, kelompok, lokasi, rak, atau kelengkapan.
- Pencarian dashboard (`/tools?search=...`) dan endpoint saran (`/tools/cari`)
  sama-sama menemukan alat berdasarkan kelengkapan; contoh ketik "mata bor"
  atau "charger" akan memunculkan unit yang memiliki komponen tersebut.
- Urutan relevansi (`terapkanUrutan`) memberi bobot 300 untuk kecocokan
  kelengkapan (di bawah kode/nama/kelompok/rak), dan `Tool::scopeCari()` ikut
  mencari relasi kelengkapan.
- Placeholder pencarian dashboard diperbarui menjadi "Cari kelompok,
  nama/kode, deskripsi, kelengkapan, lemari, atau rak...".
- Berkas: `app/Services/PencarianToolService.php`, `app/Models/Tool.php`,
  `resources/views/tools/index.blade.php`, `tests/Feature/ToolCatalogSearchTest.php`.
- Uji: **966 test hijau, 5.439 assertion**; `php artisan view:cache` sukses.
## KONDISI KELENGKAPAN: TIDAK LENGKAP DAN TIDAK TERSEDIA - 22/12/2026

- **Kolom kondisi kelengkapan**: tabel `tool_kelengkapans` mendapat kolom
  `kondisi` (default `lengkap`) melalui migrasi
  `2026_12_22_000001_add_kondisi_to_tool_kelengkapans_table.php`. Data lama
  yang belum punya kondisi dianggap **Lengkap**.
- **Isian lewat Edit Alat**: setiap baris Kelengkapan di modal Tambah/Edit Alat
  memiliki:
  - nama komponen (`kelengkapan[]`),
  - pilihan kondisi (`kelengkapan_kondisi[]`): **Lengkap**, **Tidak Lengkap**,
    atau **Tidak Tersedia**,
  - keterangan free text (`kelengkapan_keterangan[]`, maks. 500 karakter).
  - Saat memilih **Tidak Lengkap**, keterangan otomatis diisi default
    `barang tidak utuh`; saat memilih **Tidak Tersedia**, defaultnya
    `barang tidak ditemukan`. Teks default dapat diubah bebas; bila
    dikosongkan saat simpan, server mengisi default tersebut.
  - Kondisi **Lengkap** mengosongkan keterangan. Baris tetap dapat dihapus
    dengan tombol **Hapus**; menyimpan daftar yang lebih pendek menghapus item
    yang tidak lagi ada.
  - Controller juga menerima bentuk terstruktur
    `kelengkapan[][nama|kondisi|keterangan]` selain bentuk array paralel.
- **Warna kondisi di popup Kelengkapan**:
  - **Tidak Tersedia** = merah (`bg-red-100 text-red-700`),
  - **Tidak Lengkap** = kuning (`bg-amber-100 text-amber-700`),
  - **Lengkap** = hijau (`bg-green-100 text-green-700`).
  Keterangan tiap item ditampilkan di bawah namanya.
- **Hapus kelengkapan dari popup**: admin/tool keeper dapat menghapus satu item
  langsung dari popup Kelengkapan melalui tombol `×`
  (`DELETE /tools/kelengkapan/{toolKelengkapan}`, route
  `tools.kelengkapan.destroy`, controller `ToolKelengkapanController`).
  Teknisi biasa tetap hanya dapat melihat.
- **Berkas**: `database/migrations/2026_12_22_000001_add_kondisi_to_tool_kelengkapans_table.php`
  (baru), `app/Models/ToolKelengkapan.php`,
  `app/Http/Controllers/ToolKelengkapanController.php` (baru),
  `app/Http/Controllers/ToolController.php`, `routes/web.php`,
  `resources/views/alat/show.blade.php`,
  `resources/views/tools/partials/_modal-alat.blade.php`,
  `tests/Feature/ToolKelengkapanTest.php`.
- **Uji**: `ToolKelengkapanTest`: 8 test hijau, 114 assertion; seluruh suite:
  **985 test hijau, 5.638 assertion**; `php artisan view:cache` sukses.
  Migrasi baru wajib dijalankan saat deploy.
