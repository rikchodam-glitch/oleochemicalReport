@props([
    'label' => '',
    'value' => '',
    'subtext' => '',
    'valueColor' => 'text-slate-900',
    'icon' => null,
])

@php
    $icons = [
        'box' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>',
        'users' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
        'document' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
        'alert' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
    ];
    $iconHtml = $icons[$icon] ?? null;
@endphp

<div class="rounded-xl border border-slate-200 bg-white p-3 sm:p-5">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="truncate text-[10px] font-medium uppercase tracking-wide text-slate-500 sm:text-xs">{{ $label }}</p>
            <p class="mt-0.5 text-lg font-bold sm:mt-1 sm:text-2xl {{ $valueColor }}">{{ $value }}</p>
            @if($subtext)
                <p class="mt-0.5 truncate text-[11px] text-slate-500 sm:mt-1 sm:text-xs">{{ $subtext }}</p>
            @endif
        </div>
        @if($iconHtml)
            <div class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-400 sm:flex">
                {!! $iconHtml !!}
            </div>
        @endif
    </div>
</div>
