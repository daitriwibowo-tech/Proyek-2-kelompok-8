@extends('iot.admin.layouts.app')
@section('title', 'Tambah Tipe IoT')
@section('header', 'Tambah Tipe IoT Baru')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center space-x-2 text-xs font-medium text-gray-500 dark:text-slate-400">
        <a href="{{ route('iot.admin.dashboard') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors flex items-center gap-1">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <a href="{{ route('iot.admin.iot_types.index') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors">
            Tipe IoT
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <span class="text-gray-900 dark:text-slate-100 font-semibold">Tambah Tipe</span>
    </nav>

    <!-- Main Form Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <!-- Card Header -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-purple-50 via-indigo-50/30 to-white dark:from-purple-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-pink-500 rounded-2xl flex items-center justify-center text-white shadow-md shadow-purple-500/20">
                    <i class="fas fa-tag text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">Tambah Tipe IoT Baru</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Buat tipe perangkat IoT baru</p>
                </div>
            </div>
            {{-- <a href="{{ route('iot.admin.iot_types.index') }}" class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>Kembali</span>
            </a> --}}
        </div>

        <!-- Form Body -->
        <form method="POST" action="{{ route('iot.admin.iot_types.store') }}" class="p-6 md:p-8 space-y-6">
            @csrf

            <!-- Nama Tipe IoT -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                    <i class="fas fa-microchip text-primary dark:text-secondary mr-1.5"></i>
                    Nama Tipe IoT
                    <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       name="name" 
                       id="name"
                       value="{{ old('name') }}" 
                       required
                       class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500 @error('name') border-rose-500 @enderror"
                       placeholder="Contoh: Temperature Sensor, Room Humidity Sensor, Pressure Sensor">
                @error('name')
                    <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 dark:text-slate-400">Nama tipe harus unik dan mudah diidentifikasi</p>
            </div>

            <!-- Kategori Komponen -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                    <i class="fas fa-tags text-primary dark:text-secondary mr-1.5"></i>
                    Kategori Komponen
                    <span class="text-rose-500">*</span>
                </label>
                <select name="component_category_id" 
                        id="component_category_id"
                        required
                        class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all @error('component_category_id') border-rose-500 @enderror">
                    <option value="" disabled selected>Pilih Kategori Komponen</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('component_category_id') == $category->id ? 'selected' : '' }}>
                            {{ ucfirst($category->name) }}
                        </option>
                    @endforeach
                </select>
                @error('component_category_id')
                    <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 dark:text-slate-400">Kategori komponen menentukan peran tipe perangkat ini</p>
            </div>

            <!-- Live Preview Card -->
            <div id="preview-card" class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-200/80 dark:border-slate-700/60 p-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                            <i class="fas fa-microchip text-primary dark:text-secondary"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Preview Tipe</p>
                            <div class="flex items-center space-x-2 mt-0.5">
                                <p class="font-bold text-gray-800 dark:text-slate-100 text-sm" id="preview-name">-</p>
                                <span class="text-xs text-gray-300 dark:text-slate-600">|</span>
                                <span class="text-xs font-semibold text-primary dark:text-sky-400" id="preview-category">(pilih kategori)</span>
                            </div>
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
                                Tipe IoT akan digunakan untuk mengkategorikan perangkat IoT
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-circle text-[4px] mr-2"></i>
                                Setelah tipe dibuat, dapat digunakan saat menambah perangkat baru
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-circle text-[4px] mr-2"></i>
                                Tipe yang sudah memiliki perangkat tidak dapat dihapus
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Stats Preview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl p-3.5 border border-gray-100 dark:border-slate-700/60">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Total Tipe IoT</p>
                            <p class="text-lg font-bold text-gray-800 dark:text-slate-100 mt-0.5">{{ \App\Models\IotType::count() }}</p>
                        </div>
                        <div class="w-8 h-8 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                            <i class="fas fa-tags text-primary dark:text-secondary text-sm"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl p-3.5 border border-gray-100 dark:border-slate-700/60">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Total Perangkat</p>
                            <p class="text-lg font-bold text-gray-800 dark:text-slate-100 mt-0.5">{{ \App\Models\IotDevice::count() }}</p>
                        </div>
                        <div class="w-8 h-8 bg-emerald-100 dark:bg-emerald-950/60 rounded-xl flex items-center justify-center">
                            <i class="fas fa-microchip text-emerald-600 dark:text-emerald-400 text-sm"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                <button type="submit" 
                        class="flex-1 inline-flex items-center justify-center px-6 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg transition-all duration-200 text-sm font-semibold transform hover:-translate-y-0.5">
                    <i class="fas fa-save mr-2"></i>
                    Simpan Tipe IoT
                </button>
                <a href="{{ route('iot.admin.iot_types.index') }}" 
                   class="flex-1 inline-flex items-center justify-center px-6 py-2.5 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-sm font-semibold">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Kembali
                </a>
            </div>
        </form>
    </div>

    <!-- Quick Tips -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100/80 dark:border-slate-700/60 p-4">
        <div class="flex items-start space-x-3">
            <div class="flex-shrink-0">
                <div class="w-8 h-8 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                    <i class="fas fa-lightbulb text-primary dark:text-secondary"></i>
                </div>
            </div>
            <div>
                <p class="text-sm font-bold text-gray-800 dark:text-slate-100">Tips Penamaan Tipe IoT</p>
                <ul class="text-xs text-gray-600 dark:text-slate-300 mt-1 space-y-1">
                    <li>• Gunakan nama yang deskriptif dan mudah dipahami</li>
                    <li>• Contoh format: "Jenis Sensor - Fungsi"</li>
                    <li>• Hindari penggunaan singkatan yang tidak umum</li>
                    <li>• Nama akan muncul di dropdown pemilihan perangkat</li>
                </ul>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Live preview functionality
    const nameInput = document.getElementById('name');
    const categorySelect = document.getElementById('component_category_id');
    const previewName = document.getElementById('preview-name');
    const previewCategory = document.getElementById('preview-category');
    
    function updatePreview() {
        const name = nameInput.value.trim();
        previewName.textContent = name === '' ? '(belum diisi)' : name;
        
        const selectedOption = categorySelect.options[categorySelect.selectedIndex];
        previewCategory.textContent = categorySelect.value === '' ? '(pilih kategori)' : selectedOption.text.trim();
    }
    
    nameInput.addEventListener('input', updatePreview);
    categorySelect.addEventListener('change', updatePreview);
    updatePreview();
</script>
@endpush
@endsection