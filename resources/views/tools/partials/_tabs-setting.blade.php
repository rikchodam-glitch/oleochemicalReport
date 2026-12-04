@php
    $subTabs = [
        [
            'route' => 'tools.catalog.index',
            'label' => 'Kelompok & Lemari',
            'aktif' => ['tools.catalog.*', 'tools.locations.*'],
        ],
    ];

    if (auth()->user()?->punyaAkses('tools')) {
        $subTabs[] = ['route' => 'tools.boxes.index', 'label' => 'Tools Box', 'aktif' => 'tools.boxes.*'];
        $subTabs[] = ['route' => 'tools.keepers.index', 'label' => 'Tool Keeper', 'aktif' => 'tools.keepers.*'];
    }
@endphp

<div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-slate-100 p-1">
    @foreach($subTabs as $subTab)
        <a href="{{ route($subTab['route']) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors
                  {{ request()->routeIs($subTab['aktif']) ? 'bg-white text-teal-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
            {{ $subTab['label'] }}
        </a>
    @endforeach
</div>
