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
                    <h2 class="text-sm font-semibold text-slate-900">Lemari &amp; Rak</h2>
                    <span class="text-xs text-slate-400">{{ $daftarLokasi->count() }} lemari</span>
                </div>
                <input type="search" id="cari-lemari" placeholder="Cari lemari atau rak..."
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
                    <div class="px-4 py-3" data-lemari-card
                         data-cari-lemari="{{ strtolower($lokasi->name . ' ' . $lokasi->racks->pluck('name')->implode(' ')) }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $lokasi->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $lokasi->racks_count }} rak</p>
                            </div>

                            @if($bolehTulis && $lokasi->racks_count === 0)
                                <form method="POST" action="{{ route('tools.locations.destroy', $lokasi->id) }}"
                                      onsubmit="return confirm('Hapus lemari {{ $lokasi->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700">Hapus</button>
                                </form>
                            @endif
                        </div>

                        @if($bolehTulis)
                            <details class="mt-1">
                                <summary class="cursor-pointer text-xs font-semibold text-blue-600 hover:text-blue-700">Ubah</summary>
                                <form method="POST" action="{{ route('tools.locations.update', $lokasi->id) }}" class="mt-2 flex gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $lokasi->name }}" required maxlength="150"
                                           class="min-w-0 flex-1 rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                                    <button type="submit" class="rounded-lg bg-blue-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                        Simpan
                                    </button>
                                </form>
                            </details>
                        @endif

                        <div class="mt-2 space-y-1.5 border-l-2 border-slate-100 pl-3">
                            @foreach($lokasi->racks as $rak)
                                <div class="rounded-lg bg-slate-50 px-2.5 py-2">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-medium text-slate-700">{{ $rak->name }}</p>
                                            <p class="text-[10px] text-slate-400">{{ $rak->tools_count }} alat</p>
                                        </div>

                                        @if($bolehTulis && $rak->tools_count === 0)
                                            <form method="POST" action="{{ route('tools.racks.destroy', $rak->id) }}"
                                                  onsubmit="return confirm('Hapus rak {{ $rak->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[11px] font-semibold text-rose-600 hover:text-rose-700">Hapus</button>
                                            </form>
                                        @endif
                                    </div>

                                    @if($bolehTulis)
                                        <details class="mt-1">
                                            <summary class="cursor-pointer text-[11px] font-semibold text-blue-600 hover:text-blue-700">Ubah</summary>
                                            <form method="POST" action="{{ route('tools.racks.update', $rak->id) }}" class="mt-2 flex gap-2">
                                                @csrf
                                                @method('PUT')
                                                <input type="text" name="name" value="{{ $rak->name }}" required maxlength="150"
                                                       class="min-w-0 flex-1 rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                                                <button type="submit" class="rounded-lg bg-blue-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                                    Simpan
                                                </button>
                                            </form>
                                        </details>
                                    @endif
                                </div>
                            @endforeach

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
                    </div>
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
