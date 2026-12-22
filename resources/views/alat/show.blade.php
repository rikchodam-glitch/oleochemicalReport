@extends('layouts.app')

@section('title', 'Detail Alat - ' . $alat->name)
@section('breadcrumb')
    <a href="{{ route('tools.index') }}" class="hover:text-slate-700">{{ auth()->user()?->hanyaBacaTools() ? 'Peminjaman Alat' : 'Management Tools' }}</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">Detail</span>
@endsection

@section('content')
@php
    $warna = [
        'tersedia'      => 'bg-green-100 text-green-700',
        'tidak_lengkap' => 'bg-amber-100 text-amber-700',
        'dipakai'       => 'bg-amber-100 text-amber-700',
        'rusak'         => 'bg-red-100 text-red-700',
    ][$alat->status] ?? 'bg-slate-100 text-slate-600';

    $statusTeks  = $menungguKembali ? 'Menunggu diterima' : $alat->statusLabel();
    $tidakLengkap = $alat->tidakLengkap();
    $statusWarna = $menungguKembali || $tidakLengkap ? 'bg-amber-100 text-amber-700' : $warna;
    $adaKelengkapan = $alat->kelengkapans->isNotEmpty();
    $adaKeterangan = $alat->keterangans->isNotEmpty();
@endphp

<div class="space-y-4">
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

    <div class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            {{-- Foto di atas pada mode HP; status menimpa pojok kiri atas foto. --}}
            <div class="relative mx-auto aspect-square w-full max-w-[15rem] shrink-0 overflow-hidden rounded-xl bg-slate-100 sm:mx-0 sm:w-48">
                @include('tools.partials._foto-alat', [
                    'fotoUrl' => $alat->foto_url,
                    'alt'     => $alat->name,
                ])

                <span class="absolute left-2 top-2 inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold shadow-sm {{ $statusWarna }}">
                    {{ $statusTeks }}
                </span>
            </div>

            <div class="min-w-0 flex-1 space-y-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 sm:text-xl">{{ $alat->name }}</h2>
                    <p class="text-xs text-slate-500">
                        Kode: <span class="font-mono text-slate-700">{{ $alat->code }}</span>
                    </p>
                </div>

                <dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-3">
                    <div class="rounded-lg bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Lemari</dt>
                        <dd class="mt-0.5 text-slate-800">{{ $alat->rack?->location?->name ?? '-' }}</dd>
                    </div>
                    <div class="rounded-lg bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Nomor Rak</dt>
                        <dd class="mt-0.5 text-slate-800">{{ $alat->rack?->name ?? '-' }}</dd>
                    </div>
                    <div class="rounded-lg bg-slate-50 px-3 py-2">
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Kelompok</dt>
                        <dd class="mt-0.5 text-slate-800">{{ $alat->group?->name ?? '-' }}</dd>
                    </div>
                </dl>

                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                    <span class="font-semibold text-slate-700">Deskripsi:</span>
                    {{ $alat->note ?: '-' }}
                </div>

                @if($aktif)
                    <div class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-sm text-amber-900">
                        @if($menungguKembali)
                            Menunggu diterima tool keeper. Diajukan oleh
                            <span class="font-semibold">{{ $aktif->returnRequesterTechnician?->name ?? $aktif->peminjamLabel() }}</span>
                            pada {{ $aktif->return_requested_at?->format('d/m/Y H:i') }}.
                        @else
                            Dipakai oleh <span class="font-semibold">{{ $aktif->peminjamLabel() }}</span>
                            sejak {{ $aktif->borrowed_at?->format('d/m/Y H:i') }}
                            ({{ $aktif->durasiTeks() }}).
                        @endif
                    </div>
                @else
                    <p class="text-sm text-slate-600">
                        @if($alat->pinjamanTerakhir)
                            Peminjam terakhir: <span class="font-medium">{{ $alat->pinjamanTerakhir->peminjamLabel() }}</span>
                            ({{ $alat->pinjamanTerakhir->durasiTeks() }}).
                        @else
                            Belum pernah dipinjam.
                        @endif
                    </p>
                @endif

                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                    <button type="button" data-buka-popup-kelengkapan
                            class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-2 text-sm font-semibold transition
                                   {{ $adaKelengkapan
                                       ? 'border-teal-300 bg-teal-50 text-teal-700 hover:bg-teal-100'
                                       : 'border-slate-200 bg-slate-50 text-slate-400 opacity-60 hover:bg-slate-100' }}">
                        Kelengkapan
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $adaKelengkapan ? 'bg-teal-600 text-white' : 'bg-slate-200 text-slate-500' }}">
                            {{ $alat->kelengkapans->count() }}
                        </span>
                    </button>
                    <button type="button" data-buka-popup-keterangan
                            class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-2 text-sm font-semibold transition
                                   {{ $adaKeterangan
                                       ? 'border-amber-300 bg-amber-50 text-amber-700 hover:bg-amber-100'
                                       : 'border-slate-200 bg-slate-50 text-slate-400 opacity-60 hover:bg-slate-100' }}">
                        Keterangan
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $adaKeterangan ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-500' }}">
                            {{ $alat->keterangans->count() }}
                        </span>
                    </button>

                    @if($bolehPinjam)
                        <form method="POST" action="{{ route('alat.pinjam', $alat->id) }}"
                              onsubmit="return confirm('Pinjam {{ $alat->name }} ({{ $alat->code }}) untuk diri sendiri?')">
                            @csrf
                            <button type="submit" class="px-3 py-2 rounded-lg bg-teal-600 text-white text-sm font-semibold hover:bg-teal-700">
                                Pinjam Alat Ini
                            </button>
                        </form>
                    @endif

                    @if($bolehMeminjamkan && $alat->bisaDipinjam())
                        <button type="button"
                                class="tombol-pinjamkan px-3 py-2 rounded-lg border border-teal-300 text-teal-700 text-sm font-semibold hover:bg-teal-50"
                                data-id="{{ $alat->id }}"
                                data-nama="{{ $alat->name }} ({{ $alat->code }})">
                            Pinjamkan
                        </button>
                    @endif

                    @if($bolehKembalikan && $aktif)
                        <button type="button"
                                class="px-3 py-2 rounded-lg bg-amber-500 text-white text-sm font-semibold hover:bg-amber-600"
                                data-kembalikan-card
                                data-loan-id="{{ $aktif->id }}"
                                data-nama="{{ $alat->name }}"
                                data-kode="{{ $alat->code }}">
                            Kembalikan
                        </button>
                    @endif

                    @if($bolehTulis)
                        <button type="button"
                                class="tombol-edit-alat px-3 py-2 rounded-lg border border-blue-300 text-blue-700 text-sm font-semibold hover:bg-blue-50"
                                data-id="{{ $alat->id }}"
                                data-grup="{{ $alat->tool_group_id }}"
                                data-nama="{{ $alat->name }}"
                                data-kode="{{ $alat->code }}"
                                data-rak="{{ $alat->tool_rack_id }}"
                                data-status="{{ $alat->status }}"
                                data-catatan="{{ $alat->note }}"
                                data-kelengkapan="{{ json_encode($alat->kelengkapans->map(fn ($item) => ['nama' => $item->nama, 'kondisi' => $item->kondisiAktif(), 'keterangan' => (string) ($item->keterangan ?? '')])->values()) }}"
                                data-ada-foto="{{ $alat->foto_url ? '1' : '0' }}"
                                data-foto-url="{{ $alat->foto_url }}">
                            Edit Alat
                        </button>

                        @if($aktif === null)
                            <form method="POST" action="{{ route('tools.items.destroy', $alat->id) }}"
                                  onsubmit="return confirm('Hapus alat {{ $alat->name }} ({{ $alat->code }})?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-2 rounded-lg border border-rose-300 text-rose-700 text-sm font-semibold hover:bg-rose-50">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Log Peminjaman</h3>
                <p class="text-xs text-slate-500">Klik baris untuk melihat detail lengkap pinjaman.</p>
            </div>
            <span class="text-xs text-slate-500">{{ $log->total() }} transaksi</span>
        </div>

        <form method="GET" action="{{ route('alat.show', $alat->id) }}"
              class="px-4 py-3 border-b border-slate-100 flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Dari tanggal</label>
                <input type="date" name="dari" value="{{ $dari }}"
                       class="rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Sampai tanggal</label>
                <input type="date" name="sampai" value="{{ $sampai }}"
                       class="rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
            </div>
            <button type="submit" class="px-3 py-2 rounded-lg bg-teal-600 text-white text-sm font-semibold hover:bg-teal-700">
                Saring
            </button>
            <a href="{{ route('alat.show', $alat->id) }}" class="px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-600 hover:bg-slate-50">
                Reset
            </a>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="text-left px-4 py-2 font-medium">Nama Peminjam</th>
                        <th class="text-left px-4 py-2 font-medium">Status</th>
                        <th class="text-left px-4 py-2 font-medium">Dipinjam / Dikembalikan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($log as $pinjaman)
                        <tr class="cursor-pointer hover:bg-slate-50 focus:outline-none focus-visible:bg-teal-50"
                            tabindex="0"
                            role="button"
                            title="Klik untuk melihat detail pinjaman"
                            onclick="bukaDetailPinjaman({{ $pinjaman->id }})"
                            onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); bukaDetailPinjaman({{ $pinjaman->id }}); }">
                            <td class="px-4 py-2.5">
                                <p class="text-slate-800">{{ $pinjaman->peminjamLabel() }}</p>
                                <p class="text-[11px] text-slate-400">
                                    {{ \App\Models\ToolLoan::BORROWER[$pinjaman->borrower_type] ?? $pinjaman->borrower_type }}
                                </p>
                            </td>
                            <td class="px-4 py-2.5">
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
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $warnaStatusPinjaman }}">
                                    {{ $pinjaman->statusLabel() }}
                                </span>
                                @if($pinjaman->returned_at !== null && $pinjaman->return_note)
                                    <p class="mt-1 max-w-[14rem] text-[11px] text-slate-500">{{ $pinjaman->return_note }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-xs text-slate-600">
                                <p>Dipinjam: {{ $pinjaman->borrowed_at?->format('d/m/Y H:i') ?? '-' }}</p>
                                <p>Dikembalikan: {{ $pinjaman->returned_at?->format('d/m/Y H:i') ?? '-' }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-sm text-slate-500">
                                Belum ada log peminjaman pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @foreach($log as $pinjaman)
            @include('alat.partials._modal-pinjaman', ['pinjaman' => $pinjaman])
        @endforeach

        @if($log->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">
                {{ $log->links() }}
            </div>
        @endif
    </div>
</div>

@if($bolehMeminjamkan)
    @include('tools.partials._modal-pinjam', [
        'daftarTeknisi'    => $daftarTeknisi,
        'daftarDepartemen' => $daftarDepartemen,
        'aksiPinjamkan'    => route('alat.pinjamkan'),
    ])
    @include('tools.partials._modal-kembali')
@endif

@if($bolehTulis)
    @include('tools.partials._modal-alat', ['daftarRak' => $daftarRak, 'daftarKelompok' => $daftarKelompok])
@endif

<div id="modal-kelengkapan-alat" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-kelengkapan-alat">
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-popup-kelengkapan></div>
    <div class="relative flex min-h-full items-center justify-center p-3 sm:p-6">
        <div class="w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div class="min-w-0">
                    <h3 id="judul-kelengkapan-alat" class="text-sm font-semibold text-slate-900">Kelengkapan</h3>
                    <p class="truncate text-xs text-slate-500">{{ $alat->name }} ({{ $alat->code }})</p>
                </div>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-popup-kelengkapan>&times;</button>
            </div>
            <div class="max-h-[70vh] overflow-y-auto px-4 py-3">
                @forelse($alat->kelengkapans as $item)
                    <div class="flex items-start justify-between gap-2 border-b border-slate-100 py-2.5 text-sm last:border-0">
                        <div class="flex min-w-0 flex-1 items-start gap-2">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-teal-50 text-[10px] font-semibold text-teal-700">{{ $loop->iteration }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="min-w-0 break-words font-medium text-slate-800">{{ $item->nama }}</p>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $item->kelasKondisi() }}">
                                        {{ $item->kondisiLabel() }}
                                    </span>
                                </div>
                                @if(filled($item->keterangan))
                                    <p class="mt-1 whitespace-pre-line text-xs text-slate-500">{{ $item->keterangan }}</p>
                                @endif
                            </div>
                        </div>
                        @if($bolehKelolaKelengkapan)
                            <form method="POST" action="{{ route('tools.kelengkapan.destroy', $item) }}"
                                  class="shrink-0"
                                  onsubmit="return confirm('Hapus kelengkapan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Hapus kelengkapan" aria-label="Hapus kelengkapan"
                                        class="rounded-lg p-1.5 text-base leading-none text-slate-400 hover:bg-rose-50 hover:text-rose-600">
                                    &times;
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-slate-500">Belum ada data kelengkapan.</p>
                @endforelse
            </div>
            <div class="flex justify-end border-t border-slate-100 px-4 py-3">
                <button type="button" class="rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-700" data-tutup-popup-kelengkapan>Tutup</button>
            </div>
        </div>
    </div>
</div>

<div id="modal-keterangan-alat" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-keterangan-alat">
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-popup-keterangan></div>
    <div class="relative flex min-h-full items-center justify-center p-3 sm:p-6">
        <div class="w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div class="min-w-0">
                    <h3 id="judul-keterangan-alat" class="text-sm font-semibold text-slate-900">Keterangan</h3>
                    <p class="truncate text-xs text-slate-500">{{ $alat->name }} ({{ $alat->code }})</p>
                </div>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-popup-keterangan>&times;</button>
            </div>
            <div class="max-h-[70vh] overflow-y-auto px-4 py-3">
                @forelse($alat->keterangans as $item)
                    <div class="flex items-start justify-between gap-2 border-b border-slate-100 py-2.5 last:border-0">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $item->kondisi === \App\Models\ToolLoan::KONDISI_RUSAK ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $item->kondisiLabel() }}
                                </span>
                                @if($item->created_at)
                                    <span class="text-[10px] text-slate-400">{{ $item->created_at->format('d/m/Y H:i') }}</span>
                                @endif
                            </div>
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-800">{{ $item->keterangan }}</p>
                        </div>
                        @if($bolehKelolaKelengkapan)
                            <form method="POST" action="{{ route('tools.keterangan.destroy', $item) }}"
                                  class="shrink-0"
                                  onsubmit="return confirm('Hapus keterangan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Hapus keterangan" aria-label="Hapus keterangan"
                                        class="rounded-lg p-1.5 text-base leading-none text-slate-400 hover:bg-rose-50 hover:text-rose-600">
                                    &times;
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-slate-500">Belum ada keterangan kondisi.</p>
                @endforelse
            </div>
            <div class="flex justify-end border-t border-slate-100 px-4 py-3">
                <button type="button" class="rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-700" data-tutup-popup-keterangan>Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function bukaDetailPinjaman(id) {
    var modal = document.getElementById('detail-pinjaman-' + id);

    if (modal) {
        modal.style.display = 'flex';
    }
}

function tutupDetailPinjaman(id) {
    var modal = document.getElementById('detail-pinjaman-' + id);

    if (modal) {
        modal.style.display = 'none';
    }
}

document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') {
        return;
    }

    document.querySelectorAll('[data-modal-pinjaman]').forEach(function (modal) {
        modal.style.display = 'none';
    });
});

(function () {
    function pasangPopup(idModal, atributBuka, atributTutup) {
        const modal = document.getElementById(idModal);

        if (! modal) {
            return;
        }

        function buka() {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function tutup() {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-buka-' + atributBuka + ']').forEach(function (tombol) {
            tombol.addEventListener('click', buka);
        });

        modal.querySelectorAll('[' + atributTutup + ']').forEach(function (tombol) {
            tombol.addEventListener('click', tutup);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && ! modal.classList.contains('hidden')) {
                tutup();
            }
        });
    }

    pasangPopup('modal-kelengkapan-alat', 'popup-kelengkapan', 'data-tutup-popup-kelengkapan');
    pasangPopup('modal-keterangan-alat', 'popup-keterangan', 'data-tutup-popup-keterangan');
})();
</script>
@endpush
