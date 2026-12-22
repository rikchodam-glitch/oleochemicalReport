@extends('layouts.app')

@section('title', 'Cuti Saya')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-slate-700">Dashboard</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">Cuti Saya</span>
@endsection

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                
                <p class="text-sm text-slate-500 mt-1">
                    {{ $teknisi->name }} · NIK {{ $teknisi->nik ?? '-' }} ·
                    {{ \App\Models\Technician::GROUPS[$teknisi->group] ?? ($teknisi->group ?? '-') }}
                </p>
                <p class="text-xs text-slate-400 mt-1">
                    Cuti dicatat oleh Admin Reguler. Halaman ini hanya untuk melihat riwayat cuti Anda.
                </p>
            </div>
            <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-800">Kembali ke dashboard</a>
        </div>

        <div class="rounded-xl bg-blue-50 border border-blue-100 px-4 py-3 text-xs text-blue-800">
            Untuk mengajukan atau mengubah cuti, hubungi Admin Reguler. Perubahan cuti akan langsung memengaruhi target man hour.
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="hidden overflow-x-auto md:block" data-tabel-cuti-saya-desktop>
                <table class="w-full min-w-[720px] text-sm">
                    <thead class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Periode</th>
                            <th class="px-4 py-3 text-left font-semibold">Jenis</th>
                            <th class="px-4 py-3 text-left font-semibold">Alasan</th>
                            <th class="px-4 py-3 text-left font-semibold">Dicatat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($daftar as $cuti)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                                    {{ $cuti->tanggal_mulai->format('d/m/Y') }} – {{ $cuti->tanggal_selesai->format('d/m/Y') }}
                                    <p class="text-slate-400">{{ $cuti->jumlahHari() }} hari</p>
                                </td>
                                <td class="px-4 py-3 text-xs font-medium text-slate-700">{{ $cuti->labelJenis() }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500 max-w-sm">{{ $cuti->alasan ?: '-' }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $cuti->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-400">Belum ada cuti tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tampilan smartphone: daftar card cuti milik teknisi yang login. --}}
            <div class="divide-y divide-slate-100 md:hidden" data-tabel-cuti-saya-mobile>
                @forelse($daftar as $cuti)
                    <div class="px-4 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-slate-700">{{ $cuti->tanggal_mulai->format('d/m/Y') }} - {{ $cuti->tanggal_selesai->format('d/m/Y') }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $cuti->jumlahHari() }} hari</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-semibold text-teal-700">{{ $cuti->labelJenis() }}</span>
                        </div>

                        @if($cuti->alasan)
                            <p class="mt-2 whitespace-pre-line break-words text-xs text-slate-500">
                                <span class="text-slate-400">Alasan:</span> {{ $cuti->alasan }}
                            </p>
                        @endif

                        <p class="mt-1 text-[11px] text-slate-400">Dicatat {{ $cuti->created_at?->format('d/m/Y H:i') ?? '-' }}</p>
                    </div>
                @empty
                    <p class="px-4 py-10 text-center text-sm text-slate-400">Belum ada cuti tercatat.</p>
                @endforelse
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3">
                <p class="text-xs text-slate-400">Total {{ number_format($daftar->total(), 0, ',', '.') }} cuti.</p>
                {{ $daftar->links() }}
            </div>
        </div>
    </div>
@endsection
