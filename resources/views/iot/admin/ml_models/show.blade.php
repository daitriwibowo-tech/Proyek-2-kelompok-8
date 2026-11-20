@extends('iot.admin.layouts.app')

@section('title', 'Detail ML Model')
@section('header', 'Detail Model Machine Learning')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Breadcrumb -->
    <nav class="flex items-center space-x-2 text-xs font-medium text-gray-500 dark:text-slate-400">
        <a href="{{ route('iot.admin.dashboard') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors flex items-center gap-1">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <a href="{{ route('iot.admin.ml-models.index') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors">
            ML Models
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <span class="text-gray-900 dark:text-slate-100 font-semibold">{{ $mlModel->name }}</span>
    </nav>

    <!-- Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-primary/10 via-secondary/5 to-white dark:from-indigo-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-br from-primary to-secondary rounded-2xl flex items-center justify-center text-white shadow-md shadow-primary/20">
                    <i class="fas fa-brain text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">{{ $mlModel->name }}</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">ID Model: #{{ $mlModel->id }}</p>
                </div>
            </div>
            {{-- <a href="{{ route('iot.admin.ml-models.index') }}" class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>Kembali</span>
            </a> --}}
        </div>

        <div class="p-6 md:p-8 space-y-6">
            <div class="grid grid-cols-1 gap-6">
                <div class="text-center p-6 {{ $mlModel->is_default ? 'bg-emerald-50/80 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-900/60' : 'bg-gray-50/80 dark:bg-slate-700/40 border-gray-200/80 dark:border-slate-700/60' }} rounded-2xl border">
                    <i class="fas fa-star {{ $mlModel->is_default ? 'text-amber-500' : 'text-gray-400 dark:text-slate-500' }} text-3xl mb-2"></i>
                    <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Status Default</p>
                    <p class="text-xl font-bold {{ $mlModel->is_default ? 'text-emerald-700 dark:text-emerald-300' : 'text-gray-700 dark:text-slate-300' }} mt-1">
                        {{ $mlModel->is_default ? 'Default Model Aktif' : 'Bukan Model Default' }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-2 max-w-md mx-auto">
                        {{ $mlModel->is_default ? 'Model ini otomatis digunakan untuk semua proses pengeringan client.' : 'Model ini tidak digunakan secara otomatis.' }}
                    </p>
                </div>
            </div>

            <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Dibuat pada</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-slate-200 mt-0.5">{{ $mlModel->created_at->format('d M Y H:i:s') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Terakhir diupdate</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-slate-200 mt-0.5">{{ $mlModel->updated_at->format('d M Y H:i:s') }}</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                <a href="{{ route('iot.admin.ml-models.edit', $mlModel) }}" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl transition-all text-sm font-semibold flex items-center gap-2 shadow-sm">
                    <i class="fas fa-edit text-xs"></i> Edit Model
                </a>
                <a href="{{ route('iot.admin.ml-models.index') }}" class="px-5 py-2.5 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-sm font-semibold flex items-center gap-2">
                    <i class="fas fa-arrow-left text-xs"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>
@endsection