@extends('iot.admin.layouts.app')

@section('title', 'Detail Tipe Gabah - ' . $grainType->name)
@section('header', 'Detail Tipe Gabah')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center space-x-2 text-xs font-medium text-gray-500 dark:text-slate-400">
        <a href="{{ route('iot.admin.dashboard') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors flex items-center gap-1">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <a href="{{ route('iot.admin.grain_types.index') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors">
            Tipe Gabah
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <span class="text-gray-900 dark:text-slate-100 font-semibold">Detail Tipe</span>
    </nav>

    <!-- Main Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700/60 overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl flex items-center justify-center text-white shadow-md">
                    <i class="fas fa-seedling text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">{{ $grainType->name }}</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">ID Tipe: #{{ $grainType->id }}</p>
                </div>
            </div>
            {{-- <a href="{{ route('iot.admin.grain_types.index') }}" class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>Kembali</span>
            </a> --}}
        </div>

        <div class="p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-slate-50/80 dark:bg-slate-700/40 rounded-2xl p-4 border border-gray-200/80 dark:border-slate-700/60">
                    <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Nama Tipe Gabah</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-slate-100 mt-1">{{ $grainType->name }}</p>
                </div>
                <div class="bg-slate-50/80 dark:bg-slate-700/40 rounded-2xl p-4 border border-gray-200/80 dark:border-slate-700/60">
                    <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Densitas Curah (Bulk Density)</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-slate-100 mt-1">
                        {{ $grainType->bulk_density !== null ? rtrim(rtrim(number_format($grainType->bulk_density, 2, '.', ''), '0'), '.') : '524' }} kg/m³
                    </p>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                        {{ number_format($grainType->bulk_density_g_cm3, 3) }} g/cm³
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60">
                    <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Dibuat pada</p>
                    <p class="text-sm font-medium text-gray-800 dark:text-slate-200 mt-0.5">{{ $grainType->created_at ? $grainType->created_at->translatedFormat('d F Y H:i:s') : '-' }}</p>
                </div>
                <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60">
                    <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Terakhir diupdate</p>
                    <p class="text-sm font-medium text-gray-800 dark:text-slate-200 mt-0.5">{{ $grainType->updated_at ? $grainType->updated_at->translatedFormat('d F Y H:i:s') : '-' }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
