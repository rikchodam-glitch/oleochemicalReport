@extends('layouts.app')

@section('title', 'Riwayat Peminjaman Alat')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-slate-700">Dashboard</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('tools.index') }}" class="hover:text-slate-700">Management Tools</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">Riwayat</span>
@endsection

@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp
<div class="space-y-4">
    @include('tools.partials._tabs')

    @if(session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    @if($errors->any())
        <x-alert type="error" title="Periksa kembali">
            <ul class="list-disc ml-4 space-y-0.5">
                @foreach($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @php
        $adaRiwayatSelesai = $bolehTulis && $grup->flatten()->contains(fn ($pinjaman) => $pinjaman->returned_at !== null);
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Riwayat Peminjaman</h2>
            <p class="text-xs text-slate-500">Dikelompokkan berdasarkan transaksi checkout; pengembalian diperiksa tool keeper.</p>
        </div>
        @if($adaRiwayatSelesai)
            <div class="flex items-center gap-2">
                <button type="button" id="toggle-hapus-riwayat"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50"
                        title="Hapus riwayat">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"/>
                    </svg>
                    <span data-label-hapus>Hapus Riwayat</span>
                </button>
                <button type="button" id="batal-hapus-riwayat"
                        class="hidden rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                    Batal
                </button>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-2 gap-2 sm:max-w-xs">
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2">
            <p class="text-[10px] font-semibold uppercase tracking-wide text-amber-700">Tidak Lengkap</p>
            <p class="text-lg font-bold text-amber-700">{{ $jumlahTidakLengkap }}</p>
        </div>
        <div class="rounded-xl border border-red-200 bg-red-50 px-3 py-2">
            <p class="text-[10px] font-semibold uppercase tracking-wide text-red-700">Rusak</p>
            <p class="text-lg font-bold text-red-700">{{ $jumlahRusak }}</p>
        </div>
    </div>

    @include('partials._pencarian-entitas', [
        'aksi'              => route('tools.loans.index'),
        'saranUrl'          => route('tools.loans.cari'),
        'idInput'           => 'riwayatSearch',
        'placeholder'       => 'Cari kode pinjaman, alat, peminjam, atau departemen...',
        'kataKunci'         => $cari,
        'total'             => $daftar->total(),
        'satuan'            => 'transaksi',
        'petunjuk'          => 'Pencarian mencakup kode pinjaman, nama/kode alat, peminjam, departemen, dan lemari/rak.',
        'namaInput'         => 'q',
        'filterTersembunyi' => array_filter([
            'status' => $status,
            'bulan'  => $bulan,
            'tahun'  => $tahun,
            'lokasi' => request('lokasi'),
            'rak'    => request('rak'),
        ]),
    ])

    <details class="rounded-xl border border-slate-200 bg-white">
        <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <span>Filter lanjutan</span>
            <span class="text-xs font-normal text-slate-400">Status, bulan/tahun, lemari, rak</span>
        </summary>
        <form method="GET" action="{{ route('tools.loans.index') }}"
              class="border-t border-slate-100 p-3 sm:p-4 flex flex-wrap items-end gap-2">
            @if($cari !== '')
                <input type="hidden" name="q" value="{{ $cari }}">
            @endif
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                <select name="status" class="rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    <option value="semua" @selected($status === 'semua')>Semua</option>
                    <option value="aktif" @selected($status === 'aktif')>Masih dipinjam</option>
                    <option value="selesai" @selected($status === 'selesai')>Sudah dikembalikan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Bulan</label>
                <select name="bulan" onchange="if (this.value !== '' && this.form.tahun.value === '') { this.form.tahun.value = '{{ now()->year }}'; } this.form.requestSubmit()"
                        class="rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    <option value="">Semua bulan</option>
                    @foreach($namaBulan as $angka => $label)
                        <option value="{{ $angka }}" @selected((int) $bulan === $angka)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tahun</label>
                <select name="tahun" onchange="this.form.requestSubmit()"
                        class="rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    <option value="">Semua tahun</option>
                    @foreach($daftarTahun as $th)
                        <option value="{{ $th }}" @selected((int) $tahun === (int) $th)>{{ $th }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Lemari</label>
                <select name="lokasi" class="rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    <option value="">Semua lemari</option>
                    @foreach($daftarLokasi as $lokasi)
                        <option value="{{ $lokasi->id }}" @selected((string) request('lokasi') === (string) $lokasi->id)>{{ $lokasi->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Rak</label>
                <select name="rak" class="rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    <option value="">Semua rak</option>
                    @foreach($daftarRak as $rak)
                        <option value="{{ $rak->id }}" @selected((string) request('rak') === (string) $rak->id)>{{ $rak->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">Saring</button>
            <a href="{{ route('tools.loans.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
        </form>
    </details>

    <div class="space-y-3">
        @forelse($grup as $kunci => $pinjamanGrup)
            @php
                $pertama = $pinjamanGrup->first();
                $box = $pertama?->boxLoan ?? $pertama?->asalBoxLoan;
                $bisaKembali = $pinjamanGrup->contains(fn ($pinjaman) => $pinjaman->returned_at === null);
                $sudahSelesai = $box !== null && $box->returned_at !== null;
                $peminjamGrup = $box?->peminjamLabel() ?? $pertama?->peminjamLabel();
                $jenisPeminjam = ($box?->borrower_type ?? $pertama?->borrower_type) === \App\Models\ToolLoan::BORROWER_NON_TEKNISI
                    ? 'Non Teknisi'
                    : 'Teknisi';
            @endphp
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white" data-box-group>
                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-200 bg-slate-50/70 px-3 py-2.5">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ $peminjamGrup }} - {{ $jenisPeminjam }}</p>
                        <p class="text-[11px] text-slate-500">
                            · {{ $box?->borrowed_at?->format('d/m/Y H:i') ?? $pertama?->borrowed_at?->format('d/m/Y H:i') }}
                            · {{ count($pinjamanGrup) }} alat
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if($bolehTulis)
                            {{-- Bukti kembali dipertahankan khusus peminjaman
                                 Non-Teknisi lewat Checkout dan sudah
                                 selesai; bukan per alat. --}}
                            @if($box && $sudahSelesai && $box->borrower_type === \App\Models\ToolLoan::BORROWER_NON_TEKNISI)
                                <a href="{{ route('tools.loans.dokumen', $box) }}" target="_blank"
                                   class="rounded-lg border border-teal-300 bg-teal-50 px-2.5 py-1.5 text-[11px] font-semibold text-teal-700 hover:bg-teal-100">
                                    Bukti Kembali
                                </a>
                            @endif
                        @endif
                        @if($bisaKembali)
                            <label data-kembali-box-label class="flex items-center gap-1.5 text-[11px] text-slate-500">
                                <input type="checkbox" data-box-master class="rounded border-slate-300">
                                Pilih box
                            </label>
                        @endif
                    </div>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach($pinjamanGrup as $pinjaman)
                        @php
                            $warnaStatusPinjaman = $pinjaman->returned_at !== null
                                ? ($pinjaman->return_condition === \App\Models\ToolLoan::KONDISI_RUSAK
                                    ? 'bg-red-100 text-red-700'
                                    : ($pinjaman->return_condition === \App\Models\ToolLoan::KONDISI_TIDAK_LENGKAP
                                        ? 'bg-amber-100 text-amber-700'
                                        : 'bg-green-100 text-green-700'))
                                : ($pinjaman->menungguPenerimaan()
                                    ? 'bg-amber-100 text-amber-700'
                                    : 'bg-blue-100 text-blue-700');
                            $labelStatusSingkat = $pinjaman->returned_at !== null ? 'Dikembalikan' : 'Dipinjam';
                        @endphp
                        <div class="flex flex-wrap items-center gap-2 px-3 py-2.5">
                            @if($pinjaman->returned_at === null)
                                <input type="checkbox" value="{{ $pinjaman->id }}" data-box-item
                                       data-nama="{{ $pinjaman->tool_name }}"
                                       data-kode="{{ $pinjaman->tool_code }}"
                                       class="rounded border-slate-300">
                            @else
                                <span class="w-4" data-spacer-biasa></span>
                                @if($bolehTulis)
                                    <input type="checkbox" value="{{ $pinjaman->id }}" data-hapus-item
                                           class="hidden rounded border-rose-300 text-rose-600">
                                @endif
                            @endif

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $pinjaman->tool_name }} <span class="font-mono text-xs text-slate-400">{{ $pinjaman->tool_code }}</span></p>
                            </div>

                            {{-- Ringkas: hanya status berwarna; detail muncul saat diklik. --}}
                            <button type="button"
                                    class="cursor-pointer rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $warnaStatusPinjaman }}"
                                    title="Klik untuk lihat detail peminjaman"
                                    data-detail-pinjaman
                                    data-nama="{{ $pinjaman->tool_name }}"
                                    data-kode-alat="{{ $pinjaman->tool_code }}"
                                    data-kode-pinjaman="{{ $pinjaman->kode }}"
                                    data-status="{{ $pinjaman->statusLabel() }}"
                                    data-warna="{{ $warnaStatusPinjaman }}"
                                    data-tanggal-pinjam="{{ $pinjaman->borrowed_at?->format('d/m/Y H:i') ?? '-' }}"
                                    data-tanggal-kembali="{{ $pinjaman->returned_at?->format('d/m/Y H:i') ?? '-' }}"
                                    data-kondisi="{{ $pinjaman->returned_at !== null ? $pinjaman->returnConditionLabel() : '' }}"
                                    data-catatan="{{ $pinjaman->return_note ?? '' }}"
                                    data-durasi="{{ $pinjaman->durasiTeks() }}"
                                    data-lokasi="{{ ($pinjaman->tool?->rack?->location?->name ?? '-') . ' / ' . ($pinjaman->tool?->rack?->name ?? '-') }}">
                                {{ $labelStatusSingkat }}
                            </button>

                            @if($pinjaman->tool_id)
                                <a href="{{ route('alat.show', $pinjaman->tool_id) }}" class="text-[11px] font-semibold text-slate-500 hover:text-slate-800">Log</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada riwayat pada filter ini.
            </div>
        @endforelse

        @if($bolehTulis && $grup->flatten()->contains(fn ($pinjaman) => $pinjaman->returned_at === null))
            <div data-kembali-bar class="sticky bottom-2 z-20 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white/95 px-3 py-2 shadow-sm backdrop-blur">
                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" id="pilih-semua-riwayat" class="rounded border-slate-300">
                    Pilih semua alat yang masih dipinjam
                </label>
                <button type="button" id="tombol-kembalikan-terpilih" class="rounded-lg bg-teal-600 px-4 py-2 text-xs font-semibold text-white hover:bg-teal-700">
                    Kembalikan terpilih
                </button>
            </div>
        @endif

        @if($bolehTulis)
            <div data-hapus-bar class="hidden sticky bottom-2 z-30 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-rose-200 bg-rose-50/95 px-3 py-2 shadow-sm backdrop-blur">
                <label class="flex items-center gap-2 text-xs text-rose-800">
                    <input type="checkbox" id="pilih-semua-hapus" class="rounded border-rose-300 text-rose-600">
                    Pilih semua riwayat selesai
                </label>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-rose-700" data-hapus-jumlah>0 dipilih</span>
                    <button type="button" id="eksekusi-hapus-riwayat"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"/>
                        </svg>
                        Hapus Terpilih
                    </button>
                </div>
            </div>
        @endif
    </div>

    @if($bolehTulis)
        <form id="form-hapus-riwayat" method="POST" action="{{ route('tools.loans.hapus-banyak') }}" class="hidden">
            @csrf
            @method('DELETE')
            <div data-hapus-inputs></div>
        </form>
    @endif

    @if($daftar->hasPages())
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
            {{ $daftar->links() }}
        </div>
    @endif

    {{-- Popup detail peminjaman: dibuka dari badge status. --}}
    <div id="modal-detail-riwayat" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-detail-riwayat">
        <div class="fixed inset-0 bg-slate-900/50" data-tutup-detail></div>

        <div class="relative flex min-h-full items-center justify-center p-3 sm:p-6">
            <div class="w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                    <div class="min-w-0">
                        <h3 id="judul-detail-riwayat" class="text-sm font-semibold text-slate-900">Detail Peminjaman</h3>
                        <p class="truncate text-xs text-slate-500" data-detail-alat></p>
                    </div>
                    <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            aria-label="Tutup" data-tutup-detail>&times;</button>
                </div>

                <div class="space-y-2 px-4 py-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Status</span>
                        <span data-detail-status class="rounded-full px-2 py-0.5 text-[10px] font-semibold"></span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Kode Pinjaman</span>
                        <span data-detail-kode class="font-mono text-xs text-slate-700">-</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Tanggal Pinjam</span>
                        <span data-detail-pinjam class="text-slate-800">-</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Tanggal Kembali</span>
                        <span data-detail-kembali class="text-slate-800">-</span>
                    </div>
                    <div class="flex items-center justify-between gap-3" data-baris-durasi>
                        <span class="text-slate-500">Durasi</span>
                        <span data-detail-durasi class="text-slate-800">-</span>
                    </div>
                    <div class="flex items-center justify-between gap-3" data-baris-kondisi>
                        <span class="text-slate-500">Kondisi Kembali</span>
                        <span data-detail-kondisi class="font-semibold text-slate-800">-</span>
                    </div>
                    <div class="hidden" data-baris-catatan>
                        <span class="text-slate-500">Catatan</span>
                        <p data-detail-catatan class="mt-1 whitespace-pre-line rounded-lg bg-slate-50 px-2 py-1.5 text-[12px] text-slate-700"></p>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Lokasi</span>
                        <span data-detail-lokasi class="text-right text-[12px] text-slate-800">-</span>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 px-4 py-3">
                    <button type="button" class="rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-700" data-tutup-detail>Tutup</button>
                </div>
            </div>
        </div>
    </div>

    @if($bolehTulis)
        @include('tools.partials._modal-kembali')
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const tombol = document.getElementById('toggle-hapus-riwayat');
    const form = document.getElementById('form-hapus-riwayat');

    if (! tombol || ! form) {
        return;
    }

    const batal = document.getElementById('batal-hapus-riwayat');
    const bar = document.querySelector('[data-hapus-bar]');
    const barKembali = document.querySelector('[data-kembali-bar]');
    const labelTombol = tombol.querySelector('[data-label-hapus]');
    const wadahInput = form.querySelector('[data-hapus-inputs]');
    const jumlah = document.querySelector('[data-hapus-jumlah]');
    const pilihSemua = document.getElementById('pilih-semua-hapus');
    const tombolEksekusi = document.getElementById('eksekusi-hapus-riwayat');
    let modeHapus = false;

    function itemHapus() {
        return Array.from(document.querySelectorAll('[data-hapus-item]'));
    }

    function perbaruiJumlah() {
        const terpilih = itemHapus().filter(function (item) {
            return item.checked;
        }).length;

        if (jumlah) {
            jumlah.textContent = terpilih + ' dipilih';
        }

        if (pilihSemua) {
            pilihSemua.checked = itemHapus().length > 0 && terpilih === itemHapus().length;
        }
    }

    function aturMode(nyala) {
        modeHapus = nyala;

        tombol.classList.toggle('bg-rose-600', nyala);
        tombol.classList.toggle('bg-white', ! nyala);
        tombol.classList.toggle('text-white', nyala);
        tombol.classList.toggle('text-rose-600', ! nyala);
        tombol.classList.toggle('border-rose-600', nyala);
        tombol.classList.toggle('border-rose-200', ! nyala);
        labelTombol.textContent = nyala ? 'Hapus Terpilih' : 'Hapus Riwayat';

        if (batal) {
            batal.classList.toggle('hidden', ! nyala);
        }

        if (bar) {
            bar.classList.toggle('hidden', ! nyala);
        }

        if (barKembali) {
            barKembali.classList.toggle('hidden', nyala);
        }

        itemHapus().forEach(function (item) {
            item.checked = false;
            item.classList.toggle('hidden', ! nyala);
        });

        document.querySelectorAll('[data-spacer-biasa]').forEach(function (el) {
            el.classList.toggle('hidden', nyala);
        });

        document.querySelectorAll('[data-box-item]').forEach(function (el) {
            el.classList.toggle('hidden', nyala);
        });

        document.querySelectorAll('[data-kembali-box-label]').forEach(function (el) {
            el.classList.toggle('hidden', nyala);
        });

        if (pilihSemua) {
            pilihSemua.checked = false;
        }

        perbaruiJumlah();
    }

    function eksekusiHapus() {
        const dipilih = itemHapus().filter(function (item) {
            return item.checked;
        });

        if (dipilih.length === 0) {
            window.alert('Pilih minimal satu riwayat yang sudah dikembalikan.');
            return;
        }

        if (! window.confirm('Hapus ' + dipilih.length + ' riwayat yang dipilih?')) {
            return;
        }

        wadahInput.innerHTML = '';
        dipilih.forEach(function (item) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'loan_ids[]';
            input.value = item.value;
            wadahInput.appendChild(input);
        });

        form.submit();
    }

    tombol.addEventListener('click', function () {
        if (! modeHapus) {
            aturMode(true);
            return;
        }

        eksekusiHapus();
    });

    if (batal) {
        batal.addEventListener('click', function () {
            aturMode(false);
        });
    }

    if (tombolEksekusi) {
        tombolEksekusi.addEventListener('click', eksekusiHapus);
    }

    itemHapus().forEach(function (item) {
        item.addEventListener('change', perbaruiJumlah);
    });

    if (pilihSemua) {
        pilihSemua.addEventListener('change', function () {
            itemHapus().forEach(function (item) {
                item.checked = pilihSemua.checked;
            });
            perbaruiJumlah();
        });
    }
})();

(function () {
    const semua = document.getElementById('pilih-semua-riwayat');

    if (semua) {
        semua.addEventListener('change', function () {
            document.querySelectorAll('[data-box-item]').forEach(function (item) {
                if (! item.disabled) item.checked = semua.checked;
            });
            document.querySelectorAll('[data-box-master]').forEach(function (master) {
                master.checked = semua.checked;
            });
        });
    }

    document.querySelectorAll('[data-box-master]').forEach(function (master) {
        master.addEventListener('change', function () {
            const grup = master.closest('[data-box-group]');
            if (! grup) return;
            grup.querySelectorAll('[data-box-item]').forEach(function (item) {
                if (! item.disabled) item.checked = master.checked;
            });
        });
    });

    const tombolKembali = document.getElementById('tombol-kembalikan-terpilih');

    if (tombolKembali) {
        tombolKembali.addEventListener('click', function () {
            const items = Array.from(document.querySelectorAll('[data-box-item]:checked')).map(function (item) {
                return {
                    id: item.value,
                    nama: item.dataset.nama || '',
                    kode: item.dataset.kode || '',
                };
            });

            if (items.length === 0) {
                window.alert('Pilih minimal satu alat yang masih dipinjam.');
                return;
            }

            if (typeof window.bukaModalKembali === 'function') {
                window.bukaModalKembali(items);
            }
        });
    }
})();

(function () {
    const modal = document.getElementById('modal-detail-riwayat');

    if (! modal) {
        return;
    }

    const isi = {
        alat: modal.querySelector('[data-detail-alat]'),
        status: modal.querySelector('[data-detail-status]'),
        kode: modal.querySelector('[data-detail-kode]'),
        pinjam: modal.querySelector('[data-detail-pinjam]'),
        kembali: modal.querySelector('[data-detail-kembali]'),
        durasi: modal.querySelector('[data-detail-durasi]'),
        kondisi: modal.querySelector('[data-detail-kondisi]'),
        catatan: modal.querySelector('[data-detail-catatan]'),
        lokasi: modal.querySelector('[data-detail-lokasi]'),
    };
    const barisDurasi = modal.querySelector('[data-baris-durasi]');
    const barisKondisi = modal.querySelector('[data-baris-kondisi]');
    const barisCatatan = modal.querySelector('[data-baris-catatan]');

    /**
     * Tutup popup detail peminjaman.
     *
     * @return {void}
     */
    function tutup() {
        modal.classList.add('hidden');
    }

    /**
     * Buka popup detail peminjaman dari badge status yang diklik.
     *
     * @param  {HTMLElement} tombol Tombol badge status
     * @return {void}
     */
    function buka(tombol) {
        const data = tombol.dataset;

        isi.alat.textContent = (data.nama || '') + (data.kodeAlat ? ' (' + data.kodeAlat + ')' : '');
        isi.status.textContent = data.status || '-';
        isi.status.className = 'rounded-full px-2 py-0.5 text-[10px] font-semibold ' + (data.warna || 'bg-slate-100 text-slate-700');
        isi.kode.textContent = data.kodePinjaman || '-';
        isi.pinjam.textContent = data.tanggalPinjam || '-';
        isi.kembali.textContent = data.tanggalKembali || '-';
        isi.durasi.textContent = data.durasi || '-';
        barisDurasi.classList.toggle('hidden', ! data.durasi);

        isi.kondisi.textContent = data.kondisi || '-';
        barisKondisi.classList.toggle('hidden', ! data.kondisi);

        const catatan = data.catatan || '';
        isi.catatan.textContent = catatan;
        barisCatatan.classList.toggle('hidden', catatan === '');

        isi.lokasi.textContent = data.lokasi || '-';
        modal.classList.remove('hidden');
    }

    document.querySelectorAll('[data-detail-pinjaman]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            buka(tombol);
        });
    });

    modal.querySelectorAll('[data-tutup-detail]').forEach(function (tombol) {
        tombol.addEventListener('click', tutup);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && ! modal.classList.contains('hidden')) {
            tutup();
        }
    });
})();
</script>
@endpush
