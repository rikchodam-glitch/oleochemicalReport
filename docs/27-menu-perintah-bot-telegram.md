# Menu Perintah Bot Telegram

Dokumen ini menjelaskan menu command native Telegram (tombol di samping
emoji/attachment) untuk bot laporan (22/10/2026).

## Jenis menu

Telegram menyediakan **Bot Command Menu** melalui `setMyCommands`; tombol menu
default diatur dengan `setChatMenuButton` (`type: default`). Menu dibuka/ditutup
oleh klien Telegram secara native, bukan popup buatan aplikasi.

## Command yang didaftarkan

| Command | Deskripsi |
|---|---|
| `/laporan` | Buat laporan lewat form web |
| `/req` | Request spare part |
| `/info` | Cari informasi aset dan alat |
| `/reset` | Batalkan sesi laporan atau request |

`/start` tidak ditampilkan di menu; handler pendaftaran teknisi tetap ada bila
command dikirim manual. `/cuti` juga tidak ditampilkan; handler info cuti tetap
ada bila command dikirim manual. `/stok` dan `/settings` tidak dimasukkan
karena belum ada handler-nya; tambahkan ke `TelegramService::MENU_COMMANDS`
setelah handler tersedia.

## Cara sinkronisasi

- Admin: halaman **Bot Telegram** → tombol **Sinkronkan Menu Bot**.
- CLI di PROD:
  `php artisan telegram:set-commands`
- Setelah sinkronisasi, tutup dan buka kembali chat bot (menu di-cache klien).
- Poller (`telegram:poll`) juga memanggil sinkronisasi menu otomatis saat mulai
  berjalan, sehingga menu mengikuti daftar command di kode.

## Teknis

- `TelegramService::setBotCommands()` memanggil `setMyCommands` untuk semua
  scope umum: `default`, `all_private_chats`, `all_group_chats`, dan
  `all_chat_administrators`. Ini penting karena menu lama (`/pakai`, `/pinjam`,
  `/selesai`) pernah tersimpan di scope selain `default`; semuanya ditimpa
  dengan daftar `MENU_COMMANDS` terbaru.
- `TelegramService::setDefaultMenuButton()` memanggil `setChatMenuButton`.
- `TelegramSetCommands` menyediakan perintah artisan.
- `BotController::sinkronkanMenu()` menyediakan tombol admin dengan pesan
  command terkini (`/laporan`, `/req`, `/info`, `/reset`).
- Token diambil dari `services.telegram.bot_token`; tanpa token tidak ada
  request ke Telegram.

## Pesan suara

- Voice note dapat dikirim kapan saja untuk menggantikan isian teks bebas.
- Bot menampilkan transkrip + tombol **Gunakan/Ulangi/Batalkan**; transkrip
  yang disetujui diproses seperti teks yang diketik.
- Voice tidak boleh dipakai saat langkah wizard membutuhkan foto.
- Perintah slash tetap diketik, bukan lewat suara.
- Rincian: `docs/34-pesan-suara-telegram.md`.

## Management Tools

- Perintah /pakai, /pinjam, dan /selesai sudah DIHAPUS dari menu Telegram
  (termasuk pembersihan sisa menu lama di semua scope saat sinkronisasi).
  Operasional peminjaman/pengembalian melalui halaman web Management Tools.
- /info tetap tersedia dan sekarang mencari nama/kode, kelompok, maupun jenis
  alat. Pencarian toleran terhadap salah ketik (mis. "kuting wel" menjadi
  "Cutting Wheel"), menampilkan pilihan bila ada beberapa unit, lalu detail
  lokasi dan ketersediaan saat salah satu dipilih. Bila pencarian lokal belum
  yakin, AI dipakai sebagai lapisan terakhir dan hasilnya ditandai "bantuan AI".
