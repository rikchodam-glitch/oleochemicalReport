@extends('layouts.app')

@section('title', 'Kelompok ' . $kelompok->name)
@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-slate-700">Dashboard</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('tools.index') }}" class="hover:text-slate-700">Management Tools</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('tools.catalog.index') }}" class="hover:text-slate-700">Setting</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">{{ $kelompok->name }}</span>
@endsection

@section('content')
<div class="space-y-4">
    @include('tools.partials._tabs')
    @include('tools.partials._tabs-setting')

    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Detail Kelompok</p>
            <h2 class="text-lg font-semibold text-slate-900">{{ $kelompok->name }}</h2>
            <p class="text-xs text-slate-500">{{ $kelompok->tools->count() }} alat</p>
        </div>
        <a href="{{ route('tools.catalog.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Kembali ke Setting</a>
    </div>

    @if($bolehTulis)
        <form method="POST" action="{{ route('tools.groups.update', $kelompok) }}" class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-white p-3 sm:flex-row">
            @csrf
            @method('PUT')
            <input type="text" name="name" value="{{ $kelompok->name }}" required maxlength="150"
                   class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500">
            <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">Simpan nama kelompok</button>
        </form>
    @endif

    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
        @forelse($kelompok->tools as $alat)
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="relative aspect-[4/3] bg-slate-100">
                    @include('tools.partials._foto-alat', [
                        'fotoUrl' => $alat->foto_url,
                        'alt'     => $alat->name,
                    ])
                </div>
                <div class="p-2">
                    <p class="truncate text-xs font-semibold text-slate-800">{{ $alat->name }}</p>
                    <p class="font-mono text-[10px] text-slate-400">{{ $alat->code }}</p>
                    <p class="truncate text-[10px] text-slate-400">{{ $alat->rack?->location?->name ?? '-' }} / {{ $alat->rack?->name ?? '-' }}</p>
                </div>
            </div>
        @empty
            <p class="col-span-full rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">Belum ada alat di kelompok ini.</p>
        @endforelse
    </div>
</div>
@endsection
