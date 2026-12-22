<style>
    .alat-foto-checker {
        background-color: #f8fafc;
        background-image:
            linear-gradient(45deg, #e2e8f0 25%, transparent 25%),
            linear-gradient(-45deg, #e2e8f0 25%, transparent 25%),
            linear-gradient(45deg, transparent 75%, #e2e8f0 75%),
            linear-gradient(-45deg, transparent 75%, #e2e8f0 75%);
        background-size: 16px 16px;
        background-position: 0 0, 0 8px, 8px -8px, -8px 0;
    }
    .alat-foto-toggle-aktif {
        background-color: #f0fdfa;
        border-color: #5eead4;
        color: #0f766e;
    }
</style>

<div id="modal-alat" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-modal-alat">
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-modal-alat></div>

    <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
        <div data-panel-alat class="w-full max-w-2xl my-2 sm:my-6 overflow-y-auto overscroll-contain rounded-xl border border-slate-200 bg-white shadow-xl max-h-[calc(100vh-1.5rem)] sm:max-h-[calc(100vh-3rem)]">
            <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
                <h3 id="judul-modal-alat" class="text-sm font-semibold text-slate-900">Tambah Alat</h3>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-modal-alat>&times;</button>
            </div>

        <form id="form-alat" method="POST" action="{{ route('tools.items.store') }}" enctype="multipart/form-data" class="p-4 space-y-3">
            @csrf
            <input type="hidden" name="_method" id="alat-method" value="">
            <input type="hidden" name="kembali"
                   value="{{ request()->routeIs('tools.index') ? request()->getRequestUri() : route('tools.index') }}">

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Rak penyimpanan</label>
                <select name="tool_rack_id" id="alat-rack" required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    @forelse(($daftarRak ?? collect())->groupBy(fn ($rak) => $rak->location?->name ?? 'Tanpa Lokasi') as $namaLokasi => $rakLokasi)
                        <optgroup label="{{ $namaLokasi }}">
                            @foreach($rakLokasi as $rak)
                                <option value="{{ $rak->id }}" data-rak-id="{{ $rak->id }}" @selected((string) old('tool_rack_id') === (string) $rak->id)>{{ $rak->name }}</option>
                            @endforeach
                        </optgroup>
                    @empty
                        <option value="">Belum ada rak</option>
                    @endforelse
                </select>
                @if(($daftarRak ?? collect())->isEmpty())
                    <p class="text-[11px] text-amber-700 mt-1">Buat Lemari dan Rak lebih dulu di Setting.</p>
                @endif
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Kelompok alat</label>
                <select name="tool_group_id" id="alat-kelompok" required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    @forelse(($daftarKelompok ?? collect()) as $kelompok)
                        <option value="{{ $kelompok->id }}" @selected((string) old('tool_group_id') === (string) $kelompok->id)>{{ $kelompok->name }}</option>
                    @empty
                        <option value="">Belum ada kelompok</option>
                    @endforelse
                </select>
                @if(($daftarKelompok ?? collect())->isEmpty())
                    <p class="text-[11px] text-amber-700 mt-1">Buat kelompok lebih dulu di Setting.</p>
                @endif
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Nama alat</label>
                <input type="text" name="name" id="alat-nama" maxlength="150" required value="{{ old('name') }}"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                       placeholder="Contoh: Bor Batrai 18V">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Kode unit</label>
                <input type="text" name="code" id="alat-kode" maxlength="50" required
                       class="w-full rounded-lg border-slate-300 text-sm uppercase focus:border-teal-500 focus:ring-teal-500"
                       value="{{ old('code', 'EPE-MTC-') }}"
                       placeholder="EPE-MTC-001">
                <p class="mt-1 text-[11px] text-slate-400">
                    Prefix <span class="font-mono font-semibold text-slate-600">EPE-MTC-</span> otomatis; isi bagian belakangnya saja.
                </p>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                <select name="status" id="alat-status"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    <option value="tersedia" @selected(old('status', 'tersedia') === 'tersedia')>Tersedia</option>
                    <option value="tidak_lengkap" @selected(old('status') === 'tidak_lengkap')>Tidak Lengkap</option>
                    <option value="rusak" @selected(old('status') === 'rusak')>Rusak</option>
                </select>
                <p id="alat-status-catatan" class="hidden text-[11px] text-amber-700 mt-1">
                    Alat sedang dipinjam; status mengikuti transaksi.
                </p>
            </div>

            <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Foto alat</label>
                    <input type="file" name="photo" id="alat-foto-input" accept="image/*"
                           class="w-full text-xs rounded-lg border border-slate-300 px-2 py-1.5">
                    <p class="mt-1 text-[11px] text-slate-400">
                        Pilih foto lalu atur zoom, kemiringan/rotasi, dan simetri. Seret gambar di kotak pratinjau untuk menggeser posisi.
                    </p>
                </div>

                <div id="alat-foto-editor" class="hidden space-y-3 border-t border-slate-200 pt-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-slate-700">Pratinjau &amp; acuan simetri</p>
                        <button type="button" id="alat-foto-reset-transform"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-50">
                            Reset Transformasi
                        </button>
                    </div>

                    <div class="flex justify-center">
                        <div id="alat-foto-preview-box"
                             class="alat-foto-checker relative mx-auto max-w-full overflow-hidden rounded-lg border border-slate-300"
                             style="width: 320px; aspect-ratio: 4 / 3;">
                            <canvas id="alat-foto-canvas" class="absolute inset-0 block h-full w-full"
                                    style="cursor: grab; touch-action: none;"
                                    aria-label="Pratinjau foto alat"></canvas>
                            <div id="alat-foto-guide" class="pointer-events-none absolute inset-0">
                                <div class="absolute inset-y-0 border-l border-teal-500/60" style="left: 50%;"></div>
                                <div class="absolute inset-x-0 border-t border-teal-500/60" style="top: 50%;"></div>
                                <div class="absolute inset-y-0 border-l border-teal-400/30" style="left: 33.333%;"></div>
                                <div class="absolute inset-y-0 border-l border-teal-400/30" style="left: 66.666%;"></div>
                                <div class="absolute inset-x-0 border-t border-teal-400/30" style="top: 33.333%;"></div>
                                <div class="absolute inset-x-0 border-t border-teal-400/30" style="top: 66.666%;"></div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div>
                            <label for="alat-foto-zoom" class="flex items-center justify-between text-[11px] font-medium text-slate-600">
                                <span>Zoom</span>
                                <span id="alat-foto-zoom-label" class="font-semibold text-slate-700">100%</span>
                            </label>
                            <input type="range" id="alat-foto-zoom" min="0.5" max="3" step="0.01" value="1"
                                   class="mt-1 w-full accent-teal-600">
                        </div>
                        <div>
                            <label for="alat-foto-rotasi" class="flex items-center justify-between text-[11px] font-medium text-slate-600">
                                <span>Kemiringan / Rotasi</span>
                                <span id="alat-foto-rotasi-label" class="font-semibold text-slate-700">0&deg;</span>
                            </label>
                            <input type="range" id="alat-foto-rotasi" min="-180" max="180" step="0.5" value="0"
                                   class="mt-1 w-full accent-teal-600">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" id="alat-foto-putar-kiri"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-50">
                            Putar -90&deg;
                        </button>
                        <button type="button" id="alat-foto-putar-kanan"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-50">
                            Putar +90&deg;
                        </button>
                        <button type="button" id="alat-foto-flip-h"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-50">
                            Cermin Horizontal
                        </button>
                        <button type="button" id="alat-foto-flip-v"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-50">
                            Cermin Vertikal
                        </button>
                        <label class="ml-auto flex cursor-pointer items-center gap-1.5 text-[11px] text-slate-600">
                            <input type="checkbox" id="alat-foto-panduan" checked
                                   class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                            Panduan simetri
                        </label>
                    </div>

                    <p class="text-[11px] text-slate-400">
                        Garis bantu tengah dan sepertiga menjadi acuan agar foto sejajar/simetris. Seret foto untuk menggeser.
                    </p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Deskripsi</label>
                <textarea name="note" id="alat-catatan" rows="2" maxlength="2000"
                          placeholder="Deskripsi alat untuk memudahkan pencarian..."
                          class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">{{ old('note') }}</textarea>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-600">Kelengkapan</label>
                        <p class="text-[11px] text-slate-400">Daftar komponen alat; isi kondisi dan keterangan bila ada yang tidak lengkap/tidak tersedia. Baris dapat ditambah atau dihapus tanpa batas.</p>
                    </div>
                    <button type="button" id="tombol-tambah-kelengkapan"
                            class="rounded-lg border border-teal-300 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-teal-700 hover:bg-teal-50">
                        + Tambah Komponen
                    </button>
                </div>
                <div id="daftar-kelengkapan-alat" class="mt-2 space-y-2"></div>
                <p id="kelengkapan-kosong" class="mt-2 text-[11px] text-slate-400">Belum ada kelengkapan.</p>
            </div>

            <template id="template-kelengkapan-alat">
                <div class="space-y-2 rounded-lg border border-slate-200 bg-white p-2" data-baris-kelengkapan>
                    <div class="flex items-center gap-2">
                        <input type="text" name="kelengkapan[]" maxlength="150" placeholder="Nama komponen, contoh: Mata bor"
                               class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                        <button type="button" data-hapus-kelengkapan
                                class="rounded-lg border border-rose-300 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                            Hapus
                        </button>
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-[10rem_1fr]">
                        <select name="kelengkapan_kondisi[]" data-kondisi-kelengkapan
                                class="w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                            <option value="lengkap">Lengkap</option>
                            <option value="tidak_lengkap">Tidak Lengkap</option>
                            <option value="tidak_tersedia">Tidak Tersedia</option>
                        </select>
                        <input type="text" name="kelengkapan_keterangan[]" data-keterangan-kelengkapan maxlength="500"
                               placeholder="Keterangan (default otomatis bila Tidak Lengkap/Tidak Tersedia)"
                               class="w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                    </div>
                </div>
            </template>

            <label id="bungkus-hapus-foto" class="hidden items-center gap-2 text-xs text-rose-700">
                <input type="checkbox" name="hapus_foto" value="1" class="rounded border-slate-300">
                Hapus foto lama
            </label>

            <div class="sticky bottom-0 z-10 -mx-4 -mb-4 mt-1 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-white px-4 py-3">
                <button type="button" class="px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-600 hover:bg-slate-50" data-tutup-modal-alat>
                    Batal
                </button>
                <button type="submit" name="aksi" value="tambah" id="tombol-simpan-tambah"
                        class="px-3 py-2 rounded-lg border border-teal-300 bg-teal-50 text-sm font-semibold text-teal-700 hover:bg-teal-100">
                    Tambah
                </button>
                <button type="submit" name="aksi" value="simpan"
                        class="px-4 py-2 rounded-lg bg-teal-600 text-sm font-semibold text-white hover:bg-teal-700">
                    Simpan
                </button>
            </div>
        </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modal-alat');
    const panel = modal ? modal.querySelector('[data-panel-alat]') : null;
    const form = document.getElementById('form-alat');
    const judul = document.getElementById('judul-modal-alat');
    const method = document.getElementById('alat-method');
    const rack = document.getElementById('alat-rack');
    const kelompok = document.getElementById('alat-kelompok');
    const nama = document.getElementById('alat-nama');
    const kode = document.getElementById('alat-kode');
    const status = document.getElementById('alat-status');
    const catatan = document.getElementById('alat-catatan');
    const hapusFoto = document.getElementById('bungkus-hapus-foto');
    const catatanStatus = document.getElementById('alat-status-catatan');
    const tombolTambah = document.getElementById('tombol-simpan-tambah');
    const wadahKelengkapan = document.getElementById('daftar-kelengkapan-alat');
    const templateKelengkapan = document.getElementById('template-kelengkapan-alat');
    const tombolTambahKelengkapan = document.getElementById('tombol-tambah-kelengkapan');
    const pesanKelengkapanKosong = document.getElementById('kelengkapan-kosong');
    const PREFIX_KODE = 'EPE-MTC-';
    let mode = 'create';

    if (!modal || !form) return;

    function perbaruiKelengkapanKosong() {
        if (!wadahKelengkapan || !pesanKelengkapanKosong) return;
        pesanKelengkapanKosong.classList.toggle(
            'hidden',
            wadahKelengkapan.querySelectorAll('[data-baris-kelengkapan]').length > 0
        );
    }

    const KETERANGAN_BAWAAN_KELENGKAPAN = {
        tidak_lengkap: 'barang tidak utuh',
        tidak_tersedia: 'barang tidak ditemukan',
    };

    function tambahBarisKelengkapan(nilai) {
        if (!wadahKelengkapan || !templateKelengkapan) return;

        const data = typeof nilai === 'string'
            ? { nama: nilai, kondisi: 'lengkap', keterangan: '' }
            : (nilai && typeof nilai === 'object' ? nilai : {});
        const baris = templateKelengkapan.content.firstElementChild.cloneNode(true);
        const input = baris.querySelector('input[name="kelengkapan[]"]');

        if (input) {
            input.value = data.nama || data.name || '';
        }

        const pilihKondisi = baris.querySelector('[data-kondisi-kelengkapan]');
        const inputKeterangan = baris.querySelector('[data-keterangan-kelengkapan]');

        if (pilihKondisi) {
            const kondisi = data.kondisi || data.status || 'lengkap';
            pilihKondisi.value = ['lengkap', 'tidak_lengkap', 'tidak_tersedia'].includes(kondisi) ? kondisi : 'lengkap';
        }

        if (inputKeterangan) {
            inputKeterangan.value = data.keterangan || '';
        }

        if (pilihKondisi && inputKeterangan) {
            pilihKondisi.addEventListener('change', function () {
                const kondisi = pilihKondisi.value;
                const teks = inputKeterangan.value.trim();
                const semuaDefault = Object.values(KETERANGAN_BAWAAN_KELENGKAPAN);

                if (kondisi === 'lengkap') {
                    inputKeterangan.value = '';
                } else if (teks === '' || semuaDefault.includes(teks)) {
                    inputKeterangan.value = KETERANGAN_BAWAAN_KELENGKAPAN[kondisi] || '';
                }
            });
        }

        const hapus = baris.querySelector('[data-hapus-kelengkapan]');

        if (hapus) {
            hapus.addEventListener('click', function () {
                baris.remove();
                perbaruiKelengkapanKosong();
            });
        }

        wadahKelengkapan.appendChild(baris);
        perbaruiKelengkapanKosong();
    }

    function aturKelengkapan(daftar) {
        if (!wadahKelengkapan) return;

        wadahKelengkapan.innerHTML = '';
        (Array.isArray(daftar) ? daftar : []).forEach(function (nilai) {
            tambahBarisKelengkapan(nilai);
        });
        perbaruiKelengkapanKosong();
    }

    if (tombolTambahKelengkapan) {
        tombolTambahKelengkapan.addEventListener('click', function () {
            tambahBarisKelengkapan('');

            const inputs = wadahKelengkapan ? wadahKelengkapan.querySelectorAll('input[name="kelengkapan[]"]') : [];

            if (inputs.length > 0) {
                inputs[inputs.length - 1].focus();
            }
        });
    }

    const fileFoto = document.getElementById('alat-foto-input');
    const editorFoto = document.getElementById('alat-foto-editor');
    const kanvas = document.getElementById('alat-foto-canvas');
    const kotakPratinjau = document.getElementById('alat-foto-preview-box');
    const panduanFoto = document.getElementById('alat-foto-guide');
    const cekPanduanFoto = document.getElementById('alat-foto-panduan');
    const inputZoom = document.getElementById('alat-foto-zoom');
    const labelZoom = document.getElementById('alat-foto-zoom-label');
    const inputRotasi = document.getElementById('alat-foto-rotasi');
    const labelRotasi = document.getElementById('alat-foto-rotasi-label');
    const tombolPutarKiri = document.getElementById('alat-foto-putar-kiri');
    const tombolPutarKanan = document.getElementById('alat-foto-putar-kanan');
    const tombolFlipH = document.getElementById('alat-foto-flip-h');
    const tombolFlipV = document.getElementById('alat-foto-flip-v');
    const tombolResetTransform = document.getElementById('alat-foto-reset-transform');
    const cekHapusFoto = hapusFoto ? hapusFoto.querySelector('input[name="hapus_foto"]') : null;
    const konteksKanvas = kanvas ? kanvas.getContext('2d') : null;

    let gambar = null;
    let zoomFoto = 1;
    let sudutFoto = 0;
    let flipH = false;
    let flipV = false;
    let geserX = 0;
    let geserY = 0;
    let adaPerubahanFoto = false;
    let tokenMuat = 0;
    let sedangKirim = false;
    let sedangSeret = false;
    let seretX = 0;
    let seretY = 0;

    function kodeDenganPrefix() {
        let nilai = (kode.value || '').toUpperCase().replace(/\s+/g, '');

        if (! nilai.startsWith(PREFIX_KODE)) {
            nilai = PREFIX_KODE + nilai;
        }

        kode.value = nilai;

        if (nilai === PREFIX_KODE) {
            kode.setCustomValidity('Isi bagian belakang kode unit.');
        } else {
            kode.setCustomValidity('');
        }
    }

    function gambarUlang() {
        if (! kanvas || ! konteksKanvas || ! gambar) {
            return;
        }

        const ctx = konteksKanvas;
        const skalaGambar = Math.min(
            kanvas.width / gambar.naturalWidth,
            kanvas.height / gambar.naturalHeight
        );

        ctx.save();
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.clearRect(0, 0, kanvas.width, kanvas.height);
        ctx.translate(kanvas.width / 2 + geserX, kanvas.height / 2 + geserY);
        ctx.rotate(sudutFoto * Math.PI / 180);
        ctx.scale(
            (flipH ? -1 : 1) * zoomFoto * skalaGambar,
            (flipV ? -1 : 1) * zoomFoto * skalaGambar
        );
        ctx.drawImage(gambar, -gambar.naturalWidth / 2, -gambar.naturalHeight / 2);
        ctx.restore();
    }

    function perbaruiKontrolFoto() {
        if (inputZoom) inputZoom.value = zoomFoto;
        if (inputRotasi) inputRotasi.value = sudutFoto;
        if (labelZoom) labelZoom.textContent = Math.round(zoomFoto * 100) + '%';
        if (labelRotasi) labelRotasi.textContent = (Math.round(sudutFoto * 10) / 10) + '\u00B0';
        if (tombolFlipH) tombolFlipH.classList.toggle('alat-foto-toggle-aktif', flipH);
        if (tombolFlipV) tombolFlipV.classList.toggle('alat-foto-toggle-aktif', flipV);
    }

    function tandaiBerubahFoto() {
        adaPerubahanFoto = true;
        gambarUlang();
        perbaruiKontrolFoto();
    }

    function resetTransformasi(tandai) {
        zoomFoto = 1;
        sudutFoto = 0;
        flipH = false;
        flipV = false;
        geserX = 0;
        geserY = 0;
        perbaruiKontrolFoto();
        gambarUlang();

        if (tandai) {
            adaPerubahanFoto = true;
        }
    }

    function aturSudut(nilai) {
        sudutFoto = ((nilai + 180) % 360 + 360) % 360 - 180;
        tandaiBerubahFoto();
    }

    function bersihkanEditorFoto(resetInput) {
        tokenMuat++;
        gambar = null;
        adaPerubahanFoto = false;
        resetTransformasi(false);
        if (editorFoto) editorFoto.classList.add('hidden');
        if (resetInput && fileFoto) fileFoto.value = '';
    }

    function tampilkanEditorFoto(url, tandaiBaru) {
        if (! kanvas || ! kotakPratinjau || ! editorFoto) {
            return;
        }

        const token = ++tokenMuat;
        const img = new Image();

        img.onload = function () {
            if (token !== tokenMuat) {
                return;
            }

            gambar = img;

            const sisiMaks = 1600;
            const skala = Math.min(1, sisiMaks / Math.max(img.naturalWidth, img.naturalHeight));
            kanvas.width = Math.max(1, Math.round(img.naturalWidth * skala));
            kanvas.height = Math.max(1, Math.round(img.naturalHeight * skala));

            const rasio = img.naturalWidth / img.naturalHeight;
            kotakPratinjau.style.aspectRatio = img.naturalWidth + ' / ' + img.naturalHeight;
            kotakPratinjau.style.width = Math.max(120, Math.min(420, 320 * rasio)) + 'px';

            editorFoto.classList.remove('hidden');
            resetTransformasi(false);
            adaPerubahanFoto = !! tandaiBaru;

            if (url.indexOf('blob:') === 0) {
                URL.revokeObjectURL(url);
            }
        };

        img.onerror = function () {
            if (token !== tokenMuat) {
                return;
            }

            editorFoto.classList.add('hidden');
            gambar = null;
            adaPerubahanFoto = false;

            if (url.indexOf('blob:') === 0) {
                URL.revokeObjectURL(url);
            }
        };

        img.src = url;
    }

    function aturPanduanFoto() {
        if (! panduanFoto || ! cekPanduanFoto) {
            return;
        }

        panduanFoto.classList.toggle('hidden', ! cekPanduanFoto.checked);
    }

    function buka() {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        if (panel) panel.scrollTop = 0;
    }

    function tutup() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function siapkanTambah(pertahankan) {
        form.action = '{{ route('tools.items.store') }}';
        method.value = '';
        judul.textContent = 'Tambah Alat';
        mode = 'create';
        if (tombolTambah) tombolTambah.classList.remove('hidden');
        kode.value = PREFIX_KODE;
        kode.setCustomValidity('');

        if (! pertahankan) {
            nama.value = '';
            status.value = 'tersedia';
            catatan.value = '';
        }

        status.disabled = false;
        hapusFoto.classList.add('hidden');
        hapusFoto.classList.remove('flex');
        aturKelengkapan([]);

        if (cekHapusFoto) cekHapusFoto.checked = false;

        bersihkanEditorFoto(true);
        catatanStatus.classList.add('hidden');
        buka();

        setTimeout(function () {
            kode.focus();
            kode.setSelectionRange(kode.value.length, kode.value.length);
        }, 50);
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && ! modal.classList.contains('hidden')) {
            tutup();
        }
    });

    document.querySelectorAll('[data-tutup-modal-alat]').forEach(function (el) {
        el.addEventListener('click', tutup);
    });

    kode.addEventListener('blur', function () {
        if (mode === 'create') kodeDenganPrefix();
    });

    kode.addEventListener('input', function () {
        if (mode === 'create') kode.setCustomValidity('');
    });

    if (fileFoto) {
        fileFoto.addEventListener('change', function () {
            const file = fileFoto.files && fileFoto.files[0];

            if (! file) {
                return;
            }

            if (file.type && file.type.indexOf('image/') !== 0) {
                return;
            }

            tampilkanEditorFoto(URL.createObjectURL(file), true);
        });
    }

    if (cekPanduanFoto) {
        cekPanduanFoto.addEventListener('change', aturPanduanFoto);
    }

    if (inputZoom) {
        inputZoom.addEventListener('input', function () {
            zoomFoto = parseFloat(inputZoom.value) || 1;
            tandaiBerubahFoto();
        });
    }

    if (inputRotasi) {
        inputRotasi.addEventListener('input', function () {
            sudutFoto = parseFloat(inputRotasi.value) || 0;
            tandaiBerubahFoto();
        });
    }

    if (tombolPutarKiri) {
        tombolPutarKiri.addEventListener('click', function () {
            aturSudut(sudutFoto - 90);
        });
    }

    if (tombolPutarKanan) {
        tombolPutarKanan.addEventListener('click', function () {
            aturSudut(sudutFoto + 90);
        });
    }

    if (tombolFlipH) {
        tombolFlipH.addEventListener('click', function () {
            flipH = ! flipH;
            tandaiBerubahFoto();
        });
    }

    if (tombolFlipV) {
        tombolFlipV.addEventListener('click', function () {
            flipV = ! flipV;
            tandaiBerubahFoto();
        });
    }

    if (tombolResetTransform) {
        tombolResetTransform.addEventListener('click', function () {
            resetTransformasi(true);
        });
    }

    if (kanvas) {
        kanvas.addEventListener('pointerdown', function (event) {
            if (! gambar) {
                return;
            }

            sedangSeret = true;
            seretX = event.clientX;
            seretY = event.clientY;
            kanvas.style.cursor = 'grabbing';

            try {
                kanvas.setPointerCapture(event.pointerId);
            } catch (galat) {
                // Pointer capture tidak tersedia; seret tetap berjalan.
            }
        });

        kanvas.addEventListener('pointermove', function (event) {
            if (! sedangSeret) {
                return;
            }

            const skalaLayar = (kanvas.width || 1) / (kanvas.clientWidth || 1);
            geserX += (event.clientX - seretX) * skalaLayar;
            geserY += (event.clientY - seretY) * skalaLayar;
            seretX = event.clientX;
            seretY = event.clientY;
            tandaiBerubahFoto();
        });

        ['pointerup', 'pointercancel'].forEach(function (namaKejadian) {
            kanvas.addEventListener(namaKejadian, function (event) {
                if (! sedangSeret) {
                    return;
                }

                sedangSeret = false;
                kanvas.style.cursor = 'grab';

                try {
                    kanvas.releasePointerCapture(event.pointerId);
                } catch (galat) {
                    // Abaikan bila pointer capture sudah lepas.
                }
            });
        });
    }

    function kanvasKeBlob(tipe, kualitas) {
        return new Promise(function (resolve) {
            kanvas.toBlob(function (blob) {
                resolve(blob);
            }, tipe, kualitas);
        });
    }

    async function siapkanFileFotoHasil() {
        gambarUlang();

        let blob = await kanvasKeBlob('image/webp', 0.92);
        let ekstensi = 'webp';

        if (! blob) {
            blob = await kanvasKeBlob('image/png');
            ekstensi = 'png';
        }

        if (! blob) {
            return false;
        }

        if (blob.type && blob.type.indexOf('webp') === -1) {
            ekstensi = blob.type.indexOf('png') !== -1 ? 'png' : 'webp';
        }

        const file = new File([blob], 'alat-diedit.' + ekstensi, {
            type: blob.type || 'image/webp',
        });

        try {
            const pemindah = new DataTransfer();
            pemindah.items.add(file);
            fileFoto.files = pemindah.files;

            return true;
        } catch (galat) {
            return false;
        }
    }

    form.addEventListener('submit', async function (event) {
        if (mode === 'create') kodeDenganPrefix();

        if (sedangKirim) {
            event.preventDefault();

            return;
        }

        const hapusDicetik = cekHapusFoto && cekHapusFoto.checked;
        const adaFileBaru = fileFoto && fileFoto.files && fileFoto.files.length > 0;
        const perluEkspor = gambar !== null
            && adaPerubahanFoto
            && ! (hapusDicetik && ! adaFileBaru);

        if (! perluEkspor) {
            return;
        }

        event.preventDefault();
        sedangKirim = true;

        const aksi = event.submitter && event.submitter.name === 'aksi' ? event.submitter.value : '';
        const berhasil = await siapkanFileFotoHasil();

        if (! berhasil) {
            sedangKirim = false;
            window.alert('Gagal menyiapkan foto hasil edit. Silakan coba lagi.');
            return;
        }

        if (aksi !== '') {
            let inputAksi = form.querySelector('input[data-aksi-kirim]');

            if (! inputAksi) {
                inputAksi = document.createElement('input');
                inputAksi.type = 'hidden';
                inputAksi.dataset.aksiKirim = '1';
                form.appendChild(inputAksi);
            }

            inputAksi.name = 'aksi';
            inputAksi.value = aksi;
        }

        form.submit();
    });

    const tambah = document.getElementById('tombol-tambah-alat');

    if (tambah) {
        tambah.addEventListener('click', function () {
            siapkanTambah(false);
        });
    }

    // Setelah tombol "Tambah" menyimpan alat, form dibuka kembali oleh server
    // dengan rak, kelompok, dan nama yang sama; kode unit kembali ke prefix.
    if ({{ session('buka_modal_alat') ? 'true' : 'false' }}) {
        siapkanTambah(true);
    }

    document.querySelectorAll('.tombol-edit-alat').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            mode = 'edit';
            if (tombolTambah) tombolTambah.classList.add('hidden');
            kode.setCustomValidity('');
            form.action = '{{ url('tools/alat') }}/' + tombol.dataset.id;
            method.value = 'PUT';
            judul.textContent = 'Edit Alat';
            rack.value = tombol.dataset.rak;
            kelompok.value = tombol.dataset.grup;
            nama.value = tombol.dataset.nama || '';
            kode.value = tombol.dataset.kode;
            catatan.value = tombol.dataset.catatan || '';

            let daftarKelengkapan = [];

            try {
                daftarKelengkapan = JSON.parse(tombol.dataset.kelengkapan || '[]');
            } catch (galat) {
                daftarKelengkapan = [];
            }

            aturKelengkapan(daftarKelengkapan);

            const sedangDipinjam = tombol.dataset.status === 'dipakai';
            status.value = sedangDipinjam ? 'tersedia' : tombol.dataset.status;
            status.disabled = sedangDipinjam;
            catatanStatus.classList.toggle('hidden', !sedangDipinjam);

            const adaFoto = tombol.dataset.adaFoto === '1';
            hapusFoto.classList.toggle('hidden', !adaFoto);
            hapusFoto.classList.toggle('flex', adaFoto);
            if (cekHapusFoto) cekHapusFoto.checked = false;

            bersihkanEditorFoto(true);

            const fotoUrl = tombol.dataset.fotoUrl || '';

            if (adaFoto && fotoUrl !== '') {
                tampilkanEditorFoto(fotoUrl, false);
            }

            buka();
        });
    });
})();
</script>
@endpush
