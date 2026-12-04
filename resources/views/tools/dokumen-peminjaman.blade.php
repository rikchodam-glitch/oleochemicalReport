<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $dokumen['judul'] }} - {{ $dokumen['nama'] }}</title>
    @vite('resources/css/app.css')
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
            .lembar { box-shadow: none !important; border: 0 !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 p-3 sm:p-8">
    <div class="mx-auto max-w-4xl space-y-3">
        <div class="no-print flex justify-end gap-2">
            <a href="{{ route('tools.loans.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600">Kembali</a>
            <button type="button" onclick="window.print()" class="rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white">Cetak / Simpan PDF</button>
        </div>

        <div class="lembar rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
            <div class="border-b-2 border-slate-800 pb-4 text-center">
                <h1 class="text-xl font-bold uppercase tracking-wide text-slate-900">{{ $dokumen['judul'] }}</h1>
                <p class="mt-1 text-sm text-slate-500">Management Tools</p>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div class="space-y-1">
                    <p><span class="inline-block w-28 text-slate-500">Tools Box</span><span class="font-semibold">{{ $dokumen['nama'] }}</span></p>
                    <p><span class="inline-block w-28 text-slate-500">Peminjam</span><span class="font-semibold">{{ $dokumen['peminjam'] }}</span></p>
                    <p><span class="inline-block w-28 text-slate-500">Tipe</span>{{ \App\Models\ToolLoan::BORROWER[$dokumen['borrower_type']] ?? $dokumen['borrower_type'] }}</p>
                </div>
                <div class="space-y-1 sm:text-right">
                    <p><span class="text-slate-500">Tanggal pinjam:</span> {{ $dokumen['borrowed_at']?->format('d/m/Y H:i') ?? '-' }}</p>
                    <p><span class="text-slate-500">Tanggal kembali:</span> {{ $dokumen['returned_at']?->format('d/m/Y H:i') ?? '-' }}</p>
                </div>
            </div>

            <div class="mt-6 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-300 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2 pr-3">No</th>
                            <th class="py-2 pr-3">Nama Alat</th>
                            <th class="py-2 pr-3">Kode</th>
                            <th class="py-2 pr-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($dokumen['items'] as $i => $loan)
                            <tr>
                                <td class="py-2 pr-3">{{ $i + 1 }}</td>
                                <td class="py-2 pr-3 font-medium text-slate-800">{{ $loan->tool_name }}</td>
                                <td class="py-2 pr-3 font-mono text-xs text-slate-500">{{ $loan->tool_code }}</td>
                                <td class="py-2 pr-3">{{ $loan->statusLabel() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($dokumen['borrower_type'] === \App\Models\ToolLoan::BORROWER_NON_TEKNISI)
                <div class="mt-10 grid grid-cols-1 gap-8 text-center text-sm sm:grid-cols-3">
                    <div>
                        <p class="text-slate-500">Peminjam</p>
                        <div class="mt-16 border-t border-slate-400 pt-1 font-semibold">{{ $dokumen['borrower_name'] }}</div>
                    </div>
                    <div>
                        <p class="text-slate-500">Tool Keeper</p>
                        <div class="mt-16 border-t border-slate-400 pt-1 font-semibold">{{ $dokumen['handler'] ?? '................' }}</div>
                    </div>
                    <div>
                        <p class="text-slate-500">Head of Dept. Maintenance</p>
                        <div class="mt-16 border-t border-slate-400 pt-1 font-semibold">&nbsp;</div>
                        <p class="mt-1 text-[10px] text-slate-400">Tanda tangan dan nama terang</p>
                    </div>
                </div>
            @else
                <div class="mt-10 grid grid-cols-1 gap-8 text-center text-sm sm:grid-cols-2">
                    <div>
                        <p class="text-slate-500">Peminjam</p>
                        <div class="mt-16 border-t border-slate-400 pt-1 font-semibold">{{ $dokumen['peminjam'] }}</div>
                    </div>
                    <div>
                        <p class="text-slate-500">Tool Keeper</p>
                        <div class="mt-16 border-t border-slate-400 pt-1 font-semibold">{{ $dokumen['handler'] ?? '................' }}</div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</body>
</html>
