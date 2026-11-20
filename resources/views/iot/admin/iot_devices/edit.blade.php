@extends('iot.admin.layouts.app')

@section('title', 'Edit Perangkat IoT')
@section('header', 'Edit Perangkat IoT')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center space-x-2 text-xs font-medium text-gray-500 dark:text-slate-400">
        <a href="{{ route('iot.admin.dashboard') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors flex items-center gap-1">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <a href="{{ route('iot.admin.iot_devices.index') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors">
            Perangkat IoT
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <span class="text-gray-900 dark:text-slate-100 font-semibold">Edit Perangkat</span>
    </nav>

    <!-- Main Form Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <!-- Card Header -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-amber-50 via-orange-50/30 to-white dark:from-amber-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-orange-500 rounded-2xl flex items-center justify-center text-white shadow-md shadow-amber-500/20">
                    <i class="fas fa-edit text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">Edit Perangkat IoT</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Ubah informasi perangkat IoT yang sudah ada</p>
                </div>
            </div>
            {{-- <a href="{{ route('iot.admin.iot_devices.index') }}" class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>Kembali</span>
            </a> --}}
        </div>

        <!-- Form Body -->
        <form method="POST" action="{{ route('iot.admin.iot_devices.update', $iotDevice) }}" class="p-6 md:p-8 space-y-6">
            @csrf
            @method('PUT')

            <!-- IoT Type Selection -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                    <i class="fas fa-tags text-primary dark:text-secondary mr-1.5"></i>
                    Tipe IoT
                    <span class="text-rose-500">*</span>
                </label>
                <select name="iot_type_id" 
                        id="iot_type_id" 
                        class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all @error('iot_type_id') border-rose-500 @enderror"
                        required>
                    <option value="">Pilih Tipe IoT</option>
                    @foreach($iotTypes as $type)
                        <option value="{{ $type->id }}" {{ old('iot_type_id', $iotDevice->iot_type_id) == $type->id ? 'selected' : '' }}>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>
                @error('iot_type_id')
                    <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 dark:text-slate-400">Pilih jenis perangkat IoT</p>
            </div>

            <!-- Device Name -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                    <i class="fas fa-microchip text-primary dark:text-secondary mr-1.5"></i>
                    Nama Perangkat
                    <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       name="device_name" 
                       id="device_name" 
                       value="{{ old('device_name', $iotDevice->device_name) }}" 
                       required
                       class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all @error('device_name') border-rose-500 @enderror"
                       placeholder="Contoh: Sensor Suhu Gudang A, Bed Dryer 01, Tombak Sensor 01">
                @error('device_name')
                    <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 dark:text-slate-400">Nama perangkat harus unik dan mudah diidentifikasi.</p>
            </div>

            <!-- Hidden Status Input -->
            <input type="hidden" name="status" value="{{ $iotDevice->status ?? 'normal' }}">

            <!-- Live Preview Card -->
            <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-200/80 dark:border-slate-700/60 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <i class="fas fa-eye text-primary dark:text-secondary text-xs"></i>
                        <span class="text-xs font-bold text-gray-400 dark:text-slate-400 uppercase tracking-wider">Pratinjau</span>
                    </div>
                    <div class="px-2.5 py-0.5 bg-gray-200 dark:bg-slate-700 rounded-md text-[10px] text-gray-600 dark:text-slate-300 font-semibold">
                        Preview Perubahan
                    </div>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                            <i class="fas fa-microchip text-primary dark:text-secondary"></i>
                        </div>
                        <div>
                            <p class="font-bold text-gray-800 dark:text-slate-100 text-sm" id="preview-name">{{ $iotDevice->device_name }}</p>
                            <p class="text-xs text-gray-500 dark:text-slate-400" id="preview-type">{{ $iotDevice->iotType->name ?? '-' }}</p>
                        </div>
                    </div>
                    <div id="preview-badge" class="px-3 py-1 rounded-full text-xs font-semibold 
                        @if($iotDevice->isOnline()) bg-teal-100 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300
                        @else bg-slate-100 dark:bg-slate-700/60 text-slate-600 dark:text-slate-300 @endif">
                        @if($iotDevice->isOnline())
                            <i class="fas fa-circle text-[6px] mr-1 text-teal-400 animate-pulse"></i> Online
                        @else
                            <i class="fas fa-power-off text-[9px] mr-1 text-slate-400"></i> Offline
                        @endif
                    </div>
                </div>
            </div>

            <!-- Device Information Card -->
            <div class="bg-blue-50/60 dark:bg-blue-950/40 rounded-2xl border border-blue-100 dark:border-blue-900/50 p-4">
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-500 text-base mt-0.5"></i>
                    </div>
                    <div class="flex-1 space-y-1">
                        <p class="text-xs font-bold text-blue-900 dark:text-blue-200 uppercase tracking-wider mb-1">Informasi Perangkat</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-blue-700 dark:text-blue-300">
                            <div>
                                <span class="font-medium">ID Perangkat:</span> #{{ $iotDevice->id }}
                            </div>
                            <div>
                                <span class="font-medium">Dibuat pada:</span> {{ $iotDevice->created_at ? $iotDevice->created_at->format('d/m/Y H:i') : '-' }}
                            </div>
                            <div>
                                <span class="font-medium">Terakhir update:</span> {{ $iotDevice->updated_at ? $iotDevice->updated_at->format('d/m/Y H:i') : '-' }}
                            </div>
                            @if($iotDevice->last_ping_at)
                            <div>
                                <span class="font-medium">Last ping:</span> {{ $iotDevice->last_ping_at->diffForHumans() }}
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Important Information Alert -->
            <div class="bg-amber-50/60 dark:bg-amber-950/40 rounded-2xl border border-amber-200/80 dark:border-amber-900/50 p-4">
                <div class="flex items-start space-x-3">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-amber-600 dark:text-amber-400 text-base mt-0.5"></i>
                    </div>
                    <div class="flex-1 space-y-1">
                        <p class="text-xs font-bold text-amber-900 dark:text-amber-200 uppercase tracking-wider mb-1">Perhatian</p>
                        <ul class="text-xs text-amber-700 dark:text-amber-300 space-y-1">
                            <li class="flex items-center">
                                <i class="fas fa-circle text-[4px] mr-2"></i>
                                Halaman edit ini hanya mengubah Nama Perangkat dan Tipe IoT
                            </li>
                            <li class="flex items-center">
                                <i class="fas fa-circle text-[4px] mr-2"></i>
                                Perangkat yang sudah diklaim tidak dapat diedit
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                <button type="submit" 
                        class="flex-1 inline-flex items-center justify-center px-6 py-2.5 bg-gradient-to-r from-amber-500 via-orange-600 to-amber-700 dark:from-amber-600 dark:to-orange-700 text-white rounded-xl hover:shadow-lg transition-all duration-200 text-sm font-semibold transform hover:-translate-y-0.5">
                    <i class="fas fa-save mr-2"></i>
                    Update Perangkat
                </button>
                <a href="{{ route('iot.admin.iot_devices.index') }}" 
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
    const iotTypeSelect = document.getElementById('iot_type_id');
    const deviceNameInput = document.getElementById('device_name');
    const previewName = document.getElementById('preview-name');
    const previewType = document.getElementById('preview-type');
    
    const iotTypes = @json($iotTypes->pluck('name', 'id'));
    
    function updatePreview() {
        const name = deviceNameInput.value.trim();
        previewName.textContent = name === '' ? 'Belum diisi' : name;
        
        const typeId = iotTypeSelect.value;
        if (typeId && iotTypes[typeId]) {
            previewType.textContent = iotTypes[typeId];
        } else {
            previewType.textContent = 'Belum dipilih';
        }
    }
    
    deviceNameInput.addEventListener('input', updatePreview);
    iotTypeSelect.addEventListener('change', updatePreview);
</script>
@endpush
@endsection