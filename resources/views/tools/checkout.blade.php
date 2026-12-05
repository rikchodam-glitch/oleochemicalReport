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
            <p class="text-xs text-slate-500">Periksa box/alat yang dipilih, lalu isi peminjam dan tekan Pinjamkan.</p>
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
                    @php $fotoBox = $box->tools->first(); @endphp
                    <details class="border-b border-slate-100" open>
                        <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 p-4 hover:bg-slate-50">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-slate-100">
                                    @include('tools.partials._foto-alat', [
                                        'fotoUrl' => $fotoBox?->foto_url,
                                        'alt'     => $box->name,
                                    ])
                                </div>
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-800">{{ $box->name }}</p>
                                    <p class="text-[11px] text-slate-400">Tools Box · {{ $box->tools->count() }} alat · klik untuk lihat isi</p>
                                </div>
                            </div>
                            <span class="text-xs font-semibold text-teal-700">Lihat alat</span>
                        </summary>

                        <div class="grid grid-cols-2 gap-2 px-4 pb-4 sm:grid-cols-3">
                            @foreach($box->tools as $alat)
                                <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                                    <div class="aspect-[4/3] bg-slate-100">
                                        @include('tools.partials._foto-alat', [
                                            'fotoUrl' => $alat->foto_url,
                                            'alt'     => $alat->name,
                                        ])
                                    </div>
                                    <div class="p-2">
                                        <p class="truncate text-xs font-semibold text-slate-800">{{ $alat->name }}</p>
                                        <p class="font-mono text-[10px] text-slate-400">{{ $alat->code }}</p>
                                        <p class="truncate text-[10px] text-slate-400">{{ $alat->rack?->location?->name ?? '-' }} / {{ $alat->rack?->name ?? '-' }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </details>

                    <div class="flex justify-end border-b border-slate-100 px-4 py-2">
                        <form method="POST" action="{{ route('tools.checkout.box') }}">
                            @csrf
                            <input type="hidden" name="tool_box_id" value="">
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700">Hapus box</button>
                        </form>
                    </div>
                @endif

                @forelse($extras as $alat)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-2.5">
                        <div class="flex min-w-0 items-center gap-2">
                            <div class="h-11 w-11 shrink-0 overflow-hidden rounded-lg bg-slate-100">
                                @include('tools.partials._foto-alat', [
                                    'fotoUrl' => $alat->foto_url,
                                    'alt'     => $alat->name,
                                ])
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $alat->name }} <span class="font-mono text-xs text-slate-400">{{ $alat->code }}</span></p>
                                <p class="text-[11px] text-slate-400">{{ $alat->rack?->location?->name ?? '-' }} / {{ $alat->rack?->name ?? '-' }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('tools.checkout.tool.hapus', $alat) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700">Hapus</button>
                        </form>
                    </div>
                @empty
                    @if(! $box)
                        <p class="p-6 text-center text-sm text-slate-500">Checkout masih kosong. Tambahkan box dari daftar di bawah.</p>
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
                        <select name="borrower_department_nama" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                            <option value="">Pilih departemen</option>
                            @foreach($daftarDepartemenNonTeknisi as $namaDepartemen)
                                <option value="{{ $namaDepartemen }}">{{ $namaDepartemen }}</option>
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
