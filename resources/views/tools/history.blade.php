@extends('layouts.app')

@section('title', auth()->user()?->hanyaBacaTools() ? 'Peminjaman Alat' : 'Management Tools')
@section('title-url', route('dashboard'))

@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $adaFilter = $cari !== '' || $dari !== null || $sampai !== null;
    $perTanggal = $riwayat->getCollection()->groupBy(
        fn ($pinjaman): string => $pinjaman->borrowed_at?->format('Y-m-d') ?? 'tanpa-tanggal'
    );
@endphp

<div class="space-y-4">
    @include('tools.partials._tabs-teknisi')

    @if($errors->any())
        <x-alert type="error" title="Periksa kembali filter">
            <ul class="ml-4 list-disc space-y-0.5">
                @foreach($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <form method="GET" action="{{ route('tools.history') }}" class="rounded-xl border border-slate-200 bg-white p-3 sm:p-4">
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_auto_auto_auto] lg:items-end">
            <div class="min-w-0">
                <label for="history-q" class="mb-1 block text-[11px] font-medium text-slate-600">Cari</label>
                <input type="search" id="history-q" name="q" value="{{ $cari }}" autocomplete="off"
                       placeholder="Nama alat, kode, kondisi, atau catatan..."
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="history-dari" class="mb-1 block text-[11px] font-medium text-slate-600">Dari tanggal</label>
                <input type="date" id="history-dari" name="dari" value="{{ $dari }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="history-sampai" class="mb-1 block text-[11px] font-medium text-slate-600">Sampai tanggal</label>
                <input type="date" id="history-sampai" name="sampai" value="{{ $sampai }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Cari</button>
                @if($adaFilter)
                    <a href="{{ route('tools.history') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
                @endif
            </div>
        </div>

        @if($dari !== null || $sampai !== null)
            <p class="mt-2 text-[11px] text-slate-500">
                Filter tanggal pinjam:
                <span class="font-semibold text-slate-700">{{ $dari ? \Illuminate\Support\Carbon::parse($dari)->format('d/m/Y') : '...' }}</span>
                s.d.
                <span class="font-semibold text-slate-700">{{ $sampai ? \Illuminate\Support\Carbon::parse($sampai)->format('d/m/Y') : '...' }}</span>
            </p>
        @endif
    </form>

    @if($teknisi === null)
        <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">
            Akun ini belum terhubung ke teknisi aktif.
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Sedang Dipinjam</h3>
                <span class="text-xs text-slate-400">{{ $aktif->count() }} alat</span>
            </div>

            @if($aktif->isEmpty())
                <p class="px-4 py-6 text-center text-sm text-slate-500">
                    {{ $adaFilter ? 'Tidak ada pinjaman aktif yang cocok dengan pencarian/filter.' : 'Tidak ada alat yang sedang dipinjam.' }}
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-4 py-2 text-left font-medium">Alat</th>
                                <th class="w-40 px-4 py-2 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($aktif as $pinjaman)
                                @php
                                    $menunggu   = $pinjaman->menungguPenerimaan();
                                    $statusTeks = $menunggu ? 'Menunggu diterima' : 'Dipinjam';
                                    $warnaStatus = $menunggu ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700';
                                @endphp
                                <tr>
                                    <td class="px-4 py-2.5">
                                        @if($pinjaman->tool_id)
                                            <a href="{{ route('alat.show', $pinjaman->tool_id) }}"
                                               class="font-medium text-slate-800 hover:text-teal-700">{{ $pinjaman->tool_name }}</a>
                                        @else
                                            <span class="font-medium text-slate-800">{{ $pinjaman->tool_name }}</span>
                                        @endif
                                        <p class="text-[11px] text-slate-400">{{ $pinjaman->tool_code }}</p>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <button type="button"
                                                class="cursor-pointer rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $warnaStatus }}"
                                                title="Klik untuk lihat detail peminjaman"
                                                data-history-detail
                                                data-nama="{{ $pinjaman->tool_name }}"
                                                data-kode-alat="{{ $pinjaman->tool_code }}"
                                                data-kode-pinjaman="{{ $pinjaman->kode }}"
                                                data-status="{{ $statusTeks }}"
                                                data-warna="{{ $warnaStatus }}"
                                                data-tanggal-pinjam="{{ $pinjaman->borrowed_at?->format('d/m/Y H:i') ?? '-' }}"
                                                data-tanggal-kembali="-"
                                                data-durasi="{{ $pinjaman->durasiTeks() }}"
                                                data-keeper="{{ $pinjaman->toolKeeperLabel() }}"
                                                data-catatan="{{ $pinjaman->catatan ?? '' }}">
                                            {{ $statusTeks }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Riwayat Peminjaman</h3>
                    @if($cari !== '')
                        <p class="text-[11px] text-slate-500">Hasil pencarian "{{ $cari }}"</p>
                    @endif
                </div>
                <span class="text-xs text-slate-400">{{ $riwayat->total() }} transaksi</span>
            </div>

            @if($riwayat->isEmpty())
                <p class="px-4 py-6 text-center text-sm text-slate-500">
                    {{ $adaFilter ? 'Tidak ada riwayat yang cocok dengan pencarian/filter.' : 'Belum ada riwayat peminjaman.' }}
                </p>
            @else
                @foreach($perTanggal as $tanggal => $pinjamanTanggal)
                    @php
                        $contohTanggal = $pinjamanTanggal->first()->borrowed_at;
                        $labelTanggal = $contohTanggal
                            ? $contohTanggal->format('d') . ' ' . $namaBulan[(int) $contohTanggal->format('n')] . ' ' . $contohTanggal->format('Y')
                            : 'Tanpa Tanggal';
                    @endphp
                    <div class="border-t border-slate-200">
                        <div class="flex items-center justify-between gap-2 bg-slate-50 px-4 py-2">
                            <span class="text-xs font-semibold text-slate-700">{{ $labelTanggal }}</span>
                            <span class="text-[11px] text-slate-400">{{ $pinjamanTanggal->count() }} transaksi</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-white text-slate-500">
                                    <tr>
                                        <th class="px-4 py-2 text-left font-medium">Alat</th>
                                        <th class="w-40 px-4 py-2 text-left font-medium">Kondisi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($pinjamanTanggal as $pinjaman)
                                        @php
                                            $kondisi  = $pinjaman->return_condition;
                                            $warnaKondisi = $kondisi === \App\Models\ToolLoan::KONDISI_RUSAK
                                                ? 'bg-red-100 text-red-700'
                                                : ($kondisi === \App\Models\ToolLoan::KONDISI_TIDAK_LENGKAP
                                                    ? 'bg-amber-100 text-amber-700'
                                                    : 'bg-green-100 text-green-700');
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-2.5">
                                                @if($pinjaman->tool_id)
                                                    <a href="{{ route('alat.show', $pinjaman->tool_id) }}"
                                                       class="font-medium text-slate-800 hover:text-teal-700">{{ $pinjaman->tool_name }}</a>
                                                @else
                                                    <span class="font-medium text-slate-800">{{ $pinjaman->tool_name }}</span>
                                                @endif
                                                <p class="text-[11px] text-slate-400">{{ $pinjaman->tool_code }}</p>
                                            </td>
                                            <td class="px-4 py-2.5">
                                                <button type="button"
                                                        class="cursor-pointer rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $warnaKondisi }}"
                                                        title="Klik untuk lihat detail pengembalian"
                                                        data-history-detail
                                                        data-nama="{{ $pinjaman->tool_name }}"
                                                        data-kode-alat="{{ $pinjaman->tool_code }}"
                                                        data-kode-pinjaman="{{ $pinjaman->kode }}"
                                                        data-status="{{ $pinjaman->returnConditionLabel() }}"
                                                        data-warna="{{ $warnaKondisi }}"
                                                        data-tanggal-pinjam="{{ $pinjaman->borrowed_at?->format('d/m/Y H:i') ?? '-' }}"
                                                        data-tanggal-kembali="{{ $pinjaman->returned_at?->format('d/m/Y H:i') ?? '-' }}"
                                                        data-durasi="{{ $pinjaman->durasiTeks() }}"
                                                        data-keeper="{{ $pinjaman->toolKeeperLabel() }}"
                                                        data-catatan="{{ $pinjaman->return_note ?? '' }}">
                                                    {{ $pinjaman->returnConditionLabel() }}
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                @if($riwayat->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3">
                        {{ $riwayat->links() }}
                    </div>
                @endif
            @endif
        </div>
    @endif

    <div id="modal-detail-history" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-detail-history">
        <div class="fixed inset-0 bg-slate-900/50" data-tutup-detail-history></div>

        <div class="relative flex min-h-full items-center justify-center p-3 sm:p-6">
            <div class="w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                    <div class="min-w-0">
                        <h3 id="judul-detail-history" class="text-sm font-semibold text-slate-900">Detail Peminjaman</h3>
                        <p class="truncate text-xs text-slate-500" data-detail-alat></p>
                    </div>
                    <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            aria-label="Tutup" data-tutup-detail-history>&times;</button>
                </div>

                <div class="space-y-2 px-4 py-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Status / Kondisi</span>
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
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Durasi</span>
                        <span data-detail-durasi class="text-slate-800">-</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500">Tool Keeper</span>
                        <span data-detail-keeper class="text-right text-slate-800">-</span>
                    </div>
                    <div>
                        <span class="text-slate-500">Catatan</span>
                        <p data-detail-catatan class="mt-1 whitespace-pre-line rounded-lg bg-slate-50 px-2 py-1.5 text-[12px] text-slate-700">-</p>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 px-4 py-3">
                    <button type="button" class="rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-700" data-tutup-detail-history>Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modal-detail-history');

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
        keeper: modal.querySelector('[data-detail-keeper]'),
        catatan: modal.querySelector('[data-detail-catatan]'),
    };

    /**
     * Tutup popup detail peminjaman.
     *
     * @return {void}
     */
    function tutup() {
        modal.classList.add('hidden');
    }

    /**
     * Buka popup detail peminjaman dari indikator kondisi/status yang diklik.
     *
     * @param  {HTMLElement} tombol Tombol indikator kondisi/status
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
        isi.keeper.textContent = data.keeper || '-';
        isi.catatan.textContent = data.catatan || '-';
        modal.classList.remove('hidden');
    }

    document.querySelectorAll('[data-history-detail]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            buka(tombol);
        });
    });

    modal.querySelectorAll('[data-tutup-detail-history]').forEach(function (tombol) {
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
