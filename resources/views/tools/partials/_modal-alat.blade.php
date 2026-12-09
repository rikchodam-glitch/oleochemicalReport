<div id="modal-alat" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-modal-alat">
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-modal-alat></div>

    <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
        <div data-panel-alat class="w-full max-w-2xl my-2 sm:my-6 overflow-y-auto overscroll-contain rounded-xl border border-slate-200 bg-white shadow-xl max-h-[calc(100vh-1.5rem)] sm:max-h-[calc(100vh-3rem)]">
            <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
                <h3 id="judul-modal-alat" class="text-sm font-semibold text-slate-900">Tambah Alat</h3>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-modal-alat>&times;</button>
            </div>

        <form id="form-alat" method="POST" action="{{ route('tools.items.store') }}" enctype="multipart/form-data" class="p-4 space-y-3">
            @csrf
            <input type="hidden" name="_method" id="alat-method" value="">
            <input type="hidden" name="kembali"
                   value="{{ request()->routeIs('tools.index') ? request()->getRequestUri() : route('tools.index') }}">

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Rak penyimpanan</label>
                <select name="tool_rack_id" id="alat-rack" required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    @forelse(($daftarRak ?? collect())->groupBy(fn ($rak) => $rak->location?->name ?? 'Tanpa Lokasi') as $namaLokasi => $rakLokasi)
                        <optgroup label="{{ $namaLokasi }}">
                            @foreach($rakLokasi as $rak)
                                <option value="{{ $rak->id }}" data-rak-id="{{ $rak->id }}" @selected((string) old('tool_rack_id') === (string) $rak->id)>{{ $rak->name }}</option>
                            @endforeach
                        </optgroup>
                    @empty
                        <option value="">Belum ada rak</option>
                    @endforelse
                </select>
                @if(($daftarRak ?? collect())->isEmpty())
                    <p class="text-[11px] text-amber-700 mt-1">Buat Lemari dan Rak lebih dulu di Setting.</p>
                @endif
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Kelompok alat</label>
                <select name="tool_group_id" id="alat-kelompok" required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                    @forelse(($daftarKelompok ?? collect()) as $kelompok)
                        <option value="{{ $kelompok->id }}" @selected((string) old('tool_group_id') === (string) $kelompok->id)>{{ $kelompok->name }}</option>
                    @empty
                        <option value="">Belum ada kelompok</option>
                    @endforelse
                </select>
                @if(($daftarKelompok ?? collect())->isEmpty())
                    <p class="text-[11px] text-amber-700 mt-1">Buat kelompok lebih dulu di Setting.</p>
                @endif
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Nama alat</label>
                <input type="text" name="name" id="alat-nama" maxlength="150" required value="{{ old('name') }}"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                       placeholder="Contoh: Bor Batrai 18V">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Kode unit</label>
                <input type="text" name="code" id="alat-kode" maxlength="50" required
                       class="w-full rounded-lg border-slate-300 text-sm uppercase focus:border-teal-500 focus:ring-teal-500"
                       value="{{ old('code', 'EPE-MTC-') }}"
                       placeholder="EPE-MTC-001">
                <p class="mt-1 text-[11px] text-slate-400">
                    Prefix <span class="font-mono font-semibold text-slate-600">EPE-MTC-</span> otomatis; isi bagian belakangnya saja.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                    <select name="status" id="alat-status"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
                        <option value="tersedia" @selected(old('status', 'tersedia') === 'tersedia')>Tersedia</option>
                        <option value="rusak" @selected(old('status') === 'rusak')>Rusak</option>
                    </select>
                    <p id="alat-status-catatan" class="hidden text-[11px] text-amber-700 mt-1">
                        Alat sedang dipinjam; status mengikuti transaksi.
                    </p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Foto alat</label>
                    <input type="file" name="photo" accept="image/*"
                           class="w-full text-xs rounded-lg border border-slate-300 px-2 py-1.5">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Catatan (opsional)</label>
                <textarea name="note" id="alat-catatan" rows="2" maxlength="2000"
                          class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">{{ old('note') }}</textarea>
            </div>

            <label id="bungkus-hapus-foto" class="hidden items-center gap-2 text-xs text-rose-700">
                <input type="checkbox" name="hapus_foto" value="1" class="rounded border-slate-300">
                Hapus foto lama
            </label>

            <div class="sticky bottom-0 z-10 -mx-4 -mb-4 mt-1 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-white px-4 py-3">
                <button type="button" class="px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-600 hover:bg-slate-50" data-tutup-modal-alat>
                    Batal
                </button>
                <button type="submit" name="aksi" value="tambah" id="tombol-simpan-tambah"
                        class="px-3 py-2 rounded-lg border border-teal-300 bg-teal-50 text-sm font-semibold text-teal-700 hover:bg-teal-100">
                    Tambah
                </button>
                <button type="submit" name="aksi" value="simpan"
                        class="px-4 py-2 rounded-lg bg-teal-600 text-sm font-semibold text-white hover:bg-teal-700">
                    Simpan
                </button>
            </div>
        </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modal-alat');
    const panel = modal ? modal.querySelector('[data-panel-alat]') : null;
    const form = document.getElementById('form-alat');
    const judul = document.getElementById('judul-modal-alat');
    const method = document.getElementById('alat-method');
    const rack = document.getElementById('alat-rack');
    const kelompok = document.getElementById('alat-kelompok');
    const nama = document.getElementById('alat-nama');
    const kode = document.getElementById('alat-kode');
    const status = document.getElementById('alat-status');
    const catatan = document.getElementById('alat-catatan');
    const hapusFoto = document.getElementById('bungkus-hapus-foto');
    const catatanStatus = document.getElementById('alat-status-catatan');
    const tombolTambah = document.getElementById('tombol-simpan-tambah');
    const PREFIX_KODE = 'EPE-MTC-';
    let mode = 'create';

    if (!modal || !form) return;

    function kodeDenganPrefix() {
        let nilai = (kode.value || '').toUpperCase().replace(/\s+/g, '');

        if (! nilai.startsWith(PREFIX_KODE)) {
            nilai = PREFIX_KODE + nilai;
        }

        kode.value = nilai;

        if (nilai === PREFIX_KODE) {
            kode.setCustomValidity('Isi bagian belakang kode unit.');
        } else {
            kode.setCustomValidity('');
        }
    }

    function buka() {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        if (panel) panel.scrollTop = 0;
    }

    function tutup() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function siapkanTambah(pertahankan) {
        form.action = '{{ route('tools.items.store') }}';
        method.value = '';
        judul.textContent = 'Tambah Alat';
        mode = 'create';
        if (tombolTambah) tombolTambah.classList.remove('hidden');
        kode.value = PREFIX_KODE;
        kode.setCustomValidity('');

        if (! pertahankan) {
            nama.value = '';
            status.value = 'tersedia';
            catatan.value = '';
        }

        status.disabled = false;
        hapusFoto.classList.add('hidden');
        hapusFoto.classList.remove('flex');

        const cekHapus = hapusFoto.querySelector('input[name="hapus_foto"]');
        if (cekHapus) cekHapus.checked = false;

        catatanStatus.classList.add('hidden');
        buka();

        setTimeout(function () {
            kode.focus();
            kode.setSelectionRange(kode.value.length, kode.value.length);
        }, 50);
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && ! modal.classList.contains('hidden')) {
            tutup();
        }
    });

    document.querySelectorAll('[data-tutup-modal-alat]').forEach(function (el) {
        el.addEventListener('click', tutup);
    });

    kode.addEventListener('blur', function () {
        if (mode === 'create') kodeDenganPrefix();
    });

    kode.addEventListener('input', function () {
        if (mode === 'create') kode.setCustomValidity('');
    });

    form.addEventListener('submit', function () {
        if (mode === 'create') kodeDenganPrefix();
    });

    const tambah = document.getElementById('tombol-tambah-alat');

    if (tambah) {
        tambah.addEventListener('click', function () {
            siapkanTambah(false);
        });
    }

    // Setelah tombol "Tambah" menyimpan alat, form dibuka kembali oleh server
    // dengan rak, kelompok, dan nama yang sama; kode unit kembali ke prefix.
    if ({{ session('buka_modal_alat') ? 'true' : 'false' }}) {
        siapkanTambah(true);
    }

    document.querySelectorAll('.tombol-edit-alat').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            mode = 'edit';
            if (tombolTambah) tombolTambah.classList.add('hidden');
            kode.setCustomValidity('');
            form.action = '{{ url('tools/alat') }}/' + tombol.dataset.id;
            method.value = 'PUT';
            judul.textContent = 'Edit Alat';
            rack.value = tombol.dataset.rak;
            kelompok.value = tombol.dataset.grup;
            nama.value = tombol.dataset.nama || '';
            kode.value = tombol.dataset.kode;
            catatan.value = tombol.dataset.catatan || '';

            const sedangDipinjam = tombol.dataset.status === 'dipakai';
            status.value = sedangDipinjam ? 'tersedia' : tombol.dataset.status;
            status.disabled = sedangDipinjam;
            catatanStatus.classList.toggle('hidden', !sedangDipinjam);

            const adaFoto = tombol.dataset.adaFoto === '1';
            hapusFoto.classList.toggle('hidden', !adaFoto);
            hapusFoto.classList.toggle('flex', adaFoto);

            buka();
        });
    });
})();
</script>
@endpush
