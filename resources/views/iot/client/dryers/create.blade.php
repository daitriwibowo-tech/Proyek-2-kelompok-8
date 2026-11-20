@extends('iot.client.layouts.app')

@section('title', 'Mulai Pengeringan Baru')
@section('header', 'Mulai Pengeringan Baru')

@push('styles')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
@endpush

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    {{-- Breadcrumb Navigation --}}
    <div class="flex items-center space-x-2 text-xs sm:text-sm text-gray-500">
        <a href="{{ route('iot.client.dryers.index') }}" class="hover:text-primary transition flex items-center gap-1.5 font-medium">
            <span class="material-symbols-outlined text-[16px]">grain</span> Manajemen Pengeringan
        </a>
        <span class="material-symbols-outlined text-xs text-gray-400">chevron_right</span>
        <span class="text-gray-900 font-semibold truncate">
            Mulai Pengeringan Baru
        </span>
    </div>

    {{-- Main Header Banner & Progress Bar --}}
    <div class="bg-gradient-to-r from-primary via-dark to-primary rounded-2xl p-5 sm:p-6 text-white shadow-sm relative overflow-hidden space-y-4">
        <div class="absolute -right-6 -bottom-6 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-white/15 backdrop-blur-md flex items-center justify-center text-white border border-white/10 shrink-0">
                    <span class="material-symbols-outlined text-2xl">add_circle</span>
                </div>
                <div>
                    <h1 class="text-lg sm:text-xl font-bold tracking-tight">Formulir Memulai Pengeringan Baru</h1>
                    <p class="text-xs text-white/80 mt-0.5">Lengkapi seluruh isian di bawah ini untuk memulai pengeringan gabah</p>
                </div>
            </div>
            <!-- Progress Status Badge -->
            <div class="bg-white/15 backdrop-blur-md px-4 py-2 rounded-xl border border-white/10 flex items-center gap-3 shrink-0">
                <div class="text-right">
                    <p class="text-[10px] uppercase font-bold text-white/70">Kelengkapan Form</p>
                    <p class="text-sm font-bold text-white" id="progressPercentageText">0% Lengkap</p>
                </div>
                <div class="w-9 h-9 rounded-lg bg-white/20 flex items-center justify-center font-bold text-xs text-white">
                    <span id="progressStepCount">0/4</span>
                </div>
            </div>
        </div>

        <!-- Progress Bar Line -->
        <div class="w-full bg-white/20 h-2 rounded-full overflow-hidden relative z-10">
            <div id="formProgressBar" class="h-full bg-emerald-400 transition-all duration-300" style="width: 0%"></div>
        </div>
    </div>

    {{-- Form Utama --}}
    <form id="createDryerForm" method="POST" action="{{ route('iot.client.dryers.store') }}" class="space-y-6">
        @csrf

        {{-- LANGKAH 1: PILIH GUDANG & BED DRYER --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-6 space-y-5">
            <div class="flex items-center gap-2 pb-3 border-b border-gray-100">
                <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">1</span>
                <h3 class="font-bold text-gray-900 text-base">Lokasi Gudang & Bed Dryer</h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Pilih Gudang -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">
                        Pilih Gudang <span class="text-rose-500">*</span>
                    </label>
                    <select id="warehouseSelect" class="w-full py-2.5 px-3.5 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs sm:text-sm bg-gray-50/50 focus:bg-white transition-all">
                        <option value="">-- Pilih Gudang Terlebih Dahulu --</option>
                        @foreach($readyWarehouses as $warehouse)
                            <option value="{{ $warehouse->id }}">
                                {{ $warehouse->name }} ({{ $warehouse->address->label ?? 'Alamat' }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-gray-400 mt-1">Hanya menampilkan gudang yang memiliki Bed Dryer siap beroperasi.</p>
                </div>

                <!-- Pilih Bed Dryer -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">
                        Pilih Bed Dryer <span class="text-rose-500">*</span>
                    </label>
                    <select name="bed_dryer_id" id="bedDryerSelect" class="w-full py-2.5 px-3.5 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs sm:text-sm bg-gray-50/50 focus:bg-white transition-all" disabled>
                        <option value="">-- Pilih Gudang Dulu --</option>
                        @foreach($bedDryers as $bd)
                            <option value="{{ $bd->id }}"
                                    data-warehouse-id="{{ $bd->warehouse_id }}"
                                    data-length="{{ $bd->length }}"
                                    data-width="{{ $bd->width }}"
                                    data-height="{{ $bd->height }}"
                                    data-capacity="{{ $bd->capacity }}"
                                    data-devices="{{ json_encode($bd->paired_devices ?? []) }}">
                                {{ $bd->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Panel Informasi Bed Dryer & Perangkat IoT Terpasang -->
            <div id="bedDryerInfoPanel" class="hidden bg-gray-50/80 rounded-2xl p-4 border border-gray-100 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-xl">warehouse</span>
                        <h4 class="font-bold text-gray-800 text-sm" id="selectedBedDryerName">-</h4>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-gray-500">
                        <span>Dimensi: <strong class="text-gray-700" id="selectedBedDryerDim">-</strong></span>
                        <span>Kapasitas: <strong class="text-gray-700" id="selectedBedDryerCap">-</strong></span>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-200/60 space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Perangkat IoT Terpasang & Kalibrasi Sensor</p>
                    <div id="pairedDevicesContainer" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Rendered dynamically by JS -->
                    </div>
                </div>
            </div>
        </div>

        {{-- LANGKAH 2: PARAMETER PENGERINGAN --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-6 space-y-5">
            <div class="flex items-center gap-2 pb-3 border-b border-gray-100">
                <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">2</span>
                <h3 class="font-bold text-gray-900 text-base">Parameter Pengeringan</h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Target Moisture -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">
                        Target Kelembapan Gabah (%) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" step="0.1" min="1" max="100" name="target_moisture" id="targetMoistureInput" value="0" placeholder="Contoh: 12.0" required
                               class="w-full py-2.5 px-3.5 pr-12 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs sm:text-sm bg-gray-50/50 focus:bg-white font-bold text-gray-800 transition-all">
                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400">%</span>
                    </div>
                    <!-- Quick Presets -->
                    <div class="flex items-center gap-2 mt-2">
                        <span class="text-[11px] text-gray-400">Preset Target:</span>
                        <button type="button" class="preset-target-btn px-2.5 py-0.5 bg-gray-100 hover:bg-primary/10 hover:text-primary rounded-lg text-xs font-semibold text-gray-600 transition-colors" data-val="12.0">12.0%</button>
                        <button type="button" class="preset-target-btn px-2.5 py-0.5 bg-gray-100 hover:bg-primary/10 hover:text-primary rounded-lg text-xs font-semibold text-gray-600 transition-colors" data-val="13.0">13.0%</button>
                        <button type="button" class="preset-target-btn px-2.5 py-0.5 bg-gray-100 hover:bg-primary/10 hover:text-primary rounded-lg text-xs font-semibold text-gray-600 transition-colors" data-val="14.0">14.0%</button>
                    </div>
                </div>

                <!-- Total Initial Weight -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">
                        Total Berat Awal Gabah (kg) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" step="0.1" min="1" name="initial_weight" id="initialWeightInput" value="0" placeholder="Contoh: 1000" required
                               class="w-full py-2.5 px-3.5 pr-12 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs sm:text-sm bg-gray-50/50 focus:bg-white font-bold text-gray-800 transition-all">
                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400">kg</span>
                    </div>
                    <!-- Quick Presets Weight: 1000, 2000, 3000 -->
                    <div class="flex items-center gap-2 mt-2">
                        <span class="text-[11px] text-gray-400">Preset Berat:</span>
                        <button type="button" class="preset-weight-btn px-2.5 py-0.5 bg-gray-100 hover:bg-primary/10 hover:text-primary rounded-lg text-xs font-semibold text-gray-600 transition-colors" data-val="1000">1000 kg</button>
                        <button type="button" class="preset-weight-btn px-2.5 py-0.5 bg-gray-100 hover:bg-primary/10 hover:text-primary rounded-lg text-xs font-semibold text-gray-600 transition-colors" data-val="2000">2000 kg</button>
                        <button type="button" class="preset-weight-btn px-2.5 py-0.5 bg-gray-100 hover:bg-primary/10 hover:text-primary rounded-lg text-xs font-semibold text-gray-600 transition-colors" data-val="3000">3000 kg</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- LANGKAH 3: KOMPOSISI JENIS GABAH --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-6 space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 flex-wrap gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">3</span>
                    <h3 class="font-bold text-gray-900 text-base">Jenis Gabah & Komposisi Berat</h3>
                </div>
                <!-- Custom Mode Toggle Button (Hidden if <= 1 grain type selected) -->
                <div id="compositionModeToggleContainer" class="hidden flex items-center gap-2 bg-gray-100 p-1 rounded-xl">
                    <button type="button" id="autoModeBtn" class="mode-btn px-3 py-1 rounded-lg text-xs font-semibold bg-white text-gray-800 shadow-sm transition-all">
                        Sama Rata (Otomatis)
                    </button>
                    <button type="button" id="manualModeBtn" class="mode-btn px-3 py-1 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-800 transition-all">
                        Atur Berat (Manual)
                    </button>
                </div>
                <div id="singleGrainBadge" class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-1 rounded-xl">
                    Komposisi: 100% (1 Jenis Gabah)
                </div>
            </div>
            <input type="hidden" name="custom_composition" id="customCompositionInput" value="0">

            <!-- Checkbox Pilih Jenis Gabah -->
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">
                    Pilih Jenis Gabah Yang Digunakan <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach($grainTypes as $gt)
                        <label class="grain-type-card flex items-center gap-2 p-3 rounded-xl border border-gray-200/80 cursor-pointer hover:border-primary/50 transition-all bg-gray-50/50">
                            <input type="checkbox" name="grain_type_ids[]" value="{{ $gt->id }}" data-name="{{ $gt->name }}" class="grain-checkbox rounded text-primary focus:ring-primary">
                            <span class="text-xs font-bold text-gray-800">{{ $gt->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Manual Composition Form Section -->
            <div id="manualCompositionSection" class="hidden space-y-4 pt-2">
                <div class="flex items-center justify-between text-xs font-semibold text-gray-500">
                    <span>Rincian Komposisi Manual Per Jenis Gabah:</span>
                    <span id="compositionSummaryText" class="text-primary font-bold">Total: 0 kg (0%)</span>
                </div>

                <!-- Progress Bar distribution -->
                <div class="h-2 w-full bg-gray-100 rounded-full overflow-hidden flex">
                    <div id="compositionProgressBar" class="h-full bg-primary transition-all duration-300" style="width: 0%"></div>
                </div>

                <div id="manualCompositionRows" class="space-y-2.5">
                    <!-- Dynamic rows via JS -->
                </div>
            </div>
        </div>

        {{-- LANGKAH 4: KALIBRASI JARAK JAUH --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-6 space-y-5">
            <div class="flex items-center gap-2 pb-3 border-b border-gray-100">
                <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">4</span>
                <h3 class="font-bold text-gray-900 text-base">Kalibrasi Jarak Jauh</h3>
            </div>

            <p class="text-xs text-gray-500">Masukkan nilai parameter kalibrasi sensor kelembapan (kadar air) untuk pengeringan ini.</p>

            <div class="space-y-4">
                <!-- Kadar Air Bawah -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-2">
                        Kadar Air Bawah (%) <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <span class="block text-[11px] text-gray-400 mb-1 font-semibold">Sensor 1 (X1)</span>
                            <div class="relative">
                                <input type="number" step="0.1" min="0" max="100" name="kalibrasi_jarak_jauh[lower][]" class="calibration-input w-full py-2 px-3 pr-8 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs font-bold text-gray-800 bg-gray-50/50 focus:bg-white transition-all" placeholder="0.0" required>
                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400">%</span>
                            </div>
                        </div>
                        <div>
                            <span class="block text-[11px] text-gray-400 mb-1 font-semibold">Sensor 2 (X2)</span>
                            <div class="relative">
                                <input type="number" step="0.1" min="0" max="100" name="kalibrasi_jarak_jauh[lower][]" class="calibration-input w-full py-2 px-3 pr-8 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs font-bold text-gray-800 bg-gray-50/50 focus:bg-white transition-all" placeholder="0.0" required>
                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400">%</span>
                            </div>
                        </div>
                        <div>
                            <span class="block text-[11px] text-gray-400 mb-1 font-semibold">Sensor 3 (X3)</span>
                            <div class="relative">
                                <input type="number" step="0.1" min="0" max="100" name="kalibrasi_jarak_jauh[lower][]" class="calibration-input w-full py-2 px-3 pr-8 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs font-bold text-gray-800 bg-gray-50/50 focus:bg-white transition-all" placeholder="0.0" required>
                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400">%</span>
                            </div>
                        </div>
                        <div>
                            <span class="block text-[11px] text-gray-400 mb-1 font-semibold">Sensor 4 (X4)</span>
                            <div class="relative">
                                <input type="number" step="0.1" min="0" max="100" name="kalibrasi_jarak_jauh[lower][]" class="calibration-input w-full py-2 px-3 pr-8 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs font-bold text-gray-800 bg-gray-50/50 focus:bg-white transition-all" placeholder="0.0" required>
                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400">%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kadar Air Atas -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-2">
                        Kadar Air Atas (%) <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <span class="block text-[11px] text-gray-400 mb-1 font-semibold">Sensor 1 (Y1)</span>
                            <div class="relative">
                                <input type="number" step="0.1" min="0" max="100" name="kalibrasi_jarak_jauh[upper][]" class="calibration-input w-full py-2 px-3 pr-8 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs font-bold text-gray-800 bg-gray-50/50 focus:bg-white transition-all" placeholder="0.0" required>
                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400">%</span>
                            </div>
                        </div>
                        <div>
                            <span class="block text-[11px] text-gray-400 mb-1 font-semibold">Sensor 2 (Y2)</span>
                            <div class="relative">
                                <input type="number" step="0.1" min="0" max="100" name="kalibrasi_jarak_jauh[upper][]" class="calibration-input w-full py-2 px-3 pr-8 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs font-bold text-gray-800 bg-gray-50/50 focus:bg-white transition-all" placeholder="0.0" required>
                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400">%</span>
                            </div>
                        </div>
                        <div>
                            <span class="block text-[11px] text-gray-400 mb-1 font-semibold">Sensor 3 (Y3)</span>
                            <div class="relative">
                                <input type="number" step="0.1" min="0" max="100" name="kalibrasi_jarak_jauh[upper][]" class="calibration-input w-full py-2 px-3 pr-8 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs font-bold text-gray-800 bg-gray-50/50 focus:bg-white transition-all" placeholder="0.0" required>
                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400">%</span>
                            </div>
                        </div>
                        <div>
                            <span class="block text-[11px] text-gray-400 mb-1 font-semibold">Sensor 4 (Y4)</span>
                            <div class="relative">
                                <input type="number" step="0.1" min="0" max="100" name="kalibrasi_jarak_jauh[upper][]" class="calibration-input w-full py-2 px-3 pr-8 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs font-bold text-gray-800 bg-gray-50/50 focus:bg-white transition-all" placeholder="0.0" required>
                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400">%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        {{-- Validation Hint & Submit Button --}}
        <div class="bg-gray-50 p-4 rounded-2xl border border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-xs text-gray-500 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-base">info</span>
                <span id="formValidationHintText">Lengkapi seluruh isian formulir di atas untuk mengaktifkan tombol mulai pengeringan.</span>
            </div>
            <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                <a href="{{ route('iot.client.dryers.index') }}" class="px-5 py-2.5 rounded-xl border border-gray-200 text-xs sm:text-sm font-semibold text-gray-600 hover:bg-gray-100 transition-colors">
                    Batal
                </a>
                <button type="submit" id="submitBtn" disabled
                        class="inline-flex items-center justify-center px-6 py-2.5 bg-gray-300 text-gray-500 cursor-not-allowed rounded-xl text-xs sm:text-sm font-bold shadow-sm transition-all gap-2">
                    <span class="material-symbols-outlined text-lg">send</span>
                    Mulai Pengeringan & Kirim Target
                </button>
            </div>
        </div>
    </form>
</div>

{{-- MODAL PENGIRIMAN MQTT & CEK BALASAN PERANGKAT --}}
<div id="mqttSendingModal" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-5 animate-in fade-in zoom-in duration-200">
        <!-- Header -->
        <div class="text-center space-y-2">
            <div class="w-14 h-14 bg-primary/10 text-primary rounded-2xl flex items-center justify-center mx-auto mb-2">
                <span class="material-symbols-outlined text-3xl animate-bounce">cell_tower</span>
            </div>
            <h3 class="text-lg font-bold text-gray-900">Pengiriman Target ke Perangkat IoT</h3>
            <p class="text-xs text-gray-500">Parameter target moisture sedang dikirimkan ke perangkat yang terpasang.</p>
        </div>

        <!-- Timer Countdown Header -->
        <div id="modalTimerContainer" class="bg-blue-50/70 border border-blue-200/80 p-3 rounded-2xl flex items-center justify-between hidden">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-blue-600 text-lg animate-spin" id="timerSpinner">schedule</span>
                <span class="text-xs font-semibold text-blue-900" id="timerStatusText"></span>
            </div>
            <span class="text-xs sm:text-sm font-bold text-blue-700 bg-white px-3 py-1 rounded-xl border border-blue-200 shadow-sm font-mono" id="modalCountdownText"></span>
        </div>

        <!-- Devices Status Progress List -->
        <div id="modalDeviceList" class="space-y-2 bg-gray-50 p-3.5 rounded-2xl border border-gray-100 max-h-60 overflow-y-auto">
            <!-- Dynamically updated by JS -->
        </div>

        <!-- Action Footer -->
        <div id="modalActionFooter" class="pt-2 flex flex-col sm:flex-row items-center justify-between gap-3">
            <p id="modalFooterSubtext" class="text-xs text-gray-400 text-center sm:text-left flex-1 flex items-center justify-center sm:justify-start gap-1.5">
                <span class="material-symbols-outlined text-sm animate-spin text-primary">sync</span>
                Menunggu konfirmasi balasan perangkat...
            </p>

            <div id="modalActionButtons" class="hidden flex items-center gap-2 w-full sm:w-auto">
                <button type="button" id="resendTargetBtn" class="flex-1 sm:flex-none inline-flex items-center justify-center px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-bold transition-all gap-1.5 shadow-sm">
                    <span class="material-symbols-outlined text-base">refresh</span>
                    Kirim Ulang Target
                </button>
                <button type="button" id="continueToDryerBtn" class="flex-1 sm:flex-none inline-flex items-center justify-center px-4 py-2 bg-primary hover:bg-primary/90 text-white rounded-xl text-xs font-bold transition-all gap-1.5 shadow-sm">
                    <span class="material-symbols-outlined text-base">arrow_forward</span>
                    Lanjutkan ke Pengeringan
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const warehouseSelect = document.getElementById('warehouseSelect');
        const bedDryerSelect = document.getElementById('bedDryerSelect');
        const bedDryerInfoPanel = document.getElementById('bedDryerInfoPanel');
        const selectedBedDryerName = document.getElementById('selectedBedDryerName');
        const selectedBedDryerDim = document.getElementById('selectedBedDryerDim');
        const selectedBedDryerCap = document.getElementById('selectedBedDryerCap');
        const pairedDevicesContainer = document.getElementById('pairedDevicesContainer');
        const targetMoistureInput = document.getElementById('targetMoistureInput');
        const initialWeightInput = document.getElementById('initialWeightInput');

        // Mode composition
        const compositionModeToggleContainer = document.getElementById('compositionModeToggleContainer');
        const singleGrainBadge = document.getElementById('singleGrainBadge');
        const autoModeBtn = document.getElementById('autoModeBtn');
        const manualModeBtn = document.getElementById('manualModeBtn');
        const customCompositionInput = document.getElementById('customCompositionInput');
        const manualCompositionSection = document.getElementById('manualCompositionSection');
        const manualCompositionRows = document.getElementById('manualCompositionRows');
        const grainCheckboxes = document.querySelectorAll('.grain-checkbox');

        // Submit & Progress
        const submitBtn = document.getElementById('submitBtn');
        const formProgressBar = document.getElementById('formProgressBar');
        const progressPercentageText = document.getElementById('progressPercentageText');
        const progressStepCount = document.getElementById('progressStepCount');
        const formValidationHintText = document.getElementById('formValidationHintText');

        // Target Presets
        document.querySelectorAll('.preset-target-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                targetMoistureInput.value = btn.dataset.val;
                updateFormProgress();
            });
        });

        // Weight Presets (1000, 2000, 3000)
        document.querySelectorAll('.preset-weight-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                initialWeightInput.value = btn.dataset.val;
                if (customCompositionInput.value === '1') {
                    renderManualCompositionRows();
                }
                updateFormProgress();
            });
        });

        // 1. Warehouse Select -> Filter Bed Dryer Options
        warehouseSelect.addEventListener('change', () => {
            const selectedWarehouseId = warehouseSelect.value;
            bedDryerSelect.value = '';
            bedDryerInfoPanel.classList.add('hidden');

            if (!selectedWarehouseId) {
                bedDryerSelect.disabled = true;
                bedDryerSelect.options[0].text = '-- Pilih Gudang Dulu --';
                updateFormProgress();
                return;
            }

            bedDryerSelect.disabled = false;
            bedDryerSelect.options[0].text = '-- Pilih Bed Dryer --';

            Array.from(bedDryerSelect.options).forEach((opt, idx) => {
                if (idx === 0) return;
                const optWarehouseId = opt.dataset.warehouseId;
                if (optWarehouseId === selectedWarehouseId) {
                    opt.style.display = '';
                } else {
                    opt.style.display = 'none';
                }
            });

            updateFormProgress();
        });

        // 2. Bed Dryer Select -> Show Details & IoT Devices
        bedDryerSelect.addEventListener('change', () => {
            const selectedOpt = bedDryerSelect.options[bedDryerSelect.selectedIndex];
            if (!selectedOpt || !selectedOpt.value) {
                bedDryerInfoPanel.classList.add('hidden');
                updateFormProgress();
                return;
            }

            const name = selectedOpt.text;
            const length = selectedOpt.dataset.length || '-';
            const width = selectedOpt.dataset.width || '-';
            const height = selectedOpt.dataset.height || '-';
            const capacity = selectedOpt.dataset.capacity || '-';
            const devices = JSON.parse(selectedOpt.dataset.devices || '[]');

            selectedBedDryerName.textContent = name;
            selectedBedDryerDim.textContent = `${length}m x ${width}m x ${height}m`;
            selectedBedDryerCap.textContent = `${capacity} kg`;

            // Render paired IoT devices info card
            pairedDevicesContainer.innerHTML = '';
            if (devices.length === 0) {
                pairedDevicesContainer.innerHTML = '<p class="col-span-full text-xs text-gray-400 italic">Tidak ada perangkat IoT terhubung.</p>';
            } else {
                devices.forEach(dev => {
                    let offsetHtml = '';
                    if (dev.moisture_offset) {
                        offsetHtml += `<div><span class="text-gray-400">Kalibrasi Moisture:</span> <strong class="text-gray-800">${dev.moisture_offset}</strong></div>`;
                    }
                    if (dev.agitator_offset) {
                        offsetHtml += `<div><span class="text-gray-400">Kalibrasi Agitator:</span> <strong class="text-gray-800">${dev.agitator_offset}</strong></div>`;
                    }
                    if (dev.blower_offset) {
                        offsetHtml += `<div><span class="text-gray-400">Kalibrasi Blower:</span> <strong class="text-gray-800">${dev.blower_offset}</strong></div>`;
                    }

                    let sensorBadges = '';
                    if (dev.sensor_types && dev.sensor_types.length > 0) {
                        dev.sensor_types.forEach(s => {
                            sensorBadges += `
                                <span class="inline-flex items-center gap-1 bg-white px-2 py-1 rounded-md border border-gray-200 text-[11px] text-gray-700 font-medium">
                                    <span class="material-symbols-outlined text-[13px] text-primary">${s.icon}</span>
                                    ${s.name}
                                </span>
                            `;
                        });
                    }

                    pairedDevicesContainer.innerHTML += `
                        <div class="bg-white p-3.5 rounded-xl border border-gray-200/80 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-gray-800 text-xs">${dev.device_name} (${dev.iot_type})</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold ${dev.is_online ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-600 border border-gray-200'}">
                                    ${dev.is_online ? 'Online' : 'Offline'}
                                </span>
                            </div>
                            <div class="text-[11px] space-y-0.5">
                                ${offsetHtml}
                            </div>
                            <div class="pt-1 flex flex-wrap gap-1">
                                ${sensorBadges}
                            </div>
                        </div>
                    `;
                });
            }

            bedDryerInfoPanel.classList.remove('hidden');
            updateFormProgress();
        });

        // 3. Composition Mode Switching & Multi-Grain Handling
        autoModeBtn.addEventListener('click', () => {
            customCompositionInput.value = '0';
            autoModeBtn.className = 'mode-btn px-3 py-1 rounded-lg text-xs font-semibold bg-white text-gray-800 shadow-sm transition-all';
            manualModeBtn.className = 'mode-btn px-3 py-1 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-800 transition-all';
            manualCompositionSection.classList.add('hidden');
            updateFormProgress();
        });

        manualModeBtn.addEventListener('click', () => {
            const selected = Array.from(grainCheckboxes).filter(cb => cb.checked);
            if (selected.length <= 1) return;

            customCompositionInput.value = '1';
            manualModeBtn.className = 'mode-btn px-3 py-1 rounded-lg text-xs font-semibold bg-white text-gray-800 shadow-sm transition-all';
            autoModeBtn.className = 'mode-btn px-3 py-1 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-800 transition-all';
            manualCompositionSection.classList.remove('hidden');
            renderManualCompositionRows();
            updateFormProgress();
        });

        grainCheckboxes.forEach(cb => {
            cb.addEventListener('change', () => {
                const selected = Array.from(grainCheckboxes).filter(c => c.checked);

                if (selected.length > 1) {
                    compositionModeToggleContainer.classList.remove('hidden');
                    singleGrainBadge.classList.add('hidden');
                } else {
                    compositionModeToggleContainer.classList.add('hidden');
                    singleGrainBadge.classList.remove('hidden');
                    customCompositionInput.value = '0';
                    autoModeBtn.className = 'mode-btn px-3 py-1 rounded-lg text-xs font-semibold bg-white text-gray-800 shadow-sm transition-all';
                    manualModeBtn.className = 'mode-btn px-3 py-1 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-800 transition-all';
                    manualCompositionSection.classList.add('hidden');
                }

                if (customCompositionInput.value === '1') {
                    renderManualCompositionRows();
                }
                updateFormProgress();
            });
        });

        targetMoistureInput.addEventListener('input', updateFormProgress);
        initialWeightInput.addEventListener('input', () => {
            if (customCompositionInput.value === '1') {
                updateCompositionTotals();
            }
            updateFormProgress();
        });

        function renderManualCompositionRows() {
            const selected = Array.from(grainCheckboxes).filter(cb => cb.checked);
            manualCompositionRows.innerHTML = '';

            if (selected.length <= 1) {
                manualCompositionRows.innerHTML = '<p class="text-xs text-gray-400 italic text-center py-4 bg-gray-50 rounded-xl">Mode manual hanya tersedia saat memilih lebih dari 1 jenis gabah.</p>';
                updateCompositionTotals();
                return;
            }

            const initialWeight = parseFloat(initialWeightInput.value) || 0;
            const equalWeight = (initialWeight / selected.length).toFixed(2);
            const equalPercent = (100 / selected.length).toFixed(2);

            selected.forEach(cb => {
                const id = cb.value;
                const name = cb.dataset.name;

                manualCompositionRows.innerHTML += `
                    <div class="flex items-center justify-between gap-3 bg-gray-50/70 p-3 rounded-xl border border-gray-100">
                        <span class="font-bold text-gray-800 text-xs min-w-[120px]">${name}</span>
                        <div class="flex items-center gap-2 flex-1 justify-end">
                            <div class="relative w-28">
                                <input type="number" step="0.1" min="0" name="weight_composition[${id}]" value="${equalWeight}"
                                       class="comp-weight-input w-full py-1.5 px-2.5 pr-8 rounded-lg border border-gray-200 text-xs font-bold text-gray-800 text-right focus:border-primary focus:ring-primary" data-id="${id}">
                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] text-gray-400 font-bold">kg</span>
                            </div>
                            <div class="relative w-24">
                                <input type="number" step="0.1" min="0" max="100" name="percent_composition[${id}]" value="${equalPercent}"
                                       class="comp-percent-input w-full py-1.5 px-2.5 pr-7 rounded-lg border border-gray-200 text-xs font-bold text-gray-800 text-right focus:border-primary focus:ring-primary" data-id="${id}">
                                <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] text-gray-400 font-bold">%</span>
                            </div>
                        </div>
                    </div>
                `;
            });

            document.querySelectorAll('.comp-weight-input').forEach(inp => {
                inp.addEventListener('input', (e) => {
                    const id = e.target.dataset.id;
                    const initialWeight = parseFloat(initialWeightInput.value) || 0;
                    const weightVal = parseFloat(e.target.value) || 0;
                    const percentInp = document.querySelector(`.comp-percent-input[data-id="${id}"]`);
                    if (percentInp && initialWeight > 0) {
                        percentInp.value = ((weightVal / initialWeight) * 100).toFixed(2);
                    }
                    updateCompositionTotals();
                    updateFormProgress();
                });
            });

            document.querySelectorAll('.comp-percent-input').forEach(inp => {
                inp.addEventListener('input', (e) => {
                    const id = e.target.dataset.id;
                    const initialWeight = parseFloat(initialWeightInput.value) || 0;
                    const percentVal = parseFloat(e.target.value) || 0;
                    const weightInp = document.querySelector(`.comp-weight-input[data-id="${id}"]`);
                    if (weightInp && initialWeight > 0) {
                        weightInp.value = ((percentVal / 100) * initialWeight).toFixed(2);
                    }
                    updateCompositionTotals();
                    updateFormProgress();
                });
            });

            updateCompositionTotals();
        }

        function updateCompositionTotals() {
            const initialWeight = parseFloat(initialWeightInput.value) || 0;
            let sumWeight = 0;
            document.querySelectorAll('.comp-weight-input').forEach(inp => {
                sumWeight += parseFloat(inp.value) || 0;
            });

            const percent = initialWeight > 0 ? (sumWeight / initialWeight) * 100 : 0;
            const summaryEl = document.getElementById('compositionSummaryText');
            const progressEl = document.getElementById('compositionProgressBar');

            summaryEl.textContent = `Total: ${sumWeight.toFixed(2)} kg (${percent.toFixed(1)}%)`;
            progressEl.style.width = `${Math.min(percent, 100)}%`;

            if (Math.abs(sumWeight - initialWeight) > 0.5) {
                summaryEl.className = 'text-rose-600 font-bold';
                progressEl.className = 'h-full bg-rose-500 transition-all duration-300';
            } else {
                summaryEl.className = 'text-primary font-bold';
                progressEl.className = 'h-full bg-primary transition-all duration-300';
            }
        }

        // 4. Form Completion Progress Tracker & Validation
        function updateFormProgress() {
            let stepsComplete = 0;
            const totalSteps = 4;
            const isBedDryerSelected = bedDryerSelect.value !== '';
            const targetVal = parseFloat(targetMoistureInput.value) || 0;
            const isTargetValid = targetVal > 0 && targetVal <= 100;
            const weightVal = parseFloat(initialWeightInput.value) || 0;
            const isWeightValid = weightVal > 0;
            const selectedGrains = Array.from(grainCheckboxes).filter(cb => cb.checked);
            const isGrainSelected = selectedGrains.length > 0;

            let isCompositionValid = true;
            if (customCompositionInput.value === '1') {
                let sumWeight = 0;
                document.querySelectorAll('.comp-weight-input').forEach(inp => {
                    sumWeight += parseFloat(inp.value) || 0;
                });
                isCompositionValid = Math.abs(sumWeight - weightVal) <= 0.5;
            }

            if (isBedDryerSelected) stepsComplete++;
            if (isTargetValid) stepsComplete++;
            if (isWeightValid) stepsComplete++;
            if (isGrainSelected && isCompositionValid) stepsComplete++;

            const percentage = Math.round((stepsComplete / totalSteps) * 100);
            formProgressBar.style.width = `${percentage}%`;
            progressPercentageText.textContent = `${percentage}% Lengkap`;
            progressStepCount.textContent = `${stepsComplete}/${totalSteps}`;

            const isFormFullyValid = (stepsComplete === totalSteps);

            if (isFormFullyValid) {
                submitBtn.disabled = false;
                submitBtn.className = 'inline-flex items-center justify-center px-6 py-2.5 bg-primary hover:bg-primary/90 text-white rounded-xl text-xs sm:text-sm font-bold shadow-sm transition-all gap-2 cursor-pointer';
                formValidationHintText.textContent = 'Seluruh formulir telah lengkap. Klik tombol di kanan untuk memulai proses pengeringan.';
                formValidationHintText.className = 'text-xs text-emerald-600 font-semibold';
            } else {
                submitBtn.disabled = true;
                submitBtn.className = 'inline-flex items-center justify-center px-6 py-2.5 bg-gray-300 text-gray-500 cursor-not-allowed rounded-xl text-xs sm:text-sm font-bold shadow-sm transition-all gap-2';
                
                let hintMsg = 'Lengkapi isian berikut: ';
                const missing = [];
                if (!isBedDryerSelected) missing.push('Pilih Gudang & Bed Dryer');
                if (!isTargetValid) missing.push('Target Moisture (>0%)');
                if (!isWeightValid) missing.push('Berat Awal Gabah (>0 kg)');
                if (!isGrainSelected) missing.push('Pilih Jenis Gabah');
                else if (!isCompositionValid) missing.push('Total Komposisi Manual Harus 100%');
                
                formValidationHintText.textContent = hintMsg + missing.join(', ');
                formValidationHintText.className = 'text-xs text-rose-500 font-semibold';
            }
        }

        // 5. Real-Time Per-Device Tracking & 60-Second Countdown Modal
        let currentDryerId = null;
        let currentRedirectUrl = null;
        let countdownTimer = null;
        let statusPollTimer = null;
        let secondsRemaining = 60;

        const createDryerForm = document.getElementById('createDryerForm');
        const mqttSendingModal = document.getElementById('mqttSendingModal');
        const modalDeviceList = document.getElementById('modalDeviceList');
        const resendTargetBtn = document.getElementById('resendTargetBtn');
        const continueToDryerBtn = document.getElementById('continueToDryerBtn');

        createDryerForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const selectedGrain = Array.from(grainCheckboxes).filter(cb => cb.checked);
            if (selectedGrain.length === 0) {
                alert('Pilih setidaknya satu jenis gabah yang digunakan.');
                return;
            }

            const initialWeight = parseFloat(initialWeightInput.value) || 0;
            if (customCompositionInput.value === '1') {
                let sumWeight = 0;
                document.querySelectorAll('.comp-weight-input').forEach(inp => {
                    sumWeight += parseFloat(inp.value) || 0;
                });

                if (Math.abs(sumWeight - initialWeight) > 0.5) {
                    alert(`Total berat komposisi manual (${sumWeight.toFixed(2)} kg) harus pas 100% dengan total berat awal (${initialWeight} kg).`);
                    return;
                }
            }

            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50');

            // Show modal IMMEDIATELY upon clicking submit
            modalDeviceList.innerHTML = `
                <div class="flex items-center justify-between p-3.5 bg-white rounded-xl border border-gray-200 shadow-sm">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-primary text-xl animate-spin">sync</span>
                        <div>
                            <p class="font-bold text-gray-900 text-xs">Memproses Pengeringan Baru...</p>
                            <p class="text-[11px] text-gray-500">Menyimpan data & mendaftarkan target ke perangkat IoT...</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                        Memproses...
                    </span>
                </div>
            `;
            mqttSendingModal.classList.remove('hidden');

            try {
                const formData = new FormData(createDryerForm);
                const response = await fetch(createDryerForm.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    currentDryerId = data.dryer_id;
                    currentRedirectUrl = data.redirect_url;

                    // Start 60-second timer & status polling
                    startModalCountdown(currentDryerId, currentRedirectUrl);

                } else {
                    mqttSendingModal.classList.add('hidden');
                    alert(data.message || 'Gagal memulai pengeringan.');
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50');
                }
            } catch (err) {
                console.error(err);
                mqttSendingModal.classList.add('hidden');
                alert('Terjadi kesalahan saat menghubungi server.');
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50');
            }
        });

        function startModalCountdown(dryerId, redirectUrl) {
            currentDryerId = dryerId;
            currentRedirectUrl = redirectUrl;
            secondsRemaining = 60;

            const countdownText = document.getElementById('modalCountdownText');
            const timerStatusText = document.getElementById('timerStatusText');
            const timerSpinner = document.getElementById('timerSpinner');
            const modalActionButtons = document.getElementById('modalActionButtons');
            const modalFooterSubtext = document.getElementById('modalFooterSubtext');

            if (modalActionButtons) modalActionButtons.classList.add('hidden');
            if (modalFooterSubtext) modalFooterSubtext.classList.remove('hidden');
            if (timerSpinner) timerSpinner.className = 'material-symbols-outlined text-blue-600 text-lg animate-spin';
            if (timerStatusText) timerStatusText.textContent = 'Batas waktu balasan:';

            stopTimers();

            // Fetch initial status
            fetchPerDeviceStatus();

            // Poll every 2.5s
            statusPollTimer = setInterval(fetchPerDeviceStatus, 2500);

            // Countdown timer 1s
            countdownTimer = setInterval(() => {
                secondsRemaining--;
                if (countdownText) countdownText.textContent = `${secondsRemaining} Detik`;

                if (secondsRemaining <= 0) {
                    handleTimeoutReached();
                }
            }, 1000);

            continueToDryerBtn.onclick = () => {
                stopTimers();
                window.location.href = currentRedirectUrl;
            };

            resendTargetBtn.onclick = async () => {
                resendTargetBtn.disabled = true;
                resendTargetBtn.classList.add('opacity-50');
                try {
                    await fetch(`/iot/client/dryers/${currentDryerId}/resend-target`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Content-Type': 'application/json'
                        }
                    });
                } catch (e) {
                    console.error('Error resending target:', e);
                } finally {
                    resendTargetBtn.disabled = false;
                    resendTargetBtn.classList.remove('opacity-50');
                    startModalCountdown(currentDryerId, currentRedirectUrl);
                }
            };
        }

        function stopTimers() {
            if (countdownTimer) clearInterval(countdownTimer);
            if (statusPollTimer) clearInterval(statusPollTimer);
        }

        async function fetchPerDeviceStatus() {
            if (!currentDryerId) return;

            try {
                const response = await fetch(`/iot/client/dryers/${currentDryerId}/target-status-per-device`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await response.json();

                if (data.success && data.devices) {
                    renderModalDevicesStatus(data.devices);

                    if (data.all_confirmed) {
                        stopTimers();
                        handleAllConfirmedSuccess();
                    }
                }
            } catch (err) {
                console.error('Error fetching per device status:', err);
            }
        }

        function renderModalDevicesStatus(devices) {
            if (!modalDeviceList) return;

            if (!devices || devices.length === 0) {
                modalDeviceList.innerHTML = `
                    <div class="flex items-center justify-between p-3 bg-white rounded-xl border border-emerald-200 bg-emerald-50/20">
                        <span class="font-bold text-gray-800">Target Moisture Spr</span>
                        <span class="text-emerald-600 font-semibold flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">check_circle</span> Terkonfirmasi
                        </span>
                    </div>
                `;
                return;
            }

            modalDeviceList.innerHTML = '';
            devices.forEach(dev => {
                let badgeHtml = '';
                let borderClass = 'border-gray-200';

                if (dev.is_confirmed) {
                    borderClass = 'border-emerald-200 bg-emerald-50/20';
                    badgeHtml = `
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-300 flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs">check_circle</span> Terkonfirmasi
                        </span>
                    `;
                } else if (secondsRemaining <= 0) {
                    borderClass = 'border-amber-200 bg-amber-50/20';
                    badgeHtml = `
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300 flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs">warning</span> Belum Merespon
                        </span>
                    `;
                } else {
                    badgeHtml = `
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200 flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs animate-spin">sync</span> Mengirim...
                        </span>
                    `;
                }

                modalDeviceList.innerHTML += `
                    <div class="flex items-center justify-between p-3 bg-white rounded-xl border ${borderClass} shadow-sm">
                        <div>
                            <p class="font-bold text-gray-900 text-xs">${dev.device_name}</p>
                            <p class="text-[10px] text-gray-400">ID Perangkat: #${dev.iot_partner_id}</p>
                        </div>
                        <div>${badgeHtml}</div>
                    </div>
                `;
            });
        }

        function handleAllConfirmedSuccess() {
            const countdownText = document.getElementById('modalCountdownText');
            const timerStatusText = document.getElementById('timerStatusText');
            const timerSpinner = document.getElementById('timerSpinner');
            const modalFooterSubtext = document.getElementById('modalFooterSubtext');

            if (timerSpinner) timerSpinner.className = 'material-symbols-outlined text-emerald-600 text-lg';
            if (timerStatusText) timerStatusText.textContent = 'Status balasan:';
            if (countdownText) {
                countdownText.textContent = 'Semua Terkonfirmasi';
                countdownText.className = 'text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-xl border border-emerald-200 shadow-sm';
            }

            if (modalFooterSubtext) {
                modalFooterSubtext.innerHTML = `
                    <span class="material-symbols-outlined text-xs text-emerald-600">check_circle</span>
                    Semua perangkat telah menerima target! Mengalihkan...
                `;
                modalFooterSubtext.className = 'text-xs text-emerald-600 font-semibold text-center w-full';
            }

            setTimeout(() => {
                window.location.href = currentRedirectUrl;
            }, 1200);
        }

        function handleTimeoutReached() {
            stopTimers();

            const countdownText = document.getElementById('modalCountdownText');
            const timerStatusText = document.getElementById('timerStatusText');
            const timerSpinner = document.getElementById('timerSpinner');
            const modalActionButtons = document.getElementById('modalActionButtons');
            const modalFooterSubtext = document.getElementById('modalFooterSubtext');

            if (timerSpinner) timerSpinner.className = 'material-symbols-outlined text-amber-500 text-lg';
            if (timerStatusText) timerStatusText.textContent = 'Status balasan:';
            if (countdownText) {
                countdownText.textContent = 'Waktu Habis (60s)';
                countdownText.className = 'text-xs font-bold text-amber-700 bg-amber-50 px-3 py-1 rounded-xl border border-amber-200 shadow-sm';
            }

            if (modalFooterSubtext) modalFooterSubtext.classList.add('hidden');
            if (modalActionButtons) modalActionButtons.classList.remove('hidden');

            fetchPerDeviceStatus();
        }

        // Initialize progress state on load
        updateFormProgress();
    });
</script>
@endpush
@endsection