{{-- Popup pengembalian alat: pilih kondisi per barang dan isi catatan bila
     Tidak Lengkap/Rusak. Dipakai card dashboard, halaman detail, dan Riwayat. --}}
<div id="modal-kembali" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-modal-kembali">
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-modal-kembali></div>

    <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
        <div class="my-2 flex max-h-[calc(100vh-1.5rem)] w-full max-w-2xl flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:my-6 sm:max-h-[calc(100vh-3rem)]">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div>
                    <h3 id="judul-modal-kembali" class="text-sm font-semibold text-slate-900">Kembalikan Alat</h3>
                    <p class="text-xs text-slate-500">Pilih kondisi tiap barang. Catatan wajib untuk Tidak Lengkap atau Rusak.</p>
                </div>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-modal-kembali>&times;</button>
            </div>

            <form id="form-kembali" method="POST" action="{{ route('tools.loans.kembalikan-banyak') }}" class="flex min-h-0 flex-1 flex-col">
                @csrf
                <div id="daftar-kembali" class="flex-1 space-y-3 overflow-y-auto p-4"></div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 px-4 py-3">
                    <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50" data-tutup-modal-kembali>
                        Batal
                    </button>
                    <button type="submit" class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-600">
                        Kembalikan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<template id="baris-kembali-template">
    <div class="rounded-lg border border-slate-200 p-3" data-baris-kembali>
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-900" data-nama></p>
                <p class="font-mono text-[11px] text-slate-400" data-kode></p>
            </div>
            <input type="hidden" name="loan_ids[]" data-input-id>
        </div>

        <div class="mt-2 grid grid-cols-3 gap-1.5">
            <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 px-2 py-1.5 text-[11px] text-slate-600">
                <input type="radio" value="lengkap" data-kondisi checked class="text-teal-600">
                Lengkap
            </label>
            <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 px-2 py-1.5 text-[11px] text-slate-600">
                <input type="radio" value="tidak_lengkap" data-kondisi class="text-teal-600">
                Tidak Lengkap
            </label>
            <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 px-2 py-1.5 text-[11px] text-slate-600">
                <input type="radio" value="rusak" data-kondisi class="text-teal-600">
                Rusak
            </label>
        </div>

        <div class="mt-2 hidden" data-bungkus-catatan>
            <textarea rows="2" maxlength="1000" data-catatan-kembali
                      class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                      placeholder="Tulis remarks/catatan kondisi..."></textarea>
        </div>
    </div>
</template>

@push('scripts')
<script>
(function () {
    if (window.__modalKembaliTerpasang) {
        return;
    }

    var modal = document.getElementById('modal-kembali');
    var daftar = document.getElementById('daftar-kembali');
    var template = document.getElementById('baris-kembali-template');

    if (!modal || !daftar || !template) {
        return;
    }

    window.__modalKembaliTerpasang = true;

    /**
     * Tutup popup pengembalian.
     *
     * @return {void}
     */
    function tutup() {
        modal.classList.add('hidden');
    }

    /**
     * Buka popup pengembalian dan isi daftar barang yang dipilih.
     *
     * @param  {Array<{id:string|number,nama:string,kode:string}>} items
     * @return {void}
     */
    window.bukaModalKembali = function (items) {
        if (! Array.isArray(items) || items.length === 0) {
            return;
        }

        daftar.innerHTML = '';

        items.forEach(function (item) {
            var baris = template.content.firstElementChild.cloneNode(true);
            var catatan = baris.querySelector('[data-catatan-kembali]');
            var bungkus = baris.querySelector('[data-bungkus-catatan]');

            baris.querySelector('[data-nama]').textContent = item.nama || ('Alat #' + item.id);
            baris.querySelector('[data-kode]').textContent = item.kode || '';
            baris.querySelector('[data-input-id]').value = item.id;

            catatan.name = 'notes[' + item.id + ']';

            baris.querySelectorAll('[data-kondisi]').forEach(function (radio) {
                radio.name = 'conditions[' + item.id + ']';
                radio.checked = radio.value === 'lengkap';

                radio.addEventListener('change', function () {
                    var perluCatatan = radio.value !== 'lengkap';
                    bungkus.classList.toggle('hidden', ! perluCatatan);
                    catatan.required = perluCatatan;

                    if (! perluCatatan) {
                        catatan.value = '';
                    }
                });
            });

            daftar.appendChild(baris);
        });

        modal.classList.remove('hidden');
    };

    document.querySelectorAll('[data-tutup-modal-kembali]').forEach(function (tombol) {
        tombol.addEventListener('click', tutup);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && ! modal.classList.contains('hidden')) {
            tutup();
        }
    });

    // Tombol Kembalikan pada card alat (dashboard/detail) membuka popup ini.
    document.addEventListener('click', function (event) {
        var tombol = event.target.closest('[data-kembalikan-card]');

        if (! tombol) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        window.bukaModalKembali([{
            id: tombol.dataset.loanId,
            nama: tombol.dataset.nama,
            kode: tombol.dataset.kode,
        }]);
    });
})();
</script>
@endpush
