@extends('layouts.app')

@section('title', 'Tool Keeper')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-slate-700">Dashboard</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('tools.index') }}" class="hover:text-slate-700">Management Tools</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('tools.catalog.index') }}" class="hover:text-slate-700">Setting</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">Tool Keeper</span>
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
            <h2 class="text-lg font-semibold text-slate-900">Daftar Tool Keeper</h2>
            <p class="text-xs text-slate-500">Akun teknisi aktif yang boleh memproses peminjaman/pengembalian lewat web.</p>
        </div>
        @if($bolehAtur)
            <button type="button" data-buka-keeper
                    class="rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-700">
                Tambahkan Tools Keeper
            </button>
        @endif
    </div>

    <div class="rounded-xl border border-slate-200 bg-white">
        <div class="divide-y divide-slate-100">
            @forelse($daftar as $akun)
                @php $teknisi = $akun->technician; @endphp
                @if($teknisi?->is_tool_keeper)
                    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-2">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-teal-100 text-xs font-bold text-teal-700">
                                {{ strtoupper(substr($akun->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $akun->name }}</p>
                                <p class="text-[11px] text-slate-400">
                                    {{ $teknisi?->name }} · NIK {{ $teknisi?->nik ?: '-' }} · {{ $teknisi?->department?->name ?? '-' }}
                                </p>
                            </div>
                        </div>
                        @if($bolehAtur)
                            <form method="POST" action="{{ route('tools.keepers.toggle', $teknisi->id) }}">
                                @csrf
                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                                    Lepas keeper
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            @empty
                <p class="p-6 text-center text-sm text-slate-500">Belum ada akun calon keeper.</p>
            @endforelse
        </div>
    </div>

    @if(! $bolehAtur)
        <p class="text-xs text-slate-500">Penunjukan keeper hanya bisa dilakukan administrator.</p>
    @endif
</div>

@if($bolehAtur)
    <div id="modal-keeper" class="hidden fixed inset-0 z-50 overflow-y-auto">
        <div class="fixed inset-0 bg-slate-900/50" data-tutup-keeper></div>
        <div class="relative my-6 mx-auto w-[calc(100%-2rem)] max-w-lg rounded-xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Tambahkan Tools Keeper</h3>
                <button type="button" class="text-xl leading-none text-slate-400 hover:text-slate-600" data-tutup-keeper>&times;</button>
            </div>
            <div class="space-y-2 p-4">
                <input type="search" id="cari-keeper" placeholder="Cari nama, email, NIK, atau teknisi..."
                       class="w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                <div id="daftar-keeper" class="max-h-80 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200">
                    @foreach($daftar as $akun)
                        @php $teknisi = $akun->technician; @endphp
                        <div data-keeper-item data-cari-keeper="{{ strtolower($akun->name . ' ' . $akun->email . ' ' . ($teknisi?->name ?? '') . ' ' . ($teknisi?->nik ?? '')) }}"
                             class="flex items-center justify-between gap-2 px-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-800">{{ $akun->name }}</p>
                                <p class="text-[10px] text-slate-400">{{ $teknisi?->name }} · NIK {{ $teknisi?->nik ?: '-' }}</p>
                            </div>
                            @if($teknisi?->is_tool_keeper)
                                <span class="rounded-full bg-teal-100 px-2 py-0.5 text-[10px] font-semibold text-teal-700">Keeper</span>
                            @else
                                <form method="POST" action="{{ route('tools.keepers.toggle', $teknisi->id) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-teal-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-teal-700">Pilih</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modal-keeper');
    const cari = document.getElementById('cari-keeper');
    const daftar = document.getElementById('daftar-keeper');

    if (!modal) return;

    document.querySelectorAll('[data-buka-keeper]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });
    });
    document.querySelectorAll('[data-tutup-keeper]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    });

    if (cari && daftar) {
        cari.addEventListener('input', function () {
            const kata = cari.value.toLowerCase().trim().split(/\s+/).filter(Boolean);

            daftar.querySelectorAll('[data-keeper-item]').forEach(function (item) {
                const cocok = kata.every(function (k) {
                    return (item.dataset.cariKeeper || '').toLowerCase().includes(k);
                });
                item.classList.toggle('hidden', ! cocok);
            });
        });
    }
})();
</script>
@endpush
