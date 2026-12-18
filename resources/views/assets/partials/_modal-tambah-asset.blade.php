@php
    $oldFuncLocId = old('funcloc_id');
    $oldFuncLoc   = $oldFuncLocId ? \App\Models\FunctionalLocation::find($oldFuncLocId) : null;
    $selectedFuncLocIdModal = $oldFuncLoc?->id;
    $selectedFuncLocLabelModal = $oldFuncLoc
        ? trim($oldFuncLoc->code . ($oldFuncLoc->name && $oldFuncLoc->name !== $oldFuncLoc->code ? ' - ' . $oldFuncLoc->name : ''))
        : null;
    $opsiEquipTypeModal = $opsiEquipType ?? ($equipmentTypeBank?->pluck('name') ?? \App\Models\EquipmentType::daftarTersinkron());
@endphp

<div id="modal-tambah-asset" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-modal-tambah-asset">
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-modal-tambah-asset></div>

    <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
        <div class="my-2 w-full max-w-2xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:my-6">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div>
                    <h3 id="judul-modal-tambah-asset" class="text-sm font-semibold text-slate-900">Tambah Asset Baru</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Equipment No dibuat otomatis oleh sistem.</p>
                </div>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-modal-tambah-asset>&times;</button>
            </div>

            <form method="POST" action="{{ route('assets.store') }}" data-form-asset-baru
                  class="max-h-[calc(100vh-10rem)] space-y-4 overflow-y-auto p-4">
                @csrf
                @include('assets.partials._form-tambah-asset', [
                    'opsiEquipType'        => $opsiEquipTypeModal,
                    'selectedFuncLocId'    => $selectedFuncLocIdModal,
                    'selectedFuncLocLabel' => $selectedFuncLocLabelModal,
                ])

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50" data-tutup-modal-tambah-asset>
                        Batal
                    </button>
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-700">
                        Simpan Asset
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modal-tambah-asset');

    if (! modal) {
        return;
    }

    function buka() {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        window.setTimeout(function () {
            const input = modal.querySelector('input[name="tech_ident_no"]');
            if (input) input.focus();
        }, 50);
    }

    function tutup() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    document.querySelectorAll('[data-buka-modal-tambah-asset]').forEach(function (tombol) {
        tombol.addEventListener('click', buka);
    });

    modal.querySelectorAll('[data-tutup-modal-tambah-asset]').forEach(function (tombol) {
        tombol.addEventListener('click', tutup);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && ! modal.classList.contains('hidden')) {
            tutup();
        }
    });

    @if($errors->any() && old('_form') === 'tambah-asset')
        buka();
    @endif
})();
</script>
@endpush
