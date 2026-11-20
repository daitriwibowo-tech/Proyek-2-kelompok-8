@extends('iot.admin.layouts.app')
@section('title', 'Edit Kategori Komponen')
@section('header', 'Edit Kategori Komponen')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Breadcrumb -->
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
        <span class="text-gray-900 dark:text-slate-100 font-semibold">Edit Kategori</span>
    </nav>

    <!-- Form Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <!-- Card Header -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-amber-50 via-orange-50/30 to-white dark:from-amber-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-orange-500 rounded-2xl flex items-center justify-center text-white shadow-md shadow-amber-500/20">
                    <i class="fas fa-edit text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">Edit Kategori Komponen</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Ubah nama kategori komponen</p>
                </div>
            </div>
            {{-- <a href="{{ route('iot.admin.component_categories.index') }}" class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>Kembali</span>
            </a> --}}
        </div>

        <!-- Form Body -->
        <form method="POST" action="{{ route('iot.admin.component_categories.update', $componentCategory) }}" class="p-6 md:p-8 space-y-6">
            @csrf
            @method('PUT')

            <!-- Category ID (readonly) -->
            <div class="bg-slate-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-200/80 dark:border-slate-700/60 p-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                            <i class="fas fa-hashtag text-primary dark:text-secondary"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">ID Kategori</p>
                            <p class="text-xl font-mono font-bold text-gray-800 dark:text-slate-100">#{{ $componentCategory->id }}</p>
                        </div>
                    </div>
                    <div class="px-2.5 py-1 bg-gray-200/70 dark:bg-slate-700 rounded-full">
                        <span class="text-xs text-gray-600 dark:text-slate-300 font-medium">Hanya Baca</span>
                    </div>
                </div>
            </div>

            <!-- Nama Kategori -->
            <div class="space-y-2">
                <label for="name" class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                    <i class="fas fa-tag text-primary dark:text-secondary mr-1.5"></i>
                    Nama Kategori Komponen
                    <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       name="name" 
                       id="name" 
                       value="{{ old('name', $componentCategory->name) }}" 
                       required
                       class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all @error('name') border-rose-500 @enderror"
                       placeholder="Contoh: sensor, actuator, dll">
                @error('name')
                    <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 dark:text-slate-400">Nama harus unik dan tidak boleh sama dengan kategori lain</p>
            </div>

            <!-- Preview Card -->
            <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-200/80 dark:border-slate-700/60 p-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                            <i class="fas fa-folder-open text-primary dark:text-secondary"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Preview Kategori</p>
                            <p class="font-bold text-gray-800 dark:text-slate-100 text-sm" id="preview-name">{{ ucfirst($componentCategory->name) }}</p>
                        </div>
                    </div>
                    <div class="px-2.5 py-1 bg-gray-200/70 dark:bg-slate-700 rounded-full">
                        <span class="text-xs text-gray-600 dark:text-slate-300 font-mono">ID: {{ $componentCategory->id }}</span>
                    </div>
                </div>
            </div>

            <!-- Info Box -->
            <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Dibuat pada</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-slate-200 mt-0.5">{{ $componentCategory->created_at?->translatedFormat('d M Y H:i:s') ?? '-' }}</p>
                    </div>
                    @if($componentCategory->created_at != $componentCategory->updated_at)
                    <div>
                        <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Terakhir diupdate</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-slate-200 mt-0.5">{{ $componentCategory->updated_at?->translatedFormat('d M Y H:i:s') ?? '-' }}</p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                <button type="submit" 
                        class="flex-1 inline-flex items-center justify-center px-6 py-2.5 bg-gradient-to-r from-amber-500 via-orange-600 to-amber-700 dark:from-amber-600 dark:to-orange-700 text-white rounded-xl hover:shadow-lg transition-all duration-200 text-sm font-semibold transform hover:-translate-y-0.5">
                    <i class="fas fa-save mr-2"></i>
                    Simpan Perubahan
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
        previewName.textContent = name === '' ? '(kosong)' : name.charAt(0).toUpperCase() + name.slice(1);
    }
    
    nameInput.addEventListener('input', updatePreview);
</script>
@endpush
@endsection
