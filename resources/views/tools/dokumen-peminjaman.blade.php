<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Pengembalian Alat - {{ $boxLoan->name }}</title>
    @vite('resources/css/app.css')
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        .lembar {
            width: 210mm;
            max-width: 100%;
            min-height: 297mm;
            margin: 0 auto;
            background: #ffffff;
            font-family: 'Times New Roman', Times, serif;
            color: #111827;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .lembar {
                width: auto;
                max-width: none;
                min-height: auto;
                padding: 0 !important;
                border: 0 !important;
                box-shadow: none !important;
            }

            .hindari-pecah {
                break-inside: avoid;
            }

            thead {
                display: table-header-group;
            }

            tr {
                break-inside: avoid;
            }
        }
    </style>
</head>
@php
    $kondisiLengkap = \App\Models\ToolLoan::KONDISI_LENGKAP;
    $kondisiTidakLengkap = \App\Models\ToolLoan::KONDISI_TIDAK_LENGKAP;
    $kondisiRusak = \App\Models\ToolLoan::KONDISI_RUSAK;
    $jumlahNormal = $items->filter(
        fn ($loan) => ($loan->return_condition ?? $kondisiLengkap) === $kondisiLengkap
    )->count();
    $jumlahTidakNormal = $items->count() - $jumlahNormal;
    $itemsTidakLengkap = $items->filter(
        fn ($loan) => ($loan->return_condition ?? $kondisiLengkap) === $kondisiTidakLengkap
    );
    $itemsRusak = $items->filter(
        fn ($loan) => ($loan->return_condition ?? $kondisiLengkap) === $kondisiRusak
    );
    $departemen = $boxLoan->borrower_department_nama
        ?? $boxLoan->borrowerDepartment?->name
        ?? '-';
    $penerima = $boxLoan->handlerTechnician?->name
        ?? $boxLoan->handlerUser?->name
        ?? '................';
    $menitPinjam = $boxLoan->borrowed_at !== null && $boxLoan->returned_at !== null
        ? (int) $boxLoan->borrowed_at->diffInMinutes($boxLoan->returned_at, true)
        : 0;
    $durasi = $menitPinjam >= 60
        ? intdiv($menitPinjam, 60) . ' jam ' . ($menitPinjam % 60) . ' menit'
        : $menitPinjam . ' menit';
    $nomorBukti = 'BK-' . str_pad((string) $boxLoan->id, 4, '0', STR_PAD_LEFT)
        . '/' . ($boxLoan->returned_at?->format('Y') ?? now()->format('Y'));
    $bagianTidakNormal = [];

    if ($itemsTidakLengkap->isNotEmpty()) {
        $bagianTidakNormal[] = '<strong>Tidak Lengkap</strong> — <strong>'
            . e($itemsTidakLengkap->pluck('tool_name')->implode(', ')) . '</strong>';
    }

    if ($itemsRusak->isNotEmpty()) {
        $bagianTidakNormal[] = '<strong>Rusak</strong> — <strong>'
            . e($itemsRusak->pluck('tool_name')->implode(', ')) . '</strong>';
    }

    $teksTidakNormal = implode('; ', $bagianTidakNormal);
@endphp
<body class="min-h-screen bg-slate-200 p-4 sm:p-8">
    <div class="mx-auto max-w-[210mm] space-y-3">
        <div class="no-print flex justify-end gap-2">
            <a href="{{ route('tools.loans.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600">Kembali</a>
            <button type="button" onclick="window.print()" class="rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white">Cetak / Simpan PDF</button>
        </div>

        <div class="lembar border border-slate-300 p-8 shadow-lg">
            {{-- Kop dokumen --}}
            <div class="border-b-2 border-slate-900 pb-4 text-center">
                <h1 class="text-2xl font-bold uppercase tracking-[0.12em] text-slate-900">Bukti Pengembalian Alat</h1>
                <p class="mt-1 text-sm font-semibold uppercase tracking-[0.15em] text-slate-700">Departement Maintenance</p>
                <p class="mt-1 text-[11px] text-slate-700">
                    No. Bukti: <span class="font-bold">{{ $nomorBukti }}</span>
                    <span class="mx-2 text-slate-400">|</span>
                    Tanggal: {{ ($boxLoan->returned_at ?? now())->format('d/m/Y') }}
                </p>
            </div>

            {{-- Identitas transaksi --}}
            <table class="mt-5 w-full border-collapse border border-slate-400 text-[12px]">
                <tbody>
                    <tr>
                        <td class="w-[20%] border border-slate-400 bg-slate-100 px-3 py-1.5 font-semibold">Peminjam</td>
                        <td class="w-[30%] border border-slate-400 px-3 py-1.5 font-semibold">{{ $boxLoan->borrower_name }}</td>
                        <td class="w-[20%] border border-slate-400 bg-slate-100 px-3 py-1.5 font-semibold">Tanggal Pinjam</td>
                        <td class="w-[30%] border border-slate-400 px-3 py-1.5">{{ $boxLoan->borrowed_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="border border-slate-400 bg-slate-100 px-3 py-1.5 font-semibold">Departemen</td>
                        <td class="border border-slate-400 px-3 py-1.5">{{ $departemen }}</td>
                        <td class="border border-slate-400 bg-slate-100 px-3 py-1.5 font-semibold">Tanggal Kembali</td>
                        <td class="border border-slate-400 px-3 py-1.5">{{ $boxLoan->returned_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="border border-slate-400 bg-slate-100 px-3 py-1.5 font-semibold">Jenis Peminjam</td>
                        <td class="border border-slate-400 px-3 py-1.5">{{ \App\Models\ToolLoan::BORROWER[$boxLoan->borrower_type] ?? $boxLoan->borrower_type }}</td>
                        <td class="border border-slate-400 bg-slate-100 px-3 py-1.5 font-semibold">Lama Pinjam</td>
                        <td class="border border-slate-400 px-3 py-1.5">{{ $durasi }}</td>
                    </tr>
                </tbody>
            </table>

            {{-- Daftar alat dan kondisi pengembalian --}}
            <div class="mt-5 flex flex-wrap items-baseline justify-between gap-2">
                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-800">Daftar Alat yang Dikembalikan</p>
                @if($boxLoan->tool_box_id !== null)
                    <p class="text-[11px] text-slate-700">Tools Box: <span class="font-bold">{{ $boxLoan->name }}</span></p>
                @endif
            </div>
            <table class="mt-1.5 w-full border-collapse border border-slate-400 text-[12px]">
                <thead>
                    <tr class="bg-slate-100 text-[10px] uppercase tracking-wide">
                        <th class="w-[7%] border border-slate-400 px-2 py-2 text-center">No</th>
                        <th class="w-[30%] border border-slate-400 px-2 py-2 text-left">Nama Alat</th>
                        <th class="w-[16%] border border-slate-400 px-2 py-2 text-left">Kode</th>
                        <th class="w-[18%] border border-slate-400 px-2 py-2 text-center">Kondisi Kembali</th>
                        <th class="w-[29%] border border-slate-400 px-2 py-2 text-left">Catatan / Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $i => $loan)
                        @php
                            $normal = ($loan->return_condition ?? $kondisiLengkap) === $kondisiLengkap;
                            $catatan = $loan->return_note;
                        @endphp
                        <tr>
                            <td class="border border-slate-400 px-2 py-1.5 text-center">{{ $i + 1 }}</td>
                            <td class="border border-slate-400 px-2 py-1.5 font-semibold">{{ $loan->tool_name }}</td>
                            <td class="border border-slate-400 px-2 py-1.5 font-mono text-[11px]">{{ $loan->tool_code }}</td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center">
                                <span class="font-semibold">{{ $loan->returnConditionLabel() }}</span>
                                <span class="block text-[10px] {{ $normal ? 'text-slate-600' : 'font-semibold text-slate-900' }}">
                                    {{ $normal ? 'Normal' : 'Tidak Normal' }}
                                </span>
                            </td>
                            <td class="border border-slate-400 px-2 py-1.5">
                                {{ $catatan !== null && $catatan !== '' ? $catatan : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="border border-slate-400 px-2 py-3 text-center text-slate-500">
                                Tidak ada alat pada transaksi ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="mt-2 flex flex-wrap justify-end gap-x-6 gap-y-1 text-[11px] text-slate-700">
                <span>Jumlah alat: <span class="font-bold">{{ $items->count() }}</span></span>
                <span>Kembali normal: <span class="font-bold">{{ $jumlahNormal }}</span></span>
                <span>Tidak normal: <span class="font-bold">{{ $jumlahTidakNormal }}</span></span>
            </div>

            {{-- Pernyataan tanggung jawab, menyesuaikan kondisi alat --}}
            <div class="hindari-pecah mt-4 border border-slate-400 px-3 py-2.5 text-[11px] leading-relaxed text-slate-800">
                <p class="text-center text-[10px] font-bold uppercase tracking-[0.15em]">Pernyataan</p>
                @if($jumlahTidakNormal === 0)
                    <p class="mt-1 text-justify">
                        Peminjam menyatakan bahwa seluruh alat yang tercantum pada bukti ini telah
                        dikembalikan kepada Tool Keeper dengan kondisi <strong>Lengkap/Normal</strong>.
                        Dengan ini peminjam menyatakan telah menyerahkan seluruh alat dalam kondisi
                        seperti semula.
                    </p>
                @else
                    <p class="mt-1 text-justify">
                        Peminjam menyatakan bahwa seluruh alat yang tercantum pada bukti ini telah
                        dikembalikan kepada Tool Keeper dan diperiksa kondisinya bersama. Alat yang
                        dikembalikan dalam kondisi tidak normal: {!! $teksTidakNormal !!}. Alat yang
                        tidak lengkap, rusak, atau hilang menjadi tanggung jawab peminjam untuk
                        mengganti atau memperbaiki sesuai ketentuan perusahaan.
                    </p>
                @endif
            </div>

            {{-- Kotak tanda tangan --}}
            <div class="hindari-pecah mt-6">
                <table class="w-full table-fixed border-collapse text-center text-[11px]">
                    <tbody>
                        <tr>
                            <td class="w-1/3 border border-slate-400 p-2 align-top">
                                <p class="text-[10px] font-bold uppercase tracking-wide">Peminjam</p>
                                <p class="text-[9px] text-slate-500">Non-Teknisi</p>
                                <div class="h-20"></div>
                                <p class="border-t border-dotted border-slate-500 pt-1 font-semibold">{{ $boxLoan->borrower_name }}</p>
                                <p class="mt-1 text-[9px] text-slate-500">Tanda tangan &amp; nama terang</p>
                            </td>
                            <td class="w-1/3 border border-slate-400 p-2 align-top">
                                <p class="text-[10px] font-bold uppercase tracking-wide">Tool Keeper</p>
                                <p class="text-[9px] text-slate-500">Penerima</p>
                                <div class="h-20"></div>
                                <p class="border-t border-dotted border-slate-500 pt-1 font-semibold">{{ $penerima }}</p>
                                <p class="mt-1 text-[9px] text-slate-500">Tanda tangan &amp; nama terang</p>
                            </td>
                            <td class="w-1/3 border border-slate-400 p-2 align-top">
                                <p class="text-[10px] font-bold uppercase tracking-wide">Head of Dept. Maintenance</p>
                                <p class="text-[9px] text-slate-500">Mengetahui</p>
                                <div class="h-20"></div>
                                <p class="border-t border-dotted border-slate-500 pt-1 font-semibold">&nbsp;</p>
                                <p class="mt-1 text-[9px] text-slate-500">Tanda tangan &amp; nama terang</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
