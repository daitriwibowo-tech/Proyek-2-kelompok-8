@extends('iot.client.layouts.app')

@section('title', 'Edit Bed Dryer')
@section('header', 'Edit Bed Dryer')

@section('content')
<div class="max-w-2xl mx-auto space-y-4 sm:space-y-5">
    <!-- Breadcrumb Navigation -->
    <div class="flex items-center space-x-2 text-xs sm:text-sm text-gray-500">
        <a href="{{ route('iot.client.bed_dryers.index') }}" class="hover:text-primary transition flex items-center gap-1 font-medium">
            <span class="material-symbols-outlined text-sm">local_fire_department</span> Bed Dryer
        </a>
        <span class="material-symbols-outlined text-xs text-gray-400">chevron_right</span>
        <span class="text-gray-900 font-semibold truncate max-w-[180px] sm:max-w-xs">Edit Bed Dryer: {{ $bedDryer->name }}</span>
    </div>

    <!-- Main Form Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 overflow-hidden">
        <!-- Card Header Banner -->
        <div class="bg-gradient-to-r from-amber-600 via-dark to-amber-700 px-4 sm:px-6 py-4 sm:py-5 text-white relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-28 h-28 sm:w-32 sm:h-32 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center space-x-3 sm:space-x-4 relative z-10">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-white/15 backdrop-blur-md flex items-center justify-center text-white text-lg sm:text-xl shadow-inner shrink-0">
                    <span class="material-symbols-outlined text-2xl sm:text-3xl">edit</span>
                </div>
                <div>
                    <h2 class="text-lg sm:text-xl font-bold">Form Edit Bed Dryer</h2>
                    <p class="text-white/80 text-xs mt-0.5">Perbarui nama dan rincian dimensi unit bed dryer Anda</p>
                </div>
            </div>
        </div>

        <!-- Form Body -->
        <form method="POST" action="{{ route('iot.client.bed_dryers.update', $bedDryer) }}" class="p-4 sm:p-6 space-y-5 sm:space-y-6">
            @csrf
            @method('PUT')

            <!-- Warehouse Information (Readonly) -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">Lokasi Gudang</label>
                <div class="bg-gray-50/90 border border-gray-200 rounded-2xl p-3.5 sm:p-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 bg-primary/10 text-primary rounded-xl flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg sm:text-xl">warehouse</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-gray-900 text-xs sm:text-sm truncate">{{ $bedDryer->warehouse->name }}</h3>
                            <p class="text-[11px] text-gray-500 mt-0.5 truncate flex items-center gap-1">
                                <span class="material-symbols-outlined text-blue-500 text-xs">location_on</span>
                                {{ $bedDryer->warehouse->address->label ?? 'Alamat' }}
                                @if($bedDryer->warehouse->address->city_name)
                                    - {{ $bedDryer->warehouse->address->city_name }}
                                @endif
                                @if($bedDryer->warehouse->address->province_name)
                                    , {{ $bedDryer->warehouse->address->province_name }}
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
                <p class="text-[11px] text-gray-400">Lokasi gudang tidak dapat diubah dari form edit ini.</p>
            </div>

            <!-- Nama Bed Dryer -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Nama Bed Dryer <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 pointer-events-none">
                        <span class="material-symbols-outlined text-sm">label</span>
                    </span>
                    <input type="text"
                        name="name"
                        id="name"
                        value="{{ old('name', $bedDryer->name) }}"
                        placeholder="Contoh: Bed Dryer Utara, BD-001, Pengering A"
                        class="w-full pl-9 pr-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-white transition duration-150 @error('name') border-rose-500 @enderror"
                        required
                        minlength="3"
                        maxlength="100">
                </div>
                <div class="flex items-center justify-between text-[11px] text-gray-400 pt-0.5">
                    <span>Nama harus unik dalam satu gudang yang sama.</span>
                    <span><span id="name-counter">0</span>/100 karakter</span>
                </div>
                @error('name')
                    <p class="text-xs text-rose-500 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Dimensi Fisik (Panjang, Lebar, Tinggi) -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Dimensi Fisik Unit (Meter) <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <!-- Panjang -->
                    <div class="space-y-1">
                        <span class="text-[11px] font-semibold text-gray-500">Panjang (m)</span>
                        <input type="number"
                            step="0.01"
                            name="length"
                            id="length"
                            value="{{ old('length', $bedDryer->length) }}"
                            placeholder="Contoh: 6.0"
                            class="w-full px-3.5 py-2 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-white transition duration-150 @error('length') border-rose-500 @enderror"
                            required
                            min="0.1">
                        @error('length') <p class="text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <!-- Lebar -->
                    <div class="space-y-1">
                        <span class="text-[11px] font-semibold text-gray-500">Lebar (m)</span>
                        <input type="number"
                            step="0.01"
                            name="width"
                            id="width"
                            value="{{ old('width', $bedDryer->width) }}"
                            placeholder="Contoh: 2.0"
                            class="w-full px-3.5 py-2 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-white transition duration-150 @error('width') border-rose-500 @enderror"
                            required
                            min="0.1">
                        @error('width') <p class="text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <!-- Tinggi -->
                    <div class="space-y-1">
                        <span class="text-[11px] font-semibold text-gray-500">Tinggi (m)</span>
                        <input type="number"
                            step="0.01"
                            name="height"
                            id="height"
                            value="{{ old('height', $bedDryer->height) }}"
                            placeholder="Contoh: 1.2"
                            class="w-full px-3.5 py-2 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-white transition duration-150 @error('height') border-rose-500 @enderror"
                            required
                            min="0.1">
                        @error('height') <p class="text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <!-- Informational Banner -->
            <div class="bg-blue-50/80 rounded-2xl border border-blue-200/80 p-4">
                <div class="flex items-start space-x-3">
                    <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0 mt-0.5 text-xs">
                        <span class="material-symbols-outlined text-base">info</span>
                    </div>
                    <div class="flex-1 text-xs text-blue-900 space-y-1">
                        <p class="font-bold text-blue-950 text-sm">Informasi Unit Bed Dryer</p>
                        <ul class="space-y-1 text-blue-800 list-disc list-inside">
                            <li>ID Unit Bed Dryer: <strong>#{{ $bedDryer->id }}</strong></li>
                            <li>Tanggal Pendaftaran: <strong>{{ $bedDryer->created_at ? $bedDryer->created_at->translatedFormat('d F Y H:i') : '-' }}</strong></li>
                            @if($bedDryer->devicePairings()->exists())
                                <li class="text-emerald-700 font-semibold">✓ Memiliki perangkat IoT terhubung.</li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex flex-col-reverse sm:flex-row gap-2.5 sm:gap-3 pt-5 sm:pt-6 border-t border-gray-100">
                <a href="{{ route('iot.client.bed_dryers.index') }}" 
                   class="w-full sm:flex-1 inline-flex items-center justify-center px-4 sm:px-5 py-2.5 sm:py-3 bg-gray-100 text-gray-700 rounded-xl hover:bg-gray-200 font-semibold text-xs sm:text-sm transition gap-1.5">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Batal
                </a>
                <button type="submit" 
                        class="w-full sm:flex-1 inline-flex items-center justify-center px-4 sm:px-5 py-2.5 sm:py-3 bg-gradient-to-r from-amber-600 to-amber-700 text-white rounded-xl hover:shadow-lg font-semibold text-xs sm:text-sm transition transform hover:scale-[1.01] active:scale-95 shadow-sm gap-1.5">
                    <span class="material-symbols-outlined text-sm">save</span> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const nameInput = document.getElementById('name');
    const nameCounter = document.getElementById('name-counter');
    
    if (nameInput && nameCounter) {
        function updateCounter() {
            nameCounter.textContent = nameInput.value.length;
        }
        nameInput.addEventListener('input', updateCounter);
        updateCounter();
    }
</script>
@endpush

@endsection