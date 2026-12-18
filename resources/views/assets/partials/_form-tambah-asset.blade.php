@php
    $opsiEquipType = $opsiEquipType ?? \App\Models\EquipmentType::daftarTersinkron();
    $selectedFuncLocId = $selectedFuncLocId ?? old('funcloc_id');
    $selectedFuncLocLabel = $selectedFuncLocLabel ?? null;
@endphp

<input type="hidden" name="_form" value="tambah-asset">

<div class="mb-4 rounded-lg border border-teal-100 bg-teal-50 p-3">
    <p class="text-xs leading-relaxed text-teal-800">
        <span class="font-semibold">Equipment No dibuat otomatis oleh sistem</span>
        (id internal, mengikuti seri milik PT dari lokasi yang dipilih) sehingga tidak perlu
        diisi dan tidak bisa diubah manual. Data yang Anda isi cukup Deskripsi, Tech Ident No,
        Equipment Type, Lokasi, pabrikan/model/tahun, dan Status.
    </p>
</div>

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div class="space-y-1.5">
        <label class="block text-sm font-medium text-slate-700">Equipment No</label>
        <div class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm text-slate-500">
            <span id="pratinjau-equipment-no" data-pratinjau-equipment-no>Otomatis setelah lokasi dipilih</span>
        </div>
        <p class="text-xs text-slate-500">
            Nomor dibuat sistem mengikuti seri PT dari lokasi yang dipilih
            dan tidak dapat diisi/diubah manual.
        </p>
    </div>
    <div class="space-y-1.5">
        <label class="block text-sm font-medium text-slate-700">Tech Ident No</label>
        <input type="text" name="tech_ident_no" value="{{ old('tech_ident_no') }}"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        @error('tech_ident_no') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
    </div>
</div>

<div class="space-y-1.5">
    <label class="block text-sm font-medium text-slate-700">Deskripsi</label>
    <textarea name="description" rows="2"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('description') }}</textarea>
    @error('description') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
</div>

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div class="space-y-1.5">
        <x-equipment-type-picker
            name="equipment_type"
            label="Equipment Type"
            :selected="old('equipment_type')"
            :options="$opsiEquipType"
        />
    </div>
    <div class="space-y-1.5">
        <x-funcloc-picker
            name="funcloc_id"
            label="Lokasi (Functional Location)"
            :selected-id="$selectedFuncLocId"
            :selected-label="$selectedFuncLocLabel"
            placeholder="Cari kode atau nama lokasi..."
        />
    </div>
</div>

<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <div class="space-y-1.5">
        <label class="block text-sm font-medium text-slate-700">Manufacturer</label>
        <input type="text" name="manufacturer" value="{{ old('manufacturer') }}"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>
    <div class="space-y-1.5">
        <label class="block text-sm font-medium text-slate-700">Model Number</label>
        <input type="text" name="model_number" value="{{ old('model_number') }}"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>
    <div class="space-y-1.5">
        <label class="block text-sm font-medium text-slate-700">Construct Year</label>
        <input type="text" name="construct_year" value="{{ old('construct_year') }}"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>
</div>

<div class="space-y-1.5">
    <label class="block text-sm font-medium text-slate-700">Status</label>
    <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Aktif</option>
        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
        <option value="needs_review" {{ old('status') === 'needs_review' ? 'selected' : '' }}>Perlu Review</option>
    </select>
    @error('status') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
</div>

@once
    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-form-asset-baru]').forEach(function (form) {
            var pratinjau   = form.querySelector('[data-pratinjau-equipment-no]');
            var inputLokasi = form.querySelector('input[name="funcloc_id"]');

            if (! pratinjau || ! inputLokasi) {
                return;
            }

            var lokasiTerakhir = null;

            function tampilkanPratinjau() {
                var idLokasi = (inputLokasi.value || '').trim();

                if (idLokasi === lokasiTerakhir) {
                    return;
                }

                lokasiTerakhir = idLokasi;

                if (idLokasi === '') {
                    pratinjau.textContent = 'Otomatis setelah lokasi dipilih';
                    return;
                }

                pratinjau.textContent = 'Menghitung nomor otomatis...';

                var url = '{{ route('assets.locations.next-equipment-no') }}?funcloc_id=' + encodeURIComponent(idLokasi);

                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(function (respon) { return respon.json(); })
                    .then(function (data) {
                        if (! data.success) {
                            pratinjau.textContent = 'Nomor otomatis belum bisa dihitung untuk lokasi ini';
                            return;
                        }

                        pratinjau.textContent = data.equipment_no + (data.pt ? ' (PT ' + data.pt + ')' : '');
                    })
                    .catch(function () {
                        pratinjau.textContent = 'Nomor otomatis belum bisa dihitung untuk lokasi ini';
                    });
            }

            inputLokasi.addEventListener('input', tampilkanPratinjau);
            inputLokasi.addEventListener('change', tampilkanPratinjau);
            window.setInterval(tampilkanPratinjau, 700);
            tampilkanPratinjau();
        });
    });
    </script>
    @endpush
@endonce
