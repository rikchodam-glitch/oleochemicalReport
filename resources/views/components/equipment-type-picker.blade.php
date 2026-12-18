@props([
    'name' => 'equipment_type',
    'label' => 'Equipment Type',
    'selected' => null,
    'options' => null,
])

@php
    $daftarOpsi = collect($options ?? \App\Models\EquipmentType::daftarTersinkron())
        ->map(fn ($nilai) => trim((string) $nilai))
        ->filter()
        ->unique(fn ($nilai) => mb_strtolower($nilai))
        ->values()
        ->all();
    $nilaiAwal = old($name, $selected);
    $nilaiAwal = $nilaiAwal !== null ? (string) $nilaiAwal : '';
@endphp

<div x-data="equipmentTypePicker(@js($nilaiAwal), @js($daftarOpsi))" @click.outside="tutup()" class="space-y-1.5">
    <label class="block text-sm font-medium text-slate-700">{{ $label }}</label>

    <div class="relative">
        <input type="hidden" name="{{ $name }}" :value="terpilih" value="{{ $nilaiAwal }}">

        <div class="relative">
            <input type="text" x-model="cari" @focus="buka()" @input="buka()"
                   @keydown.arrow-down.prevent="pindah(1)"
                   @keydown.arrow-up.prevent="pindah(-1)"
                   @keydown.enter.prevent="pilihAktif()"
                   @keydown.escape="tutup()"
                   autocomplete="off" placeholder="Cari atau pilih Equipment Type..."
                   role="combobox" :aria-expanded="terbuka ? 'true' : 'false'"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 pr-9 font-mono text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <button type="button" @click="toggle()" tabindex="-1" aria-label="Buka daftar Equipment Type"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600">
                <svg class="h-4 w-4 transition-transform" :class="terbuka ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
        </div>

        <div x-show="terbuka" x-cloak class="absolute z-30 mt-1 w-full overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg">
            <div class="max-h-56 overflow-y-auto p-1">
                <button type="button" @click="pilih('')"
                        class="flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-sm text-slate-500 hover:bg-slate-50">
                    <span>— Tanpa Equipment Type —</span>
                </button>
                <template x-for="opsi in opsiTersaring()" :key="opsi">
                    <button type="button" @click="pilih(opsi)" @mouseenter="aktif = opsi"
                            :class="aktif === opsi ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-50'"
                            class="flex w-full items-center justify-between gap-2 rounded-md px-3 py-2 text-left font-mono text-sm">
                        <span x-text="opsi"></span>
                        <svg x-show="terpilih === opsi" class="h-4 w-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </button>
                </template>
                <p x-show="opsiTersaring().length === 0" class="px-3 py-2 text-xs text-slate-400">
                    Tidak ada Equipment Type yang cocok. Tambahkan lewat Bank Equipment Type.
                </p>
            </div>
        </div>
    </div>

    <p class="text-[11px] text-slate-400">
        Pilih dari Bank Equipment Type.
        <button type="button" data-buka-bank-equipment-type @click="tutup()" class="font-semibold text-blue-600 hover:text-blue-700">
            Kelola Bank Equipment Type
        </button>
    </p>

    @error($name)
        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
    @enderror
</div>

@once
    @push('scripts')
    <script>
    function equipmentTypePicker(awal, daftarAwal) {
        return {
            terpilih: awal ? String(awal) : '',
            cari: awal ? String(awal) : '',
            opsi: Array.isArray(daftarAwal) ? daftarAwal.slice() : [],
            terbuka: false,
            aktif: '',

            init() {
                window.addEventListener('equipment-type-baru', (event) => {
                    const nama = event && event.detail && event.detail.name ? String(event.detail.name) : '';

                    if (nama !== '' && ! this.opsi.some((item) => item.toLowerCase() === nama.toLowerCase())) {
                        this.opsi.push(nama);
                        this.opsi.sort((a, b) => a.localeCompare(b));
                    }
                });
            },

            opsiTersaring() {
                const kata = this.cari.trim().toLowerCase();

                if (kata === '' || kata === this.terpilih.toLowerCase()) {
                    return this.opsi;
                }

                return this.opsi.filter((opsi) => opsi.toLowerCase().includes(kata));
            },

            buka() {
                this.terbuka = true;
                this.aktif = this.terpilih || (this.opsiTersaring()[0] || '');
            },

            tutup() {
                this.terbuka = false;
                this.aktif = '';
            },

            toggle() {
                if (this.terbuka) {
                    this.tutup();
                } else {
                    this.buka();
                }
            },

            pindah(arah) {
                if (! this.terbuka) {
                    this.buka();
                }

                const daftar = this.opsiTersaring();

                if (daftar.length === 0) {
                    return;
                }

                const indeks = daftar.indexOf(this.aktif);
                let baru = indeks + arah;

                if (baru < 0) baru = daftar.length - 1;
                if (baru >= daftar.length) baru = 0;

                this.aktif = daftar[baru];
            },

            pilih(nilai) {
                this.terpilih = nilai || '';
                this.cari = nilai || '';
                this.tutup();
            },

            pilihAktif() {
                if (this.terbuka && this.aktif) {
                    this.pilih(this.aktif);
                }
            },
        };
    }
    </script>
    @endpush
@endonce
