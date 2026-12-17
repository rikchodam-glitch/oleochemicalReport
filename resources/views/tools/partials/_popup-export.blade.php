<div id="modal-export-tools" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-export-tools">
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-export-tools></div>

    <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
        <div class="my-2 w-full max-w-2xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:my-6">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div>
                    <h3 id="judul-export-tools" class="text-sm font-semibold text-slate-900">Export Excel Tools</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Atur pengelompokan dan kolom yang diikutkan. Berkas Excel memakai tata cetak A4 landscape.
                    </p>
                </div>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-export-tools>&times;</button>
            </div>

            <form method="GET" action="{{ route('tools.export') }}" class="max-h-[calc(100vh-10rem)] space-y-4 overflow-y-auto p-4">
                @if($kataKunci !== '')
                    <input type="hidden" name="search" value="{{ $kataKunci }}">
                @endif
                @foreach(['lokasi', 'rak', 'grup', 'status'] as $kunciFilter)
                    @if(! empty($filter[$kunciFilter]))
                        <input type="hidden" name="{{ $kunciFilter }}" value="{{ $filter[$kunciFilter] }}">
                    @endif
                @endforeach

                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Kelompokkan Berdasarkan</p>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 px-3 py-2.5 hover:bg-slate-50">
                            <input type="radio" name="group_by" value="kelompok" checked class="mt-0.5 text-teal-600 focus:ring-teal-500">
                            <span>
                                <span class="block text-sm font-medium text-slate-800">Kelompok</span>
                                <span class="block text-[11px] text-slate-500">Urutan baris per Kelompok, lalu Lokasi.</span>
                            </span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 px-3 py-2.5 hover:bg-slate-50">
                            <input type="radio" name="group_by" value="lokasi" class="mt-0.5 text-teal-600 focus:ring-teal-500">
                            <span>
                                <span class="block text-sm font-medium text-slate-800">Lokasi</span>
                                <span class="block text-[11px] text-slate-500">Urutan baris per Lokasi; kolom Lokasi pertama, Kelompok terakhir.</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Kolom Wajib</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach(\App\Exports\ToolsExport::WAJIB as $labelWajib)
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-teal-200 bg-teal-50 px-2.5 py-1.5 text-xs font-semibold text-teal-700">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                {{ $labelWajib }}
                            </span>
                        @endforeach
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">Kelompok, Tagging (kode unit), Nama Alat, dan Lokasi selalu diekspor.</p>
                </div>

                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Variabel Opsional
                        <span class="font-normal normal-case text-slate-400">(centang yang ingin diikutkan)</span>
                    </p>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach(($opsiKolom ?? \App\Exports\ToolsExport::OPSIONAL) as $kunciKolom => $labelKolom)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <input type="checkbox" name="kolom[]" value="{{ $kunciKolom }}"
                                       class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                                {{ $labelKolom }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] text-slate-500">
                    Export mengikuti pencarian dan filter dashboard yang sedang aktif.
                    Berkas memakai ukuran kertas A4, orientasi landscape, dan lebar disesuaikan 1 halaman.
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50" data-tutup-export-tools>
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

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modal-export-tools');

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

    document.querySelectorAll('[data-buka-export-tools]').forEach(function (tombol) {
        tombol.addEventListener('click', buka);
    });

    modal.querySelectorAll('[data-tutup-export-tools]').forEach(function (tombol) {
        tombol.addEventListener('click', tutup);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && ! modal.classList.contains('hidden')) {
            tutup();
        }
    });
})();
</script>
@endpush
