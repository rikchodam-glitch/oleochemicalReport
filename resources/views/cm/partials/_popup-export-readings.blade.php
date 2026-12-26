@push('modals')
<div id="modal-export-readings" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-export-readings" data-popup-export>
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-export></div>

    <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
        <div class="my-2 w-full max-w-2xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:my-6">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div>
                    <h3 id="judul-export-readings" class="text-sm font-semibold text-slate-900">Export Readings</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Data pembacaan Condition Monitoring untuk halaman Equipment Status. Berkas Excel memakai tata cetak A4 landscape.
                    </p>
                </div>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-export>&times;</button>
            </div>

            <form method="GET" action="{{ route('cm.export-readings') }}" class="max-h-[calc(100vh-10rem)] space-y-4 overflow-y-auto p-4">
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Rentang Tanggal Reading</p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600" for="readingExportDari">Dari</label>
                            <input type="date" id="readingExportDari" name="date_from" value="{{ request('date_from') }}"
                                   data-export-dari
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600" for="readingExportSampai">Sampai</label>
                            <input type="date" id="readingExportSampai" name="date_to" value="{{ request('date_to') }}"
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
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500" for="readingExportPt">PT Location</label>
                        <select id="readingExportPt" name="pt" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                            <option value="">Semua PT</option>
                            @foreach($ptList as $pt)
                                <option value="{{ $pt }}" {{ $filterPt === $pt ? 'selected' : '' }}>{{ $pt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500" for="readingExportCari">Cari Equipment</label>
                        <input type="text" id="readingExportCari" name="search" value="{{ $search }}"
                               placeholder="Tag / PT / nama / model..."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:ring-teal-500">
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Kondisi Reading</p>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach(['good' => 'Normal', 'alarm' => 'Alarm', 'danger' => 'Danger', 'visual_bad' => 'Visual Bad'] as $nilaiStatus => $labelStatus)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <input type="checkbox" name="status[]" value="{{ $nilaiStatus }}"
                                       class="rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                       {{ in_array($nilaiStatus, (array) $filterStatus, true) ? 'checked' : '' }}>
                                {{ $labelStatus }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">Biarkan kosong untuk semua kondisi reading.</p>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] text-slate-500">
                    Export mengikuti filter halaman Equipment Status yang sedang aktif (dapat diubah di sini).
                    Rentang tanggal membatasi tanggal reading; status menyaring kondisi reading.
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
