@extends('layouts.app')

@section('title', 'Edit Asset')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-slate-700">Dashboard</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('assets.index') }}" class="hover:text-slate-700">Asset Management</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('assets.show', $asset) }}" class="hover:text-slate-700">{{ $asset->equipment_no ?? 'Detail' }}</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">Edit</span>
@endsection

@section('content')
    <div class="max-w-2xl">
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <form method="POST" action="{{ route('assets.update', $asset) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">Equipment No</label>
                        <div class="w-full border border-slate-200 bg-slate-50 rounded-lg px-3 py-2 text-sm font-mono text-slate-600">
                            {{ $asset->equipment_no ?? 'Belum ada' }}
                        </div>
                        <p class="text-xs text-slate-500">
                            Nomor ini dibuat sistem dan tidak dapat diubah manual.
                        </p>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">Tech Ident No</label>
                        <input type="text" name="tech_ident_no" value="{{ old('tech_ident_no', $asset->tech_ident_no) }}"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono">
                        @error('tech_ident_no') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-slate-700">Deskripsi</label>
                    <textarea name="description" rows="2"
                              class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('description', $asset->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <x-equipment-type-picker
                            name="equipment_type"
                            label="Equipment Type"
                            :selected="$asset->equipment_type"
                            :options="$opsiEquipType ?? null"
                        />
                    </div>
                    <x-funcloc-picker
                        name="funcloc_id"
                        label="Lokasi (Functional Location)"
                        :selected-id="$selectedFuncLocId"
                        :selected-label="$selectedFuncLocLabel"
                        placeholder="Cari kode atau nama lokasi..."
                    />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">Manufacturer</label>
                        <input type="text" name="manufacturer" value="{{ old('manufacturer', $asset->manufacturer) }}"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">Model Number</label>
                        <input type="text" name="model_number" value="{{ old('model_number', $asset->model_number) }}"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">Construct Year</label>
                        <input type="text" name="construct_year" value="{{ old('construct_year', $asset->construct_year) }}"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <input type="hidden" name="status" value="{{ old('status', $asset->status) }}">

                <div class="space-y-3 border-t border-slate-100 pt-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Foto Equipment</label>
                        <p class="text-xs text-slate-500">Bisa menambahkan lebih dari satu foto.</p>
                    </div>

                    @if(count($asset->photo_urls) > 0)
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @foreach($asset->photo_urls as $path => $url)
                                @php $fotoPath = $asset->photos[$path] ?? ''; @endphp
                                <label class="relative block aspect-square rounded-lg overflow-hidden border border-slate-200 bg-slate-50 group cursor-pointer">
                                    <img src="{{ $url }}" alt="Foto equipment" class="w-full h-full object-cover">
                                    <span class="absolute inset-x-0 bottom-0 bg-black/60 text-white text-[10px] px-2 py-1 flex items-center gap-1.5">
                                        <input type="checkbox" name="hapus_foto[]" value="{{ $fotoPath }}" class="rounded border-white/50 text-rose-600 focus:ring-rose-500">
                                        Hapus foto
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-slate-400">Belum ada foto.</p>
                    @endif

                    <div class="space-y-2">
                        <label for="photos" class="block text-xs font-medium text-slate-600">Tambah foto baru</label>

                        <div id="dropFoto" role="button" tabindex="0"
                             aria-controls="photos"
                             class="rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center cursor-pointer transition-colors hover:border-blue-400 hover:bg-blue-50/50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <svg class="mx-auto w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16a4 4 0 01-.88-7.9A5 5 0 1115.9 6H16a5 5 0 011 9.9M12 12v9m0-9l-3 3m3-3l3 3"/>
                            </svg>
                            <p class="mt-2 text-sm font-semibold text-slate-700">Tarik &amp; lepas foto ke sini</p>
                            <p class="text-xs text-slate-500">atau klik untuk memilih beberapa foto sekaligus</p>
                            <p class="text-[11px] text-slate-400 mt-1">JPG, PNG, WebP. Maksimal 10 MB per foto.</p>
                        </div>

                        <input type="file" name="photos[]" id="photos" multiple accept="image/*" class="sr-only">

                        <div id="galatFoto" class="hidden text-xs text-rose-600"></div>
                        <div id="previewFoto" class="grid grid-cols-3 sm:grid-cols-5 gap-2"></div>
                        <p id="jumlahFoto" class="text-[11px] text-slate-400"></p>
                    </div>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                        Simpan Perubahan
                    </button>
                    <a href="{{ route('assets.show', $asset) }}" class="px-4 py-2 border border-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-medium rounded-lg transition-colors">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>

    @include('assets.partials._modal-bank-equipment-type', ['equipmentTypeBank' => $opsiEquipType ?? collect()])
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input    = document.getElementById('photos');
    const drop     = document.getElementById('dropFoto');
    const preview  = document.getElementById('previewFoto');
    const galat    = document.getElementById('galatFoto');
    const jumlah   = document.getElementById('jumlahFoto');

    if (!input || !drop || !preview) return;

    const MAKS_BYTE = 10 * 1024 * 1024;
    const daftar    = [];
    const bisaTransfer = typeof DataTransfer !== 'undefined';

    /**
     * Tampilkan pesan galat validasi file.
     *
     * @param {string[]} pesan Daftar pesan
     */
    function tampilkanGalat(pesan) {
        if (!galat) return;

        galat.textContent = pesan.join(' ');
        galat.classList.toggle('hidden', pesan.length === 0);
    }

    /**
     * Sinkronkan daftar file ke input agar ikut terkirim bersama form.
     */
    function sinkronkanInput() {
        if (!bisaTransfer) return;

        try {
            const transfer = new DataTransfer();
            daftar.forEach(function (file) {
                transfer.items.add(file);
            });
            input.files = transfer.files;
        } catch (e) {
            tampilkanGalat(['Browser tidak mendukung penggabungan file. Pilih ulang semua foto sekaligus.']);
        }
    }

    /**
     * Render thumbnail dan tombol hapus untuk file yang akan diunggah.
     */
    function renderPreview() {
        preview.innerHTML = '';

        daftar.forEach(function (file, index) {
            const bungkus = document.createElement('div');
            bungkus.className = 'relative aspect-square rounded-lg overflow-hidden border border-slate-200 bg-slate-50 group';

            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = file.name;
            img.className = 'w-full h-full object-cover';
            img.onload = function () { URL.revokeObjectURL(img.src); };
            bungkus.appendChild(img);

            const hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.className = 'absolute top-1 right-1 w-6 h-6 rounded-full bg-black/70 text-white text-sm leading-none hover:bg-rose-600 transition-colors';
            hapus.setAttribute('aria-label', 'Hapus ' + file.name);
            hapus.textContent = '\u00d7';
            hapus.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                daftar.splice(index, 1);
                sinkronkanInput();
                renderPreview();
            });
            bungkus.appendChild(hapus);

            const nama = document.createElement('span');
            nama.className = 'absolute inset-x-0 bottom-0 bg-black/60 text-white text-[9px] px-1.5 py-1 truncate';
            nama.textContent = file.name;
            nama.title = file.name;
            bungkus.appendChild(nama);

            preview.appendChild(bungkus);
        });

        if (jumlah) {
            jumlah.textContent = daftar.length > 0
                ? daftar.length + ' foto baru siap diunggah.'
                : '';
        }
    }

    /**
     * Tambahkan file dari pemilih atau drag & drop.
     *
     * @param {FileList|File[]} fileList Daftar file
     */
    function tambahFile(fileList) {
        const ditolak = [];

        Array.from(fileList || []).forEach(function (file) {
            if (!file.type || !file.type.startsWith('image/')) {
                ditolak.push(file.name + ': bukan gambar.');
                return;
            }

            if (file.size > MAKS_BYTE) {
                ditolak.push(file.name + ': lebih dari 10 MB.');
                return;
            }

            const duplikat = daftar.some(function (lama) {
                return lama.name === file.name
                    && lama.size === file.size
                    && lama.lastModified === file.lastModified;
            });

            if (!duplikat) daftar.push(file);
        });

        tampilkanGalat(ditolak);
        sinkronkanInput();
        renderPreview();
    }

    input.addEventListener('change', function () {
        const file = Array.from(input.files || []);
        input.value = '';
        tambahFile(file);
    });

    drop.addEventListener('click', function () {
        input.click();
    });

    drop.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            input.click();
        }
    });

    ['dragenter', 'dragover'].forEach(function (namaEvent) {
        drop.addEventListener(namaEvent, function (event) {
            event.preventDefault();
            event.stopPropagation();
            drop.classList.add('border-blue-500', 'bg-blue-50');
        });
    });

    ['dragleave', 'drop'].forEach(function (namaEvent) {
        drop.addEventListener(namaEvent, function (event) {
            event.preventDefault();
            event.stopPropagation();
            drop.classList.remove('border-blue-500', 'bg-blue-50');
        });
    });

    drop.addEventListener('drop', function (event) {
        const file = event.dataTransfer ? event.dataTransfer.files : null;

        if (file && file.length > 0) {
            tambahFile(file);
        }
    });
});
</script>
@endpush
