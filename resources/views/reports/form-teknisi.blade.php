<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Laporan — {{ $teknisi?->name ?? 'Teknisi' }}</title>
    @vite('resources/css/app.css')
    <style>body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }</style>
</head>
<body class="bg-slate-50 min-h-screen py-5 px-3">
<div class="max-w-5xl mx-auto space-y-4">
    <div class="text-center">
        <h1 class="text-xl font-bold text-slate-900">Form Laporan Teknisi</h1>
        <p class="text-xs text-slate-500 mt-1">{{ $teknisi?->name }} · NIK {{ $teknisi?->nik ?? '-' }} · {{ \App\Models\Technician::GROUPS[$teknisi?->group] ?? ($teknisi?->group ?? '-') }}</p>
        <p class="text-[11px] text-slate-400 mt-1">Laporan dibuat atas nama akun ini. Tautan berlaku sampai {{ $tokenModel->expires_at->format('d/m/Y H:i') }}.</p>
    </div>

    @if($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('laporan.simpan', ['token' => $token]) }}" enctype="multipart/form-data" id="form-laporan" class="space-y-4">
        @csrf
        <div id="daftar-laporan" class="space-y-4"></div>

        <div class="flex flex-wrap items-center gap-3 bg-white rounded-xl border border-slate-200 p-4">
            <button type="button" id="tambah-laporan" class="px-4 py-2 rounded-lg border border-teal-300 text-teal-700 text-sm font-semibold hover:bg-teal-50">+ Tambah laporan</button>
            <button type="submit" class="px-5 py-2 rounded-lg text-sm font-semibold text-white" style="background-color:#0E9E8E;">Kirim semua laporan</button>
            <span class="text-xs text-slate-400">Maksimal 5 laporan per sesi. Semua laporan disimpan sekaligus.</span>
        </div>
    </form>
</div>

<template id="template-laporan">
    <div class="report-card bg-white rounded-xl border border-slate-200 shadow-sm p-4 space-y-4" data-report="__R__">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div>
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Laporan</p>
                <p class="text-sm font-semibold text-slate-900">Laporan <span class="nomor-laporan">1</span></p>
            </div>
            <button type="button" class="hapus-laporan text-xs font-semibold text-rose-600 hover:text-rose-700 hidden">Hapus laporan</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal laporan</label>
                <input type="date" name="reports[__R__][report_date]" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal kejadian (opsional)</label>
                <input type="date" name="reports[__R__][tanggal_kejadian]" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Klasifikasi pekerjaan</label>
                <select name="reports[__R__][work_classification]" class="klasifikasi w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500" required>
                    <option value="">- Pilih klasifikasi -</option>
                    <option value="zpm1">ZPM 1 - Corrective Maintenance</option>
                    <option value="zpm3">ZPM 3 - Preventive Maintenance</option>
                    <option value="zpm6">ZPM 6 - Planned Maintenance</option>
                    <option value="zpm5">ZPM 5 - Fabrikasi</option>
                    <option value="zpm7">ZPM 7 - Sipil</option>
                    <option value="zpm8">ZPM 8 - Project</option>
                    <option value="umum">UMUM</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Jenis pekerjaan</label>
                <select name="reports[__R__][jenis_pekerjaan]" class="jenis w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500" required disabled>
                    <option value="">Pilih klasifikasi dulu</option>
                </select>
            </div>
        </div>

        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Daftar Equipment</label>
                <span class="text-[11px] text-slate-400">Maks. {{ \App\Services\ReportFormService::MAKS_ITEM }} equipment</span>
            </div>
            <div class="equipment-list space-y-2"></div>
            <button type="button" class="tambah-equipment mt-2 inline-flex items-center gap-1.5 rounded-lg border border-teal-300 px-3 py-1.5 text-xs font-semibold text-teal-700 transition-colors hover:bg-teal-50 disabled:cursor-not-allowed disabled:opacity-50">
                + Tambah Equipment
            </button>
            <p class="text-[11px] text-slate-400 mt-1">
                Klik <span class="font-medium text-slate-500">+ Tambah Equipment</span> untuk mencari seperti halaman Assets atau memilih melalui hierarki.
                Untuk pekerjaan area tanpa equipment, pilih lokasi melalui tab <span class="font-medium text-slate-500">Hirarki Lokasi</span>.
            </p>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Deskripsi pekerjaan</label>
            <textarea name="reports[__R__][work_description]" rows="4" required class="deskripsi w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Jam mulai</label>
                <input type="time" name="reports[__R__][start_time]" required class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Jam selesai</label>
                <input type="time" name="reports[__R__][end_time]" required class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Root cause</label>
                <textarea name="reports[__R__][root_cause]" rows="3" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Temuan</label>
                <textarea name="reports[__R__][finding]" rows="3" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Foto dokumentasi</label>
                <div class="foto-dokumentasi-list space-y-2" data-name="reports[__R__][photos_documentation][]"></div>
                <button type="button" class="tambah-foto-dokumentasi mt-2 text-xs font-semibold text-teal-700 hover:text-teal-800">+ Tambah foto dokumentasi</button>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Foto hygiene clearance</label>
                <div class="foto-hygiene-list space-y-2" data-name="reports[__R__][photos_hygiene][]"></div>
                <button type="button" class="tambah-foto-hygiene mt-2 text-xs font-semibold text-teal-700 hover:text-teal-800">+ Tambah foto hygiene</button>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Kolaborator</label>
                <input type="text" class="cari-kolaborator rounded-lg border-slate-200 text-xs px-2 py-1 w-48" placeholder="Cari nama / NIK">
            </div>
            <div class="kolaborator-list max-h-56 overflow-y-auto rounded-lg border border-slate-200 divide-y divide-slate-100">
                @foreach(collect($kolaborator)->groupBy('section') as $section => $anggota)
                    <details class="kolaborator-group" open>
                        <summary class="px-3 py-2 cursor-pointer text-xs font-semibold text-slate-600 bg-slate-50">{{ \App\Models\Technician::SECTIONS[$section] ?? ($section ?: 'Lainnya') }}</summary>
                        @foreach($anggota as $rekan)
                            <label class="kolaborator-row flex items-center gap-2 px-3 py-2 text-xs hover:bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="reports[__R__][collaborator_ids][]" value="{{ $rekan['id'] }}" data-auto="{{ in_array($rekan['id'], $autoIds, true) ? '1' : '0' }}" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                                <span class="font-medium text-slate-700">{{ $rekan['name'] }}</span>
                                <span class="text-slate-400">{{ $rekan['nik'] }}</span>
                            </label>
                        @endforeach
                    </details>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 border border-slate-100 px-3 py-2">
            <div>
                <p class="text-xs font-medium text-slate-700">Status pekerjaan</p>
                <p class="text-[10px] text-slate-400">On = selesai, Off = lanjut</p>
            </div>
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <span class="text-xs text-slate-500">Lanjut</span>
                <input type="checkbox" class="status-toggle sr-only peer" checked>
                <input type="hidden" name="reports[__R__][final_status]" class="status-value" value="completed">
                <span class="w-10 h-5 rounded-full bg-slate-300 peer-checked:bg-teal-500 relative transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5"></span>
                <span class="text-xs text-slate-500">Selesai</span>
            </label>
        </div>

        <div class="equipment-popup hidden fixed inset-0 z-50 overflow-y-auto" data-equipment-popup role="dialog" aria-modal="true" aria-label="Pilih Equipment">
            <div class="fixed inset-0 bg-slate-900/50" data-tutup-popup-equipment></div>

            <div class="relative flex min-h-full items-start justify-center p-3 sm:p-6">
                <div class="my-2 w-full max-w-2xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:my-6">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">Pilih Equipment</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Cari seperti halaman Assets atau telusuri hirarki lokasi.</p>
                        </div>
                        <button type="button" class="rounded-lg p-1.5 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                                aria-label="Tutup" data-tutup-popup-equipment>&times;</button>
                    </div>

                    <div class="flex border-b border-slate-200 px-4">
                        <button type="button" data-tab-equipment="cari"
                                class="border-b-2 px-3 py-2.5 text-xs font-semibold transition-colors">
                            Cari Equipment
                        </button>
                        <button type="button" data-tab-equipment="hirarki"
                                class="border-b-2 px-3 py-2.5 text-xs font-semibold transition-colors">
                            Hirarki Lokasi
                        </button>
                    </div>

                    <div class="p-4">
                        <div data-panel-equipment="cari">
                            <label class="sr-only">Cari Equipment</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                                    </svg>
                                </span>
                                <input type="search" class="cari-equipment-global w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500"
                                       autocomplete="off" placeholder="Cari kode alat, deskripsi, tipe, atau lokasi...">
                            </div>
                            <p class="mt-1.5 text-[11px] text-slate-400">Ketik minimal 2 huruf. Pencarian mencakup seluruh data equipment seperti halaman Assets.</p>
                            <p class="status-cari-equipment mt-2 text-xs text-slate-500"></p>
                            <div class="hasil-cari-equipment hidden mt-2 max-h-72 overflow-y-auto divide-y divide-slate-100 rounded-lg border border-slate-200 bg-white"></div>
                        </div>

                        <div data-panel-equipment="hirarki" class="hidden">
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <select data-hirarki-level="0" disabled
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500 disabled:bg-slate-50 disabled:text-slate-400">
                                    <option value="">- Pilih PT -</option>
                                </select>
                                <select data-hirarki-level="1" disabled
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500 disabled:bg-slate-50 disabled:text-slate-400">
                                    <option value="">- Pilih Departemen -</option>
                                </select>
                                <select data-hirarki-level="2" disabled
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500 disabled:bg-slate-50 disabled:text-slate-400">
                                    <option value="">- Pilih Area -</option>
                                </select>
                                <select data-hirarki-level="3" disabled
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500 disabled:bg-slate-50 disabled:text-slate-400">
                                    <option value="">- Pilih Section -</option>
                                </select>
                            </div>
                            <input type="text" class="hierarki-cari mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500 disabled:bg-slate-50 disabled:text-slate-400"
                                   autocomplete="off" disabled placeholder="Saring equipment pada lokasi terpilih (minimal 2 huruf)">
                            <p class="hierarki-pesan mt-2 text-xs text-slate-500">
                                Pilih lokasi sampai Section untuk melihat equipment, atau pilih tombol "Pakai lokasi ini" untuk pekerjaan area.
                            </p>
                            <div class="hirarki-hasil hidden mt-2 max-h-64 overflow-y-auto rounded-lg border border-slate-200 bg-white"></div>
                        </div>

                        <p class="popup-pesan hidden mt-3 text-xs"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const token = @json($token);
    const urlApi = @json(url('/laporan')) + '/' + encodeURIComponent(token);
    const urlCariEquipment = urlApi + '/cari-equipment';
    const urlHirarki = urlApi + '/hirarki';
    const MAKS_ITEM = @json(\App\Services\ReportFormService::MAKS_ITEM);
    const MAKS_LAPORAN = @json(\App\Services\ReportFormService::MAKS_LAPORAN);
    const labelTingkat = ['PT', 'Departemen', 'Area', 'Section'];
    let deskripsiAwal = @json($deskripsiAwal);
    const jenisMap = {
        zpm1: [['EI', 'EI'], ['Mekanik', 'Mekanik'], ['IT', 'IT']],
        zpm6: [['EI', 'EI'], ['Mekanik', 'Mekanik'], ['IT', 'IT']],
        zpm3: [['CM/PM', 'CM/PM']],
        zpm5: [['Fabrikasi', 'Fabrikasi']],
        zpm7: [['Sipil', 'Sipil']],
        zpm8: [['Project', 'Project']],
        umum: [['UMUM', 'UMUM']],
    };
    const wadah = document.getElementById('daftar-laporan');
    const tmplLaporan = document.getElementById('template-laporan');
    let nextReport = 0;

    function renderPreview(input, preview) {
        const files = Array.from(input.files || []);
        preview.innerHTML = '';

        files.forEach(function (file) {
            const wrap = document.createElement('div');
            wrap.className = 'relative w-16 h-16 rounded-lg overflow-hidden border border-slate-200 bg-slate-100';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.className = 'w-full h-full object-cover';
            img.onload = () => URL.revokeObjectURL(img.src);
            wrap.appendChild(img);
            preview.appendChild(wrap);
        });

        if (files.length > 0) {
            const info = document.createElement('p');
            info.className = 'w-full text-[10px] text-emerald-700';
            info.textContent = files.length + ' foto dipilih.';
            preview.appendChild(info);
        }
    }

    function kompresGambar(file) {
        return new Promise(function (resolve) {
            if (!file.type.startsWith('image/') || file.size <= 1.5 * 1024 * 1024) {
                resolve(file);
                return;
            }

            const img = new Image();
            img.onload = function () {
                const maks = 1600;
                let w = img.width;
                let h = img.height;

                if (w > maks || h > maks) {
                    const rasio = Math.min(maks / w, maks / h);
                    w = Math.round(w * rasio);
                    h = Math.round(h * rasio);
                }

                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                canvas.getContext('2d').drawImage(img, 0, 0, w, h);

                canvas.toBlob(function (blob) {
                    if (!blob) {
                        resolve(file);
                        return;
                    }

                    const nama = file.name.replace(/\.(jpe?g|png|webp)$/i, '') + '.jpg';
                    resolve(new File([blob], nama, { type: 'image/jpeg' }));
                }, 'image/jpeg', 0.82);
            };
            img.onerror = function () { resolve(file); };
            img.src = URL.createObjectURL(file);
        });
    }

    async function kompresInput(input, preview) {
        const files = Array.from(input.files || []);

        if (input.dataset.compressing === '1' || !files.some(f => f.size > 1.5 * 1024 * 1024)) {
            return;
        }

        input.dataset.compressing = '1';

        try {
            const hasil = [];

            for (const file of files) {
                hasil.push(await kompresGambar(file));
            }

            if (window.DataTransfer) {
                const dt = new DataTransfer();
                hasil.forEach(f => dt.items.add(f));
                input.files = dt.files;
                renderPreview(input, preview);
            }
        } catch (e) {
            // Bila browser menolak penggantian file, file asli tetap dipakai.
        } finally {
            delete input.dataset.compressing;
        }
    }

    function bindFoto(input, preview) {
        input.addEventListener('change', function () {
            renderPreview(input, preview);
            kompresInput(input, preview);
        });
    }

    function tambahBarisFoto(container) {
        const row = document.createElement('div');
        row.className = 'foto-row flex items-start gap-2';

        const input = document.createElement('input');
        input.type = 'file';
        input.name = container.dataset.name;
        input.accept = 'image/*';
        input.multiple = true;
        input.className = 'foto-input w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:font-medium';

        const preview = document.createElement('div');
        preview.className = 'foto-preview flex flex-wrap gap-2';

        const hapus = document.createElement('button');
        hapus.type = 'button';
        hapus.textContent = '×';
        hapus.className = 'shrink-0 w-6 h-6 rounded-md bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold';
        hapus.addEventListener('click', function () {
            if (container.querySelectorAll('.foto-row').length > 1) row.remove();
            else {
                input.value = '';
                preview.innerHTML = '';
            }
        });

        row.append(input, preview, hapus);
        container.appendChild(row);
        bindFoto(input, preview);
    }

    function setupFotoList(card, listSelector, buttonSelector) {
        const container = card.querySelector(listSelector);
        const tombol = card.querySelector(buttonSelector);

        tombol.addEventListener('click', function () {
            tambahBarisFoto(container);
        });

        tambahBarisFoto(container);
    }

    function kodeAsset(asset) {
        return String(asset.tech_ident_no || asset.equipment_no || ('#' + asset.id));
    }

    function normalisasiAsset(asset) {
        const kode = kodeAsset(asset);
        const nama = String(asset.description || '').trim() || kode;
        const tipe = String(asset.equipment_type || '').trim();
        const lokasi = [asset.area_label, asset.functional_loc]
            .map(function (teks) { return String(teks || '').trim(); })
            .filter(Boolean)
            .join(' • ');

        return {
            assetId: String(asset.id),
            funclocId: String(asset.funcloc_id || ''),
            equipmentType: tipe,
            nama: nama,
            kode: kode,
            tipe: tipe,
            lokasi: lokasi,
            area: false,
        };
    }

    function normalisasiLokasi(induk) {
        const label = String(induk.label || induk.code || ('Lokasi #' + induk.id));

        return {
            assetId: '',
            funclocId: String(induk.id),
            equipmentType: '',
            nama: label,
            kode: String(induk.code || ''),
            tipe: '',
            lokasi: 'Pekerjaan area',
            area: true,
        };
    }

    function kunciItem(item) {
        return item.area ? 'f:' + item.funclocId : 'a:' + item.assetId;
    }

    function buatBarisPilihanAsset(asset, onPilih) {
        const tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.className = 'flex w-full items-start justify-between gap-3 px-3 py-2 text-left transition-colors hover:bg-teal-50';

        const info = document.createElement('span');
        info.className = 'min-w-0 flex-1';

        const kode = document.createElement('span');
        kode.className = 'block text-sm font-medium font-mono text-slate-800';
        kode.textContent = kodeAsset(asset);
        info.appendChild(kode);

        const deskripsi = document.createElement('span');
        deskripsi.className = 'block text-xs text-slate-600';
        deskripsi.textContent = String(asset.description || '').trim() || '(tanpa deskripsi)';
        info.appendChild(deskripsi);

        const meta = document.createElement('span');
        meta.className = 'block text-[11px] text-slate-400';
        meta.textContent = [asset.equipment_type, asset.area_label, asset.functional_loc]
            .map(function (teks) { return String(teks || '').trim(); })
            .filter(Boolean)
            .join(' • ');
        info.appendChild(meta);

        const aksi = document.createElement('span');
        aksi.className = 'shrink-0 rounded-lg bg-teal-600 px-2.5 py-1.5 text-[11px] font-semibold text-white';
        aksi.textContent = 'Pilih';

        tombol.appendChild(info);
        tombol.appendChild(aksi);
        tombol.addEventListener('click', function () { onPilih(asset); });

        return tombol;
    }

    function setupEquipment(card, reportIndex) {
        const list = card.querySelector('.equipment-list');
        const tombolTambah = card.querySelector('.tambah-equipment');
        const modal = card.querySelector('[data-equipment-popup]');
        const popupPesan = modal.querySelector('.popup-pesan');
        const tabButtons = Array.from(modal.querySelectorAll('[data-tab-equipment]'));
        const panelCari = modal.querySelector('[data-panel-equipment="cari"]');
        const panelHirarki = modal.querySelector('[data-panel-equipment="hirarki"]');
        const inputCari = modal.querySelector('.cari-equipment-global');
        const statusCari = modal.querySelector('.status-cari-equipment');
        const hasilCari = modal.querySelector('.hasil-cari-equipment');
        const selects = Array.from(modal.querySelectorAll('[data-hirarki-level]'));
        const inputHirarki = modal.querySelector('.hierarki-cari');
        const pesanHirarki = modal.querySelector('.hierarki-pesan');
        const hasilHirarki = modal.querySelector('.hirarki-hasil');
        const items = [];
        let tabAktif = 'cari';
        let timerCari = null;
        let timerHirarki = null;
        let urutanCari = 0;
        let urutanHirarki = 0;
        let hierarkiSiap = false;
        let simpulAktif = null;

        function aturPesanPopup(teks, jenis) {
            popupPesan.textContent = teks || '';
            popupPesan.classList.toggle('hidden', !teks);
            popupPesan.className = 'popup-pesan mt-3 text-xs ' + (jenis === 'galat' ? 'text-red-600' : 'text-teal-700');
            if (!teks) {
                popupPesan.classList.add('hidden');
                popupPesan.className = 'popup-pesan hidden mt-3 text-xs';
            }
        }

        function renderItems() {
            list.innerHTML = '';

            items.forEach(function (item, posisi) {
                const baris = document.createElement('div');
                baris.className = 'equipment-row flex items-start justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2';

                const info = document.createElement('div');
                info.className = 'min-w-0';

                const nama = document.createElement('p');
                nama.className = 'text-sm font-medium text-slate-800 break-words';
                nama.textContent = item.nama;
                info.appendChild(nama);

                const meta = document.createElement('p');
                meta.className = 'mt-0.5 text-[11px] text-slate-400 font-mono break-words';
                meta.textContent = [
                    item.area ? 'AREA' : null,
                    item.kode && item.kode !== item.nama ? item.kode : null,
                    item.tipe,
                    item.lokasi,
                ].filter(Boolean).join(' • ');
                info.appendChild(meta);

                baris.appendChild(info);

                const hapus = document.createElement('button');
                hapus.type = 'button';
                hapus.className = 'hapus-equipment shrink-0 rounded-lg border border-rose-200 px-2.5 py-1 text-[11px] font-semibold text-rose-600 transition-colors hover:bg-rose-50';
                hapus.textContent = 'Hapus';
                hapus.addEventListener('click', function () {
                    items.splice(posisi, 1);
                    renderItems();
                });
                baris.appendChild(hapus);

                const namaField = 'reports[' + reportIndex + '][items][' + posisi + ']';
                [
                    ['funcloc_id', item.funclocId],
                    ['asset_id', item.assetId],
                    ['equipment_type', item.equipmentType],
                ].forEach(function (pasangan) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = namaField + '[' + pasangan[0] + ']';
                    input.value = pasangan[1] || '';
                    baris.appendChild(input);
                });

                list.appendChild(baris);
            });

            tombolTambah.disabled = items.length >= MAKS_ITEM;
            tombolTambah.title = tombolTambah.disabled ? 'Maksimal ' + MAKS_ITEM + ' equipment per laporan.' : '';
        }

        function tambahItem(item) {
            if (items.length >= MAKS_ITEM) {
                aturPesanPopup('Maksimal ' + MAKS_ITEM + ' equipment per laporan.', 'galat');
                return false;
            }

            const kunci = kunciItem(item);
            if (items.some(function (ada) { return kunciItem(ada) === kunci; })) {
                aturPesanPopup('Equipment atau lokasi ini sudah ada di daftar.', 'galat');
                return false;
            }

            items.push(item);
            renderItems();
            tutupPopup();
            return true;
        }

        function gambarHasilCari(daftar, kunci) {
            hasilCari.innerHTML = '';

            if (!daftar.length) {
                statusCari.textContent = 'Equipment tidak ditemukan untuk "' + kunci + '".';
                hasilCari.classList.add('hidden');
                return;
            }

            statusCari.textContent = daftar.length + ' equipment ditemukan.';
            daftar.forEach(function (asset) {
                hasilCari.appendChild(buatBarisPilihanAsset(asset, function (dipilih) {
                    tambahItem(normalisasiAsset(dipilih));
                }));
            });
            hasilCari.classList.remove('hidden');
        }

        async function cariGlobal() {
            const kunci = inputCari.value.trim();
            const nomor = ++urutanCari;

            if (kunci.length < 2) {
                hasilCari.innerHTML = '';
                hasilCari.classList.add('hidden');
                statusCari.textContent = kunci === '' ? '' : 'Ketik minimal 2 huruf untuk mencari.';
                return;
            }

            statusCari.textContent = 'Mencari...';
            hasilCari.classList.add('hidden');

            try {
                const balasan = await fetch(urlCariEquipment + '?q=' + encodeURIComponent(kunci), {
                    headers: { 'Accept': 'application/json' },
                });

                if (!balasan.ok) throw new Error('gagal');
                const data = await balasan.json();
                if (nomor !== urutanCari) return;
                gambarHasilCari(data.data || [], kunci);
            } catch (galat) {
                if (nomor !== urutanCari) return;
                hasilCari.innerHTML = '';
                hasilCari.classList.add('hidden');
                statusCari.textContent = 'Pencarian gagal. Coba lagi.';
            }
        }

        function resetSelect(select, tingkat) {
            select.innerHTML = '';
            const kosong = document.createElement('option');
            kosong.value = '';
            kosong.textContent = '- Pilih ' + labelTingkat[tingkat] + ' -';
            select.appendChild(kosong);
            select.disabled = true;
        }

        function isiSelect(select, nodes) {
            const tingkat = parseInt(select.dataset.hirarkiLevel, 10);
            resetSelect(select, tingkat);
            nodes.forEach(function (node) {
                const opsi = document.createElement('option');
                opsi.value = node.id;
                opsi.textContent = node.label || node.code || ('#' + node.id);
                select.appendChild(opsi);
            });
            select.disabled = nodes.length === 0;
        }

        function gambarHasilHirarki(induk, assets, jumlah, kunci) {
            hasilHirarki.innerHTML = '';

            if (!induk) {
                hasilHirarki.classList.add('hidden');
                return;
            }

            const kepala = document.createElement('div');
            kepala.className = 'flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-3 py-2';

            const info = document.createElement('div');
            info.className = 'min-w-0';
            const judul = document.createElement('p');
            judul.className = 'text-xs font-medium text-slate-700';
            judul.textContent = 'Lokasi terpilih: ' + (induk.label || induk.code || ('#' + induk.id));
            info.appendChild(judul);

            const sub = document.createElement('p');
            sub.className = 'text-[11px] text-slate-400';
            sub.textContent = 'Pilih equipment di bawah, atau pakai lokasi ini untuk pekerjaan area.';
            info.appendChild(sub);
            kepala.appendChild(info);

            const pakaiLokasi = document.createElement('button');
            pakaiLokasi.type = 'button';
            pakaiLokasi.className = 'shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50';
            pakaiLokasi.textContent = 'Pakai lokasi ini';
            pakaiLokasi.addEventListener('click', function () {
                tambahItem(normalisasiLokasi(induk));
            });
            kepala.appendChild(pakaiLokasi);

            hasilHirarki.appendChild(kepala);

            const catatan = document.createElement('p');
            catatan.className = 'border-b border-slate-100 px-3 py-2 text-[11px] text-slate-400';

            if (!assets.length) {
                catatan.textContent = kunci !== ''
                    ? 'Tidak ada equipment yang cocok pada lokasi ini.'
                    : 'Tidak ada equipment pada lokasi ini.';
            } else if (jumlah > assets.length) {
                catatan.textContent = 'Menampilkan ' + assets.length + ' dari ' + jumlah
                    + ' equipment. Pakai kotak penyaring equipment untuk mencari yang lain.';
            } else {
                catatan.textContent = assets.length + ' equipment pada lokasi ini.';
            }

            hasilHirarki.appendChild(catatan);

            assets.forEach(function (asset) {
                hasilHirarki.appendChild(buatBarisPilihanAsset(asset, function (dipilih) {
                    tambahItem(normalisasiAsset(dipilih));
                }));
            });

            hasilHirarki.classList.remove('hidden');
        }

        async function muatHirarki(parentId, kunci, isiTingkatAnak) {
            const nomor = ++urutanHirarki;

            try {
                let alamat = urlHirarki + '?parent_id=' + encodeURIComponent(parentId);
                if (kunci) alamat += '&q=' + encodeURIComponent(kunci);

                const balasan = await fetch(alamat, { headers: { 'Accept': 'application/json' } });
                if (!balasan.ok) throw new Error('gagal');
                const data = await balasan.json();
                if (nomor !== urutanHirarki) return;

                if (typeof isiTingkatAnak === 'number' && isiTingkatAnak + 1 < selects.length) {
                    isiSelect(selects[isiTingkatAnak + 1], data.nodes || []);
                }

                gambarHasilHirarki(data.induk || null, data.assets || [], parseInt(data.jumlah_alat, 10) || 0, kunci || '');
            } catch (galat) {
                if (nomor !== urutanHirarki) return;
                pesanHirarki.textContent = 'Gagal memuat hierarki lokasi. Periksa koneksi lalu coba lagi.';
                pesanHirarki.className = 'hierarki-pesan mt-2 text-xs text-red-600';
            }
        }

        async function muatAkarHirarki() {
            try {
                const balasan = await fetch(urlHirarki, { headers: { 'Accept': 'application/json' } });
                if (!balasan.ok) throw new Error('gagal');
                const data = await balasan.json();
                isiSelect(selects[0], data.nodes || []);
                hierarkiSiap = true;
            } catch (galat) {
                pesanHirarki.textContent = 'Gagal memuat hierarki lokasi. Periksa koneksi lalu coba lagi.';
                pesanHirarki.className = 'hierarki-pesan mt-2 text-xs text-red-600';
            }
        }

        function pilihTab(nama) {
            tabAktif = nama;
            tabButtons.forEach(function (tombol) {
                const aktif = tombol.dataset.tabEquipment === nama;
                tombol.classList.toggle('border-teal-600', aktif);
                tombol.classList.toggle('text-teal-700', aktif);
                tombol.classList.toggle('border-transparent', !aktif);
                tombol.classList.toggle('text-slate-500', !aktif);
            });
            panelCari.classList.toggle('hidden', nama !== 'cari');
            panelHirarki.classList.toggle('hidden', nama !== 'hirarki');

            if (nama === 'hirarki' && !hierarkiSiap) {
                muatAkarHirarki();
            }
        }

        function bukaPopup() {
            if (items.length >= MAKS_ITEM) return;

            aturPesanPopup('');
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            pilihTab('cari');
            inputCari.value = '';
            hasilCari.innerHTML = '';
            hasilCari.classList.add('hidden');
            statusCari.textContent = '';
            urutanCari++;
            window.setTimeout(function () { inputCari.focus(); }, 50);
        }

        function tutupPopup() {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            window.clearTimeout(timerCari);
            window.clearTimeout(timerHirarki);
        }

        tombolTambah.addEventListener('click', bukaPopup);
        modal.querySelectorAll('[data-tutup-popup-equipment]').forEach(function (el) {
            el.addEventListener('click', tutupPopup);
        });

        tabButtons.forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                pilihTab(tombol.dataset.tabEquipment);
                if (tombol.dataset.tabEquipment === 'cari') {
                    window.setTimeout(function () { inputCari.focus(); }, 50);
                }
            });
        });

        inputCari.addEventListener('input', function () {
            window.clearTimeout(timerCari);
            timerCari = window.setTimeout(cariGlobal, 300);
        });
        inputCari.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                window.clearTimeout(timerCari);
                cariGlobal();
            }
        });

        selects.forEach(function (select, tingkat) {
            select.addEventListener('change', function () {
                const nilai = Number(select.value);

                for (let i = tingkat + 1; i < selects.length; i++) {
                    resetSelect(selects[i], i);
                }

                inputHirarki.value = '';
                inputHirarki.disabled = !nilai;
                urutanHirarki++;
                hasilHirarki.innerHTML = '';
                hasilHirarki.classList.add('hidden');
                simpulAktif = nilai || null;

                if (!nilai) {
                    pesanHirarki.textContent = 'Pilih lokasi sampai Section untuk melihat equipment, atau pilih tombol "Pakai lokasi ini" untuk pekerjaan area.';
                    pesanHirarki.className = 'hierarki-pesan mt-2 text-xs text-slate-500';
                    return;
                }

                pesanHirarki.textContent = labelTingkat[tingkat] + ' dipilih: ' + select.options[select.selectedIndex].textContent;
                pesanHirarki.className = 'hierarki-pesan mt-2 text-xs text-slate-500';
                muatHirarki(nilai, '', tingkat);
            });
        });

        inputHirarki.addEventListener('input', function () {
            if (!simpulAktif) return;
            window.clearTimeout(timerHirarki);
            timerHirarki = window.setTimeout(function () {
                muatHirarki(simpulAktif, inputHirarki.value.trim(), null);
            }, 250);
        });
        inputHirarki.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                tutupPopup();
            }
        });

        renderItems();
    }

    function setupReport(card, reportIndex) {
        card.querySelector('.nomor-laporan').textContent = reportIndex + 1;
        const klasifikasi = card.querySelector('.klasifikasi');
        const jenis = card.querySelector('.jenis');

        function isiJenis() {
            const daftar = jenisMap[klasifikasi.value] || [];
            jenis.innerHTML = '';
            const opt0 = document.createElement('option');
            opt0.value = '';
            opt0.textContent = daftar.length ? '- Pilih jenis -' : 'Pilih klasifikasi dulu';
            jenis.appendChild(opt0);
            daftar.forEach(function (pair) {
                const opt = document.createElement('option');
                opt.value = pair[0];
                opt.textContent = pair[1];
                jenis.appendChild(opt);
            });
            jenis.disabled = daftar.length === 0;
        }

        klasifikasi.addEventListener('change', isiJenis);
        isiJenis();

        setupEquipment(card, reportIndex);

        const status = card.querySelector('.status-toggle');
        const statusValue = card.querySelector('.status-value');
        status.addEventListener('change', function () {
            statusValue.value = status.checked ? 'completed' : 'continue';
        });

        setupFotoList(card, '.foto-dokumentasi-list', '.tambah-foto-dokumentasi');
        setupFotoList(card, '.foto-hygiene-list', '.tambah-foto-hygiene');

        card.querySelectorAll('input[data-auto="1"]').forEach(function (cb) { cb.checked = true; });

        const cariKolab = card.querySelector('.cari-kolaborator');
        cariKolab.addEventListener('input', function () {
            const q = cariKolab.value.toLowerCase();
            card.querySelectorAll('.kolaborator-row').forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });

        card.querySelector('.hapus-laporan').addEventListener('click', function () {
            if (wadah.querySelectorAll('.report-card').length > 1) card.remove();
        });

        if (deskripsiAwal && reportIndex === 0) {
            card.querySelector('.deskripsi').value = deskripsiAwal;
            deskripsiAwal = '';
        }
    }

    function tambahLaporan() {
        if (wadah.querySelectorAll('.report-card').length >= MAKS_LAPORAN) return;
        const index = nextReport++;
        const html = tmplLaporan.innerHTML.replace(/__R__/g, index);
        const wrap = document.createElement('div');
        wrap.innerHTML = html;
        const card = wrap.firstElementChild;
        wadah.appendChild(card);
        setupReport(card, index);
        card.querySelectorAll('.hapus-laporan').forEach(el => el.classList.remove('hidden'));
    }

    document.getElementById('tambah-laporan').addEventListener('click', tambahLaporan);
    tambahLaporan();

    document.getElementById('form-laporan').addEventListener('submit', function (event) {
        if (document.querySelector('input[data-compressing="1"]')) {
            event.preventDefault();
            alert('Foto sedang dikompres. Tunggu sebentar lalu kirim lagi.');
            return;
        }

        const adaKosong = Array.from(wadah.querySelectorAll('.report-card')).some(function (card) {
            return card.querySelectorAll('.equipment-row').length === 0;
        });

        if (adaKosong) {
            event.preventDefault();
            alert('Tambahkan minimal satu equipment atau pilih lokasi area melalui popup Hirarki Lokasi.');
            return;
        }

        const tombol = this.querySelector('button[type="submit"]');
        if (tombol) {
            tombol.disabled = true;
            tombol.textContent = 'Mengirim...';
        }
    });
});
</script>
</body>
</html>
