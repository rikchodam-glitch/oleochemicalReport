<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — Oleochemical Maintenance</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer>
        /**
         * Komponen Alpine.js untuk widget jam server real-time di header.
         * Selisih (offset) antara waktu server dan waktu browser dihitung
         * sekali saat halaman dimuat, lalu jam berjalan mengikuti clock
         * browser + offset tersebut agar tetap akurat tanpa polling ulang
         * ke server setiap detik. Dipakai admin untuk mengecek apakah
         * waktu server sudah sinkron dengan waktu sebenarnya.
         *
         * @param  string serverIso  Waktu server dalam format ISO 8601
         * @return object            Data dan method komponen Alpine
         */
        function serverClock(serverIso) {
            return {
                offset: 0,
                display: '',
                startClock() {
                    const serverTime = new Date(serverIso);
                    this.offset = serverTime.getTime() - Date.now();
                    this.tick();
                    setInterval(() => this.tick(), 1000);
                },
                tick() {
                    const now = new Date(Date.now() + this.offset);
                    const hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                    const bulan = [
                        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
                    ];
                    const pad = (value) => String(value).padStart(2, '0');

                    this.display = hari[now.getDay()] + ', ' + pad(now.getDate()) + ' '
                        + bulan[now.getMonth()] + ' ' + now.getFullYear() + ' - '
                        + pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
                },
            };
        }
    </script>
    <script defer>
        /**
         * Registrasi store global Alpine.js untuk menyimpan status buka/tutup
         * (collapse) setiap node pada tree Functional Location. State disimpan
         * di localStorage browser agar tetap konsisten walau halaman di-refresh.
         * Node yang belum pernah tersimpan statusnya dianggap tertutup secara
         * default, termasuk saat halaman pertama kali diakses.
         */
        document.addEventListener('alpine:init', () => {
            Alpine.store('funcLocTree', {
                storageKey: 'funcloc-tree-state',
                state: {},

                init() {
                    this.state = this.readFromStorage();
                },

                /**
                 * Membaca state collapse tersimpan dari localStorage.
                 *
                 * @return object Peta nodeId => boolean (true berarti terbuka)
                 */
                readFromStorage() {
                    try {
                        const raw = localStorage.getItem(this.storageKey);
                        return raw ? JSON.parse(raw) : {};
                    } catch (e) {
                        return {};
                    }
                },

                /**
                 * Menulis ulang state collapse saat ini ke localStorage.
                 *
                 * @return void
                 */
                persist() {
                    try {
                        localStorage.setItem(this.storageKey, JSON.stringify(this.state));
                    } catch (e) {
                        // localStorage tidak tersedia (misal mode privat), abaikan
                    }
                },

                /**
                 * Mengecek apakah sebuah node dalam kondisi terbuka.
                 *
                 * @param  number nodeId
                 * @return bool
                 */
                isOpen(nodeId) {
                    return this.state[nodeId] === true;
                },

                /**
                 * Membalik status buka/tutup sebuah node lalu menyimpannya.
                 *
                 * @param  number nodeId
                 * @return void
                 */
                toggle(nodeId) {
                    this.state[nodeId] = !this.isOpen(nodeId);
                    this.persist();
                },

                /**
                 * Membuka seluruh node pada daftar id yang diberikan sekaligus.
                 *
                 * @param  number[] nodeIds
                 * @return void
                 */
                expandAll(nodeIds) {
                    nodeIds.forEach((nodeId) => {
                        this.state[nodeId] = true;
                    });
                    this.persist();
                },

                /**
                 * Menutup seluruh node pada daftar id yang diberikan sekaligus.
                 *
                 * @param  number[] nodeIds
                 * @return void
                 */
                collapseAll(nodeIds) {
                    nodeIds.forEach((nodeId) => {
                        this.state[nodeId] = false;
                    });
                    this.persist();
                },
            });
        });
    </script>

    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .sidebar-scroll { scrollbar-width: thin; scrollbar-color: #475569 transparent; }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #475569; border-radius: 4px; }
        [x-cloak] { display: none !important; }

        /* Kerangka sidebar: logo dan blok user tetap, daftar menu yang di-scroll. */
        #appSidebar {
            display: flex;
            flex-direction: column;
            width: 16rem;
            height: 100vh;
            height: 100dvh;
            transition: width .2s ease, transform .2s ease;
        }
        .sidebar-brand { flex: 0 0 auto; display: flex; flex-direction: column; }
        .sidebar-nav { flex: 1 1 auto; overflow-y: auto; padding-bottom: 1rem; scrollbar-width: thin; scrollbar-color: #475569 transparent; }
        .sidebar-user {
            flex: 0 0 auto;
            background: #1e293b;
            border-top: 1px solid #334155;
            padding: 1rem;
        }

        #appMain { margin-left: 16rem; transition: margin-left .2s ease; }

        /* Desktop: panel penuh atau rel ikon yang lebih ramping. */
        @media (min-width: 1024px) {
            body.sidebar-hidden #appSidebar { width: 3.5rem; }
            body.sidebar-hidden #appSidebar .sidebar-brand { align-items: center; padding-left: 0; padding-right: 0; }
            body.sidebar-hidden #appSidebar .sidebar-brand-text,
            body.sidebar-hidden #appSidebar .sidebar-link-text,
            body.sidebar-hidden #appSidebar .sidebar-user { display: none; }
            body.sidebar-hidden #appSidebar .sidebar-logo-mark { display: inline-flex; }
            body.sidebar-hidden #appMain { margin-left: 3.5rem; }
            body.sidebar-hidden #appSidebar .sidebar-nav { padding-left: .5rem; padding-right: .5rem; }
            body.sidebar-hidden #appSidebar .sidebar-nav a { justify-content: center; padding-left: .5rem; padding-right: .5rem; }
            body.sidebar-hidden #appSidebar .sidebar-nav p {
                height: 0;
                margin: .625rem .5rem .375rem;
                padding: 0;
                overflow: hidden;
                border-top: 1px solid #334155;
                text-indent: -9999px;
            }
            body.sidebar-hidden #appSidebar .sidebar-nav p:first-child { margin-top: 0; border-top: 0; }
        }

        /* Smartphone/tablet: menu menjadi drawer yang memenuhi layar. */
        @media (max-width: 1023.98px) {
            #appSidebar {
                width: 100%;
                max-width: 100%;
                z-index: 50;
                transform: translateX(-100%);
            }
            body.sidebar-open #appSidebar { transform: translateX(0); }
            body.sidebar-open { overflow: hidden; }
            #appMain { margin-left: 0; }
            #appSidebar .sidebar-brand {
                flex-direction: row;
                align-items: center;
                gap: .75rem;
                padding-left: 1rem;
                padding-right: 1rem;
            }
            #appSidebar .sidebar-logo-mark { display: inline-flex; }

            /* Jaga-jaga bila status desktop tersimpan sebelum viewport berubah. */
            body.sidebar-hidden #appSidebar { width: 100%; }
            body.sidebar-hidden #appSidebar .sidebar-brand { align-items: center; padding-left: 1rem; padding-right: 1rem; }
            body.sidebar-hidden #appSidebar .sidebar-brand-text,
            body.sidebar-hidden #appSidebar .sidebar-link-text,
            body.sidebar-hidden #appSidebar .sidebar-user { display: block; }
            body.sidebar-hidden #appSidebar .sidebar-nav { padding-left: .75rem; padding-right: .75rem; }
            body.sidebar-hidden #appSidebar .sidebar-nav a { justify-content: flex-start; padding-left: .75rem; padding-right: .75rem; }
            body.sidebar-hidden #appSidebar .sidebar-nav p {
                height: auto;
                margin: 0;
                padding: .5rem .5rem .25rem;
                overflow: visible;
                border-top: 0;
                text-indent: 0;
            }
            body.sidebar-hidden #appMain { margin-left: 0; }
        }

        /* Tombol app menu di header. */
        .sidebar-toggle-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            width: 2.25rem;
            height: 2.25rem;
            margin-right: .625rem;
            border: 0;
            border-radius: .5rem;
            background: transparent;
            color: #64748b;
            cursor: pointer;
        }
        .sidebar-toggle-btn:hover { background: #f1f5f9; color: #0f172a; }

        .sidebar-toggle-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.75rem;
            height: 1.75rem;
            border-radius: .5rem;
            background: #2563eb;
            color: #ffffff;
            font-size: .6875rem;
            font-weight: 700;
            letter-spacing: .02em;
        }

        /* Logo ringkas yang tampil saat panel diciutkan atau saat drawer mobile terbuka. */
        .sidebar-logo-mark {
            display: none;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            border: 0;
            border-radius: .75rem;
            background: #2563eb;
            color: #ffffff;
            font-weight: 700;
            font-size: .875rem;
            letter-spacing: .02em;
            cursor: pointer;
        }
        .sidebar-logo-mark:hover { background: #1d4ed8; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased">

    <!-- Sidebar -->
    <aside id="appSidebar" class="fixed top-0 left-0 z-40 bg-slate-800 sidebar-scroll">
        <!-- Logo -->
        <div class="px-4 pt-6 pb-4 border-b border-slate-700 sidebar-brand">
            <button type="button" id="sidebarLogoBtn" class="sidebar-logo-mark" title="Perluas menu" aria-label="Perluas menu">OM</button>
            <div class="sidebar-brand-text">
                <h2 class="text-white font-bold text-lg tracking-tight">Oleochemical Maintenance</h2>
                <p class="text-slate-400 text-xs mt-0.5">Maintenance System</p>
            </div>
        </div>

        <!-- Menu -->
        <nav class="mt-4 space-y-1 px-3 sidebar-nav">
            <p class="text-slate-500 text-xs uppercase tracking-wider px-2 pt-4 pb-1">Menu Utama</p>

            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span class="sidebar-link-text">Dashboard</span>
            </a>

            <a href="{{ route('assets.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('assets.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
                <span class="sidebar-link-text">Asset Management</span>
            </a>

            <a href="{{ route('func-locs.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('func-locs.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span class="sidebar-link-text">Functional Location</span>
            </a>

            <a href="{{ route('technicians.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('technicians.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <span class="sidebar-link-text">Teknisi</span>
            </a>

            <a href="{{ route('tools.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('tools.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>
                </svg>
                <span class="sidebar-link-text">Management Tools</span>
            </a>

            @if(auth()->user()?->technician_id)
                <a href="{{ route('alat.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                          {{ request()->routeIs('alat.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    <span class="sidebar-link-text">Peminjaman Alat</span>
                </a>
            @endif

            <a href="{{ route('reports.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('reports.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span class="sidebar-link-text">Laporan</span>
            </a>

            @if(auth()->user()?->bolehKelolaCuti())
                <a href="{{ route('cuti.kelola.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                          {{ request()->routeIs('cuti.kelola.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    <span class="sidebar-link-text">Kelola Cuti</span>
                </a>
            @endif

            @if(auth()->user()?->bolehLihatSemuaCuti())
                <a href="{{ route('cuti.semua') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                          {{ request()->routeIs('cuti.semua') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span class="sidebar-link-text">Semua Cuti</span>
                </a>
            @endif

            @if(auth()->user()?->technician_id)
                <a href="{{ route('laporan.saya.create') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                          {{ request()->routeIs('laporan.saya.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span class="sidebar-link-text">Buat Laporan</span>
                </a>

                <a href="{{ route('cuti.saya') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                          {{ request()->routeIs('cuti.saya*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span class="sidebar-link-text">Cuti Saya</span>
                </a>
            @endif

            @include('layouts.partials.sidebar-menu-utama')

            <p class="text-slate-500 text-xs uppercase tracking-wider px-2 pt-4 pb-1">IT & Jaringan</p>

            <a href="{{ route('it-assets.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('it-assets.*') && !request()->routeIs('it-assets.layouts.*') && !request()->routeIs('it-assets.ip-addresses.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                <span class="sidebar-link-text">IT Assets</span>
            </a>

            <a href="{{ route('it-assets.layouts.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('it-assets.layouts.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span class="sidebar-link-text">Denah IT</span>
            </a>

            <a href="{{ route('it-assets.ip-addresses.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('it-assets.ip-addresses.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 6h6M9 12h6M9 18h6M5 6h.01M5 12h.01M5 18h.01M19 6h.01M19 12h.01M19 18h.01"/>
                </svg>
                <span class="sidebar-link-text">Daftar IP</span>
            </a>

            <a href="{{ route('it-service.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('it-service.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span class="sidebar-link-text">Service IT</span>
            </a>

            <p class="text-slate-500 text-xs uppercase tracking-wider px-2 pt-4 pb-1">Reliability & Maintenance</p>

            <a href="{{ route('cm.overview') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('cm.overview') || request()->routeIs('cm.findings') || request()->routeIs('cm.monitoring') || request()->routeIs('cm.equipment-status') || request()->routeIs('cm.report-analysis') || request()->routeIs('cm.equipment-show') || request()->routeIs('cm.import.show') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span class="sidebar-link-text">Condition Monitoring</span>
            </a>

            <a href="{{ route('reliability.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('reliability.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span class="sidebar-link-text">Reliability Dashboard</span>
            </a>

            <a href="{{ route('collaboration.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('collaboration.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <span class="sidebar-link-text">Kolaborasi</span>
            </a>

            <a href="{{ route('panel.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('panel.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>
                </svg>
                <span class="sidebar-link-text">Monitoring Ruang Panel</span>
            </a>

            <a href="{{ route('sparepart.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('sparepart.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <span class="sidebar-link-text">Integrasi PR/PO Spare Part</span>
            </a>


            <p class="text-slate-500 text-xs uppercase tracking-wider px-2 pt-4 pb-1">Pengaturan</p>

            <a href="{{ route('ai-providers.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('ai-providers.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                </svg>
                <span class="sidebar-link-text">AI Providers</span>
            </a>

            <a href="{{ route('bot.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                      {{ request()->routeIs('bot.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                </svg>
                <span class="sidebar-link-text">Bot Telegram</span>
            </a>

            @include('layouts.partials.sidebar-pengaturan')

            <p class="text-slate-500 text-xs uppercase tracking-wider px-2 pt-4 pb-1">Sistem</p>

            <a href="{{ route('storage.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ request()->routeIs('storage.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' }}"><svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/></svg><span class="sidebar-link-text">Storage</span></a>
        @include('layouts.partials.sidebar-akses')
        </nav>

        <!-- User Info Bottom -->
        <div class="sidebar-user">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-blue-600 flex items-center justify-center text-white text-xs font-bold shrink-0">
                    {{ substr(Auth::user()->name, 0, 1) }}
                </div>
                <div class="min-w-0">
                    <p class="text-white text-sm font-medium truncate">{{ Auth::user()->name }}</p>
                    <p class="text-slate-400 text-xs">{{ Auth::user()->labelBagian() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="ml-auto">
                    @csrf
                    <button type="submit" class="text-slate-400 hover:text-red-400 transition-colors" title="Logout">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>


    <!-- Main Content -->
    <div id="appMain" class="min-h-screen">
        <!-- Header -->
        <header class="border-b border-slate-200 bg-white px-4 py-3 sm:px-6 sm:py-4">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                <div class="flex min-w-0 items-center">
                    <button type="button" id="sidebarToggle" class="sidebar-toggle-btn"
                            title="Buka menu" aria-label="Buka menu" aria-expanded="false" aria-controls="appSidebar">
                        <span class="sidebar-toggle-mark" aria-hidden="true">OM</span>
                    </button>
                    <div class="min-w-0">
                        @php($adaBreadcrumb = trim($__env->yieldContent('breadcrumb')) !== '')
                        @if($adaBreadcrumb)
                            <nav class="flex items-center gap-1 overflow-hidden text-sm text-slate-500">
                                @yield('breadcrumb')
                            </nav>
                        @endif
                        <h1 class="truncate {{ $adaBreadcrumb ? 'mt-1' : '' }} text-lg font-semibold text-slate-900 sm:text-xl">
                            @hasSection('title-url')
                                <a href="@yield('title-url')" class="transition-colors hover:text-blue-700 hover:underline" title="Kembali ke dashboard">@yield('title')</a>
                            @else
                                @yield('title')
                            @endif
                        </h1>
                    </div>
                </div>
                @hasSection('header-actions')
                    <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto sm:shrink-0 sm:justify-end sm:gap-3">
                        @yield('header-actions')
                    </div>
                @endif
            </div>
        </header>

        <!-- Flash Messages -->
        @if (session('success'))
            <div class="mx-4 mt-4 p-4 sm:mx-6 bg-green-50 border border-green-200 rounded-lg text-sm text-green-800 flex items-start gap-3">
                <svg class="w-5 h-5 text-green-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="mx-4 mt-4 p-4 sm:mx-6 bg-red-50 border border-red-200 rounded-lg text-sm text-red-800 flex items-start gap-3">
                <svg class="w-5 h-5 text-red-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        @if (session('warning'))
            <div class="mx-4 mt-4 p-4 sm:mx-6 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-800 flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                </svg>
                <div>{{ session('warning') }}</div>
            </div>
        @endif

        <!-- Content -->
        @include('layouts.partials.mode-hanya-baca')

        <main class="p-4 sm:p-6">
            @yield('content')
        </main>
    </div>


    <!-- Pengaturan panel sidebar: rel ramping di desktop, drawer penuh di smartphone. -->
    <script>
        (function () {
            'use strict';

            var HIDDEN_KEY = 'app-sidebar-hidden';
            var MOBILE_BREAKPOINT = 1024;
            var toggleBtn = document.getElementById('sidebarToggle');
            var logoBtn = document.getElementById('sidebarLogoBtn');

            function isMobile() {
                return window.innerWidth < MOBILE_BREAKPOINT;
            }

            /**
             * Membaca status rel desktop (ciut atau penuh).
             *
             * @return {string|null} '1' berarti ciut, '0' berarti penuh
             */
            function readHidden() {
                try {
                    return localStorage.getItem(HIDDEN_KEY);
                } catch (e) {
                    return null;
                }
            }

            /**
             * Menyimpan status rel desktop.
             *
             * @param  {boolean} hidden
             * @return {void}
             */
            function saveHidden(hidden) {
                try {
                    localStorage.setItem(HIDDEN_KEY, hidden ? '1' : '0');
                } catch (e) {
                    // localStorage tidak tersedia (misal mode privat), abaikan.
                }
            }

            /**
             * Samakan label tombol menu dengan kondisi panel saat ini.
             */
            function syncButtons() {
                var mobile = isMobile();
                var terbuka = mobile
                    ? document.body.classList.contains('sidebar-open')
                    : !document.body.classList.contains('sidebar-hidden');

                if (toggleBtn) {
                    toggleBtn.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
                    toggleBtn.setAttribute('aria-label', terbuka
                        ? (mobile ? 'Tutup menu' : 'Sembunyikan menu')
                        : (mobile ? 'Buka menu' : 'Tampilkan menu'));
                    toggleBtn.setAttribute('title', terbuka ? 'Tutup menu' : 'Buka menu');
                }

                if (logoBtn) {
                    logoBtn.setAttribute('aria-label', mobile ? 'Tutup menu' : 'Perluas menu');
                    logoBtn.setAttribute('title', mobile ? 'Tutup menu' : 'Perluas menu');
                }
            }

            /**
             * Terapkan mode rel desktop.
             *
             * @param  {boolean} hidden
             * @return {void}
             */
            function applyHidden(hidden) {
                document.body.classList.remove('sidebar-open');
                document.body.classList.toggle('sidebar-hidden', hidden);
                syncButtons();
            }

            /**
             * Terapkan drawer mobile.
             *
             * @param  {boolean} open
             * @return {void}
             */
            function applyMobileOpen(open) {
                document.body.classList.remove('sidebar-hidden');
                document.body.classList.toggle('sidebar-open', open);
                syncButtons();
            }

            /**
             * Pilih mode yang sesuai dengan lebar layar saat ini.
             */
            function applyResponsive() {
                if (isMobile()) {
                    applyMobileOpen(false);
                } else {
                    document.body.classList.remove('sidebar-open');
                    applyHidden(readHidden() === '1');
                }
            }

            applyResponsive();

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function () {
                    if (isMobile()) {
                        applyMobileOpen(!document.body.classList.contains('sidebar-open'));
                        return;
                    }

                    var hidden = !document.body.classList.contains('sidebar-hidden');
                    applyHidden(hidden);
                    saveHidden(hidden);
                });
            }

            // Logo di dalam panel: memperluas rel desktop atau menutup drawer mobile.
            if (logoBtn) {
                logoBtn.addEventListener('click', function () {
                    if (isMobile()) {
                        applyMobileOpen(false);
                        return;
                    }

                    applyHidden(false);
                    saveHidden(false);
                });
            }

            // Di mobile, pilih menu langsung menutup drawer.
            Array.prototype.forEach.call(document.querySelectorAll('.sidebar-nav a'), function (link) {
                var label = link.textContent.trim();

                if (label !== '') {
                    link.setAttribute('title', label);
                }

                link.addEventListener('click', function () {
                    if (isMobile()) {
                        applyMobileOpen(false);
                    }
                });
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && isMobile() && document.body.classList.contains('sidebar-open')) {
                    applyMobileOpen(false);
                }
            });

            var sebelumnyaMobile = isMobile();

            window.addEventListener('resize', function () {
                var sekarangMobile = isMobile();

                if (sekarangMobile === sebelumnyaMobile) {
                    return;
                }

                sebelumnyaMobile = sekarangMobile;

                if (sekarangMobile) {
                    applyMobileOpen(false);
                } else {
                    document.body.classList.remove('sidebar-open');
                    applyHidden(readHidden() === '1');
                }
            });
        })();
    </script>
    @auth
    <script>
        // Jaga sesi tetap hidup selama tab panel terbuka. Tanpa ini, halaman
        // yang dibiarkan > SESSION_LIFETIME akan mengirim POST dengan token
        // CSRF lama dan mendapat HTTP 419 (mis. tombol Sync Google Sheets).
        setInterval(function () {
            fetch('{{ route('keep-alive') }}', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store'
            }).catch(function () {});
        }, 10 * 60 * 1000);
    </script>
    @endauth

    @stack('modals')
    @stack('scripts')
</body>
</html>

