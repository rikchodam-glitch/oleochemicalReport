@extends('layouts.app')

@section('title', 'Management Tools')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-slate-700">Dashboard</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">Management Tools</span>
@endsection

@section('content')
<div class="space-y-4">
    @include('tools.partials._tabs')

    @if(session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    @if($errors->any())
        <x-alert type="error" title="Periksa kembali isian">
            <ul class="list-disc ml-4 space-y-0.5">
                @foreach($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
        <div class="min-w-0">
            <h2 class="text-base font-semibold text-slate-900 sm:text-lg">Dashboard Tools</h2>
            <p class="hidden text-xs text-slate-500 sm:block">Card ringkas per unit, dikelompokkan menurut Lemari dan Nomor Rak.</p>
        </div>
        @if($bolehTulis)
            <div class="grid w-full grid-cols-2 gap-1.5 sm:flex sm:w-auto sm:items-center sm:gap-2">
                <a href="{{ route('tools.checkout.index') }}"
                   class="inline-flex min-w-0 items-center justify-center gap-1.5 rounded-lg border border-teal-300 bg-teal-50 px-2 py-1.5 text-[11px] font-semibold text-teal-700 hover:bg-teal-100 sm:gap-2 sm:px-3 sm:py-2 sm:text-sm">
                    <svg class="h-3.5 w-3.5 shrink-0 sm:h-4 sm:w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    <span class="truncate">Checkout</span>
                    <span class="rounded-full bg-teal-600 px-1.5 py-0.5 text-[9px] font-bold text-white sm:text-[10px]">{{ $jumlahCheckout ?? 0 }}</span>
                </a>
                <button type="button" id="tombol-tambah-alat"
                        class="whitespace-nowrap rounded-lg bg-teal-600 px-2 py-1.5 text-[11px] font-semibold text-white hover:bg-teal-700 sm:px-4 sm:py-2 sm:text-sm">
                    Tambah Alat
                </button>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-5 gap-1 sm:gap-2">
        <div class="flex min-w-0 flex-col items-center justify-center gap-0.5 rounded-lg border border-slate-200 bg-white px-1 py-1.5 sm:flex-row sm:justify-between sm:gap-2 sm:px-3 sm:py-2">
            <span class="text-[8px] font-medium uppercase leading-none tracking-wide text-slate-500 sm:text-[10px]">Total</span>
            <span class="text-sm font-bold leading-none text-slate-900 sm:text-lg">{{ $ringkasan['total'] }}</span>
        </div>
        <div class="flex min-w-0 flex-col items-center justify-center gap-0.5 rounded-lg border border-slate-200 bg-white px-1 py-1.5 sm:flex-row sm:justify-between sm:gap-2 sm:px-3 sm:py-2">
            <span class="text-[8px] font-medium uppercase leading-none tracking-wide text-slate-500 sm:text-[10px]">Tersedia</span>
            <span class="text-sm font-bold leading-none text-green-600 sm:text-lg">{{ $ringkasan['tersedia'] }}</span>
        </div>
        <div class="flex min-w-0 flex-col items-center justify-center gap-0.5 rounded-lg border border-slate-200 bg-white px-1 py-1.5 sm:flex-row sm:justify-between sm:gap-2 sm:px-3 sm:py-2">
            <span class="text-[8px] font-medium uppercase leading-none tracking-wide text-slate-500 sm:text-[10px]">Dipakai</span>
            <span class="text-sm font-bold leading-none text-amber-600 sm:text-lg">{{ $ringkasan['dipakai'] }}</span>
        </div>
        <div class="flex min-w-0 flex-col items-center justify-center gap-0.5 rounded-lg border border-slate-200 bg-white px-1 py-1.5 sm:flex-row sm:justify-between sm:gap-2 sm:px-3 sm:py-2">
            <span class="text-[8px] font-medium uppercase leading-none tracking-wide text-slate-500 sm:text-[10px]">Rusak</span>
            <span class="text-sm font-bold leading-none text-red-600 sm:text-lg">{{ $ringkasan['rusak'] }}</span>
        </div>
        <a href="{{ route('tools.returns.index') }}" class="flex min-w-0 flex-col items-center justify-center gap-0.5 rounded-lg border border-slate-200 bg-white px-1 py-1.5 sm:flex-row sm:justify-between sm:gap-2 sm:px-3 sm:py-2">
            <span class="text-[8px] font-medium uppercase leading-none tracking-wide text-slate-500 sm:text-[10px]">Kembali</span>
            <span class="text-sm font-bold leading-none text-amber-600 sm:text-lg">{{ $ringkasan['kembali'] }}</span>
        </a>
    </div>

    @include('partials._pencarian-entitas', [
        'aksi'              => route('tools.index'),
        'saranUrl'          => route('tools.cari'),
        'idInput'           => 'toolsSearch',
        'placeholder'       => 'Cari kelompok, kode unit, lemari, atau nomor rak...',
        'kataKunci'         => $kataKunci,
        'total'             => $daftar->total(),
        'satuan'            => 'alat',
        'petunjuk'          => 'Pencarian mencakup kelompok, kode, lemari, dan nomor rak.',
        'filterTersembunyi' => array_filter([
            'lokasi' => $filter['lokasi'],
            'rak'    => $filter['rak'],
            'grup'   => $filter['grup'],
            'status' => $filter['status'],
        ]),
    ])

    @php
        $jumlahFilterAktif = count(array_filter([
            $filter['lokasi'],
            $filter['rak'],
            $filter['grup'],
            $filter['status'],
        ]));
    @endphp

    <details class="rounded-xl border border-slate-200 bg-white">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-3 py-2.5 sm:px-4">
            <span class="text-sm font-semibold text-slate-700">Filter</span>
            <span class="text-[11px] text-slate-400">
                {{ $jumlahFilterAktif > 0 ? $jumlahFilterAktif . ' aktif' : 'Lemari, rak, kelompok, status' }}
            </span>
        </summary>
        <form method="GET" action="{{ route('tools.index') }}"
              class="grid grid-cols-1 gap-2 border-t border-slate-100 p-3 sm:grid-cols-2 sm:p-4 lg:grid-cols-4">
            @if($kataKunci !== '')
                <input type="hidden" name="search" value="{{ $kataKunci }}">
            @endif
            <div>
                <label for="filter-lokasi" class="block text-[11px] font-medium text-slate-600 mb-1">Lemari</label>
                <select id="filter-lokasi" name="lokasi" onchange="this.form.requestSubmit()"
                        class="w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                    <option value="">Semua lemari</option>
                    @foreach($daftarLokasi as $lokasi)
                        <option value="{{ $lokasi->id }}" @selected((string) $filter['lokasi'] === (string) $lokasi->id)>{{ $lokasi->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-rak" class="block text-[11px] font-medium text-slate-600 mb-1">Nomor Rak</label>
                <select id="filter-rak" name="rak" onchange="this.form.requestSubmit()"
                        class="w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                    <option value="">Semua nomor rak</option>
                    @foreach($daftarRak->groupBy(fn($rak) => $rak->location?->name ?? 'Tanpa Lokasi') as $namaLokasi => $rakLokasi)
                        <optgroup label="{{ $namaLokasi }}">
                            @foreach($rakLokasi as $rak)
                                <option value="{{ $rak->id }}" @selected((string) $filter['rak'] === (string) $rak->id)>{{ $rak->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-grup" class="block text-[11px] font-medium text-slate-600 mb-1">Kelompok</label>
                <select id="filter-grup" name="grup" onchange="this.form.requestSubmit()"
                        class="w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                    <option value="">Semua kelompok</option>
                    @foreach($daftarKelompok as $kelompok)
                        <option value="{{ $kelompok->id }}" @selected((string) $filter['grup'] === (string) $kelompok->id)>{{ $kelompok->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-status" class="block text-[11px] font-medium text-slate-600 mb-1">Status</label>
                <select id="filter-status" name="status" onchange="this.form.requestSubmit()"
                        class="w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                    <option value="">Semua status</option>
                    <option value="tersedia" @selected($filter['status'] === 'tersedia')>Tersedia</option>
                    <option value="dipakai" @selected($filter['status'] === 'dipakai')>Dipakai</option>
                    <option value="rusak" @selected($filter['status'] === 'rusak')>Rusak</option>
                </select>
            </div>
            <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-4">
                <a href="{{ route('tools.index', $kataKunci !== '' ? ['search' => $kataKunci] : []) }}"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-xs text-slate-600 hover:bg-slate-50">
                    Reset filter
                </a>
                <span class="ml-auto text-[11px] text-slate-400">{{ $daftar->total() }} alat</span>
            </div>
        </form>
    </details>

    <div class="grid grid-cols-2 gap-1.5 sm:flex sm:justify-end sm:gap-2">
        <button type="button" data-collapse-all="buka"
                class="rounded-lg border border-slate-300 px-2 py-1.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-50 sm:px-3 sm:text-xs">
            Buka semua
        </button>
        <button type="button" data-collapse-all="tutup"
                class="rounded-lg border border-slate-300 px-2 py-1.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-50 sm:px-3 sm:text-xs">
            Tutup semua
        </button>
    </div>

    <div id="wadah-grup" class="space-y-4">
        @forelse($grup as $lokasi)
            <section class="space-y-2" data-grup-lokasi="{{ $lokasi['id'] }}">
                {{-- Lemari hanya pemisah; yang dapat dilipat adalah rak dan kelompok. --}}
                <div class="flex items-center gap-2 px-1">
                    <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Lemari</span>
                    <span class="text-xs font-semibold text-slate-600">{{ $lokasi['name'] }}</span>
                    <span class="h-px flex-1 bg-slate-200"></span>
                    <span class="text-[11px] text-slate-400">
                        {{ collect($lokasi['rak'])->sum(fn($rak) => collect($rak['kelompok'])->sum(fn($kelompok) => count($kelompok['tools']))) }} alat
                    </span>
                </div>

                @foreach($lokasi['rak'] as $rak)
                    <div data-grup-rak="{{ $rak['id'] }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <button type="button"
                                class="flex w-full items-center justify-between gap-2 bg-slate-50/80 px-3 py-2 text-left hover:bg-slate-100"
                                data-collapse-toggle aria-expanded="false" aria-controls="rak-{{ $rak['id'] }}">
                            <span class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                <svg data-collapse-chevron class="h-3.5 w-3.5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                                <span class="text-[10px] font-medium uppercase tracking-wide text-slate-400">No. Rak</span>
                                {{ $rak['name'] }}
                            </span>
                            <span class="text-[11px] text-slate-400">
                                {{ collect($rak['kelompok'])->sum(fn($kelompok) => count($kelompok['tools'])) }} alat
                            </span>
                        </button>

                        <div id="rak-{{ $rak['id'] }}" class="hidden p-2">
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6">
                                @foreach($rak['kelompok'] as $kelompok)
                                    @foreach($kelompok['tools'] as $alat)
                                        @include('tools.partials._kartu-ringkas', [
                                            'alat' => $alat,
                                            'mode' => 'admin',
                                            'bolehTulis' => $bolehTulis,
                                            'lokasiName' => $lokasi['name'],
                                            'rakName' => $rak['name'],
                                            'loopLokasiId' => $lokasi['id'],
                                            'loopRakId' => $rak['id'],
                                        ])
                                    @endforeach
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </section>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center">
                <p class="text-sm text-slate-500">
                    {{ $kataKunci !== '' || array_filter($filter) ? 'Tidak ada alat yang cocok dengan pencarian/filter.' : 'Belum ada lokasi/rak/alat.' }}
                </p>
                @if($bolehTulis && $kataKunci === '' && ! array_filter($filter))
                    <a href="{{ route('tools.catalog.index') }}" class="inline-block mt-3 text-sm font-semibold text-teal-700 hover:text-teal-800">
                        Buat Kelompok, Lemari, dan Rak lebih dulu
                    </a>
                @endif
            </div>
        @endforelse
    </div>

    @if($daftar->hasPages())
        <div class="bg-white rounded-xl border border-slate-200 px-4 py-3">
            {{ $daftar->links() }}
        </div>
    @endif
</div>

@if($bolehTulis)
    @include('tools.partials._modal-alat', ['daftarRak' => $daftarRak, 'daftarKelompok' => $daftarKelompok])
    @include('tools.partials._modal-pinjam', [
        'daftarTeknisi' => $daftarTeknisi,
        'daftarDepartemen' => $daftarDepartemen,
    ])
@endif
@endsection

@push('scripts')
@include('tools.partials._collapse-script')
@include('tools.partials._card-klik-script')
<script>
(function () {
    const filterLokasi = document.getElementById('filter-lokasi');
    const filterRak = document.getElementById('filter-rak');

    if (filterLokasi && filterRak) {
        filterLokasi.addEventListener('change', function () {
            filterRak.value = '';
        });
    }
})();
</script>
@endpush
