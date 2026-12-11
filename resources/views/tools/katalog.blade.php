@extends('layouts.app')

@section('title', 'Setting')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-slate-700">Dashboard</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('tools.index') }}" class="hover:text-slate-700">Management Tools</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">Setting</span>
@endsection

@section('content')
<div class="space-y-4">
    @include('tools.partials._tabs')
    @include('tools.partials._tabs-setting')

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

    <div class="grid grid-cols-1 gap-3 sm:max-w-[12rem]">
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Total Alat</p>
            <p class="mt-0.5 text-xl font-bold text-slate-900">{{ $totalAlat }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-5">
        <section class="rounded-xl border border-slate-200 bg-white xl:col-span-2">
            <div class="border-b border-slate-200 px-4 py-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-slate-900">Kelompok</h2>
                    @if($bolehTulis)
                        <button type="button" data-buka-kelompok
                                class="rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-700">
                            Tambah Kelompok
                        </button>
                    @endif
                </div>
                <input type="search" id="cari-kelompok" placeholder="Cari kelompok..."
                       class="mt-2 w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($daftarKelompok as $kelompok)
                    <details data-kelompok-card
                             data-cari-kelompok="{{ strtolower($kelompok->name . ' ' . $kelompok->tools->pluck('name')->implode(' ') . ' ' . $kelompok->tools->pluck('code')->implode(' ')) }}"
                             class="group">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $kelompok->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $kelompok->tools_count }} unit · klik untuk lihat alat</p>
                            </div>
                            <span class="text-xs font-semibold text-slate-400 group-open:rotate-90">›</span>
                        </summary>
                        <div class="border-t border-slate-100 bg-slate-50/40 p-3">
                            <div class="mb-2 flex justify-end">
                                <a href="{{ route('tools.groups.show', $kelompok) }}"
                                   class="text-xs font-semibold text-blue-600 hover:text-blue-700">Detail / Edit</a>
                            </div>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                @forelse($kelompok->tools as $alat)
                                    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                                        <div class="aspect-[4/3] bg-slate-100">
                                            @include('tools.partials._foto-alat', [
                                                'fotoUrl' => $alat->foto_url,
                                                'alt'     => $alat->name,
                                            ])
                                        </div>
                                        <div class="p-2">
                                            <p class="truncate text-[11px] font-semibold text-slate-800">{{ $alat->name }}</p>
                                            <p class="font-mono text-[10px] text-slate-400">{{ $alat->code }}</p>
                                            <p class="truncate text-[10px] text-slate-400">{{ $alat->rack?->location?->name ?? '-' }} / {{ $alat->rack?->name ?? '-' }}</p>
                                        </div>
                                    </div>
                                @empty
                                    <p class="col-span-full py-3 text-center text-xs text-slate-400">Belum ada alat.</p>
                                @endforelse
                            </div>
                        </div>
                    </details>
                @empty
                    <p class="p-6 text-center text-sm text-slate-500">Belum ada kelompok.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white xl:col-span-3">
            <div class="border-b border-slate-200 px-4 py-3">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Lemari &amp; Rak</h2>
                        <p class="text-[11px] text-slate-400">Buka lemari, lalu rak dan kelompok untuk melihat alat.</p>
                    </div>
                    <span class="text-xs text-slate-400">{{ $daftarLokasi->count() }} lemari</span>
                </div>
                <input type="search" id="cari-lemari" placeholder="Cari lemari, rak, kelompok, atau alat..."
                       class="mt-2 w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
            </div>

            @if($bolehTulis)
                <form method="POST" action="{{ route('tools.locations.store') }}" class="flex gap-2 border-b border-slate-100 p-3">
                    @csrf
                    <input type="text" name="name" required maxlength="150" placeholder="Nama lemari"
                           class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    <button type="submit" class="rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-700">
                        Tambah
                    </button>
                </form>
            @endif

            <div class="divide-y divide-slate-100">
                @forelse($daftarLokasi as $lokasi)
                    @php
                        $alatLokasi = $lokasi->racks->flatMap(fn ($rak) => $rak->tools);
                        $cariLokasi = strtolower(
                            $lokasi->name . ' '
                            . $lokasi->racks->pluck('name')->implode(' ') . ' '
                            . $alatLokasi->pluck('name')->implode(' ') . ' '
                            . $alatLokasi->pluck('code')->implode(' ') . ' '
                            . $alatLokasi->map(fn ($alat) => $alat->group?->name)->filter()->implode(' ')
                        );
                    @endphp
                    <details data-lemari-card="{{ strtolower($lokasi->name) }}"
                             data-cari-lemari="{{ $cariLokasi }}"
                             class="group/lemari scroll-mt-24">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">
                            <span class="flex min-w-0 items-center gap-2">
                                <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform group-open/lemari:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-slate-800">{{ $lokasi->name }}</span>
                                    <span class="block text-[11px] text-slate-400">{{ $lokasi->racks_count }} rak &middot; {{ $alatLokasi->count() }} alat</span>
                                </span>
                            </span>
                        </summary>

                        <div class="space-y-2 border-t border-slate-100 bg-slate-50/40 p-3">
                            @if($bolehTulis)
                                <div class="flex flex-wrap items-center justify-end gap-3">
                                    <details class="min-w-0">
                                        <summary class="cursor-pointer text-xs font-semibold text-blue-600 hover:text-blue-700">Ubah lemari</summary>
                                        <form method="POST" action="{{ route('tools.locations.update', $lokasi->id) }}" class="mt-2 flex gap-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="name" value="{{ $lokasi->name }}" required maxlength="150"
                                                   class="min-w-0 flex-1 rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                                            <button type="submit" class="rounded-lg bg-blue-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">Simpan</button>
                                        </form>
                                    </details>
                                    @if($lokasi->racks_count === 0)
                                        <form method="POST" action="{{ route('tools.locations.destroy', $lokasi->id) }}"
                                              onsubmit="return confirm('Hapus lemari {{ $lokasi->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700">Hapus lemari</button>
                                        </form>
                                    @endif
                                </div>
                            @endif

                            @forelse($lokasi->racks as $rak)
                                @php
                                    $cariRak = strtolower(
                                        $rak->name . ' '
                                        . $rak->tools->pluck('name')->implode(' ') . ' '
                                        . $rak->tools->pluck('code')->implode(' ') . ' '
                                        . $rak->tools->map(fn ($alat) => $alat->group?->name)->filter()->implode(' ')
                                    );
                                @endphp
                                <details data-rak-card data-cari-rak="{{ $cariRak }}"
                                         class="group/rak rounded-lg border border-slate-200 bg-white">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-3 py-2.5 hover:bg-slate-50">
                                        <span class="flex min-w-0 items-center gap-2">
                                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-400 transition-transform group-open/rak:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                            </svg>
                                            <span class="min-w-0">
                                                <span class="block truncate text-xs font-semibold text-slate-700">{{ $rak->name }}</span>
                                                <span class="block text-[10px] text-slate-400">{{ $rak->tools_count }} alat</span>
                                            </span>
                                        </span>
                                    </summary>
                                    <div class="space-y-2 border-t border-slate-100 p-3">
                                        @if($bolehTulis)
                                            <div class="flex flex-wrap items-center justify-end gap-3">
                                                <details>
                                                    <summary class="cursor-pointer text-[11px] font-semibold text-blue-600 hover:text-blue-700">Ubah rak</summary>
                                                    <form method="POST" action="{{ route('tools.racks.update', $rak->id) }}" class="mt-2 flex gap-2">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="text" name="name" value="{{ $rak->name }}" required maxlength="150"
                                                               class="min-w-0 flex-1 rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                                                        <button type="submit" class="rounded-lg bg-blue-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">Simpan</button>
                                                    </form>
                                                </details>
                                                @if($rak->tools_count === 0)
                                                    <form method="POST" action="{{ route('tools.racks.destroy', $rak->id) }}"
                                                          onsubmit="return confirm('Hapus rak {{ $rak->name }}?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-[11px] font-semibold text-rose-600 hover:text-rose-700">Hapus rak</button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endif

                                        @php
                                            $kelompokRak = $rak->tools
                                                ->groupBy(fn ($alat) => $alat->group?->name ?? 'Tanpa Kelompok')
                                                ->sortKeys();
                                        @endphp

                                        @forelse($kelompokRak as $namaKelompok => $alatKelompok)
                                            @php $grup = $alatKelompok->first()->group; @endphp
                                            <details class="group/kelompok rounded-lg border border-slate-200 bg-slate-50/60">
                                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-3 py-2">
                                                    <span class="flex min-w-0 items-center gap-2">
                                                        <svg class="h-3 w-3 shrink-0 text-slate-400 transition-transform group-open/kelompok:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                        </svg>
                                                        <span class="min-w-0">
                                                            <span class="block truncate text-[11px] font-semibold text-slate-700">{{ $namaKelompok }}</span>
                                                            <span class="block text-[10px] text-slate-400">Kelompok &middot; {{ $alatKelompok->count() }} alat</span>
                                                        </span>
                                                    </span>
                                                    @if($grup)
                                                        <a href="{{ route('tools.groups.show', $grup) }}"
                                                           class="shrink-0 text-[10px] font-semibold text-blue-600 hover:text-blue-700">Detail</a>
                                                    @endif
                                                </summary>
                                                <div class="grid grid-cols-2 gap-2 border-t border-slate-200 p-2 sm:grid-cols-3">
                                                    @foreach($alatKelompok as $alat)
                                                        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                                                            <div class="aspect-[4/3] bg-slate-100">
                                                                @include('tools.partials._foto-alat', [
                                                                    'fotoUrl' => $alat->foto_url,
                                                                    'alt'     => $alat->name,
                                                                ])
                                                            </div>
                                                            <div class="p-2">
                                                                <p class="truncate text-[11px] font-semibold text-slate-800">{{ $alat->name }}</p>
                                                                <p class="font-mono text-[10px] text-slate-400">{{ $alat->code }}</p>
                                                                <p class="truncate text-[10px] text-slate-400">{{ $alat->statusLabel() }}</p>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </details>
                                        @empty
                                            <p class="py-2 text-center text-[11px] text-slate-400">Belum ada alat pada rak ini.</p>
                                        @endforelse


                                    </div>
                                </details>
                            @empty
                                <p class="py-2 text-center text-xs text-slate-400">Belum ada rak pada lemari ini.</p>
                            @endforelse

                            @if($bolehTulis)
                                <form method="POST" action="{{ route('tools.racks.store') }}" class="flex gap-2 pt-1">
                                    @csrf
                                    <input type="hidden" name="tool_location_id" value="{{ $lokasi->id }}">
                                    <input type="text" name="name" required maxlength="150" placeholder="Rak baru"
                                           class="min-w-0 flex-1 rounded-lg border-slate-200 text-xs focus:border-teal-500 focus:ring-teal-500">
                                    <button type="submit" class="rounded-lg border border-teal-200 bg-teal-50 px-2.5 py-1.5 text-[11px] font-semibold text-teal-700 hover:bg-teal-100">
                                        Tambah rak
                                    </button>
                                </form>
                            @endif
                        </div>
                    </details>
                @empty
                    <p class="p-6 text-center text-sm text-slate-500">Belum ada lemari.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>

@if($bolehTulis)
    <div id="modal-kelompok" class="hidden fixed inset-0 z-50">
        <div class="absolute inset-0 bg-slate-900/50" data-tutup-kelompok></div>
        <div class="relative mx-auto mt-16 w-[calc(100%-2rem)] max-w-md rounded-xl border border-slate-200 bg-white p-4 shadow-xl">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-900">Tambah Kelompok</h3>
                <button type="button" class="text-slate-400 hover:text-slate-600" data-tutup-kelompok>&times;</button>
            </div>
            <form method="POST" action="{{ route('tools.groups.store') }}" class="space-y-3">
                @csrf
                <input type="text" name="name" required maxlength="150" placeholder="Nama kelompok"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                <button type="submit" class="w-full rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-700">
                    Simpan Kelompok
                </button>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const cari = document.getElementById('cari-kelompok');

    if (cari) {
        cari.addEventListener('input', function () {
            const kata = cari.value.toLowerCase().trim().split(/\s+/).filter(Boolean);

            document.querySelectorAll('[data-kelompok-card]').forEach(function (item) {
                const cocok = kata.every(function (k) {
                    return (item.dataset.cariKelompok || '').toLowerCase().includes(k);
                });
                item.classList.toggle('hidden', ! cocok);
            });
        });
    }

    const cariLemari = document.getElementById('cari-lemari');

    if (cariLemari) {
        cariLemari.addEventListener('input', function () {
            const kata = cariLemari.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
            document.querySelectorAll('[data-lemari-card]').forEach(function (item) {
                const cocok = kata.every(function (k) {
                    return (item.dataset.cariLemari || '').toLowerCase().includes(k);
                });
                item.classList.toggle('hidden', ! cocok);

                if (kata.length > 0 && cocok) {
                    item.setAttribute('open', 'open');
                } else if (kata.length === 0) {
                    item.removeAttribute('open');
                }
            });
        });
    }

    const modal = document.getElementById('modal-kelompok');

    if (modal) {
        document.querySelectorAll('[data-buka-kelompok]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                modal.classList.remove('hidden');
            });
        });

        document.querySelectorAll('[data-tutup-kelompok]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                modal.classList.add('hidden');
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') modal.classList.add('hidden');
        });
    }
})();
</script>
@endpush
