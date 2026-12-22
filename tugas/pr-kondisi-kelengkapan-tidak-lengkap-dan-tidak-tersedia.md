# Kondisi Kelengkapan Tools: Tidak Lengkap dan Tidak Tersedia

## Ringkasan

- Menambahkan kondisi per item **Kelengkapan** alat pada Management Tools:
  - **Lengkap** (hijau),
  - **Tidak Lengkap** (kuning/amber, `bg-amber-100 text-amber-700`),
  - **Tidak Tersedia** (merah, `bg-red-100 text-red-700`).
- Kondisi dan keterangan diisi melalui **Edit Alat** di modal Tambah/Edit Alat.
  Setiap baris kelengkapan kini memiliki pilihan kondisi dan input keterangan
  free text.
- Default keterangan otomatis:
  - **Tidak Tersedia** -> `barang tidak ditemukan`,
  - **Tidak Lengkap** -> `barang tidak utuh`.
  Teks default dapat diubah bebas; bila dikosongkan saat simpan, server
  mengisi default sesuai kondisi. Kondisi **Lengkap** mengosongkan keterangan.
- Popup **Kelengkapan** di detail alat menampilkan badge berwarna sesuai
  kondisi beserta keterangannya. Admin/tool keeper dapat menghapus item
  langsung dari popup (`tools.kelengkapan.destroy`) maupun dengan menghapus
  baris saat Edit Alat; teknisi biasa tetap hanya melihat.
- Data kelengkapan lama otomatis dianggap **Lengkap**; migrasi baru menambah
  kolom `kondisi` default `lengkap` pada `tool_kelengkapans`.
- Controller menerima format form array paralel (`kelengkapan[]`,
  `kelengkapan_kondisi[]`, `kelengkapan_keterangan[]`) dan format terstruktur
  (`kelengkapan[][nama|kondisi|keterangan]`), sehingga data/test lama tetap
  kompatibel.

## Berkas

- `database/migrations/2026_12_22_000001_add_kondisi_to_tool_kelengkapans_table.php` (baru)
- `app/Models/ToolKelengkapan.php`
- `app/Http/Controllers/ToolKelengkapanController.php` (baru)
- `app/Http/Controllers/ToolController.php`
- `routes/web.php`
- `resources/views/alat/show.blade.php`
- `resources/views/tools/partials/_modal-alat.blade.php`
- `tests/Feature/ToolKelengkapanTest.php`
- `docs/33-management-tools.md` (diperbarui)

## Bukti uji

- `php artisan test` -> **985 test hijau, 5.638 assertion**.
- `ToolKelengkapanTest`: 8 test hijau, 114 assertion (kondisi + default
  keterangan, bentuk terstruktur, penghapusan item lewat edit dan popup,
  tampilan warna/keterangan di detail, serta hak akses teknisi).
- `php artisan view:cache` sukses.

## Catatan deploy

- Ada migrasi baru `2026_12_22_000001_add_kondisi_to_tool_kelengkapans_table.php`;
  jalankan migrasi lewat deploy.
- Setelah deploy jalankan `php artisan view:clear` lalu `php artisan view:cache`.
