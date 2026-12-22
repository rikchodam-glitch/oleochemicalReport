@extends('layouts.app')

@section('title', 'Manajemen Teknisi')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-slate-700">Dashboard</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">Teknisi</span>
@endsection

@section('header-actions')
    <a href="{{ route('technicians.create') }}"
       class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-blue-600 px-3 py-2 text-xs font-medium text-white transition-colors hover:bg-blue-700 sm:gap-2 sm:px-4 sm:text-sm">
        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Tambah Teknisi
    </a>
@endsection

@section('content')
    <!-- Filters -->
    <div class="mb-6 rounded-xl border border-slate-200 bg-white p-3 sm:p-4">
        <form method="GET" action="{{ route('technicians.index') }}" class="grid grid-cols-2 gap-2 md:grid-cols-6 md:gap-4">
            <div class="col-span-2 md:col-span-1">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                       placeholder="Cari nama, NIK, atau username...">
            </div>
            <div>
                <select name="status" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
            </div>
            <div>
                <select name="group" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="">Semua Group</option>
                    @foreach(\App\Models\Technician::GROUPS as $val => $label)
                        <option value="{{ $val }}" {{ request('group') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="section" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="">Semua Bagian</option>
                    @foreach(\App\Models\Technician::SECTIONS as $val => $label)
                        <option value="{{ $val }}" {{ request('section') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="department_id" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="">Semua Departemen</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->code }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="bulan-target" class="mb-1 block text-[11px] font-medium text-slate-500">Bulan target</label>
                <input type="month" name="bulan_target" id="bulan-target" value="{{ $bulanTargetNilai }}"
                       title="Bulan akhir periode target 26-25"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="col-span-2 flex gap-2 md:col-span-1">
                <button type="submit" class="flex-1 rounded-lg bg-blue-600 px-3 py-2 text-xs font-medium text-white transition-colors hover:bg-blue-700 sm:text-sm">Filter</button>
                <a href="{{ route('technicians.index') }}" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-center text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 sm:text-sm">Reset</a>
            </div>
        </form>
        <p class="mt-2 text-[11px] text-slate-500">
            Persentase target dihitung untuk periode <span class="font-semibold text-slate-700">{{ $labelPeriode }}</span> (26–25).
        </p>
    </div>

    <!-- Jadwal Shift (otomatis dari pola rotasi) -->
    <div class="mb-6 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
            <h3 class="text-sm font-semibold text-slate-900">Jadwal Shift</h3>
            <p class="text-xs text-slate-400 mt-1 leading-snug">
                Pola rotasi 20 hari (5 hari Shift 1, 2 OFF, 5 hari Shift 3, 2 OFF, 5 hari Shift 2, 1 OFF)
                sudah dikenali sistem, jadi jadwal bulan berikutnya dibuat otomatis tanpa perlu upload.
            </p>

            <div class="mt-3 rounded-lg bg-teal-50 border border-teal-100 px-3 py-2">
                <p class="text-xs font-semibold text-teal-800">
                    Jadwal tersimpan: {{ number_format($ringkasanJadwal['jumlah_baris']) }} baris
                    untuk {{ $ringkasanJadwal['jumlah_teknisi'] }} teknisi
                </p>
                <p class="text-xs text-teal-700 mt-0.5">
                    @if($ringkasanJadwal['periode_mulai'] !== null)
                        Rentang {{ \Illuminate\Support\Carbon::parse($ringkasanJadwal['periode_mulai'])->format('d/m/Y') }}
                        s/d {{ \Illuminate\Support\Carbon::parse($ringkasanJadwal['periode_selesai'])->format('d/m/Y') }}.
                    @endif
                    @if($ringkasanJadwal['belum_terhubung'] === 0)
                        Semua baris sudah tersambung ke teknisi.
                    @else
                        {{ $ringkasanJadwal['belum_terhubung'] }} baris belum tersambung ke teknisi.
                    @endif
                </p>
                @if($shiftTerakhir)
                    <p class="text-xs text-teal-600 mt-1 break-words">
                        Acuan pola dari file: {{ $shiftTerakhir->nama_file }} ({{ $shiftTerakhir->periode_label ?? '-' }})
                    </p>
                @endif
            </div>

            <button type="button" onclick="bukaJadwalBulanan()"
                    class="mt-3 w-full px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium rounded-lg transition-colors">
                Lihat Kalender Teknisi
            </button>
            <p class="text-xs text-slate-400 mt-1.5">
                Kalender teknisi: jadwal shift per group, penanda hari libur nasional, dan rekapan hari kerja/OFF.
            </p>
        </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="hidden overflow-x-auto md:block" data-tabel-teknisi-desktop>
            <table class="w-full min-w-[860px] text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wide px-5 py-3">Nama</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wide px-5 py-3">NIK</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wide px-5 py-3">Group</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wide px-5 py-3">Bagian</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wide px-5 py-3">Departemen</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wide px-4 py-3 whitespace-nowrap">Jam Kerja</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wide px-5 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($technicians as $technician)
                        <tr class="hover:bg-slate-50 transition-colors cursor-pointer"
                            title="Klik untuk membuka detail {{ $technician->name }}"
                            onclick="window.location='{{ route('technicians.show', $technician) }}'">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('technicians.show', $technician) }}" class="font-medium text-slate-900 hover:text-teal-700">{{ $technician->name }}</a>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-slate-600">{{ $technician->nik ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                @if($technician->group)
                                    <span class="inline-flex px-2 py-0.5 text-xs font-medium bg-slate-100 text-slate-700 rounded">{{ \App\Models\Technician::GROUPS[$technician->group] ?? $technician->group }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                @if($technician->section)
                                    <span class="inline-flex px-2 py-0.5 text-xs font-medium bg-blue-50 text-blue-700 rounded">{{ \App\Models\Technician::SECTIONS[$technician->section] ?? $technician->section }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $technician->department?->code ?? '-' }}</td>
                            <td class="px-4 py-3.5 align-top">
                                @php
                                    $menitTeknisi  = (int) ($menitKerja[$technician->id] ?? 0);
                                    $targetTeknisi = (int) ($targetKerja[$technician->id] ?? 0);
                                    $persenTeknisi = $targetTeknisi > 0
                                        ? (int) round($menitTeknisi / $targetTeknisi * 100)
                                        : null;
                                @endphp
                                @if($targetTeknisi > 0)
                                    <p class="text-sm font-semibold text-slate-800 whitespace-nowrap">
                                        {{ number_format($menitTeknisi / 60, 1, ',', '.') }} j
                                        <span class="text-xs font-normal text-slate-400">/ {{ number_format($targetTeknisi / 60, 0, ',', '.') }} j</span>
                                    </p>
                                    <div class="mt-1 flex items-center gap-2">
                                        <div class="w-16 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full rounded-full {{ $persenTeknisi >= 100 ? 'bg-teal-500' : ($persenTeknisi >= 75 ? 'bg-amber-400' : 'bg-rose-400') }}"
                                                 style="width: {{ max(0, min(100, $persenTeknisi)) }}%"></div>
                                        </div>
                                        <span class="text-xs font-medium {{ $persenTeknisi >= 100 ? 'text-teal-700' : ($persenTeknisi >= 75 ? 'text-amber-600' : 'text-rose-600') }}">
                                            {{ $persenTeknisi }}%
                                        </span>
                                    </div>
                                    {{-- Laju mingguan: pembanding setara antar tipe jadwal
                                         (reguler/reguler staff 39 j/minggu, shift 42 j/minggu). --}}
                                    <p class="text-xs text-slate-400 mt-1 whitespace-nowrap">
                                        Target {{ number_format($targetTeknisi / 60 / max(1, $jumlahHariPeriode / 7), 1, ',', '.') }} j/minggu
                                    </p>
                                @else
                                    <span class="text-xs text-slate-400">Tanpa jadwal</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2" onclick="event.stopPropagation()">
                                    <a href="{{ route('technicians.show', $technician) }}" class="text-teal-700 hover:text-teal-800 text-xs font-medium">Detail</a>
                                    @if($technician->status === 'pending')
                                        <form method="POST" action="{{ route('technicians.approve', $technician) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-green-600 hover:text-green-700 text-xs font-medium">Setujui</button>
                                        </form>
                                    @endif
                                    @if($technician->status === 'active')
                                        <form method="POST" action="{{ route('technicians.suspend', $technician) }}" class="inline"
                                              onsubmit="return confirm('Tangguhkan teknisi ini?')">
                                            @csrf
                                            <button type="submit" class="text-amber-600 hover:text-amber-700 text-xs font-medium">Tangguhkan</button>
                                        </form>
                                    @endif
                                    @if($technician->status === 'suspended')
                                        <form method="POST" action="{{ route('technicians.reactivate', $technician) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-green-600 hover:text-green-700 text-xs font-medium">Aktifkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-sm text-slate-400">Belum ada teknisi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tampilan smartphone: daftar card ramping, semua informasi tetap tampil. --}}
        <div class="divide-y divide-slate-100 md:hidden" data-tabel-teknisi-mobile>
            @forelse($technicians as $technician)
                @php
                    $menitTeknisi  = (int) ($menitKerja[$technician->id] ?? 0);
                    $targetTeknisi = (int) ($targetKerja[$technician->id] ?? 0);
                    $persenTeknisi = $targetTeknisi > 0
                        ? (int) round($menitTeknisi / $targetTeknisi * 100)
                        : null;
                @endphp
                <div class="cursor-pointer px-4 py-3 transition-colors hover:bg-slate-50"
                     title="Klik untuk membuka detail {{ $technician->name }}"
                     onclick="window.location='{{ route('technicians.show', $technician) }}'">
                    <div class="min-w-0">
                        <a href="{{ route('technicians.show', $technician) }}"
                           onclick="event.stopPropagation()"
                           class="break-words text-sm font-semibold text-slate-900 hover:text-teal-700">{{ $technician->name }}</a>
                        <p class="mt-0.5 font-mono text-[11px] text-slate-500">NIK {{ $technician->nik ?? '-' }}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            @if($technician->group)
                                <span class="inline-flex rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-700">{{ \App\Models\Technician::GROUPS[$technician->group] ?? $technician->group }}</span>
                            @else
                                <span class="text-[11px] text-slate-400">Group -</span>
                            @endif
                            @if($technician->section)
                                <span class="inline-flex rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-medium text-blue-700">{{ \App\Models\Technician::SECTIONS[$technician->section] ?? $technician->section }}</span>
                            @else
                                <span class="text-[11px] text-slate-400">Bagian -</span>
                            @endif
                            <span class="text-[11px] text-slate-500">Dept: {{ $technician->department?->code ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="mt-2 rounded-lg bg-slate-50 px-2.5 py-2">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Jam Kerja</p>
                        @if($targetTeknisi > 0)
                            <div class="mt-0.5 flex flex-wrap items-baseline gap-x-1.5">
                                <span class="text-sm font-semibold text-slate-800">{{ number_format($menitTeknisi / 60, 1, ',', '.') }} j</span>
                                <span class="text-[11px] text-slate-400">/ {{ number_format($targetTeknisi / 60, 0, ',', '.') }} j</span>
                            </div>
                            <div class="mt-1 flex items-center gap-2">
                                <div class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-200">
                                    <div class="h-full rounded-full {{ $persenTeknisi >= 100 ? 'bg-teal-500' : ($persenTeknisi >= 75 ? 'bg-amber-400' : 'bg-rose-400') }}"
                                         style="width: {{ max(0, min(100, $persenTeknisi)) }}%"></div>
                                </div>
                                <span class="text-[11px] font-medium {{ $persenTeknisi >= 100 ? 'text-teal-700' : ($persenTeknisi >= 75 ? 'text-amber-600' : 'text-rose-600') }}">
                                    {{ $persenTeknisi }}%
                                </span>
                            </div>
                            <p class="mt-1 text-[10px] text-slate-400">
                                Target {{ number_format($targetTeknisi / 60 / max(1, $jumlahHariPeriode / 7), 1, ',', '.') }} j/minggu
                            </p>
                        @else
                            <p class="mt-0.5 text-xs text-slate-400">Tanpa jadwal</p>
                        @endif
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5 border-t border-slate-100 pt-2" onclick="event.stopPropagation()">
                        <a href="{{ route('technicians.show', $technician) }}" class="text-xs font-medium text-teal-700 hover:text-teal-800">Detail</a>
                        @if($technician->status === 'pending')
                            <form method="POST" action="{{ route('technicians.approve', $technician) }}" class="inline">
                                @csrf
                                <button type="submit" class="text-xs font-medium text-green-600 hover:text-green-700">Setujui</button>
                            </form>
                        @endif
                        @if($technician->status === 'active')
                            <form method="POST" action="{{ route('technicians.suspend', $technician) }}" class="inline"
                                  onsubmit="return confirm('Tangguhkan teknisi ini?')">
                                @csrf
                                <button type="submit" class="text-xs font-medium text-amber-600 hover:text-amber-700">Tangguhkan</button>
                            </form>
                        @endif
                        @if($technician->status === 'suspended')
                            <form method="POST" action="{{ route('technicians.reactivate', $technician) }}" class="inline">
                                @csrf
                                <button type="submit" class="text-xs font-medium text-green-600 hover:text-green-700">Aktifkan</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-4 py-8 text-center text-sm text-slate-400">Belum ada teknisi.</p>
            @endforelse
        </div>

        @if($technicians->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $technicians->links() }}</div>
        @endif
    </div>

{{-- Popup preview jadwal shift bulanan (hasil proyeksi pola rotasi) --}}
@push('modals')
    <div id="modal-jadwal-bulanan" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-3.5 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-semibold text-slate-800">Kalender Teknisi</h3>
                    <p class="text-xs text-slate-400 mt-0.5">
                        Jadwal shift hasil proyeksi pola rotasi 20 hari (5 hari Shift 1, 2 OFF, 5 hari Shift 3, 2 OFF, 5 hari Shift 2, 1 OFF).
                        Tanggal bertanda merah adalah hari libur nasional: target jam kerja 0 dan seluruh pekerjaan dihitung lembur.
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('technicians.index', ['jadwal_bulan' => $jadwalBulanan['bulan_sebelumnya'], 'buka_kalender' => 1]) }}"
                       class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50">
                        Bulan Sebelumnya
                    </a>
                    <span class="px-3 py-1.5 rounded-lg bg-teal-50 border border-teal-100 text-xs font-semibold text-teal-700">
                        {{ $jadwalBulanan['label'] }}
                    </span>
                    <a href="{{ route('technicians.index', ['jadwal_bulan' => $jadwalBulanan['bulan_berikutnya'], 'buka_kalender' => 1]) }}"
                       class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50">
                        Bulan Berikutnya
                    </a>
                    <button type="button" onclick="tutupJadwalBulanan()" title="Tutup"
                            class="text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="px-5 py-4 overflow-y-auto">
                <div class="overflow-x-auto">
                    <table class="text-xs border-separate" style="border-spacing: 3px;">
                        <thead>
                            <tr>
                                <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wide px-2 py-1 whitespace-nowrap">Group</th>
                                @foreach($jadwalBulanan['hari'] as $hari)
                                    @php
                                        $namaLiburHari = $hariLiburBulanan[$hari['tanggal']] ?? null;
                                    @endphp
                                    <th class="text-center px-1 py-1 whitespace-nowrap {{ $namaLiburHari !== null ? 'text-rose-600 bg-rose-50 rounded' : ($hari['akhir_pekan'] ? 'text-rose-500' : 'text-slate-500') }}"
                                        @if($namaLiburHari !== null) title="Libur: {{ $namaLiburHari }}" @endif>
                                        <span class="block text-[10px] font-medium">{{ $hari['hari'] }}</span>
                                        <span class="block font-semibold">{{ $hari['nomor'] }}</span>
                                    </th>
                                @endforeach
                                <th class="px-2 py-1 text-center text-xs font-medium text-slate-500 whitespace-nowrap">Kerja</th>
                                <th class="px-2 py-1 text-center text-xs font-medium text-slate-500 whitespace-nowrap">OFF</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($jadwalBulanan['grup'] as $grup)
                                <tr>
                                    <td class="px-2 py-1 whitespace-nowrap">
                                        <p class="font-medium text-slate-700">{{ $grup['label'] }}</p>
                                        <p class="text-[10px] text-slate-400">Group {{ $grup['huruf'] }}</p>
                                    </td>
                                    @foreach($grup['kode'] as $kode)
                                        @php
                                            $kodeKecil = strtolower($kode);
                                            $warnaKode = [
                                                '1' => 'bg-teal-500 text-white',
                                                '2' => 'bg-amber-400 text-white',
                                                '3' => 'bg-blue-600 text-white',
                                                'x' => 'bg-slate-100 text-slate-400',
                                            ][$kodeKecil] ?? 'bg-slate-100 text-slate-500';
                                        @endphp
                                        <td class="text-center">
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded text-[10px] font-semibold {{ $warnaKode }}">
                                                {{ $kodeKecil === 'x' ? 'X' : $kodeKecil }}
                                            </span>
                                        </td>
                                    @endforeach
                                    <td class="px-2 py-1 text-center text-xs font-semibold text-teal-700 whitespace-nowrap">{{ $grup['hari_kerja'] }} hari</td>
                                    <td class="px-2 py-1 text-center text-xs font-semibold text-slate-500 whitespace-nowrap">{{ $grup['hari_off'] }} hari</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Legenda kode shift --}}
                <div class="mt-4 flex flex-wrap items-center gap-3 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-teal-500"></span> Shift 1 (08.00-16.00)
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-amber-400"></span> Shift 2 (16.00-24.00)
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-blue-600"></span> Shift 3 (00.00-08.00)
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-slate-200"></span> OFF
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-rose-50 border border-rose-200"></span> Libur nasional (target 0, pekerjaan lembur)
                    </span>
                </div>

                {{-- Rekap jumlah hari per group --}}
                <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                    @foreach($jadwalBulanan['grup'] as $grup)
                        <div class="rounded-lg border border-slate-200 p-3">
                            <p class="font-semibold text-slate-700">{{ $grup['label'] }}</p>
                            <p class="text-slate-500 mt-1">Shift 1: {{ $grup['jumlah']['1'] }} hari</p>
                            <p class="text-slate-500">Shift 2: {{ $grup['jumlah']['2'] }} hari</p>
                            <p class="text-slate-500">Shift 3: {{ $grup['jumlah']['3'] }} hari</p>
                            <p class="text-slate-500">OFF: {{ $grup['jumlah']['x'] }} hari</p>
                        </div>
                    @endforeach
                </div>

                {{-- Kelola hari libur nasional. Tanggal yang tersimpan membuat
                     target jam kerja 0 untuk semua teknisi dan seluruh pekerjaan
                     pada tanggal itu dihitung lembur. Hanya administrator yang
                     boleh menyimpan/hapus (penegakan di HanyaBacaMiddleware). --}}
                <div class="mt-5 border-t border-slate-100 pt-4" id="bagian_hari_libur">
                    <h4 class="text-sm font-semibold text-slate-800">Hari Libur Nasional</h4>
                    <p class="text-xs text-slate-400 mt-0.5">
                        Tanggal di sini membuat target jam kerja 0 untuk semua teknisi dan seluruh pekerjaan dihitung lembur.
                    </p>

                    @if(auth()->user()?->bolehMenulis())
                        <form method="POST" action="{{ route('technicians.hari-libur.store') }}"
                              class="mt-3 flex flex-wrap items-end gap-2">
                            @csrf
                            <div>
                                <label for="hari_libur_tanggal" class="block text-xs font-medium text-slate-600 mb-1">Tanggal</label>
                                <input type="date" id="hari_libur_tanggal" name="tanggal" required
                                       class="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                            </div>
                            <div class="flex-1 min-w-[14rem]">
                                <label for="hari_libur_nama" class="block text-xs font-medium text-slate-600 mb-1">Nama hari libur</label>
                                <input type="text" id="hari_libur_nama" name="nama" required maxlength="150"
                                       placeholder="Contoh: Hari Kemerdekaan"
                                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                            </div>
                            <button type="submit"
                                    class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium rounded-lg transition-colors">
                                Simpan
                            </button>
                        </form>
                    @endif

                    <div class="mt-3">
                        @forelse($daftarHariLibur as $hariLibur)
                            <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-lg border border-slate-200 mb-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-slate-700">{{ $hariLibur->nama }}</p>
                                    <p class="text-xs text-slate-400">{{ $hariLibur->tanggal?->translatedFormat('d F Y') }}</p>
                                </div>
                                @if(auth()->user()?->bolehMenulis())
                                    <form method="POST" action="{{ route('technicians.hari-libur.destroy', $hariLibur) }}"
                                          onsubmit="return confirm('Hapus hari libur ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="shrink-0 px-3 py-1.5 border border-red-300 hover:bg-red-50 text-red-600 text-xs font-medium rounded-lg transition-colors">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Belum ada hari libur pada bulan ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="px-5 py-3 border-t border-slate-100 text-right">
                <button type="button" onclick="tutupJadwalBulanan()"
                        class="px-4 py-1.5 rounded-lg border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
<script>
    // Popup preview jadwal shift bulanan.
    function bukaJadwalBulanan() {
        var modal = document.getElementById('modal-jadwal-bulanan');

        if (!modal) {
            return;
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupJadwalBulanan() {
        var modal = document.getElementById('modal-jadwal-bulanan');

        if (!modal) {
            return;
        }

        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', function (peristiwa) {
        if (peristiwa.key === 'Escape') {
            tutupJadwalBulanan();
        }
    });

    // Buka otomatis HANYA ketika tombol Bulan Sebelumnya / Bulan Berikutnya di
    // dalam popup diklik (URL ditandai buka_kalender=1). Penanda itu langsung
    // dibuang dari address bar setelah dipakai supaya popup tidak terbuka
    // sendiri saat halaman dimuat ulang oleh paginasi atau simpan hari libur
    // (perbaikan 15/10/2026).
    if (window.location.search.indexOf('buka_kalender=1') !== -1) {
        bukaJadwalBulanan();

        try {
            var alamat = new URL(window.location.href);
            alamat.searchParams.delete('buka_kalender');
            window.history.replaceState({}, '', alamat.pathname + alamat.search + alamat.hash);
        } catch (e) {
            // Abaikan bila URL tidak bisa diproses.
        }
    }
</script>
@endpush

@endsection
