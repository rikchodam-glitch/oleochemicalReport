# Filter Laporan: Lokasi hierarki collapse PT > DEPT > AREA

## Ringkasan

- Filter **Area** pada panel Filter Lanjutan halaman Laporan diubah menjadi
  **Lokasi** dengan tampilan collapse bertingkat **PT > DEPT > AREA**.
  - Klik **PT** memilih PT tersebut (ditampilkan pada ringkasan "Terpilih:")
    dan membuka daftar departemen di bawahnya.
  - Klik **departemen** memilih departemen dan membuka daftar area.
  - Klik **area** memilih area.
  - Tombol **Semua Lokasi** mengosongkan pilihan.
- Nilai filter yang dikirim: `pt_id`, `department_id`, atau `area_id` (hanya
  satu aktif); parameter `area_id` lama tetap didukung.
- Query laporan memfilter berdasarkan hierarki:
  - `pt_id` -> seluruh area di bawah PT (melalui departments/company),
  - `department_id` -> seluruh area departemen,
  - `area_id` -> area tertentu.
- Label **Area** pada popup Export juga diganti **Lokasi** ("Semua Lokasi");
  `pt_id`/`department_id` ikut diteruskan sebagai input tersembunyi, dan area
  yang dipilih di popup tetap diprioritaskan.
- Panel Filter Lanjutan otomatis terbuka bila filter lokasi (PT/departemen/
  area) aktif.

## Berkas

- `app/Http/Controllers/ReportController.php`
- `resources/views/reports/index.blade.php`
- `resources/views/reports/partials/_popup-export.blade.php`
- `tests/Feature/ReportIndexRingkasanTest.php`
- `docs/20-filter-laporan-dan-total-pekerjaan.md`

## Bukti uji

- `php artisan test` — **945 test hijau, 5.077 assertions**.
- `php artisan view:cache` sukses.
- Uji khusus: pohon PT/DEPT/AREA dirender (data-lokasi-pt/dept/area + hidden
  input), filter `pt_id`/`department_id`/`area_id` memfilter laporan sesuai
  hierarki, label ringkasan terpilih tampil, dan popup Export memakai label
  Lokasi.

## Catatan deploy

- Tidak ada migrasi database.
