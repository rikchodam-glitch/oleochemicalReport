<div id="modal-box-pinjam" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-box-pinjam">
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-box-pinjam></div>

    <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
        <div class="my-2 w-full max-w-2xl overflow-y-auto overscroll-contain rounded-xl border border-slate-200 bg-white shadow-xl sm:my-6 max-h-[calc(100vh-1.5rem)] sm:max-h-[calc(100vh-3rem)]">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3">
                <h3 id="judul-box-pinjam" class="text-sm font-semibold text-slate-900">Pinjam Tools Box</h3>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100"
                        aria-label="Tutup" data-tutup-box-pinjam>&times;</button>
            </div>

            <form method="POST" action="{{ route('tools.boxes.pinjam') }}" class="space-y-3 p-4">
                @csrf

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Pilih Tools Box</label>
                    <select name="tool_box_id" id="box-pilih"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                        <option value="">— Custom (pilih alat sendiri) —</option>
                        @foreach(($daftarBox ?? collect()) as $box)
                            <option value="{{ $box->id }}">{{ $box->name }} ({{ $box->tools_count }} alat)</option>
                        @endforeach
                    </select>
                </div>

                <div id="box-custom" class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-xs font-medium text-slate-600">Pilih alat</label>
                        <span class="text-[10px] text-slate-400">Centang alat yang tersedia</span>
                    </div>
                    <div data-box-picker>
                        <input type="search" data-cari-alat-box placeholder="Cari alat..."
                               class="mb-2 w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500">
                        <div data-daftar-alat-box class="max-h-56 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2">
                            @foreach(($daftarAlat ?? collect()) as $alat)
                                <label data-alat-box-item
                                       data-cari-alat="{{ strtolower($alat->name . ' ' . $alat->code . ' ' . ($alat->rack?->location?->name ?? '') . ' ' . ($alat->rack?->name ?? '')) }}"
                                       class="flex items-start gap-2 rounded px-1.5 py-1 text-xs {{ $alat->status !== \App\Models\Tool::STATUS_TERSEDIA ? 'opacity-50' : '' }}">
                                    <input type="checkbox" name="tool_ids[]" value="{{ $alat->id }}"
                                           @disabled($alat->status !== \App\Models\Tool::STATUS_TERSEDIA)
                                           class="mt-0.5 rounded border-slate-300">
                                    <span class="min-w-0">
                                        <span class="block font-medium text-slate-700">{{ $alat->name }} <span class="font-mono text-slate-400">{{ $alat->code }}</span></span>
                                        <span class="block text-[10px] text-slate-400">{{ $alat->rack?->location?->name ?? '-' }} / {{ $alat->rack?->name ?? '-' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <input type="text" name="box_name" id="box-nama" maxlength="150" placeholder="Nama box custom (opsional)"
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    <label class="flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="simpan_box" value="1" class="rounded border-slate-300">
                        Simpan pilihan ini sebagai Tools Box
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <label class="flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input type="radio" name="borrower_type" value="teknisi" checked class="text-teal-600">
                        Teknisi
                    </label>
                    <label class="flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input type="radio" name="borrower_type" value="non_teknisi" class="text-teal-600">
                        Non-Teknisi
                    </label>
                </div>

                <div id="box-teknisi">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Nama teknisi</label>
                    <select name="technician_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Pilih teknisi</option>
                        @foreach(($daftarTeknisi ?? []) as $bagian)
                            <optgroup label="{{ $bagian['label'] }}">
                                @foreach($bagian['items'] as $teknisi)
                                    <option value="{{ $teknisi['id'] }}">{{ $teknisi['name'] }} — {{ $teknisi['nik'] }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div id="box-non-teknisi" class="hidden space-y-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Nama peminjam</label>
                        <input type="text" name="borrower_name" maxlength="150"
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Departemen</label>
                        <select name="borrower_department_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                            <option value="">Tanpa departemen</option>
                            @foreach(($daftarDepartemen ?? []) as $departemen)
                                <option value="{{ $departemen->id }}">{{ $departemen->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Catatan (opsional)</label>
                    <textarea name="catatan" rows="2" maxlength="1000"
                              class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
                </div>

                <div class="sticky bottom-0 -mx-4 -mb-4 flex justify-end gap-2 border-t border-slate-100 bg-white px-4 py-3">
                    <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50" data-tutup-box-pinjam>Batal</button>
                    <button type="submit" class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">Pinjamkan Box</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modal-box-pinjam');
    const pilih = document.getElementById('box-pilih');
    const custom = document.getElementById('box-custom');
    const teknisi = document.getElementById('box-teknisi');
    const nonTeknisi = document.getElementById('box-non-teknisi');

    if (!modal || !pilih) return;

    function aturCustom() {
        custom.classList.toggle('hidden', pilih.value !== '');
    }

    function aturPeminjam() {
        const non = document.querySelector('#modal-box-pinjam input[name="borrower_type"]:checked')?.value === 'non_teknisi';
        teknisi.classList.toggle('hidden', non);
        nonTeknisi.classList.toggle('hidden', !non);
    }

    document.querySelectorAll('[data-buka-box-pinjam]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });
    });

    document.querySelectorAll('[data-tutup-box-pinjam]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && ! modal.classList.contains('hidden')) {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    });

    pilih.addEventListener('change', aturCustom);
    document.querySelectorAll('#modal-box-pinjam input[name="borrower_type"]').forEach(function (radio) {
        radio.addEventListener('change', aturPeminjam);
    });

    const cariAlat = modal.querySelector('[data-cari-alat-box]');
    const daftarAlat = modal.querySelector('[data-daftar-alat-box]');

    if (cariAlat && daftarAlat) {
        cariAlat.addEventListener('input', function () {
            const kata = cariAlat.value.toLowerCase().trim().split(/\s+/).filter(Boolean);

            daftarAlat.querySelectorAll('[data-alat-box-item]').forEach(function (item) {
                const cocok = kata.every(function (k) {
                    return (item.dataset.cariAlat || '').toLowerCase().includes(k);
                });
                item.classList.toggle('hidden', ! cocok);
            });
        });
    }

    aturCustom();
    aturPeminjam();
})();
</script>
@endpush
