@push('modals')
@php
    $namaBulanExport = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $defaultBulanSampai = ((int) $filterTahun === (int) now()->year) ? max(1, (int) $bulanIni) : 12;
    $pilihBulanDari = (int) request('bulan_dari', 1);
    $pilihBulanSampai = (int) request('bulan_sampai', $defaultBulanSampai);
@endphp
<div id="modal-export-monitoring" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-export-monitoring" data-popup-export>
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-export></div>

    <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
        <div class="my-2 w-full max-w-2xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:my-6">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div>
                    <h3 id="judul-export-monitoring" class="text-sm font-semibold text-slate-900">Export Monitoring</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Data tracking bulanan Condition Monitoring untuk halaman CM Monitoring. Berkas Excel memakai tata cetak A4 landscape.
                    </p>
                </div>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-export>&times;</button>
            </div>

            <form method="GET" action="{{ route('cm.export-monitoring') }}" class="max-h-[calc(100vh-10rem)] space-y-4 overflow-y-auto p-4">
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Periode Bulanan</p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600" for="monitoringExportTahun">Tahun</label>
                            <select id="monitoringExportTahun" name="tahun" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                                @foreach($tahunList as $th)
                                    <option value="{{ $th }}" {{ (int) $filterTahun === (int) $th ? 'selected' : '' }}>{{ $th }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600" for="monitoringExportBulanDari">Bulan Dari</label>
                            <select id="monitoringExportBulanDari" name="bulan_dari" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                                @foreach($namaBulanExport as $angka => $nama)
                                    <option value="{{ $angka }}" {{ $pilihBulanDari === $angka ? 'selected' : '' }}>{{ $nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600" for="monitoringExportBulanSampai">Bulan Sampai</label>
                            <select id="monitoringExportBulanSampai" name="bulan_sampai" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                                @foreach($namaBulanExport as $angka => $nama)
                                    <option value="{{ $angka }}" {{ $pilihBulanSampai === $angka ? 'selected' : '' }}>{{ $nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">
                        Data monitoring bersifat bulanan, jadi periode diatur lewat tahun dan rentang bulan (bukan tanggal).
                    </p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500" for="monitoringExportPt">PT Location</label>
                    <select id="monitoringExportPt" name="pt" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Semua PT</option>
                        @foreach($ptList as $pt)
                            <option value="{{ $pt }}" {{ request('pt') === $pt ? 'selected' : '' }}>{{ $pt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] text-slate-500">
                    Export mengikuti filter tahun halaman CM Monitoring yang sedang aktif (dapat diubah di sini).
                    Bila bulan dari lebih besar dari bulan sampai, kedua bulan akan ditukar otomatis.
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50" data-tutup-export>
                        Batal
                    </button>
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        Download Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush
