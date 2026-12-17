@php
    $statusWarna = [
        'tersedia'      => 'bg-green-100 text-green-700',
        'tidak_lengkap' => 'bg-amber-100 text-amber-700',
        'dipakai'       => 'bg-amber-100 text-amber-700',
        'rusak'         => 'bg-red-100 text-red-700',
    ][$alat['status']] ?? 'bg-slate-100 text-slate-600';

    if (! empty($alat['menunggu_kembali'])) {
        $statusWarna = 'bg-amber-100 text-amber-700';
    }

    $bisaDipinjam = array_key_exists('bisa_dipinjam', $alat)
        ? (bool) $alat['bisa_dipinjam']
        : in_array($alat['status'], ['tersedia', 'tidak_lengkap'], true);
@endphp

<div class="group flex h-full cursor-pointer flex-col overflow-hidden rounded-xl border border-slate-200 bg-white transition-colors hover:border-teal-300 hover:shadow-sm"
     data-kartu-tool
     data-href-card="{{ route('alat.show', $alat['id']) }}"
     data-buka-tab="{{ route('alat.show', $alat['id']) }}"
     tabindex="0"
     role="link"
     aria-label="Buka detail {{ $alat['name'] }} ({{ $alat['code'] }})"
     data-cari="{{ strtolower($alat['name'] . ' ' . ($alat['group_name'] ?? '') . ' ' . $alat['code']) }}"
     data-lokasi="{{ $loopLokasiId ?? '' }}"
     data-rak="{{ $loopRakId ?? '' }}"
     data-status="{{ $alat['status'] }}">

    <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
        @include('tools.partials._foto-alat', [
            'fotoUrl' => $alat['foto_url'],
            'alt'     => $alat['name'],
        ])

        <span class="absolute left-1.5 top-1.5 rounded-full px-1.5 py-0.5 text-[9px] font-semibold {{ $statusWarna }}">
            {{ $alat['status_label'] }}
        </span>
    </div>

    <div class="flex flex-1 flex-col p-2">
        <p class="truncate text-xs font-semibold text-slate-900" title="{{ $alat['name'] }}">
            {{ $alat['name'] }}
        </p>
        <p class="font-mono text-[10px] text-slate-400">{{ $alat['code'] }}</p>
        @if(! empty($alat['group_name']) && $alat['group_name'] !== $alat['name'])
            <p class="truncate text-[10px] text-slate-400">{{ $alat['group_name'] }}</p>
        @endif

        <p class="mt-1 min-h-[14px] truncate text-[10px] text-slate-500">
            @if(! empty($alat['menunggu_kembali']))
                Menunggu keeper
            @elseif($alat['status'] === 'dipakai')
                Dipakai: {{ $alat['peminjam'] ?? '-' }}
            @elseif($alat['peminjam_terakhir'])
                Terakhir: {{ $alat['peminjam_terakhir'] }}
            @endif
        </p>

        <div class="mt-auto flex flex-wrap items-center gap-1 pt-1.5">
            @if($mode === 'admin')
                @if($bolehTulis && $bisaDipinjam && empty($alat['pinjaman_aktif_id']))
                    <button type="button"
                            class="tombol-pinjamkan flex-1 rounded-md bg-teal-600 px-2 py-1 text-[10px] font-semibold text-white hover:bg-teal-700"
                            data-id="{{ $alat['id'] }}"
                            data-nama="{{ $alat['name'] }} ({{ $alat['code'] }})">
                        Pinjamkan
                    </button>
                    <form method="POST" action="{{ route('tools.checkout.tool', $alat['id']) }}">
                        @csrf
                        <button type="submit" title="Tambahkan ke Checkout"
                                class="rounded-md border border-teal-300 px-2 py-1 text-teal-700 hover:bg-teal-50">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                        </button>
                    </form>
                @elseif($bolehTulis && ! empty($alat['pinjaman_aktif_id']))
                    <button type="button"
                            class="flex-1 rounded-md bg-amber-500 px-2 py-1 text-[10px] font-semibold text-white hover:bg-amber-600"
                            data-kembalikan-card
                            data-loan-id="{{ $alat['pinjaman_aktif_id'] }}"
                            data-nama="{{ $alat['name'] }}"
                            data-kode="{{ $alat['code'] }}"
                            title="Kembalikan alat">
                        Kembalikan
                    </button>
                @endif
            @else
                @if($alat['boleh_pinjam'])
                    <form method="POST" action="{{ route('alat.pinjam', $alat['id']) }}" class="flex-1"
                          onsubmit="return confirm('Pinjam {{ $alat['name'] }} ({{ $alat['code'] }}) untuk diri sendiri?')">
                        @csrf
                        <button type="submit" class="w-full rounded-md bg-teal-600 px-1.5 py-1 text-[10px] font-semibold text-white hover:bg-teal-700">
                            Pinjam
                        </button>
                    </form>
                @endif

                @if($alat['boleh_pinjamkan'])
                    <button type="button"
                            class="tombol-pinjamkan flex-1 rounded-md border border-teal-300 px-1.5 py-1 text-[10px] font-semibold text-teal-700 hover:bg-teal-50"
                            data-id="{{ $alat['id'] }}"
                            data-nama="{{ $alat['name'] }} ({{ $alat['code'] }})">
                        Pinjamkan
                    </button>
                @endif

                @if($alat['boleh_kembalikan'])
                    <form method="POST" action="{{ route('alat.kembali', $alat['pinjaman_aktif_id']) }}" class="flex-1"
                          onsubmit="return confirm('Ajukan pengembalian {{ $alat['name'] }} ({{ $alat['code'] }})?')">
                        @csrf
                        <button type="submit" class="w-full rounded-md bg-amber-500 px-1.5 py-1 text-[10px] font-semibold text-white hover:bg-amber-600">
                            Kembali
                        </button>
                    </form>
                @endif
            @endif
        </div>
    </div>
</div>
