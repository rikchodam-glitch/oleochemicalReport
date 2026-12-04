@extends('layouts.app')

@section('title', 'Checkout Tools Box')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-slate-700">Dashboard</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('tools.index') }}" class="hover:text-slate-700">Management Tools</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">Checkout Tools Box</span>
@endsection

@section('content')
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

    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Checkout Tools Box</h2>
            <p class="text-xs text-slate-500">Tambahkan box atau alat, lalu isi peminjam dan tekan Pinjamkan.</p>
        </div>
        <a href="{{ route('tools.catalog.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Kelola Tools Box</a>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <section class="rounded-xl border border-slate-200 bg-white">
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                    <h3 class="text-sm font-semibold text-slate-900">Isi Checkout</h3>
                    <span class="text-xs text-slate-400">{{ ($box?->tools->count() ?? 0) + $extras->count() }} alat</span>
                </div>

                @if($box)
                    <div class="border-b border-slate-100 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="font-semibold text-slate-800">{{ $box->name }}</p>
                                <p class="text-[11px] text-slate-400">Tools Box · {{ $box->tools->count() }} alat</p>
                            </div>
                            <form method="POST" action="{{ route('tools.checkout.box') }}">
                                @csrf
                                <input type="hidden" name="tool_box_id" value="">
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700">Hapus box</button>
                            </form>
                        </div>
                        <div class="mt-2 space-y-1">
                            @foreach($box->tools as $alat)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">
                                    <span class="font-medium text-slate-700">{{ $alat->name }} <span class="font-mono text-slate-400">{{ $alat->code }}</span></span>
                                    <span class="text-[10px] text-slate-400">{{ $alat->rack?->location?->name ?? '-' }} / {{ $alat->rack?->name ?? '-' }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @forelse($extras as $alat)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-800">{{ $alat->name }} <span class="font-mono text-xs text-slate-400">{{ $alat->code }}</span></p>
                            <p class="text-[11px] text-slate-400">{{ $alat->rack?->location?->name ?? '-' }} / {{ $alat->rack?->name ?? '-' }}</p>
                        </div>
                        <form method="POST" action="{{ route('tools.checkout.tool.hapus', $alat) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700">Hapus</button>
                        </form>
                    </div>
                @empty
                    @if(! $box)
                        <p class="p-6 text-center text-sm text-slate-500">Checkout masih kosong. Tambahkan box atau alat di bawah.</p>
                    @endif
                @endforelse
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-4">
                <h3 class="text-sm font-semibold text-slate-900">Tambah Box</h3>
                <form method="POST" action="{{ route('tools.checkout.box') }}" class="mt-2 flex flex-col gap-2 sm:flex-row">
                    @csrf
                    <select name="tool_box_id" class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Pilih Tools Box</option>
                        @foreach($daftarBox as $pilihan)
                            <option value="{{ $pilihan->id }}" @selected($box?->id === $pilihan->id)>
                                {{ $pilihan->name }} ({{ $pilihan->tools_count }} alat)
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-700">Tambahkan Box</button>
                </form>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-4" data-checkout-picker>
                <h3 class="text-sm font-semibold text-slate-900">Tambah Alat Tambahan</h3>
                <input type="search" data-cari-checkout placeholder="Cari nama, kode, lemari, atau rak..."
                       class="mt-2 w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                <div data-daftar-checkout class="mt-2 max-h-64 space-y-1 overflow-y-auto">
                    @foreach($daftarAlat as $alat)
                        <div data-checkout-item data-cari-checkout-alat="{{ strtolower($alat->name . ' ' . $alat->code . ' ' . ($alat->rack?->location?->name ?? '') . ' ' . ($alat->rack?->name ?? '')) }}"
                             class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-100 px-2.5 py-1.5 text-xs {{ $alat->status !== \App\Models\Tool::STATUS_TERSEDIA ? 'opacity-50' : '' }}">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-700">{{ $alat->name }} <span class="font-mono text-slate-400">{{ $alat->code }}</span></p>
                                <p class="text-[10px] text-slate-400">{{ $alat->rack?->location?->name ?? '-' }} / {{ $alat->rack?->name ?? '-' }}</p>
                            </div>
                            @if($alat->status === \App\Models\Tool::STATUS_TERSEDIA)
                                <form method="POST" action="{{ route('tools.checkout.tool', $alat) }}">
                                    @csrf
                                    <button type="submit" class="rounded-md border border-teal-300 px-2 py-1 font-semibold text-teal-700 hover:bg-teal-50">Tambah</button>
                                </form>
                            @else
                                <span class="text-[10px] text-slate-400">Tidak tersedia</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white xl:sticky xl:top-4 xl:self-start">
            <div class="border-b border-slate-200 px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Peminjam</h3>
            </div>
            <form method="POST" action="{{ route('tools.checkout.pinjam') }}" class="space-y-3 p-4">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input type="radio" name="borrower_type" value="teknisi" checked class="text-teal-600">
                        Teknisi
                    </label>
                    <label class="flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input type="radio" name="borrower_type" value="non_teknisi" class="text-teal-600">
                        Non-Teknisi
                    </label>
                </div>

                <div data-peminjam-teknisi>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Nama teknisi</label>
                    <select name="technician_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Pilih teknisi</option>
                        @foreach($daftarTeknisi as $teknisi)
                            <option value="{{ $teknisi->id }}">{{ $teknisi->name }} — {{ $teknisi->nik }}</option>
                        @endforeach
                    </select>
                </div>

                <div data-peminjam-non class="hidden space-y-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Nama peminjam</label>
                        <input type="text" name="borrower_name" maxlength="150"
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Departemen</label>
                        <select name="borrower_department_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                            <option value="">Tanpa departemen</option>
                            @foreach($daftarDepartemen as $departemen)
                                <option value="{{ $departemen->id }}">{{ $departemen->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Catatan (opsional)</label>
                    <textarea name="catatan" rows="2" maxlength="1000"
                              class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
                </div>

                <button type="submit" @disabled(($box?->tools->count() ?? 0) + $extras->count() === 0)
                        class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Pinjamkan
                </button>
            </form>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const cari = document.querySelector('[data-cari-checkout]');
    const daftar = document.querySelector('[data-daftar-checkout]');

    if (cari && daftar) {
        cari.addEventListener('input', function () {
            const kata = cari.value.toLowerCase().trim().split(/\s+/).filter(Boolean);

            daftar.querySelectorAll('[data-checkout-item]').forEach(function (item) {
                const cocok = kata.every(function (k) {
                    return (item.dataset.cariCheckoutAlat || '').toLowerCase().includes(k);
                });
                item.classList.toggle('hidden', ! cocok);
            });
        });
    }

    document.querySelectorAll('input[name="borrower_type"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            const non = document.querySelector('input[name="borrower_type"]:checked')?.value === 'non_teknisi';
            document.querySelector('[data-peminjam-teknisi]').classList.toggle('hidden', non);
            document.querySelector('[data-peminjam-non]').classList.toggle('hidden', ! non);
        });
    });
})();
</script>
@endpush
