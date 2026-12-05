@extends('layouts.app')

@section('title', 'Tools Box')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-slate-700">Dashboard</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('tools.index') }}" class="hover:text-slate-700">Management Tools</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">Tools Box</span>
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

    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Tools Box</h2>
            <p class="text-xs text-slate-500">
                Alat yang dipaketkan di sini tidak tampil sebagai unit lepas di dashboard;
                alat tersebut dipinjam lewat checkout Tools Box.
            </p>
        </div>
    </div>

        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-slate-900">Daftar Box</h3>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-slate-400">{{ $daftarBox->count() }} box</span>
                        @if($bolehTulis)
                            <button type="button" data-buka-tools-box
                                    class="rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-700">
                                Tambah Tools Box
                            </button>
                        @endif
                    </div>
                </div>
                <input type="search" id="cari-box" placeholder="Cari nama atau isi box..."
                       class="mt-2 w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($daftarBox as $box)
                    <div class="p-4" data-box-card
                         data-cari-box="{{ strtolower($box->name . ' ' . $box->tools->pluck('code')->implode(' ') . ' ' . $box->tools->pluck('name')->implode(' ')) }}">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-800">{{ $box->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $box->tools_count }} alat{{ $box->description ? ' · ' . $box->description : '' }}</p>
                            </div>
                            @if($bolehTulis)
                                <form method="POST" action="{{ route('tools.boxes.destroy', $box) }}"
                                      onsubmit="return confirm('Hapus Tools Box {{ $box->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700">Hapus</button>
                                </form>
                            @endif
                        </div>

                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach($box->tools as $alat)
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] text-slate-600">
                                    {{ $alat->code }} · {{ $alat->rack?->location?->name ?? '-' }} / {{ $alat->rack?->name ?? '-' }}
                                </span>
                            @endforeach
                        </div>

                        @if($bolehTulis)
                            <details class="mt-2">
                                <summary class="cursor-pointer text-xs font-semibold text-blue-600 hover:text-blue-700">Ubah box</summary>
                                <form method="POST" action="{{ route('tools.boxes.update', $box) }}" class="mt-2 space-y-2 rounded-lg bg-slate-50 p-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $box->name }}" required maxlength="150"
                                           class="w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                                    <input type="text" name="description" value="{{ $box->description }}" maxlength="2000" placeholder="Keterangan"
                                           class="w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                                    <div data-box-picker>
                                        <input type="search" data-cari-alat-box placeholder="Cari alat..."
                                               class="mb-2 w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                                        <div data-daftar-alat-box class="max-h-56 space-y-1 overflow-y-auto rounded-lg border border-slate-200 bg-white p-2">
                                            @foreach($daftarAlat as $alat)
                                                <label data-alat-box-item
                                                       data-cari-alat="{{ strtolower($alat->name . ' ' . $alat->code . ' ' . ($alat->group?->name ?? '') . ' ' . ($alat->rack?->location?->name ?? '') . ' ' . ($alat->rack?->name ?? '')) }}"
                                                       class="flex items-center gap-2 rounded px-1.5 py-1 text-xs hover:bg-slate-50">
                                                    <input type="checkbox" name="tool_ids[]" value="{{ $alat->id }}"
                                                           @checked($box->tools->contains('id', $alat->id)) class="rounded border-slate-300">
                                                    <span class="min-w-0 truncate">{{ $alat->name }} <span class="font-mono text-slate-400">{{ $alat->code }}</span></span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                    <button type="submit" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">Simpan perubahan</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @empty
                    <p class="p-6 text-center text-sm text-slate-500">Belum ada Tools Box.</p>
                @endforelse
            </div>
        </section>
</div>

@if($bolehTulis)
    <div id="modal-tools-box" class="hidden fixed inset-0 z-50 overflow-y-auto">
        <div class="fixed inset-0 bg-slate-900/50" data-tutup-tools-box></div>
        <div class="relative my-6 mx-auto w-[calc(100%-2rem)] max-w-2xl rounded-xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Tambah Tools Box</h3>
                <button type="button" class="text-xl leading-none text-slate-400 hover:text-slate-600" data-tutup-tools-box>&times;</button>
            </div>
            <form method="POST" action="{{ route('tools.boxes.store') }}" class="space-y-3 p-4">
                @csrf
                <input type="text" name="name" required maxlength="150" placeholder="Nama Tools Box"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                <input type="text" name="description" maxlength="2000" placeholder="Keterangan (opsional)"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                <div data-box-picker>
                    <input type="search" data-cari-alat-box placeholder="Cari nama, kode, kelompok, atau rak..."
                           class="mb-2 w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                    <div data-daftar-alat-box class="max-h-72 overflow-y-auto rounded-lg border border-slate-200 p-2">
                        @foreach($daftarAlat->groupBy(fn ($alat) => $alat->group?->name ?? 'Tanpa Kelompok') as $namaKelompok => $daftarKelompokAlat)
                            <details class="mb-1.5 rounded-lg border border-slate-100 bg-slate-50/50" open>
                                <summary class="cursor-pointer px-2 py-1.5 text-[11px] font-semibold text-slate-600">{{ $namaKelompok }} ({{ $daftarKelompokAlat->count() }})</summary>
                                <div class="grid grid-cols-2 gap-1.5 p-2 sm:grid-cols-3">
                                    @foreach($daftarKelompokAlat as $alat)
                                        <label data-alat-box-item
                                               data-cari-alat="{{ strtolower($alat->name . ' ' . $alat->code . ' ' . ($alat->group?->name ?? '') . ' ' . ($alat->rack?->location?->name ?? '') . ' ' . ($alat->rack?->name ?? '')) }}"
                                               class="flex min-w-0 items-center gap-2 rounded-lg border border-slate-200 bg-white p-1.5 text-xs">
                                            <input type="checkbox" name="tool_ids[]" value="{{ $alat->id }}" class="shrink-0 rounded border-slate-300">
                                            <div class="h-8 w-8 shrink-0 overflow-hidden rounded bg-slate-100">
                                                @include('tools.partials._foto-alat', ['fotoUrl' => $alat->foto_url, 'alt' => $alat->name])
                                            </div>
                                            <span class="min-w-0">
                                                <span class="block truncate font-medium text-slate-700">{{ $alat->name }}</span>
                                                <span class="block font-mono text-[10px] text-slate-400">{{ $alat->code }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </details>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="w-full rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-700">Simpan Box</button>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    function tokenCocok(nilai, kata) {
        return kata.every(function (k) { return nilai.includes(k); });
    }

    document.querySelectorAll('[data-box-picker]').forEach(function (pembungkus) {
        const input = pembungkus.querySelector('[data-cari-alat-box]');
        const daftar = pembungkus.querySelector('[data-daftar-alat-box]');

        if (!input || !daftar) return;

        input.addEventListener('input', function () {
            const kata = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);

            daftar.querySelectorAll('[data-alat-box-item]').forEach(function (item) {
                item.classList.toggle('hidden', ! tokenCocok((item.dataset.cariAlat || '').toLowerCase(), kata));
            });
        });
    });

    const modalBox = document.getElementById('modal-tools-box');

    if (modalBox) {
        document.querySelectorAll('[data-buka-tools-box]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                modalBox.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            });
        });
        document.querySelectorAll('[data-tutup-tools-box]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                modalBox.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            });
        });
    }

    const cariBox = document.getElementById('cari-box');

    if (cariBox) {
        cariBox.addEventListener('input', function () {
            const kata = cariBox.value.toLowerCase().trim().split(/\s+/).filter(Boolean);

            document.querySelectorAll('[data-box-card]').forEach(function (item) {
                item.classList.toggle('hidden', ! tokenCocok((item.dataset.cariBox || '').toLowerCase(), kata));
            });
        });
    }
})();
</script>
@endpush
