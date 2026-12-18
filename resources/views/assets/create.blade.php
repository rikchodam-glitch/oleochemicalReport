@extends('layouts.app')

@section('title', 'Tambah Asset Baru')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-slate-700">Dashboard</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('assets.index') }}" class="hover:text-slate-700">Asset Management</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-medium">Tambah Asset</span>
@endsection

@section('content')
    <div class="max-w-2xl">
        <div class="rounded-xl border border-slate-200 bg-white p-6">
            <form method="POST" action="{{ route('assets.store') }}" class="space-y-4" data-form-asset-baru>
                @csrf
                @include('assets.partials._form-tambah-asset')

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-700">
                        Simpan
                    </button>
                    <a href="{{ route('assets.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>

    @include('assets.partials._modal-bank-equipment-type', ['equipmentTypeBank' => $opsiEquipType ?? collect()])
@endsection
