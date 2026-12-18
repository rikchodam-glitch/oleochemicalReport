# Filter Halaman Laporan dan Kartu Total Pekerjaan

> Bagian dari dokumentasi proyek di folder `docs`.
> Peta dokumen: `AGENTS.md` di akar repo.

## FILTER HALAMAN LAPORAN TIDAK LAGI RESET TANGGAL + KARTU TOTAL PEKERJAAN DIPINDAH KE SAMPING DONE/CONTINUE (14/10/2026)

Diminta user 14/10/2026 (tiga keluhan sekaligus): (1) "Total Pekerjaan" dipindah
tepat di Done/Continue; (2) filter bug - sudah memilih tanggal lalu pindah dari
Reguler ke Shift, tanggalnya kembali ke hari ini; (3) membuka laporan dari profil
teknisi SHIFT ternyata masuk mode Reguler, dan begitu dipindah ke Shift kena bug
nomor 2. Semua perubahan ada di copy DEV `C:\laragon\www\oleochemicalReport`;
BELUM naik ke PROD (tunggu `Deploy-Laporan.bat`; TIDAK ada migrasi baru dan
TIDAK ada perubahan data).

### 1. Akar masalah (dibuktikan langsung ke copy DEV, bukan dugaan)

- **Tautan pindah tampilan/grub membuang tanggal.** `$tautanTampilan()` di
  `resources\views\reports\index.blade.php` membangun URL dari `$dasarTautan`
  (= `request()->except([... 'tanggal' ... 'date_from', 'date_to'])`) TANPA
  menambahkan kunci tanggal itu kembali. Bukti curl 14/10/2026 atas
  `http://oleochemicalReport.test/reports?tanggal=2026-09-20`: tab Shift
  berbunyi `href=".../reports?tampilan=shift"` sehingga halaman tujuan memakai
  `resolveTanggal(null)` = HARI INI. Rentang (`date_from`/`date_to`) hilang
  dengan sebab yang sama, dan form pemilih grub hanya mengirim satu isian
  `tanggal` tetap (`value="{{ $tanggalAktifStr }}"`) sehingga rentang tidak
  pernah terbawa.
- **Tautan dari profil teknisi tidak membawa tampilan.**
  `resources\views\technicians\show.blade.php` memakai
  `route('reports.index', ['technician_id' => $technician->id])` (dan varian
  ber-`tanggal` pada baris Rincian Man Hour Harian) tanpa `tampilan`, sehingga
  halaman Laporan terbuka pada tampilan Reguler yang HANYA memuat grup non-shift.
  Bukti data DEV: teknisi id 20 (grup `grub_a`) punya 3 laporan pada 26/09/2026,
  tetapi `/reports?technician_id=20&tanggal=2026-09-26` menampilkan **0 baris**,
  sedangkan `...&tampilan=shift` menampilkan **3 baris**.

### 2. Aturan yang dipakai sekarang (jangan diubah tanpa instruksi user)

- `$kunciTanggal` = `tanggal` / `date_from` / `date_to` yang ADA di query, dan
  `$tautanTampilan($mode, $grub)` menyertakannya. Jadi berpindah tab
  Reguler <-> Shift (atau memilih grub) TIDAK PERNAH mengubah tanggal/rentang
  yang sedang dipakai. Yang tetap MENETAPKAN tanggal adalah tautan tanggal
  (chip tanggal, tombol sebelumnya/berikutnya, "Hari Ini", tombol "Buka"), dan
  tautan itu sengaja membuang rentang supaya memilih satu hari benar-benar satu
  hari.
- Form pemilih grub mengirim `$kunciTanggal` (rentang bila rentang yang aktif,
  tanggal harian bila itu yang aktif) - bukan lagi satu isian `tanggal` tetap.
- Semua tautan ke halaman Laporan dari profil teknisi memakai satu variabel
  `$parameterLaporan` = `technician_id` + `tampilan` (Shift untuk pekerja
  Grub A-D, Reguler untuk reguler/reguler staff) + `grub` (khusus shift).
  Baris Rincian Man Hour Harian menambahkan `tanggal` hari itu.
- Kartu "Total Pekerjaan" (`data-kartu="total"`) kini berada di grup kartu status
  - urutan markup: Total, Continue, Done - lalu baris kartu jenis pekerjaan
  (8 kartu, satu baris penuh di `lg:grid-cols-8`). Angkanya tetap
  `$reports->total()` (paginator), jadi tetap DIJAMIN sama dengan jumlah baris
  tabel pada filter yang aktif.

### 3. Uji penjaga

`tests\Feature\ReportFilterTampilanTanggalTest.php` (4 test) dan
`tests\Feature\TechnicianTautanTampilanTest.php` (4 test). Uji mutasi nyata
14/10/2026 (dijalankan satu per satu lalu dikembalikan):
(a) `, $kunciTanggal` dihapus dari `$tautanTampilan` -> 2 test tab GAGAL;
(b) tautan profil teknisi dikembalikan ke `['technician_id' => ...]` -> 3 test
profil teknisi GAGAL;
(c) isian tersembunyi `$kunciTanggal` pada form grub dikembalikan menjadi satu
`tanggal` tetap -> test "pemilih grub membawa tanggal atau rentang" GAGAL;
(d) kartu Total dikembalikan ke baris kartu jenis pekerjaan -> test "kartu Total
Pekerjaan berada tepat di samping kartu Done dan Continue" GAGAL
("Failed asserting that 39201 is less than 31620").
**Pelajaran: (1) setiap tautan navigasi yang "mengatur ulang" sebagian parameter
WAJIB mengisi ulang parameter yang dianggap miliknya - membuang `tanggal` dari
daftar dasar tanpa menambahkannya kembali membuat filter pengguna hilang dan
halaman diam-diam kembali ke hari ini; (2) saat membangun tautan dari halaman
lain (profil teknisi -> halaman Laporan), parameter yang menentukan TAMPILAN
harus ikut dikirim, karena filter grup di sisi server memang menyembunyikan data
yang tidak sesuai tampilan; (3) uji yang hanya memeriksa "isian ada" bisa LULUS
walau perbaikannya dibatalkan (kasus tanggal tunggal pada form grub) - ujilah
KASUS yang benar-benar berubah (rentang) supaya uji mutasi menangkapnya;
(4) saat menghitung elemen berdasarkan nama atribut, batasi ke SATU form/kartu
(helper `formPemilihGrub()` pada uji); halaman ini memuat TIGA isian bernama
sama (form pemilih grub, panel Filter Lanjutan, popup Export) sehingga hitungan
global menyesatkan pada percobaan pertama.**

### 4. Bukti halaman NYATA (DEV, sesudah `/debug-login`)

- `/reports?tanggal=2026-09-20` -> tab: `?tampilan=reguler&tanggal=2026-09-20`
  dan `?tampilan=shift&tanggal=2026-09-20` (dulu keduanya tanpa tanggal).
- `/reports?date_from=2026-09-26&date_to=2026-09-27` -> tab Shift membawa
  `date_from` + `date_to` (dulu hilang).
- `/technicians/20` -> `?technician_id=20&tampilan=shift&grub=grub_a&tanggal=2026-09-26`
  (dan `...&grub=grub_a` untuk "Lihat semua di halaman Laporan"); membukanya
  menampilkan 3 baris laporan teknisi itu.
- Urutan kartu pada `/reports`: `data-kartu="total"` (posisi 31388) <
  `data-kartu="status-continue"` (31942) < `data-kartu="jenis-EI"` (41865).
- Seluruh suite **635 test hijau (3113 assertions)** dan `php artisan view:cache`
  sukses (14/10/2026).

## PENCARIAN UTAMA DI ATAS HALAMAN (23/11/2026)

Sejak 23/11/2026 halaman Laporan memiliki kotak pencarian utama yang mencari
SELURUH tanggal dan kedua tab (Reguler + Shift) dengan multi-kata + prioritas
hasil. Input "Pekerjaan / Lokasi / Alat" di panel Filter Lanjutan sudah
dihapus; kata kunci dan parameter cakupan=semua dibawa sebagai isian
tersembunyi. Aturan lengkap ada di docs/34-pencarian-laporan.md.
Aturan tanggal/tab pada dokumen ini tetap berlaku untuk tampilan tanggal biasa
(tanpa kata kunci) dan untuk tautan lama yang mengirim 	anggal eksplisit.

## FILTER LOKASI HIERARKI PT > DEPT > AREA (15/12/2026)

- Filter **Area** pada panel Filter Lanjutan halaman Laporan diubah menjadi
  **Lokasi** dengan tampilan collapse bertingkat **PT > DEPT > AREA**.
  - Klik **PT** memilih PT tersebut (ditampilkan pada ringkasan "Terpilih:")
    dan membuka daftar departemennya; klik **departemen** memilih departemen
    dan membuka daftar area; klik **area** memilih area.
  - Tombol **Semua Lokasi** mengosongkan pilihan PT/departemen/area.
  - Nilai yang dikirim: `pt_id`, `department_id`, atau `area_id` (hanya satu
    aktif); parameter `area_id` dari tautan lama tetap didukung.
- Query laporan memfilter area berdasarkan hierarki: `pt_id` -> seluruh area
  di bawah PT (lewat departments/company), `department_id` -> area departemen,
  `area_id` -> area tertentu.
- Label **Area** pada popup Export juga diganti **Lokasi** ("Semua Lokasi");
  filter `pt_id`/`department_id` diteruskan sebagai input tersembunyi dan
  pemilihan area di popup diprioritaskan bila diisi.
- Berkas: `app/Http/Controllers/ReportController.php`,
  `resources/views/reports/index.blade.php`,
  `resources/views/reports/partials/_popup-export.blade.php`,
  `tests/Feature/ReportIndexRingkasanTest.php`.
- Uji: **945 test hijau, 5.077 assertion**; `php artisan view:cache` sukses.
## FILTER LANJUTAN BARU, LOKASI BERTINGKAT, DAN FILTER TANGGAL RENTANG (18/12/2026)

- **Filter Lanjutan** halaman Laporan:
  - Field **Kode Laporan** dan **Kode Alat** dihapus, diganti **Cari pekerjaan**
    (`work_description`, LIKE) di samping Teknisi; pencarian kode laporan tetap
    tersedia di kotak pencarian utama bagian atas.
  - **Tanggal Dari** dan **Tanggal Sampai** dihapus dari Filter Lanjutan.
  - **Lokasi** kini memakai dropdown bertingkat seperti halaman Asset:
    pilih **PT** -> dropdown **Departemen** muncul -> pilih departemen ->
    dropdown **Area** muncul. Nilai tetap `pt_id`, `department_id`, `area_id`;
    induk dilengkapi otomatis dari URL lama yang hanya membawa child. Lokasi
    ditempatkan tepat di bawah baris Cari pekerjaan/Teknisi.
  - Panel **Filter Lanjutan** (`<details id="filter-lanjutan">`) dapat
    di-collapse; status buka/tutup disimpan di localStorage
    (`laporan-ui:reports-filter-lanjutan`) sehingga tetap bertahan setelah
    refresh. Bila ada filter aktif, server tetap membukanya secara bawaan.
  - Nilai `work_description` diteruskan pada popup/berkas export dan ringkasan
    filter export (`ReportExportTrait`).
- **Panel tampilan terpisah dari Filter Tanggal**:
  - Switch **Reguler/Shift** (beserta grub) dan kartu **Total Pekerjaan**,
    **Continue**, **Done** berada di kartu sendiri, terpisah dari Filter Tanggal.
  - **Filter Tanggal** (`<details id="panel-filter-tanggal" data-persist-key="reports-filter-tanggal">`)
    dapat di-collapse dan statusnya disimpan di localStorage
    (`laporan-ui:reports-filter-tanggal`).
  - Filter tanggal kini berupa **rentang**: **Tanggal Dari** (`date_from`) dan
    **Tanggal Sampai** (`date_to`, opsional). Bila hanya `date_from` diisi,
    laporan mulai tanggal itu hingga seterusnya; bila keduanya diisi, dibatasi
    rentang. Navigasi harian sebelumnya/berikutnya, chip tanggal terakhir, dan
    ringkasan tanggal tunggal hanya tampil saat bukan mode rentang.
  - Filter Lanjutan membawa `date_from`/`date_to` (bukan `tanggal`) saat rentang
    aktif; mode pencarian seluruh tanggal tetap menyembunyikan panel tanggal
    seperti sebelumnya.
- Berkas: `app/Http/Controllers/ReportController.php`,
  `app/Http/Controllers/Traits/ReportExportTrait.php`,
  `resources/views/reports/index.blade.php`,
  `resources/views/reports/partials/_popup-export.blade.php`,
  `tests/Feature/ReportIndexRingkasanTest.php`,
  `tests/Feature/ReportFilterLanjutanBaruTest.php`.
- Uji: **965 test hijau, 5.418 assertion**; `php artisan view:cache` sukses.
