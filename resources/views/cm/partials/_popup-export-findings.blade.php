@push('modals')
<div id="modal-export-findings" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-export-findings" data-popup-export>
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-export></div>

    <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
        <div class="my-2 w-full max-w-2xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:my-6">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div>
                    <h3 id="judul-export-findings" class="text-sm font-semibold text-slate-900">Export Findings</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Data Finding CM untuk halaman Finding CM. Berkas Excel memakai tata cetak A4 landscape.
                    </p>
                </div>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-export>&times;</button>
            </div>

            <form method="GET" action="{{ route('cm.export-findings') }}" class="max-h-[calc(100vh-10rem)] space-y-4 overflow-y-auto p-4">
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Rentang Tanggal Temuan</p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600" for="findingExportDari">Dari</label>
                            <input type="date" id="findingExportDari" name="date_from" value="{{ request('date_from') }}"
                                   data-export-dari
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600" for="findingExportSampai">Sampai</label>
                            <input type="date" id="findingExportSampai" name="date_to" value="{{ request('date_to') }}"
                                   data-export-sampai
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                        </div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        <button type="button" class="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] text-slate-600 hover:bg-slate-50" data-export-cepat="hari-ini">Hari ini</button>
                        <button type="button" class="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] text-slate-600 hover:bg-slate-50" data-export-cepat="7hari">7 hari terakhir</button>
                        <button type="button" class="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] text-slate-600 hover:bg-slate-50" data-export-cepat="bulan-ini">Bulan ini</button>
                        <button type="button" class="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] text-slate-600 hover:bg-slate-50" data-export-cepat="bulan-lalu">Bulan lalu</button>
                        <button type="button" class="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] text-slate-600 hover:bg-slate-50" data-export-cepat="semua">Seluruh data</button>
                    </div>
                    <label class="mt-2 flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="tanpa_batas" value="1" data-export-tanpa-batas
                               class="rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                               {{ request('tanpa_batas') ? 'checked' : '' }}>
                        Seluruh data (abaikan rentang tanggal)
                    </label>
                    <p class="mt-1 text-[11px] text-slate-400" data-export-catatan></p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500" for="findingExportPt">PT Location</label>
                        <select id="findingExportPt" name="pt" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                            <option value="">Semua PT</option>
                            @foreach($ptList as $pt)
                                <option value="{{ $pt }}" {{ $filterPt === $pt ? 'selected' : '' }}>{{ $pt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500" for="findingExportStatus">Status</label>
                        <select id="findingExportStatus" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                            <option value="">Semua Status</option>
                            <option value="open" {{ $filterStatus === 'open' ? 'selected' : '' }}>Open</option>
                            <option value="closed" {{ $filterStatus === 'closed' ? 'selected' : '' }}>Closed</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500" for="findingExportPic">PIC</label>
                        <select id="findingExportPic" name="pic" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                            <option value="">Semua PIC</option>
                            <option value="__none" {{ $filterPic === '__none' ? 'selected' : '' }}>Tanpa PIC</option>
                            @foreach($picList as $pic)
                                <option value="{{ $pic }}" {{ $filterPic === $pic ? 'selected' : '' }}>{{ $pic }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500" for="findingExportSeverity">Severity</label>
                        <select id="findingExportSeverity" name="severity" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                            <option value="">Semua Severity</option>
                            @foreach(($severityList->isNotEmpty() ? $severityList : collect(['low', 'medium', 'high'])) as $severity)
                                <option value="{{ $severity }}" {{ $filterSeverity === $severity ? 'selected' : '' }}>{{ ucfirst($severity) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500" for="findingExportCari">Cari</label>
                        <input type="text" id="findingExportCari" name="search" value="{{ $search }}"
                               placeholder="Kode finding, tag equipment, deskripsi, kategori, PIC..."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                    </div>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] text-slate-500">
                    Export mengikuti filter halaman Finding CM yang sedang aktif (dapat diubah di sini).
                    Rentang tanggal membatasi tanggal temuan.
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
