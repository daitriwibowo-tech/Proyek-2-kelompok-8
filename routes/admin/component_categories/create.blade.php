@extends('iot.admin.layouts.app')
@section('title', 'Tambah Kategori Komponen')
@section('header', 'Tambah Kategori Komponen Baru')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center space-x-2 text-xs font-medium text-gray-500 dark:text-slate-400">
        <a href="{{ route('iot.admin.dashboard') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors flex items-center gap-1">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <a href="{{ route('iot.admin.component_categories.index') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors">
            Kategori Komponen
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <span class="text-gray-900 dark:text-slate-100 font-semibold">Tambah Kategori</span>
    </nav>

    <!-- Main Form Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <!-- Card Header -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-purple-50 via-indigo-50/30 to-white dark:from-purple-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-pink-500 rounded-2xl flex items-center justify-center text-white shadow-md shadow-purple-500/20">
                    <i class="fas fa-folder text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">Tambah Kategori Komponen Baru</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Buat kategori baru untuk tipe perangkat IoT</p>
                </div>
            </div>
            {{-- <a href="{{ route('iot.admin.component_categories.index') }}" class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>Kembali</span>
            </a> --}}
        </div>

        <!-- Form Body -->
        <form method="POST" action="{{ route('iot.admin.component_categories.store') }}" class="p-6 md:p-8 space-y-6">
            @csrf

            <!-- Nama Kategori -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                    <i class="fas fa-folder-open text-primary dark:text-secondary mr-1.5"></i>
                    Nama Kategori Komponen
                    <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       name="name" 
                       id="name"
                       value="{{ old('name') }}" 
                       required
                       class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500 @error('name') border-rose-500 @enderror"
                       placeholder="Contoh: sensor, actuator, controller">
                @error('name')
                    <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 dark:text-slate-400">Nama kategori harus unik dan tidak boleh mengandung karakter khusus</p>
            </div>

            <!-- Live Preview Card -->
            <div id="preview-card" class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-200/80 dark:border-slate-700/60 p-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                            <i class="fas fa-folder-open text-primary dark:text-secondary"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Preview Kategori</p>
                            <p class="font-bold text-gray-800 dark:text-slate-100 text-sm" id="preview-name">-</p>
                        </div>
                    </div>
                    <div class="px-2.5 py-1 bg-emerald-100 dark:bg-emerald-950/60 rounded-full">
                        <span class="text-xs text-emerald-700 dark:text-emerald-300 font-semibold">Baru</span>
                    </div>
                </div>
            </div>

            <!-- Information Alert -->
            <div class="bg-blue-50/60 dark:bg-blue-950/40 rounded-2xl border border-blue-100 dark:border-blue-900/50 p-4">
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-500 text-base mt-0.5"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-xs font-bold text-blue-900 dark:text-blue-200 uppercase tracking-wider mb-1.5">Informasi Penting</p>
                        <ul class="text-xs text-blue-700 dark:text-blue-300 space-y-1">
                            <li class="flex items-center">
                                <i class="fas fa-circle text-[4px] mr-2"></i>
                                Kategori ini akan langsung tersedia sebagai opsi dropdown saat menambah/mengubah Tipe IoT.
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-circle text-[4px] mr-2"></i>
                                Kategori sistem bawaan (main dan support) tidak dapat diubah namanya atau dihapus demi konsistensi data.
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                <button type="submit" 
                        class="flex-1 inline-flex items-center justify-center px-6 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg transition-all duration-200 text-sm font-semibold transform hover:-translate-y-0.5">
                    <i class="fas fa-save mr-2"></i>
                    Simpan Kategori
                </button>
                <a href="{{ route('iot.admin.component_categories.index') }}" 
                   class="flex-1 inline-flex items-center justify-center px-6 py-2.5 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-sm font-semibold">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Kembali
                </a>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Live preview functionality
    const nameInput = document.getElementById('name');
    const previewName = document.getElementById('preview-name');
    
    function updatePreview() {
        const name = nameInput.value.trim();
        previewName.textContent = name === '' ? '(belum diisi)' : name.charAt(0).toUpperCase() + name.slice(1);
    }
    
    nameInput.addEventListener('input', updatePreview);
    updatePreview();
</script>
@endpush
@endsection
