@extends('layouts.app')

@section('title', 'Management Tools')
@section('title-url', route('dashboard'))

@section('content')
<div class="space-y-4">
    @include('tools.partials._tabs-teknisi')

    <form method="GET" action="{{ route('tools.history') }}" class="flex flex-wrap items-center gap-2">
        <div class="relative min-w-0 flex-1">
            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                </svg>
            </span>
            <input type="search" name="q" value="{{ $cari }}" autocomplete="off"
                   placeholder="Cari nama alat, kode, kondisi, atau catatan..."
                   class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Cari</button>
        @if($cari !== '')
            <a href="{{ route('tools.history') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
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
                    {{ $cari !== '' ? 'Tidak ada pinjaman aktif yang cocok dengan pencarian.' : 'Tidak ada alat yang sedang dipinjam.' }}
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-4 py-2 text-left font-medium">Alat</th>
                                <th class="px-4 py-2 text-left font-medium">Kode Pinjaman</th>
                                <th class="px-4 py-2 text-left font-medium">Tanggal Pinjam</th>
                                <th class="px-4 py-2 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($aktif as $pinjaman)
                                @php
                                    $namaAlat = $pinjaman->tool?->name ?? $pinjaman->tool_name;
                                    $lokasi   = $pinjaman->tool?->rack?->location?->name;
                                    $rak      = $pinjaman->tool?->rack?->name;
                                @endphp
                                <tr>
                                    <td class="px-4 py-2.5">
                                        @if($pinjaman->tool_id)
                                            <a href="{{ route('alat.show', $pinjaman->tool_id) }}"
                                               class="font-medium text-slate-800 hover:text-teal-700">{{ $namaAlat }}</a>
                                        @else
                                            <span class="font-medium text-slate-800">{{ $namaAlat }}</span>
                                        @endif
                                        <p class="text-[11px] text-slate-400">
                                            {{ $pinjaman->tool_code }} &middot; {{ $lokasi ?? '-' }} / {{ $rak ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-2.5 font-mono text-xs text-slate-500">{{ $pinjaman->kode }}</td>
                                    <td class="px-4 py-2.5 text-xs text-slate-600">
                                        <p>{{ $pinjaman->borrowed_at?->format('d/m/Y H:i') ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $pinjaman->durasiTeks() }}</p>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        @if($pinjaman->menungguPenerimaan())
                                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700">
                                                Menunggu diterima
                                            </span>
                                        @else
                                            <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700">
                                                Dipinjam
                                            </span>
                                        @endif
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
                    {{ $cari !== '' ? 'Tidak ada riwayat yang cocok dengan pencarian.' : 'Belum ada riwayat peminjaman.' }}
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-4 py-2 text-left font-medium">Alat</th>
                                <th class="px-4 py-2 text-left font-medium">Kode Pinjaman</th>
                                <th class="px-4 py-2 text-left font-medium">Tanggal Pinjam</th>
                                <th class="px-4 py-2 text-left font-medium">Tanggal Kembali</th>
                                <th class="px-4 py-2 text-left font-medium">Kondisi</th>
                                <th class="px-4 py-2 text-left font-medium">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($riwayat as $pinjaman)
                                @php
                                    $namaAlat = $pinjaman->tool?->name ?? $pinjaman->tool_name;
                                    $lokasi   = $pinjaman->tool?->rack?->location?->name;
                                    $rak      = $pinjaman->tool?->rack?->name;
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
                                               class="font-medium text-slate-800 hover:text-teal-700">{{ $namaAlat }}</a>
                                        @else
                                            <span class="font-medium text-slate-800">{{ $namaAlat }}</span>
                                        @endif
                                        <p class="text-[11px] text-slate-400">
                                            {{ $pinjaman->tool_code }} &middot; {{ $lokasi ?? '-' }} / {{ $rak ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-2.5 font-mono text-xs text-slate-500">{{ $pinjaman->kode }}</td>
                                    <td class="px-4 py-2.5 text-xs text-slate-600">{{ $pinjaman->borrowed_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-xs text-slate-600">{{ $pinjaman->returned_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td class="px-4 py-2.5">
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $warnaKondisi }}">
                                            {{ $pinjaman->returnConditionLabel() }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs text-slate-600">{{ $pinjaman->return_note ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($riwayat->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3">
                        {{ $riwayat->links() }}
                    </div>
                @endif
            @endif
        </div>
    @endif
</div>
@endsection
