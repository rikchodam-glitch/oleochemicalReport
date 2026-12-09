@php
    $tabs = [
        ['route' => 'tools.index', 'label' => 'Dashboard Tools', 'pendek' => 'Dashboard', 'aktif' => 'tools.index'],
        [
            'route' => 'tools.checkout.index',
            'label' => 'Tools Box',
            'pendek' => 'Tools Box',
            'aktif' => 'tools.checkout.*',
        ],
        [
            'route' => 'tools.catalog.index',
            'label' => 'Setting',
            'pendek' => 'Setting',
            'aktif' => ['tools.catalog.*', 'tools.locations.*', 'tools.boxes.*', 'tools.keepers.*'],
        ],
        [
            'route' => 'tools.loans.index',
            'label' => 'Riwayat',
            'pendek' => 'Riwayat',
            'aktif' => ['tools.loans.*', 'tools.returns.*'],
        ],
    ];
@endphp

<div class="grid grid-cols-4 gap-1 border-b border-slate-200 pb-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
    @foreach($tabs as $tab)
        <a href="{{ route($tab['route']) }}"
           class="min-w-0 whitespace-nowrap rounded-md px-1 py-1.5 text-center text-[10px] font-medium transition-colors sm:rounded-lg sm:px-3 sm:py-2 sm:text-sm
                  {{ request()->routeIs($tab['aktif']) ? 'bg-teal-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            <span class="sm:hidden">{{ $tab['pendek'] }}</span>
            <span class="hidden sm:inline">{{ $tab['label'] }}</span>
        </a>
    @endforeach
</div>
