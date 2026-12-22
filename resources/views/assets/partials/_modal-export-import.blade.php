{{-- Popup gabungan Export/Import halaman Asset Management.
     Semua pilihan export memakai filter/pencarian yang sedang aktif. --}}
<div id="modal-export-import" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-modal-export-import">
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-modal-export-import></div>

    <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
        <div class="my-2 w-full max-w-xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:my-6">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div>
                    <h3 id="judul-modal-export-import" class="text-sm font-semibold text-slate-900">Export / Import Asset</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Pilih salah satu aksi export atau import di bawah.</p>
                </div>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-modal-export-import>&times;</button>
            </div>

            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2">
                <a href="{{ route('assets.export-excel', request()->query()) }}"
                   class="group flex items-start gap-3 rounded-xl border border-green-200 bg-green-50/60 p-3.5 transition-colors hover:border-green-300 hover:bg-green-50"
                   title="Export format import (tanpa baris cermin IT)">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-green-100 text-green-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-green-800">Export Excel (Import)</span>
                        <span class="mt-0.5 block text-[11px] leading-snug text-green-700/80">Format siap dipakai ulang untuk import, tanpa baris cermin IT.</span>
                    </span>
                </a>

                <a href="{{ route('assets.export-excel-lengkap', request()->query()) }}"
                   class="group flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-3.5 transition-colors hover:border-emerald-300 hover:bg-emerald-50"
                   title="Export semua data yang cocok dengan filter aktif, termasuk snapshot/foto dan perangkat IT">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-emerald-800">Export Excel Lengkap</span>
                        <span class="mt-0.5 block text-[11px] leading-snug text-emerald-700/80">Semua data sesuai filter aktif, termasuk snapshot/foto dan perangkat IT.</span>
                    </span>
                </a>

                <a href="{{ route('assets.export-csv', request()->query()) }}"
                   class="group flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 transition-colors hover:border-slate-300 hover:bg-slate-50">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-slate-800">Export CSV</span>
                        <span class="mt-0.5 block text-[11px] leading-snug text-slate-500">Export daftar asset sesuai filter aktif dalam format CSV.</span>
                    </span>
                </a>

                <a href="{{ route('assets.import') }}"
                   class="group flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50/60 p-3.5 transition-colors hover:border-blue-300 hover:bg-blue-50">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-blue-800">Import Excel</span>
                        <span class="mt-0.5 block text-[11px] leading-snug text-blue-700/80">Import data asset dari berkas Excel.</span>
                    </span>
                </a>
            </div>

            <div class="flex justify-end border-t border-slate-100 px-4 py-3">
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50" data-tutup-modal-export-import>
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modal-export-import');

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

    document.querySelectorAll('[data-buka-modal-export-import]').forEach(function (tombol) {
        tombol.addEventListener('click', buka);
    });

    modal.querySelectorAll('[data-tutup-modal-export-import]').forEach(function (tombol) {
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
