@php
    /** @var \App\Models\FunctionalLocation $node */
    $hasChildren = $node->child_nodes->isNotEmpty();
    $indent = $node->level * 24;
@endphp

<div x-data="{}" class="border-b border-slate-50 last:border-b-0">
    <div class="func-tree-row py-3 pr-3 transition-colors hover:bg-slate-50 md:pr-5"
         style="--indent: {{ $indent }}px">
        <div class="flex flex-col gap-2 md:flex-row md:items-center md:gap-3">
            <div class="flex min-w-0 items-start gap-2 md:contents">
                <button type="button"
                        @click="$store.funcLocTree.toggle({{ $node->id }})"
                        class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center text-slate-400 md:mt-0 {{ $hasChildren ? '' : 'invisible' }}">
                    <svg class="h-4 w-4 transition-transform" :class="$store.funcLocTree.isOpen({{ $node->id }}) ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>

                <div class="min-w-0 flex-1 md:w-40 md:flex-none md:shrink-0">
                    <a href="{{ route('locations.show', $node) }}"
                       title="Buka detail lokasi {{ $node->name }}"
                       class="font-mono text-xs text-teal-700 hover:underline">{{ $node->code }}</a>
                </div>
            </div>

            <div class="min-w-0 md:flex-1">
                <a href="{{ route('locations.show', $node) }}"
                   title="Buka detail lokasi {{ $node->code }}"
                   class="block break-words text-sm font-medium text-slate-900 hover:text-teal-700 hover:underline md:truncate md:font-normal">{{ $node->name }}</a>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 md:contents">
                <div class="md:w-24 md:shrink-0">
                    <span class="inline-flex rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $node->level_label }}</span>
                </div>

                <div class="text-[11px] text-slate-600 md:w-20 md:shrink-0 md:text-sm">
                    {{ $node->assets_total ?? $node->assets_count }} asset
                </div>

                <div class="md:w-20 md:shrink-0">
                    <a href="{{ route('locations.show', $node) }}"
                       title="Lihat {{ $node->reports_total ?? $node->reports_count }} laporan di lokasi ini"
                       class="text-[11px] font-medium text-teal-700 hover:underline md:text-sm">
                        {{ $node->reports_total ?? $node->reports_count }} laporan
                    </a>
                </div>

                <div class="md:w-24 md:shrink-0">
                    <x-status-badge :status="$node->is_active ? 'active' : 'inactive'" :label="$node->is_active ? 'Aktif' : 'Nonaktif'" />
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 md:justify-end">
                <a href="{{ route('func-locs.create', ['parent_id' => $node->id]) }}" class="whitespace-nowrap text-xs font-medium text-blue-600 hover:text-blue-700">
                    Tambah Anak
                </a>
                <a href="{{ route('func-locs.move', $node) }}" class="whitespace-nowrap text-xs font-medium text-indigo-600 hover:text-indigo-700">
                    Pindah
                </a>
                <a href="{{ route('func-locs.edit', $node) }}" class="whitespace-nowrap text-xs font-medium text-slate-600 hover:text-slate-900">
                    Edit
                </a>
                @if($node->is_active)
                    <form method="POST" action="{{ route('func-locs.destroy', $node) }}" class="inline"
                          onsubmit="return confirm('Nonaktifkan node {{ $node->code }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="whitespace-nowrap text-xs font-medium text-amber-600 hover:text-amber-700">Nonaktifkan</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('func-locs.force-destroy', $node) }}" class="inline"
                          onsubmit="return confirm('Hapus PERMANEN node {{ $node->code }} beserta seluruh subtree-nya? Tindakan ini tidak dapat dibatalkan.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="whitespace-nowrap text-xs font-medium text-red-600 hover:text-red-700">Hapus</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if($hasChildren)
        <div x-show="$store.funcLocTree.isOpen({{ $node->id }})"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             x-cloak>
            @foreach($node->child_nodes as $child)
                @include('func-locs.partials._tree-node', ['node' => $child])
            @endforeach
        </div>
    @endif
</div>
