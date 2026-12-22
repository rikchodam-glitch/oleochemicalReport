@php
    $daftarBank = $equipmentTypeBank ?? \App\Models\EquipmentType::query()->orderBy('name')->get();
    $namaBank = collect($daftarBank)
        ->map(fn ($tipe) => is_string($tipe) ? $tipe : $tipe->name)
        ->filter()
        ->values();
@endphp

<div id="modal-bank-equipment-type" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-bank-equipment-type">
    <div class="fixed inset-0 bg-slate-900/50" data-tutup-bank-equipment-type></div>

    <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
        <div class="my-2 w-full max-w-xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:my-6">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div>
                    <h3 id="judul-bank-equipment-type" class="text-sm font-semibold text-slate-900">Bank Equipment Type</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Kelola daftar tipe equipment agar tidak ada penulisan yang dobel.</p>
                </div>
                <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup" data-tutup-bank-equipment-type>&times;</button>
            </div>

            <div class="space-y-4 border-b border-slate-100 p-4">
                <div>
                    <label for="cari-bank-equipment-type" class="mb-1 block text-xs font-medium text-slate-600">Cari Equipment Type</label>
                    <input type="search" id="cari-bank-equipment-type" placeholder="Cari Equipment Type..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <form id="form-bank-equipment-type" method="POST" action="{{ route('assets.equipment-types.store') }}" class="space-y-2">
                    @csrf
                    <input type="hidden" name="_form" value="bank-equipment-type">
                    <label for="nama-bank-equipment-type" class="block text-xs font-medium text-slate-600">Tambah Equipment Type baru</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="text" name="name" id="nama-bank-equipment-type" value="{{ old('name') }}"
                               required maxlength="100" autocomplete="off"
                               placeholder="Contoh: PUMP"
                               class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" id="tombol-simpan-bank-equipment-type"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60">
                            Tambah
                        </button>
                    </div>
                    <p id="pesan-bank-equipment-type" class="hidden text-xs"></p>
                    @error('name')
                        <p class="text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </form>
            </div>

            <div class="p-4">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Daftar Equipment Type</p>
                    <span class="text-xs text-slate-400" id="jumlah-bank-equipment-type">{{ $namaBank->count() }} tipe</span>
                </div>

                <div id="daftar-bank-equipment-type" class="max-h-64 space-y-1 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50/60 p-2">
                    @forelse($namaBank as $namaTipe)
                        <div data-bank-equipment-type-item data-cari="{{ strtolower($namaTipe) }}" data-nama="{{ $namaTipe }}"
                             class="flex items-center justify-between gap-2 rounded-md border border-slate-200 bg-white px-3 py-2">
                            <span class="font-mono text-sm font-medium text-slate-800">{{ $namaTipe }}</span>
                        </div>
                    @empty
                        <p data-bank-equipment-type-kosong class="px-2 py-3 text-center text-xs text-slate-400">
                            Belum ada Equipment Type. Tambahkan lewat form di atas.
                        </p>
                    @endforelse
                    <p id="bank-equipment-type-tidak-cocok" class="hidden px-2 py-3 text-center text-xs text-slate-400">
                        Tidak ada Equipment Type yang cocok dengan pencarian.
                    </p>
                </div>
            </div>

            <div class="flex justify-end border-t border-slate-100 px-4 py-3">
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50" data-tutup-bank-equipment-type>
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modal-bank-equipment-type');

    if (! modal) {
        return;
    }

    const form       = document.getElementById('form-bank-equipment-type');
    const inputNama  = document.getElementById('nama-bank-equipment-type');
    const cari       = document.getElementById('cari-bank-equipment-type');
    const daftar     = document.getElementById('daftar-bank-equipment-type');
    const pesan      = document.getElementById('pesan-bank-equipment-type');
    const tidakCocok = document.getElementById('bank-equipment-type-tidak-cocok');
    const tombol     = document.getElementById('tombol-simpan-bank-equipment-type');
    const jumlah     = document.getElementById('jumlah-bank-equipment-type');

    function tampilkanPesan(teks, galat) {
        if (! pesan) return;
        pesan.textContent = teks;
        pesan.classList.remove('hidden', 'text-emerald-700', 'text-rose-600');
        pesan.classList.add(galat ? 'text-rose-600' : 'text-emerald-700');
    }

    function saringDaftar() {
        if (! daftar) return;

        const kata = (cari ? cari.value : '').trim().toLowerCase();
        let tampil = 0;

        daftar.querySelectorAll('[data-bank-equipment-type-item]').forEach(function (item) {
            const cocok = kata === '' || (item.dataset.cari || '').includes(kata);
            item.classList.toggle('hidden', ! cocok);
            if (cocok) tampil++;
        });

        const total = daftar.querySelectorAll('[data-bank-equipment-type-item]').length;

        if (tidakCocok) {
            tidakCocok.classList.toggle('hidden', ! (total > 0 && tampil === 0));
        }

        const kosong = daftar.querySelector('[data-bank-equipment-type-kosong]');
        if (kosong) {
            kosong.classList.toggle('hidden', total > 0);
        }
    }

    function tambahItemBank(nama) {
        if (! daftar) return;

        const ada = Array.from(daftar.querySelectorAll('[data-bank-equipment-type-item]'))
            .some((item) => (item.dataset.nama || '').toLowerCase() === nama.toLowerCase());

        if (ada) return;

        const kosong = daftar.querySelector('[data-bank-equipment-type-kosong]');
        if (kosong) kosong.remove();

        const item = document.createElement('div');
        item.className = 'flex items-center justify-between gap-2 rounded-md border border-slate-200 bg-white px-3 py-2';
        item.dataset.bankEquipmentTypeItem = '';
        item.dataset.cari = nama.toLowerCase();
        item.dataset.nama = nama;

        const label = document.createElement('span');
        label.className = 'font-mono text-sm font-medium text-slate-800';
        label.textContent = nama;

        item.appendChild(label);
        daftar.appendChild(item);

        if (jumlah) {
            jumlah.textContent = daftar.querySelectorAll('[data-bank-equipment-type-item]').length + ' tipe';
        }
    }

    function tambahOpsiKeFilter(nama) {
        document.querySelectorAll('select[name="equipment_type"]').forEach(function (select) {
            const sudahAda = Array.from(select.options).some(function (opsi) {
                return opsi.value.toLowerCase() === nama.toLowerCase();
            });

            if (! sudahAda) {
                const opsi = document.createElement('option');
                opsi.value = nama;
                opsi.textContent = nama;
                select.appendChild(opsi);
            }
        });
    }

    function buka() {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        saringDaftar();

        window.setTimeout(function () {
            if (inputNama) inputNama.focus();
        }, 50);
    }

    function tutup() {
        modal.classList.add('hidden');

        // Bila popup Tambah Asset masih terbuka di belakang, halaman tetap
        // dikunci supaya tidak ikut bergulir.
        const modalTambah = document.getElementById('modal-tambah-asset');

        if (! modalTambah || modalTambah.classList.contains('hidden')) {
            document.body.classList.remove('overflow-hidden');
        }
    }

    document.addEventListener('click', function (event) {
        if (event.target.closest('[data-buka-bank-equipment-type]')) {
            event.preventDefault();
            buka();
        }
    });

    modal.querySelectorAll('[data-tutup-bank-equipment-type]').forEach(function (el) {
        el.addEventListener('click', tutup);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && ! modal.classList.contains('hidden')) {
            tutup();
        }
    });

    if (cari) {
        cari.addEventListener('input', saringDaftar);
    }

    if (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            const nama = inputNama ? inputNama.value.trim() : '';

            if (nama === '') {
                tampilkanPesan('Nama Equipment Type wajib diisi.', true);
                if (inputNama) inputNama.focus();
                return;
            }

            if (tombol) tombol.disabled = true;

            try {
                const respon = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                const data = await respon.json().catch(function () { return {}; });

                if (! respon.ok) {
                    const galat = data.errors && data.errors.name ? data.errors.name[0] : (data.message || 'Gagal menambahkan Equipment Type.');
                    tampilkanPesan(galat, true);
                    return;
                }

                tambahItemBank(data.name);
                tambahOpsiKeFilter(data.name);
                window.dispatchEvent(new CustomEvent('equipment-type-baru', { detail: { name: data.name } }));

                form.reset();
                if (cari) cari.value = '';
                saringDaftar();
                tampilkanPesan(data.message || 'Equipment Type berhasil ditambahkan.', false);
                if (inputNama) inputNama.focus();
            } catch (galat) {
                tampilkanPesan('Gagal menambahkan Equipment Type. Silakan coba lagi.', true);
            } finally {
                if (tombol) tombol.disabled = false;
            }
        });
    }

    @if(session('buka_modal_bank_equipment_type') || ($errors->any() && old('_form') === 'bank-equipment-type'))
        buka();
    @endif
})();
</script>
@endpush
