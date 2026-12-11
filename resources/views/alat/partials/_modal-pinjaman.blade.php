@php
    $statusWarna = $pinjaman->returned_at !== null
        ? ($pinjaman->return_condition === \App\Models\ToolLoan::KONDISI_RUSAK
            ? 'bg-red-100 text-red-700'
            : ($pinjaman->return_condition === \App\Models\ToolLoan::KONDISI_TIDAK_LENGKAP
                ? 'bg-amber-100 text-amber-700'
                : 'bg-green-100 text-green-700'))
        : ($pinjaman->menungguPenerimaan() ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700');

    $petugas  = $pinjaman->handlerTechnician?->name ?? $pinjaman->handlerUser?->name ?? '-';
    $pengaju  = $pinjaman->returnRequesterTechnician?->name
        ?? $pinjaman->returnRequesterUser?->name
        ?? $pinjaman->peminjamLabel();
    $penerima = $pinjaman->returnerTechnician?->name ?? $pinjaman->returnerUser?->name;
@endphp

<div id="detail-pinjaman-{{ $pinjaman->id }}"
     data-modal-pinjaman
     style="display:none"
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="detail-pinjaman-judul-{{ $pinjaman->id }}">
    <div class="absolute inset-0 bg-black/50" onclick="tutupDetailPinjaman({{ $pinjaman->id }})"></div>

    <div class="relative max-h-[calc(100vh-2rem)] w-full max-w-lg overflow-y-auto rounded-xl bg-white p-5 shadow-xl">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 id="detail-pinjaman-judul-{{ $pinjaman->id }}" class="text-base font-semibold text-slate-900">Detail Pinjaman</h3>
                <p class="font-mono text-xs text-slate-500">{{ $pinjaman->kode }}</p>
            </div>
            <button type="button" onclick="tutupDetailPinjaman({{ $pinjaman->id }})"
                    class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    aria-label="Tutup">&times;</button>
        </div>

        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="shrink-0 text-slate-500">Status</dt>
                <dd>
                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $statusWarna }}">
                        {{ $pinjaman->statusLabel() }}
                    </span>
                </dd>
            </div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="shrink-0 text-slate-500">Peminjam</dt>
                <dd class="text-right text-slate-800">
                    {{ $pinjaman->peminjamLabel() }}
                    <span class="block text-[11px] text-slate-400">
                        {{ \App\Models\ToolLoan::BORROWER[$pinjaman->borrower_type] ?? $pinjaman->borrower_type }}
                    </span>
                </dd>
            </div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="shrink-0 text-slate-500">Penanganan</dt>
                <dd class="text-right text-slate-800">
                    {{ \App\Models\ToolLoan::HANDLED[$pinjaman->handled_by_type] ?? $pinjaman->handled_by_type }}
                </dd>
            </div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="shrink-0 text-slate-500">Petugas</dt>
                <dd class="text-right text-slate-800">{{ $petugas }}</dd>
            </div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="shrink-0 text-slate-500">Dipinjam</dt>
                <dd class="text-right text-slate-800">{{ $pinjaman->borrowed_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="shrink-0 text-slate-500">Dikembalikan</dt>
                <dd class="text-right text-slate-800">{{ $pinjaman->returned_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>

            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="shrink-0 text-slate-500">Durasi</dt>
                <dd class="text-right text-slate-800">{{ $pinjaman->durasiTeks() }}</dd>
            </div>

            @if($pinjaman->returned_at !== null)
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                    <dt class="shrink-0 text-slate-500">Kondisi kembali</dt>
                    <dd class="text-right text-slate-800">{{ $pinjaman->returnConditionLabel() }}</dd>
                </div>
            @endif

            @if($pinjaman->returned_at !== null && $pinjaman->return_note)
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                    <dt class="shrink-0 text-slate-500">Catatan kembali</dt>
                    <dd class="text-right text-slate-800">{{ $pinjaman->return_note }}</dd>
                </div>
            @endif

            @if($pinjaman->return_requested_at)
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                    <dt class="shrink-0 text-slate-500">Pengajuan kembali</dt>
                    <dd class="text-right text-slate-800">
                        {{ $pinjaman->return_requested_at->format('d/m/Y H:i') }}
                        <span class="block text-[11px] text-slate-400">oleh {{ $pengaju }}</span>
                    </dd>
                </div>
            @endif

            @if($pinjaman->returned_at !== null && $penerima)
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-2">
                    <dt class="shrink-0 text-slate-500">Penerima</dt>
                    <dd class="text-right text-slate-800">{{ $penerima }}</dd>
                </div>
            @endif

            @if($pinjaman->catatan)
                <div class="flex items-start justify-between gap-4">
                    <dt class="shrink-0 text-slate-500">Catatan pinjam</dt>
                    <dd class="text-right text-slate-800">{{ $pinjaman->catatan }}</dd>
                </div>
            @endif
        </dl>
    </div>
</div>
