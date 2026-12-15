@php
    $tabsTeknisi = [
        ['route' => 'tools.index', 'label' => 'Dashboard', 'aktif' => 'tools.index'],
        ['route' => 'tools.history', 'label' => 'History', 'aktif' => 'tools.history'],
    ];
@endphp

<div class="grid grid-cols-2 gap-1 border-b border-slate-200 pb-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
    @foreach($tabsTeknisi as $tab)
        <a href="{{ route($tab['route']) }}"
           class="min-w-0 whitespace-nowrap rounded-md px-3 py-1.5 text-center text-xs font-medium transition-colors sm:rounded-lg sm:px-4 sm:py-2 sm:text-sm
                  {{ request()->routeIs($tab['aktif']) ? 'bg-teal-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
</div>
