@extends('iot.admin.layouts.app')

@section('title', 'Edit ML Model')
@section('header', 'Edit Model Machine Learning')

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
        <span class="text-gray-900 dark:text-slate-100 font-semibold">Edit Model</span>
    </nav>

    <!-- Form Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-amber-50 via-orange-50/30 to-white dark:from-amber-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-orange-500 rounded-2xl flex items-center justify-center text-white shadow-md shadow-amber-500/20">
                    <i class="fas fa-edit text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">Edit Model ML</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Ubah informasi model machine learning</p>
                </div>
            </div>
            {{-- <a href="{{ route('iot.admin.ml-models.index') }}" class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>Kembali</span>
            </a> --}}
        </div>

        <form method="POST" action="{{ route('iot.admin.ml-models.update', $mlModel) }}" class="p-6 md:p-8 space-y-6">
            @csrf
            @method('PUT')

            <!-- Model ID (readonly) -->
            <div class="bg-slate-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-200/80 dark:border-slate-700/60 p-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                            <i class="fas fa-hashtag text-primary dark:text-secondary"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">ID Model ML</p>
                            <p class="text-xl font-mono font-bold text-gray-800 dark:text-slate-100">#{{ $mlModel->id }}</p>
                        </div>
                    </div>
                    <div class="px-2.5 py-1 bg-gray-200/70 dark:bg-slate-700 rounded-full">
                        <span class="text-xs text-gray-600 dark:text-slate-300 font-medium">Hanya Baca</span>
                    </div>
                </div>
            </div>

            <!-- Model Name -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                    <i class="fas fa-tag text-primary dark:text-secondary mr-1.5"></i> Nama Model <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       name="name" 
                       value="{{ old('name', $mlModel->name) }}" 
                       required
                       class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all @error('name') border-rose-500 @enderror">
                @error('name')
                    <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                @enderror
            </div>

            <!-- Default Model Option -->
            <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl p-4 border border-gray-200/80 dark:border-slate-700/60 space-y-2">
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="is_default" value="1"
                           class="w-4 h-4 text-primary dark:text-secondary bg-white dark:bg-slate-900 border-gray-300 dark:border-slate-600 rounded focus:ring-primary"
                           {{ old('is_default', $mlModel->is_default) ? 'checked' : '' }}>
                    <span class="text-xs font-bold text-gray-800 dark:text-slate-200 flex items-center gap-1.5">
                        <i class="fas fa-star text-amber-500"></i> Jadikan Model Default
                    </span>
                </label>
                <p class="text-xs text-gray-500 dark:text-slate-400 pl-7 leading-relaxed">
                    Jika dipilih, model ini akan otomatis digunakan saat client memulai pengeringan baru. Model default sebelumnya akan digantikan.
                </p>
            </div>

            <!-- Timestamps Info -->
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

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                <button type="submit" class="flex-1 inline-flex items-center justify-center px-6 py-2.5 bg-gradient-to-r from-amber-500 via-orange-600 to-amber-700 dark:from-amber-600 dark:to-orange-700 text-white rounded-xl hover:shadow-lg transition-all duration-200 text-sm font-semibold transform hover:-translate-y-0.5">
                    <i class="fas fa-save mr-2"></i> Update Model
                </button>
                <a href="{{ route('iot.admin.ml-models.index') }}" class="flex-1 inline-flex items-center justify-center px-6 py-2.5 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-sm font-semibold">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali
                </a>
            </div>
        </form>
    </div>
</div>
@endsection