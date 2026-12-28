# Hapus Menu Lama Telegram: Pakai, Pinjam, Selesai

## Ringkasan

- **Akar masalah**: command `/pakai`, `/pinjam`, `/selesai` sudah dihapus dari
  `TelegramService::MENU_COMMANDS` sejak sebelumnya, tetapi menu lama masih
  tersimpan di Telegram pada scope `all_private_chats`, `all_group_chats`, dan
  `all_chat_administrators` (bukan hanya scope `default`). Sinkronisasi lama
  hanya menimpa scope `default`, sehingga menu lama tetap tampil di chat.
- **Perbaikan**:
  - `TelegramService::setBotCommands()` kini menimpa `setMyCommands` untuk
    semua scope umum: `default`, `all_private_chats`, `all_group_chats`, dan
    `all_chat_administrators` dengan daftar terbaru: `/laporan`, `/req`,
    `/info`, `/reset`.
  - Poller (`telegram:poll`) otomatis menyinkronkan menu bot saat mulai
    berjalan, sehingga menu tidak tertinggal setelah deploy/restart.
  - Pesan sukses tombol **Sinkronkan Menu Bot** diperbarui menjadi daftar
    command terkini (`/laporan, /req, /info, /reset`).
  - Teks halaman token lama Management Tools yang masih menyebut `/pakai`,
    `/pinjam`, `/selesai` diperbarui ke halaman Management Tools.
  - Menu bot live sudah disinkronkan dan diverifikasi `getMyCommands` di empat
    scope berisi `["laporan","req","info","reset"]`.
- Dokumentasi menu bot dan checklist deploy Management Tools diperbarui.

## Berkas

- `app/Services/TelegramService.php`
- `app/Http/Controllers/BotController.php`
- `app/Console/Commands/PollTelegramUpdates.php`
- `resources/views/tools/form-kadaluarsa.blade.php`
- `resources/views/tools/form-selesai.blade.php`
- `tests/Feature/TelegramMenuTest.php`
- `docs/27-menu-perintah-bot-telegram.md`
- `docs/33-management-tools.md`

## Bukti uji

- `php artisan test` -> **1015 test hijau, 5.928 assertion**.
- `TelegramMenuTest`: termasuk tes baru yang memastikan keempat scope dikirimi
  command terbaru tanpa `pakai`/`pinjam`/`selesai`.
- `php artisan view:cache` sukses.
- Verifikasi langsung `getMyCommands` pada empat scope: hanya
  `laporan`, `req`, `info`, `reset`.

## Catatan deploy

- Tidak ada migrasi/dependensi baru.
- Setelah deploy, restart poller atau klik **Sinkronkan Menu Bot** di halaman
  Bot Telegram; tutup lalu buka kembali chat bot agar cache menu klien
  diperbarui (menu sudah disinkronkan saat pengerjaan ini).
