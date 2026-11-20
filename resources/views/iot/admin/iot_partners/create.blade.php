@extends('iot.admin.layouts.app')
@section('title', 'Assign Device')
@section('header', 'Assign Device ke Client')

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <!-- Breadcrumb Navigation -->
        <nav class="flex items-center space-x-2 text-xs font-medium text-gray-500 dark:text-slate-400">
            <a href="{{ route('iot.admin.dashboard') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors flex items-center gap-1">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
            <a href="{{ route('iot.admin.iot_partners.index') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors">
                Device Assignments
            </a>
            <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
            <span class="text-gray-900 dark:text-slate-100 font-semibold">Assign Device</span>
        </nav>

        <!-- Main Form Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
            <!-- Card Header -->
            <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-emerald-50 via-teal-50/30 to-white dark:from-emerald-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
                <div class="flex items-center space-x-3.5">
                    <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-2xl flex items-center justify-center text-white shadow-md shadow-emerald-500/20">
                        <i class="fas fa-handshake text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">Assign Device ke Client</h2>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Berikan akses device IoT kepada client</p>
                    </div>
                </div>
                {{-- <a href="{{ route('iot.admin.iot_partners.index') }}" class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                    <i class="fas fa-arrow-left text-[11px]"></i>
                    <span>Kembali</span>
                </a> --}}
            </div>

            <!-- Form Body -->
            <form method="POST" action="{{ route('iot.admin.iot_partners.store') }}" class="p-6 md:p-8 space-y-6">
                @csrf

                <!-- Client Selection -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                        <i class="fas fa-user text-primary dark:text-secondary mr-1.5"></i>
                        Pilih Client
                        <span class="text-rose-500">*</span>
                    </label>
                    <select name="client_id" id="client_id"
                        class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all @error('client_id') border-rose-500 @enderror"
                        required>
                        <option value="">-- Pilih Client --</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" {{ old('client_id') == $client->id ? 'selected' : '' }}>
                                {{ $client->user->name }} - {{ $client->rmu_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('client_id')
                        <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-400 dark:text-slate-400">Client yang akan menerima device IoT</p>
                </div>

                <!-- Device Selection -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                        <i class="fas fa-microchip text-primary dark:text-secondary mr-1.5"></i>
                        Pilih Device (Available)
                        <span class="text-rose-500">*</span>
                    </label>
                    <select name="iot_device_id" id="iot_device_id"
                        class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all @error('iot_device_id') border-rose-500 @enderror"
                        required>
                        <option value="">-- Pilih Device --</option>
                        @foreach ($availableDevices as $device)
                            <option value="{{ $device->id }}" {{ old('iot_device_id') == $device->id ? 'selected' : '' }}
                                data-type="{{ $device->iotType->name }}">
                                {{ $device->device_name }} ({{ $device->iotType->name }})
                            </option>
                        @endforeach
                    </select>
                    @error('iot_device_id')
                        <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                    @enderror

                    @if ($availableDevices->isEmpty())
                        <div class="bg-amber-50/60 dark:bg-amber-950/40 border border-amber-200/80 dark:border-amber-900/50 rounded-2xl p-3.5 mt-2">
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-exclamation-triangle text-amber-600 dark:text-amber-400"></i>
                                <p class="text-xs text-amber-700 dark:text-amber-300 font-semibold">Tidak ada device yang tersedia. Semua device sudah memiliki kepemilikan.</p>
                            </div>
                        </div>
                    @else
                        <p class="text-xs text-gray-400 dark:text-slate-400">
                            <i class="fas fa-check-circle text-emerald-500 mr-1"></i>
                            Device dengan status Normal dan belum dimiliki oleh client lain
                        </p>
                    @endif
                </div>

                <!-- Selected Device Preview Card -->
                <div id="device-preview"
                    class="hidden bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-200/80 dark:border-slate-700/60 p-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                                <i class="fas fa-microchip text-primary dark:text-secondary"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Device yang dipilih</p>
                                <p class="font-bold text-gray-800 dark:text-slate-100 text-sm" id="selected-device-name">-</p>
                                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5" id="selected-device-type">-</p>
                            </div>
                        </div>
                        <div class="px-2.5 py-1 bg-emerald-100 dark:bg-emerald-950/60 rounded-full">
                            <span class="text-xs text-emerald-700 dark:text-emerald-300 font-semibold">Available</span>
                        </div>
                    </div>
                </div>

                <!-- Assignment Information -->
                <div class="bg-blue-50/60 dark:bg-blue-950/40 rounded-2xl border border-blue-100 dark:border-blue-900/50 p-4">
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0">
                            <i class="fas fa-info-circle text-blue-500 text-base mt-0.5"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-xs font-bold text-blue-900 dark:text-blue-200 uppercase tracking-wider mb-1.5">Informasi Assignment</p>
                            <ul class="text-xs text-blue-700 dark:text-blue-300 space-y-1">
                                <li class="flex items-center">
                                    <i class="fas fa-circle text-[4px] mr-2"></i>
                                    Device akan otomatis berstatus "Taken" setelah di-assign
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-circle text-[4px] mr-2"></i>
                                    Status awal device adalah OFF, client harus mengaktifkan secara manual
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-circle text-[4px] mr-2"></i>
                                    Assignment dapat dihapus kapan saja dari menu kepemilikan
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-circle text-[4px] mr-2"></i>
                                    Setelah dihapus, status device kembali menjadi Normal
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl p-3.5 border border-gray-100 dark:border-slate-700/60">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Total Client</p>
                                <p class="text-lg font-bold text-gray-800 dark:text-slate-100 mt-0.5">{{ $clients->count() }}</p>
                            </div>
                            <div class="w-8 h-8 bg-blue-100 dark:bg-blue-950/60 rounded-xl flex items-center justify-center">
                                <i class="fas fa-users text-blue-600 dark:text-blue-400 text-sm"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl p-3.5 border border-gray-100 dark:border-slate-700/60">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Device Tersedia</p>
                                <p class="text-lg font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">{{ $availableDevices->count() }}</p>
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
                        class="flex-1 inline-flex items-center justify-center px-6 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg transition-all duration-200 text-sm font-semibold transform hover:-translate-y-0.5 {{ $availableDevices->isEmpty() ? 'opacity-50 cursor-not-allowed' : '' }}"
                        {{ $availableDevices->isEmpty() ? 'disabled' : '' }}>
                        <i class="fas fa-handshake mr-2"></i>
                        Assign Device
                    </button>
                    <a href="{{ route('iot.admin.iot_partners.index') }}"
                        class="flex-1 inline-flex items-center justify-center px-6 py-2.5 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-sm font-semibold">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Kembali
                    </a>
                </div>
            </form>
        </div>

        <!-- Guide Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100/80 dark:border-slate-700/60 p-4">
            <div class="flex items-start space-x-3">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                        <i class="fas fa-lightbulb text-primary dark:text-secondary"></i>
                    </div>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-800 dark:text-slate-100">Panduan Assignment</p>
                    <ul class="text-xs text-gray-600 dark:text-slate-300 mt-1 space-y-1">
                        <li>1. Pilih client yang akan menerima device</li>
                        <li>2. Pilih device yang tersedia (status Normal)</li>
                        <li>3. Klik "Assign Device" untuk menyelesaikan</li>
                        <li>4. Device akan otomatis terdaftar sebagai milik client</li>
                        <li>5. Client dapat melakukan instalasi device setelah assignment</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // Device preview functionality
            const deviceSelect = document.getElementById('iot_device_id');
            const devicePreview = document.getElementById('device-preview');
            const selectedDeviceName = document.getElementById('selected-device-name');
            const selectedDeviceType = document.getElementById('selected-device-type');

            function updateDevicePreview() {
                const selectedOption = deviceSelect.options[deviceSelect.selectedIndex];
                if (selectedOption && selectedOption.value) {
                    const deviceName = selectedOption.text.split(' (')[0];
                    const deviceType = selectedOption.getAttribute('data-type') || selectedOption.text.match(/\((.*?)\)/)?.[1] || '-';

                    selectedDeviceName.textContent = deviceName;
                    selectedDeviceType.textContent = deviceType;
                    devicePreview.classList.remove('hidden');
                } else {
                    devicePreview.classList.add('hidden');
                }
            }

            deviceSelect.addEventListener('change', updateDevicePreview);

            if (deviceSelect.value) {
                updateDevicePreview();
            }
        </script>
    @endpush
@endsection
