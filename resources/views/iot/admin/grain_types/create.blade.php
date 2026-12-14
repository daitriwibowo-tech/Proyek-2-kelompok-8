@extends('iot.admin.layouts.app')

@section('title', 'Tambah Tipe Gabah')
@section('header', 'Tambah Tipe Gabah Baru')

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
        <span class="text-gray-900 dark:text-slate-100 font-semibold">Tambah Baru</span>
    </nav>

    <!-- Main Form Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <!-- Card Header -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-emerald-50 via-teal-50/30 to-white dark:from-emerald-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl flex items-center justify-center text-white shadow-md shadow-emerald-500/20">
                    <i class="fas fa-seedling text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">Tambah Tipe Gabah</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Masukkan jenis gabah baru</p>
                </div>
            </div>
            {{-- <a href="{{ route('iot.admin.grain_types.index') }}" class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>Kembali</span>
            </a> --}}
        </div>

        <!-- Form Body -->
        <form method="POST" action="{{ route('iot.admin.grain_types.store') }}" class="p-6 md:p-8 space-y-6">
            @csrf

            <!-- Nama Tipe -->
            <div class="space-y-2">
                <label for="name" class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                    <i class="fas fa-tag text-primary dark:text-secondary mr-1.5"></i>
                    Nama Tipe
                    <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       name="name" 
                       id="name" 
                       value="{{ old('name') }}" 
                       required
                       class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500 @error('name') border-rose-500 @enderror"
                       placeholder="Contoh: Gabah Kering, Gabah Basah, IR-64, Ciherang, dll">
                @error('name')
                    <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 dark:text-slate-400">Nama tipe harus unik dan mudah diidentifikasi</p>
            </div>

            <!-- Densitas Curah (Bulk Density) -->
            <div class="space-y-2">
                <label for="bulk_density" class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                    <i class="fas fa-weight-hanging text-primary dark:text-secondary mr-1.5"></i>
                    Densitas Curah (Bulk Density)
                    <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="number"
                           step="0.01"
                           min="100"
                           max="2000"
                           name="bulk_density"
                           id="bulk_density"
                           value="{{ old('bulk_density', 524) }}"
                           required
                           class="w-full px-4 py-2.5 pr-20 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500 @error('bulk_density') border-rose-500 @enderror"
                           placeholder="Contoh: 524">
                    <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-400 dark:text-slate-400">kg/m³</span>
                </div>
                @error('bulk_density')
                    <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 dark:text-slate-400">
                    Satuan kg/m³ (contoh: 524 kg/m³ = 0,524 g/cm³). Dipakai otomatis untuk menghitung tinggi tumpukan gabah pada kalibrasi sensor.
                </p>
            </div>

            <!-- Live Preview Card -->
            <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-200/80 dark:border-slate-700/60 p-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-950/60 rounded-xl flex items-center justify-center">
                            <i class="fas fa-seedling text-emerald-600 dark:text-emerald-400"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Preview Tipe</p>
                            <p class="font-bold text-gray-800 dark:text-slate-100 text-sm" id="preview-name">-</p>
                            <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5" id="preview-density">524 kg/m³ (0.524 g/cm³)</p>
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
                                Tipe gabah akan digunakan untuk mengkategorikan data panen
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-circle text-[4px] mr-2"></i>
                                Setelah ditambahkan, tipe dapat langsung digunakan
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-circle text-[4px] mr-2"></i>
                                Tipe yang sudah pernah terpakai pada unit pengeringan tidak dapat dihapus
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
                    Simpan Tipe Gabah
                </button>
                <a href="{{ route('iot.admin.grain_types.index') }}" 
                   class="flex-1 inline-flex items-center justify-center px-6 py-2.5 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-sm font-semibold">
                    <i class="fas fa-times mr-2"></i>
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Live preview functionality
    const nameInput = document.getElementById('name');
    const densityInput = document.getElementById('bulk_density');
    const previewName = document.getElementById('preview-name');
    const previewDensity = document.getElementById('preview-density');
    
    function updatePreview() {
        const name = nameInput.value.trim();
        previewName.textContent = name === '' ? '(belum diisi)' : name;

        const density = parseFloat(densityInput.value);
        if (!Number.isNaN(density) && density > 0) {
            previewDensity.textContent = `${density} kg/m³ (${(density / 1000).toFixed(3)} g/cm³)`;
        } else {
            previewDensity.textContent = '- kg/m³';
        }
    }
    
    nameInput.addEventListener('input', updatePreview);
    densityInput.addEventListener('input', updatePreview);
    updatePreview();
</script>
@endpush
@endsection