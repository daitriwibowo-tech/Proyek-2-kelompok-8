@extends('iot.client.layouts.app')

@section('title', 'Tambah Bed Dryer')
@section('header', 'Tambah Bed Dryer Baru')

@section('content')
<div class="max-w-2xl mx-auto space-y-4 sm:space-y-5">
    <!-- Breadcrumb Navigation -->
    <div class="flex items-center space-x-2 text-xs sm:text-sm text-gray-500">
        <a href="{{ route('iot.client.bed_dryers.index') }}" class="hover:text-primary transition flex items-center gap-1 font-medium">
            <span class="material-symbols-outlined text-sm">local_fire_department</span> Bed Dryer
        </a>
        <span class="material-symbols-outlined text-xs text-gray-400">chevron_right</span>
        <span class="text-gray-900 font-semibold">Tambah Bed Dryer Baru</span>
    </div>

    <!-- Main Form Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 overflow-hidden">
        <!-- Card Header Banner -->
        <div class="bg-gradient-to-r from-amber-600 via-dark to-amber-700 px-4 sm:px-6 py-4 sm:py-5 text-white relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-28 h-28 sm:w-32 sm:h-32 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center space-x-3 sm:space-x-4 relative z-10">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-white/15 backdrop-blur-md flex items-center justify-center text-white text-lg sm:text-xl shadow-inner shrink-0">
                    <span class="material-symbols-outlined text-2xl sm:text-3xl">local_fire_department</span>
                </div>
                <div>
                    <h2 class="text-lg sm:text-xl font-bold">Form Tambah Bed Dryer Baru</h2>
                    <p class="text-white/80 text-xs mt-0.5">Tambahkan unit pengering gabah baru ke dalam lokasi gudang Anda</p>
                </div>
            </div>
        </div>

        <!-- Form Body -->
        <form method="POST" action="{{ route('iot.client.bed_dryers.store') }}" class="p-4 sm:p-6 space-y-5 sm:space-y-6">
            @csrf

            <!-- Warehouse Selection -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Pilih Gudang Penyimpanan <span class="text-rose-500">*</span>
                </label>

                @if(isset($preSelectedWarehouse) && $preSelectedWarehouse)
                    <div class="bg-emerald-50/90 border border-emerald-200 rounded-xl p-3 mb-2 flex items-center space-x-2 text-xs text-emerald-900">
                        <span class="material-symbols-outlined text-emerald-600 text-sm shrink-0">check_circle</span>
                        <span>Gudang terpilih: <strong>{{ $preSelectedWarehouse->name }}</strong></span>
                    </div>
                @endif

                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 pointer-events-none">
                        <span class="material-symbols-outlined text-sm">warehouse</span>
                    </span>
                    <select name="warehouse_id"
                        id="warehouse_id"
                        class="w-full pl-9 pr-8 py-2.5 sm:py-3 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-white transition duration-150 @error('warehouse_id') border-rose-500 @enderror"
                        required>
                        <option value="">-- Pilih Lokasi Gudang --</option>
                        @foreach($warehouses as $w)
                            <option value="{{ $w->id }}"
                                {{ old('warehouse_id', isset($preSelectedWarehouse) ? $preSelectedWarehouse->id : '') == $w->id ? 'selected' : '' }}>
                                {{ $w->name }}
                                @if($w->address)
                                    ({{ $w->address->label }}
                                    @if($w->address->city_name || $w->address->province_name)
                                        -
                                        @if($w->address->city_name){{ $w->address->city_name }}@endif
                                        @if($w->address->province_name) , {{ $w->address->province_name }}@endif
                                    @endif)
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                @error('warehouse_id')
                    <p class="text-xs text-rose-500 mt-1 font-medium">{{ $message }}</p>
                @enderror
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
                        value="{{ old('name') }}"
                        placeholder="Contoh: Bed Dryer 01, BD-01, Pengering Utara"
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
                            value="{{ old('length') }}"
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
                            value="{{ old('width') }}"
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
                            value="{{ old('height') }}"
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
                        <p class="font-bold text-blue-950 text-sm">Informasi Pemasangan & Perangkat</p>
                        <ul class="space-y-1 text-blue-800 list-disc list-inside">
                            <li>Dimensi digunakan untuk visualisasi 3D proporsional unit pengering.</li>
                            <li>Setelah unit bed dryer dibuat, Anda dapat menghubungkan perangkat sensor IoT.</li>
                            <li>Unit yang sudah terpasang perangkat aktif dapat dipantau suhu dan kelembabannya secara real-time.</li>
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
                    <span class="material-symbols-outlined text-sm">save</span> Simpan Bed Dryer Baru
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