@extends('iot.client.layouts.app')

@section('title', 'Monitor Proses Pengeringan')
@section('header', 'Pemantauan Real-time Pengeringan')

@section('content')
@php
    $isFinished = in_array($dryer->status, ['complete', 'on_finalization', 'stopped']);
    $initialDurationText = '-';
    if ($dryer->start_date && $dryer->start_time) {
        $startCarbon = \Carbon\Carbon::parse($dryer->start_date->format('Y-m-d') . ' ' . $dryer->start_time->format('H:i:s'));
        if ($isFinished && $dryer->end_date && $dryer->end_time) {
            $endCarbon = \Carbon\Carbon::parse($dryer->end_date->format('Y-m-d') . ' ' . $dryer->end_time->format('H:i:s'));
            $diffMins = max(0, $startCarbon->diffInMinutes($endCarbon));
        } else {
            $diffMins = max(0, $startCarbon->diffInMinutes(now()));
        }
        $hrs = floor($diffMins / 60);
        $mins = $diffMins % 60;
        $initialDurationText = $hrs > 0 ? "{$hrs} Jam {$mins} Menit" : "{$mins} Menit";
    }
@endphp
<div class="space-y-6">

    <!-- Header Card Utama -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 lg:p-6 transition-all hover:shadow-md">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6" id="dryer_header">
            <div class="space-y-3 flex-1">
                <!-- Title & Status Badges -->
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-2xl font-bold text-gray-800 tracking-tight" id="warehouse_name">
                        {{ $dryer->bedDryer->warehouse->name ?? 'Memuat Nama Gudang...' }}
                    </h2>
                    
                    <span id="status_badge" class="inline-flex items-center px-3 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600 transition-all">
                        <i class="fas fa-spinner fa-spin mr-1.5 text-xs"></i> Memuat Status...
                    </span>
                </div>

                <!-- Info Grid Metadata -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 pt-1 text-xs text-gray-600" id="dryer_info">
                    <div class="bg-gray-50/80 p-2.5 rounded-xl border border-gray-100">
                        <span class="text-gray-400 block font-medium mb-0.5">Jenis Gabah</span>
                        <span class="font-bold text-gray-800 text-sm truncate block">{{ $dryer->grainTypesList ?: '-' }}</span>
                    </div>
                    <div class="bg-gray-50/80 p-2.5 rounded-xl border border-gray-100">
                        <span class="text-gray-400 block font-medium mb-0.5">Panjang Gabah</span>
                        <span class="font-bold text-primary text-sm block">{{ $dryer->grain_length ? number_format($dryer->grain_length, 4) . ' mm' : '-' }}</span>
                    </div>
                    <div class="bg-gray-50/80 p-2.5 rounded-xl border border-gray-100">
                        <span class="text-gray-400 block font-medium mb-0.5">Berat Awal</span>
                        <span class="font-bold text-gray-800 text-sm block">
                            {{ $dryer->initial_weight ? number_format($dryer->initial_weight, 2) . ' kg' : '-' }}
                        </span>
                    </div>
                    <div class="bg-gray-50/80 p-2.5 rounded-xl border border-gray-100">
                        <span class="text-gray-400 block font-medium mb-0.5">Waktu Mulai</span>
                        <span class="font-bold text-gray-800 text-sm block">
                            {{ $dryer->start_date ? $dryer->start_date->format('d/m/Y') : '-' }} {{ $dryer->start_time ? $dryer->start_time->format('H:i') : '' }}
                        </span>
                    </div>
                    <div class="bg-gray-50/80 p-2.5 rounded-xl border border-gray-100">
                        <span class="text-gray-400 block font-medium mb-0.5">Waktu Akhir</span>
                        <span class="font-bold text-gray-800 text-sm block" id="end_datetime_text">
                            {{ $dryer->end_date ? $dryer->end_date->format('d/m/Y') : '-' }} {{ $dryer->end_time ? $dryer->end_time->format('H:i') : '-' }}
                        </span>
                    </div>
                    <div class="bg-gray-50/80 p-2.5 rounded-xl border border-gray-100">
                        <span class="text-gray-400 block font-medium mb-0.5">Durasi Aktual</span>
                        <span class="font-bold text-gray-800 text-sm block" id="actual_duration_text">
                            {{ $dryer->actual_duration ? $dryer->actual_duration . ' Menit' : '-' }}
                        </span>
                    </div>
                </div>

                <!-- PIC & Detail Tambahan -->
                <div class="flex flex-wrap items-center gap-4 pt-2 text-xs border-t border-gray-100" id="pic_info">
                    <div class="flex items-center gap-1.5 text-gray-600">
                        <i class="fas fa-user-check text-emerald-600"></i>
                        <span class="text-gray-400 font-medium">Dimulai oleh:</span>
                        <span id="pic_start_name" class="font-bold text-gray-800">{{ $dryer->picStartUser->name ?? '-' }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-gray-600">
                        <i class="fas fa-user-check text-blue-600"></i>
                        <span class="text-gray-400 font-medium">Selesai/Dihentikan oleh:</span>
                        <span id="pic_end_name" class="font-bold text-gray-800">{{ $dryer->picEndUser->name ?? '-' }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-gray-600" id="final_weight_info" style="{{ $dryer->final_weight ? '' : 'display: none;' }}">
                        <i class="fas fa-weight-hanging text-purple-600"></i>
                        <span class="text-gray-400 font-medium">Berat Akhir:</span>
                        <span id="final_weight_value" class="font-bold text-purple-700">{{ $dryer->final_weight ?? '-' }}</span>
                        <span class="text-gray-500">kg</span>
                    </div>
                </div>

                <!-- Komposisi Berat Gabah (Dynamic) -->
                <div class="border-t border-gray-100 pt-3 hidden" id="grain_composition_section">
                    <span class="text-[11px] text-gray-400 font-bold uppercase tracking-wider block mb-2">
                        <i class="fas fa-cubes text-primary mr-1"></i> Komposisi Berat Gabah
                    </span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5" id="grain_composition_list">
                        <!-- Transferred via JS loadInitialData -->
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi Header -->
            <div class="flex flex-wrap lg:flex-col gap-2 shrink-0 justify-end" id="action_buttons">
                @if($dryer->status === \App\Models\Dryer::STATUS_ONGOING)
                    <button onclick="openCompleteModal()" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-semibold text-sm rounded-xl transition-all shadow-md shadow-emerald-600/20 flex items-center justify-center gap-2">
                        <i class="fas fa-check-circle"></i> Selesaikan Pengeringan
                    </button>
                @elseif($dryer->status === \App\Models\Dryer::STATUS_ON_FINALIZATION)
                    <button onclick="openFinalWeightModal()" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 active:scale-95 text-white font-semibold text-sm rounded-xl transition-all shadow-md shadow-amber-600/20 flex items-center justify-center gap-2">
                        <i class="fas fa-weight-hanging"></i> Isi Berat Akhir
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Parameter Utama (KPI Main Metrics Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Rata-rata Kadar Air -->
        <div class="bg-white rounded-2xl shadow-sm border border-[#E5E9E2] p-5 relative overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-[#1C6B98] to-[#155275]"></div>
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-[#60706B] uppercase tracking-wider">Kadar Air Rata-rata</span>
                <div class="w-9 h-9 rounded-xl bg-[#EBF5FA] text-[#1C6B98] flex items-center justify-center shadow-2xs group-hover:scale-110 transition-transform">
                    <i class="fas fa-tint text-base"></i>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-[#1A2421] tracking-tight mb-3 tabular-nums" id="moisture_value">--%</div>
            <div class="space-y-1.5">
                <div class="w-full bg-[#F4F6F1] rounded-full h-2.5 overflow-hidden">
                    <div id="moisture_progress" class="bg-gradient-to-r from-[#1C6B98] to-[#46863C] h-2.5 rounded-full transition-all duration-500" style="width: 0%"></div>
                </div>
                <div class="flex items-center justify-between text-xs text-[#60706B] font-medium">
                    <span>Target: <strong id="target_moisture" class="text-[#1A2421] tabular-nums">{{ $dryer->target_moisture ?? 5 }}</strong>%</span>
                    <span class="text-[#1C6B98] font-semibold" id="moisture_status_label">Pengeringan Aktif</span>
                </div>
            </div>
        </div>

        <!-- Rata-rata Suhu Inlet -->
        <div class="bg-white rounded-2xl shadow-sm border border-[#E5E9E2] p-5 relative overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-[#F08519] to-[#D97310]"></div>
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-[#60706B] uppercase tracking-wider">Suhu Inlet (Pemanas)</span>
                <div class="w-9 h-9 rounded-xl bg-[#FEF2E6] text-[#F08519] flex items-center justify-center shadow-2xs group-hover:scale-110 transition-transform">
                    <i class="fas fa-fire text-base"></i>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-[#1A2421] tracking-tight mb-2 tabular-nums" id="inlet_temp_value">--°C</div>
            <p class="text-xs text-[#60706B] font-medium">Rata-rata suhu ruang inlet pengering</p>
        </div>

        <!-- Rata-rata Suhu Gabah -->
        <div class="bg-white rounded-2xl shadow-sm border border-[#E5E9E2] p-5 relative overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-[#F6C430] to-[#F08519]"></div>
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-[#60706B] uppercase tracking-wider">Suhu Gabah</span>
                <div class="w-9 h-9 rounded-xl bg-[#FEF9E6] text-[#B08408] flex items-center justify-center shadow-2xs group-hover:scale-110 transition-transform">
                    <i class="fas fa-thermometer-half text-base"></i>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-[#1A2421] tracking-tight mb-2 tabular-nums" id="grain_temp_value">--°C</div>
            <p class="text-xs text-[#60706B] font-medium">Suhu internal dalam tumpukan gabah</p>
        </div>

        <!-- Rata-rata Kelembapan Ruang -->
        <div class="bg-white rounded-2xl shadow-sm border border-[#E5E9E2] p-5 relative overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-[#46863C] to-[#214019]"></div>
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-[#60706B] uppercase tracking-wider">Kelembapan Ruang</span>
                <div class="w-9 h-9 rounded-xl bg-[#EDF6EC] text-[#46863C] flex items-center justify-center shadow-2xs group-hover:scale-110 transition-transform">
                    <i class="fas fa-wind text-base"></i>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-[#1A2421] tracking-tight mb-2 tabular-nums" id="room_humidity_value">--%</div>
            <p class="text-xs text-[#60706B] font-medium">Kelembapan nisbi lingkungan sekitar</p>
        </div>
    </div>

    <!-- Parameter Sekunder Row 2 -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Suhu Ruang -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center gap-4 hover:shadow-md transition-all">
            <div class="w-12 h-12 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center shrink-0">
                <i class="fas fa-temperature-low text-xl"></i>
            </div>
            <div>
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Suhu Ruang</span>
                <div class="text-2xl font-bold text-gray-800" id="room_temp_value">--°C</div>
            </div>
        </div>

        <!-- Durasi Berjalan / Durasi Selesai -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center gap-4 hover:shadow-md transition-all">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <i class="fas fa-hourglass-half text-xl"></i>
            </div>
            <div>
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block" id="duration_label">
                    {{ $isFinished ? 'Durasi' : 'Durasi Berjalan' }}
                </span>
                <div class="text-2xl font-bold text-gray-800" id="duration_display">{{ $initialDurationText }}</div>
            </div>
        </div>

        <!-- Estimasi Sisa Waktu -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex items-center gap-4 hover:shadow-md transition-all">
            <div class="w-12 h-12 rounded-xl bg-gray-100 text-gray-400 flex items-center justify-center shrink-0">
                <i class="fas fa-clock text-xl"></i>
            </div>
            <div>
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Estimasi Sisa Waktu</span>
                <div class="text-2xl font-bold text-gray-400" id="estimated_remaining">-</div>
            </div>
        </div>
    </div>

    <!-- Perangkat & Sensor Terpasang -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 lg:p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                    <i class="fas fa-microchip text-base"></i>
                </div>
                <div>
                    <h3 class="font-bold text-gray-800 text-base">Perangkat & Sensor Terpasang</h3>
                    <p class="text-xs text-gray-500">Daftar modul IoT active pairing pada bed dryer ini</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4" id="devices_sensors_container">
            <div class="p-8 text-center text-gray-400 col-span-full">
                <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                <p class="text-xs font-medium">Memuat perangkat dan data sensor terpasang...</p>
            </div>
        </div>
    </div>

    <!-- Statistik Agitator & Blower -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Agitator Stats Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-[#E5E9E2] p-5 space-y-4 hover:shadow-md transition-all">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-[#FEF2E6] text-[#F08519] flex items-center justify-center">
                        <i class="fas fa-sync-alt text-sm"></i>
                    </div>
                    <span class="font-bold text-[#1A2421] text-sm">Statistik Pengaduk / Agitator (1 Jam Terakhir)</span>
                </div>
            </div>
            <p class="text-xs text-[#60706B] text-center" id="agitator_time_window">Memuat rentang waktu...</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 items-center pt-2">
                <div class="flex justify-center">
                    <div class="relative inline-flex items-center justify-center">
                        <svg class="w-32 h-32 transform -rotate-90">
                            <circle class="text-[#F4F6F1]" stroke-width="10" stroke="currentColor" fill="transparent" r="54" cx="64" cy="64"/>
                            <circle id="agitator_circle" class="text-[#F08519] transition-all duration-700" stroke-width="10" stroke-linecap="round" stroke="currentColor" fill="transparent" r="54" cx="64" cy="64"
                                    stroke-dasharray="339.29" stroke-dashoffset="339.29"/>
                        </svg>
                        <div class="absolute text-center">
                            <span class="text-2xl font-extrabold text-[#F08519] block tabular-nums" id="agitator_percentage">0%</span>
                            <span class="text-[10px] font-semibold text-[#60706B] uppercase tracking-wider block">Waktu Berjalan</span>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-[#EDF6EC] border border-[#46863C]/20 rounded-xl p-3 text-center">
                        <p class="text-xs font-semibold text-[#214019] mb-1"><i class="fas fa-play-circle mr-1 text-[#46863C]"></i> Durasi AKTIF</p>
                        <p class="font-black text-[#46863C] text-2xl tabular-nums" id="agitator_on_count">0</p>
                        <p class="text-[10px] text-[#46863C] mt-0.5">data / menit</p>
                    </div>
                    <div class="bg-rose-50/80 border border-rose-100 rounded-xl p-3 text-center">
                        <p class="text-xs font-semibold text-rose-700 mb-1"><i class="fas fa-pause-circle mr-1"></i> Durasi MATI</p>
                        <p class="font-black text-rose-700 text-2xl tabular-nums" id="agitator_off_count">0</p>
                        <p class="text-[10px] text-rose-600 mt-0.5">data / menit</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Blower Stats Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-[#E5E9E2] p-5 space-y-4 hover:shadow-md transition-all">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-[#EBF5FA] text-[#1C6B98] flex items-center justify-center">
                        <i class="fas fa-fan text-sm"></i>
                    </div>
                    <span class="font-bold text-[#1A2421] text-sm">Statistik Kipas / Blower (1 Jam Terakhir)</span>
                </div>
            </div>
            <p class="text-xs text-[#60706B] text-center" id="blower_time_window">Memuat rentang waktu...</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 items-center pt-2">
                <div class="flex justify-center">
                    <div class="relative inline-flex items-center justify-center">
                        <svg class="w-32 h-32 transform -rotate-90">
                            <circle class="text-[#F4F6F1]" stroke-width="10" stroke="currentColor" fill="transparent" r="54" cx="64" cy="64"/>
                            <circle id="blower_circle" class="text-[#1C6B98] transition-all duration-700" stroke-width="10" stroke-linecap="round" stroke="currentColor" fill="transparent" r="54" cx="64" cy="64"
                                    stroke-dasharray="339.29" stroke-dashoffset="339.29"/>
                        </svg>
                        <div class="absolute text-center">
                            <span class="text-2xl font-extrabold text-[#1C6B98] block tabular-nums" id="blower_percentage">0%</span>
                            <span class="text-[10px] font-semibold text-[#60706B] uppercase tracking-wider block">Waktu Berjalan</span>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-[#EDF6EC] border border-[#46863C]/20 rounded-xl p-3 text-center">
                        <p class="text-xs font-semibold text-[#214019] mb-1"><i class="fas fa-play-circle mr-1 text-[#46863C]"></i> Durasi AKTIF</p>
                        <p class="font-black text-[#46863C] text-2xl tabular-nums" id="blower_on_count">0</p>
                        <p class="text-[10px] text-[#46863C] mt-0.5">data / menit</p>
                    </div>
                    <div class="bg-rose-50/80 border border-rose-100 rounded-xl p-3 text-center">
                        <p class="text-xs font-semibold text-rose-700 mb-1"><i class="fas fa-pause-circle mr-1"></i> Durasi MATI</p>
                        <p class="font-black text-rose-700 text-2xl tabular-nums" id="blower_off_count">0</p>
                        <p class="text-[10px] text-rose-600 mt-0.5">data / menit</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section Grafik Pemantauan Real-time (Hanya jika Menggunakan Token) -->
    @if($dryer->use_token)
    <div class="space-y-6" id="chart_section">
        <!-- Grafik SPR (Sensor All-in-One) -->
        <div class="bg-white rounded-2xl shadow-sm border border-[#E5E9E2] p-5 lg:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-gray-100 pb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-[#EBF5FA] text-[#1C6B98] flex items-center justify-center">
                        <i class="fas fa-chart-line text-base"></i>
                    </div>
                    <h3 class="font-bold text-[#1A2421] text-base">Grafik Pemantauan - SPR (Sensor All-in-One)</h3>
                </div>
                <div class="flex flex-wrap gap-1.5 bg-[#F4F6F1] p-1 rounded-xl border border-[#E5E9E2]">
                    <button onclick="toggleSprChartView('moisture')" id="btn_spr_moisture" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-[#1C6B98] text-white transition-all shadow-2xs">
                        <i class="fas fa-tint mr-1"></i> Kadar Air
                    </button>
                    <button onclick="toggleSprChartView('grain_temp')" id="btn_spr_grain_temp" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <i class="fas fa-thermometer-half mr-1"></i> Suhu Gabah
                    </button>
                    <button onclick="toggleSprChartView('room_temp')" id="btn_spr_room_temp" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <i class="fas fa-temperature-low mr-1"></i> Suhu Ruang
                    </button>
                    <button onclick="toggleSprChartView('room_humidity')" id="btn_spr_room_humidity" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <i class="fas fa-wind mr-1"></i> Kelembapan
                    </button>
                </div>
            </div>
            <div class="relative w-full h-72 sm:h-80">
                <canvas id="sprMonitoringChart"></canvas>
            </div>
        </div>

        <!-- Grafik SPHA (Pemanas / Inlet) -->
        <div class="bg-white rounded-2xl shadow-sm border border-[#E5E9E2] p-5 lg:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-gray-100 pb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-[#FEF2E6] text-[#F08519] flex items-center justify-center">
                        <i class="fas fa-fire text-base"></i>
                    </div>
                    <h3 class="font-bold text-[#1A2421] text-base">Grafik Pemantauan - SPHA (Pemanas / Inlet)</h3>
                </div>
                <div class="flex flex-wrap gap-1.5 bg-[#F4F6F1] p-1 rounded-xl border border-[#E5E9E2]">
                    <button onclick="toggleSphaChartView('inlet_temp')" id="btn_spha_inlet_temp" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-[#F08519] text-white transition-all shadow-2xs">
                        <i class="fas fa-fire mr-1"></i> Suhu Inlet
                    </button>
                    <button onclick="toggleSphaChartView('air_flow')" id="btn_spha_air_flow" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <i class="fas fa-wind mr-1"></i> Aliran Udara
                    </button>
                </div>
            </div>
            <div class="relative w-full h-72 sm:h-80">
                <canvas id="sphaMonitoringChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat Data Sensor Terbaru -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden space-y-0" id="history_section">
        <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                    <i class="fas fa-table text-base"></i>
                </div>
                <div>
                    <h3 class="font-bold text-gray-800 text-base">Riwayat Data Sensor Terbaru</h3>
                    <p class="text-xs text-gray-500">Menampilkan 100 baris data terbaru per halaman</p>
                </div>
            </div>
            <div class="flex items-center gap-2" id="pagination_buttons"></div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/80 text-gray-500 uppercase tracking-wider font-semibold border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3.5 whitespace-nowrap">Waktu & Tanggal</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Kadar Air (%)</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Suhu Inlet (°C)</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Suhu Gabah (°C)</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Suhu Ruang (°C)</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Kelembapan Ruang (%)</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Aliran Udara (m/s)</th>
                        <th class="px-4 py-3.5 whitespace-nowrap text-center">Status Agitator</th>
                        <th class="px-4 py-3.5 whitespace-nowrap text-center">Status Blower</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Durasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 font-medium text-gray-700" id="history_table_body">
                    <tr>
                        <td colspan="10" class="px-4 py-8 text-center text-gray-400">
                            <i class="fas fa-spinner fa-spin mr-2"></i> Memuat riwayat data sensor...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3 border-t border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
            <span class="text-xs text-gray-500 font-medium" id="pagination_info">Menampilkan 0 dari 0 data</span>
        </div>
    </div>
    @else
    <!-- Alert Mode Token Terbatas -->
    <div class="bg-amber-50/80 border border-amber-200/80 rounded-2xl p-5 shadow-2xs">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 bg-amber-100 rounded-xl flex items-center justify-center text-amber-700 shrink-0">
                <i class="fas fa-exclamation-triangle text-base"></i>
            </div>
            <div>
                <h4 class="font-bold text-amber-900 text-sm">Mode Akses Terbatas (Tanpa Token)</h4>
                <p class="text-xs text-amber-700 mt-1 leading-relaxed">
                    Proses pengeringan ini dijalankan tanpa menggunakan token subscription. Fitur grafik visualisasi real-time dan riwayat detail data sensor per menit tidak diaktifkan.
                </p>
            </div>
        </div>
    </div>
    @endif

    <!-- Alert Status Finalisasi -->
    @if($dryer->status === \App\Models\Dryer::STATUS_ON_FINALIZATION)
    <div class="bg-gradient-to-r from-amber-500 to-orange-500 rounded-2xl shadow-md p-5 text-white">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fas fa-hourglass-half text-white text-lg"></i>
                </div>
                <div>
                    <h4 class="font-bold text-white text-base">Status: Menunggu Berat Akhir (Finalisasi)</h4>
                    <p class="text-xs text-amber-100 mt-0.5 leading-relaxed">
                        Pengeringan telah dihentikan, namun **Berat Akhir Gabah** belum diinputkan. Silakan klik tombol untuk menyelesaikan seluruh laporan.
                    </p>
                </div>
            </div>
            <button onclick="openFinalWeightModal()" class="px-5 py-2.5 bg-white text-amber-800 font-bold text-xs rounded-xl hover:bg-amber-50 active:scale-95 transition-all shadow-sm shrink-0 flex items-center justify-center gap-2">
                <i class="fas fa-weight-hanging"></i> Isi Berat Akhir Sekarang
            </button>
        </div>
    </div>
    @endif

    <!-- Panduan Pemantauan Real-Time -->
    <div class="bg-[#EBF5FA]/70 border border-[#1C6B98]/20 rounded-3xl p-5 sm:p-6">
        <div class="flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-[#1C6B98] text-[#F6C430] flex items-center justify-center shrink-0 shadow-sm">
                <i class="fas fa-circle-info"></i>
            </div>
            <div class="space-y-1">
                <h4 class="text-sm font-extrabold text-[#1A2421]">Panduan Pemantauan Real-Time</h4>
                <p class="text-xs text-[#60706B] leading-relaxed">
                    Data kadar air, suhu gabah, suhu ruang, dan kelembapan dibaca secara otomatis dari sensor <strong>SPR</strong>, sedangkan suhu inlet, aliran udara, serta status aktif/mati <strong>Agitator</strong> dan <strong>Blower</strong> dipantau dari sensor <strong>SPHA</strong>. Klik salah satu kartu perangkat untuk membuka riwayat detail per 5 detik.
                </p>
            </div>
        </div>
    </div>

</div>

<!-- Modal Input Berat Akhir -->
<div id="finalWeightModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl animate-fade-in border border-gray-100">
        <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-4">
            <div class="flex items-center gap-2 text-gray-800">
                <i class="fas fa-weight-hanging text-amber-600 text-lg"></i>
                <h3 class="text-lg font-bold">Isi Berat Akhir Gabah</h3>
            </div>
            <button onclick="closeFinalWeightModal()" class="text-gray-400 hover:text-gray-600 p-1">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <form action="{{ route('iot.client.dryers.final-weight', $dryer->id) }}" method="POST" class="space-y-4">
            @csrf

            <div class="p-3 bg-amber-50 rounded-xl border border-amber-200/70 text-xs text-amber-800 leading-relaxed flex gap-2">
                <i class="fas fa-info-circle text-amber-600 shrink-0 mt-0.5"></i>
                <span>Masukkan berat penimbangan akhir gabah setelah proses pengeringan selesai.</span>
            </div>

            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200/60 flex justify-between items-center text-xs">
                <span class="text-gray-500 font-medium">Berat Awal Gabah:</span>
                <span class="font-bold text-primary text-sm">{{ number_format($dryer->initial_weight, 2, ',', '.') }} kg</span>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                    Berat Akhir (kg) <span class="text-rose-500">*</span>
                </label>
                <input type="number" name="final_weight" id="modal_final_weight" step="0.1" required
                    min="0" max="{{ $dryer->initial_weight }}"
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm font-semibold focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-all"
                    placeholder="Contoh: 1200.5">
                <p class="text-[11px] text-gray-400 mt-1">Maksimal: {{ $dryer->initial_weight }} kg</p>
            </div>

            <div class="pt-2">
                @include('iot.client.dryers.partials.remote-calibration-spr', [
                    'idPrefix' => 'final_weight',
                    'devices' => $calibrationDevices ?? [],
                ])
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-bold text-xs shadow-md transition-all">
                    <i class="fas fa-save mr-1"></i> Simpan Berat Akhir
                </button>
                <button type="button" onclick="closeFinalWeightModal()" class="px-4 py-2.5 border border-gray-300 text-gray-600 rounded-xl font-semibold text-xs hover:bg-gray-50 transition-all">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Selesaikan Pengeringan -->
<div id="completeModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl animate-fade-in border border-gray-100 space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <div class="flex items-center gap-2 text-gray-800">
                <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
                <h3 class="text-lg font-bold">Selesaikan Proses Pengeringan</h3>
            </div>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 p-1">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <form id="completeForm" action="{{ route('iot.client.dryers.complete', $dryer->id) }}" method="POST" class="space-y-4">
            @csrf

            <!-- Info Berat Awal -->
            <div class="p-3 bg-blue-50/80 border border-blue-100 rounded-xl flex items-center justify-between text-xs">
                <span class="text-blue-800 font-medium"><i class="fas fa-weight-hanging mr-1.5 text-blue-600"></i> Berat Awal:</span>
                <span class="font-bold text-blue-900 text-sm">{{ number_format($dryer->initial_weight, 2, ',', '.') }} kg</span>
            </div>

            <!-- Opsi Penyelesaian -->
            <div class="space-y-2">
                <label class="block text-xs font-semibold text-gray-700">Pilih Opsi Penyelesaian <span class="text-rose-500">*</span></label>
                <div class="space-y-2">
                    <label class="flex items-start gap-3 p-3 border border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50 transition-colors">
                        <input type="radio" name="finish_option" value="complete" checked id="option_complete" onchange="toggleFinishOption()" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                        <div>
                            <span class="block text-xs font-bold text-gray-800">Selesai & Input Berat Akhir Sekarang</span>
                            <span class="block text-[11px] text-gray-500">Status berubah langsung menjadi 'Selesai'</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 border border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50 transition-colors">
                        <input type="radio" name="finish_option" value="on_finalization" id="option_finalization" onchange="toggleFinishOption()" class="mt-0.5 text-amber-600 focus:ring-amber-500">
                        <div>
                            <span class="block text-xs font-bold text-gray-800">Selesai & Input Berat Akhir Nanti</span>
                            <span class="block text-[11px] text-amber-600 font-semibold">Status menjadi 'Finalisasi'</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Input Berat Akhir -->
            <div id="final_weight_container">
                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                    Berat Akhir Gabah (kg) <span class="text-rose-500">*</span>
                </label>
                <input type="number" name="final_weight" id="final_weight" step="0.1" required
                    max="{{ $dryer->initial_weight }}"
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm font-semibold focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                    placeholder="Masukkan berat akhir dalam kg">
                <p class="text-[11px] text-gray-400 mt-1" id="weight_hint">Maksimal: {{ $dryer->initial_weight }} kg</p>
            </div>

            <!-- Input Kalibrasi Jarak Jauh -->
            <div id="complete_calibration_container" class="pt-2">
                @include('iot.client.dryers.partials.remote-calibration-spr', [
                    'idPrefix' => 'complete',
                    'devices' => $calibrationDevices ?? [],
                ])
            </div>

            <!-- Checkbox Waktu Kustom -->
            <div>
                <label class="flex items-center gap-2 cursor-pointer text-xs font-medium text-gray-700">
                    <input type="checkbox" name="use_custom_datetime" id="use_custom_datetime" value="1" class="w-4 h-4 text-primary rounded border-gray-300 focus:ring-primary">
                    <span><i class="fas fa-calendar-alt text-gray-400 mr-1"></i> Atur tanggal & waktu selesai kustom</span>
                </label>
            </div>

            <!-- Field Tanggal & Waktu Kustom -->
            <div id="custom_datetime_fields" class="space-y-3 pl-3 border-l-2 border-primary/40 hidden">
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 mb-1">Tanggal Selesai</label>
                    <input type="date" name="end_date" id="end_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs font-medium focus:ring-2 focus:ring-primary focus:border-primary">
                    <p class="text-[10px] text-gray-400 mt-0.5" id="date_hint"></p>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 mb-1">Waktu Selesai</label>
                    <input type="time" name="end_time" id="end_time" step="1" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs font-medium focus:ring-2 focus:ring-primary focus:border-primary">
                    <p class="text-[10px] text-gray-400 mt-0.5" id="time_hint"></p>
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs shadow-md transition-all">
                    <i class="fas fa-check mr-1"></i> Simpan & Selesaikan
                </button>
                <button type="button" onclick="closeModal()" class="px-4 py-2.5 border border-gray-300 text-gray-600 rounded-xl font-semibold text-xs hover:bg-gray-50 transition-all">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://js.pusher.com/7.2/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/mqtt@5.10.1/dist/mqtt.min.js"></script>

<script>
    // ============================================
    // VARIABLES & CONFIGURATION
    // ============================================
    let sprMonitoringChart = null;
    let sphaMonitoringChart = null;
    let currentSprChartView = 'moisture';
    let currentSphaChartView = 'inlet_temp';
    let currentPage = 1;
    let totalPages = 1;
    let useToken = {{ $dryer->use_token ? 'true' : 'false' }};
    let dryerId = {{ $dryer->id }};
    let dryerStatus = '{{ $dryer->status }}';
    let startDateTimeStr = '{{ $dryer->start_date ? $dryer->start_date->format("Y-m-d") : "" }} {{ $dryer->start_time ? $dryer->start_time->format("H:i:s") : "" }}'.trim();
    let endDateTimeStr = '{{ $dryer->end_date ? $dryer->end_date->format("Y-m-d") : "" }} {{ $dryer->end_time ? $dryer->end_time->format("H:i:s") : "" }}'.trim();

    const MAX_CHART_POINTS = 100;
    let sprChartDataStore = {
        labels: [],
        moisture: [],
        grainTemp: [],
        roomTemp: [],
        roomHumidity: []
    };

    let sphaChartDataStore = {
        labels: [],
        inletTemp: [],
        airFlow: []
    };

    let channel = null;
    let pusherClient = null;
    let mqttClient = null;
    const mqttBrokerHost = '{{ env('MQTT_BROKER', 'broker.hivemq.com') }}';
    let mqttLiveDeviceData = {};
    let mqttSubscribedTopics = new Set();
    let mqttTopicToPairingId = {};
    let mqttDeviceTypes = {};
    let hasMqttLiveMetrics = false;
    let wsConnected = false;
    let durationInterval = null;
    let autoPollingInterval = null;
    let lastUpdateTime = 0;
    const UPDATE_THROTTLE = 500; // 500ms debounce

    // Datetime references for modal
    let dryerStartDateTime = '{{ $dryer->start_date ? $dryer->start_date->format("Y-m-d") : "" }} {{ $dryer->start_time ? $dryer->start_time->format("H:i:s") : "" }}';
    let initialWeight = {{ $dryer->initial_weight ?? 0 }};
    let startDate = '{{ $dryer->start_date ? $dryer->start_date->format("Y-m-d") : "" }}';
    let startTime = '{{ $dryer->start_time ? $dryer->start_time->format("H:i:s") : "" }}';
    let currentDate = '{{ now()->format("Y-m-d") }}';
    let currentDateTime = new Date('{{ now()->format("Y-m-d H:i:s") }}');
    let currentTimeFormatted = '{{ now()->format("H:i:s") }}';

    // DOM Reference Cache
    const domCache = {
        moistureValue: document.getElementById('moisture_value'),
        inletTempValue: document.getElementById('inlet_temp_value'),
        grainTempValue: document.getElementById('grain_temp_value'),
        roomTempValue: document.getElementById('room_temp_value'),
        roomHumidityValue: document.getElementById('room_humidity_value'),
        moistureProgress: document.getElementById('moisture_progress'),
        targetMoisture: document.getElementById('target_moisture'),
        estimatedRemaining: document.getElementById('estimated_remaining'),
        durationDisplay: document.getElementById('duration_display'),
        durationLabel: document.getElementById('duration_label'),
        statusBadge: document.getElementById('status_badge'),
        connectionStatus: document.getElementById('connection_status'),
        actionButtons: document.getElementById('action_buttons'),
        historyTableBody: document.getElementById('history_table_body'),
        paginationInfo: document.getElementById('pagination_info'),
        paginationButtons: document.getElementById('pagination_buttons'),
        devicesContainer: document.getElementById('devices_sensors_container'),
        agitatorPercentage: document.getElementById('agitator_percentage'),
        agitatorOnCount: document.getElementById('agitator_on_count'),
        agitatorOffCount: document.getElementById('agitator_off_count'),
        agitatorCircle: document.getElementById('agitator_circle'),
        agitatorTimeWindow: document.getElementById('agitator_time_window'),
        blowerPercentage: document.getElementById('blower_percentage'),
        blowerOnCount: document.getElementById('blower_on_count'),
        blowerOffCount: document.getElementById('blower_off_count'),
        blowerCircle: document.getElementById('blower_circle'),
        blowerTimeWindow: document.getElementById('blower_time_window')
    };

    // ============================================
    // INITIALIZATION
    // ============================================
    document.addEventListener('DOMContentLoaded', () => {
        initWebSocket();
        if (useToken) initChart();
        loadInitialData();
        startDurationTimer();
        startAutoRefreshPolling();
        initModalValidation();
        
        window.addEventListener('beforeunload', cleanup);
    });

    function cleanup() {
        if (durationInterval) {
            clearInterval(durationInterval);
            durationInterval = null;
        }
        if (autoPollingInterval) {
            clearInterval(autoPollingInterval);
            autoPollingInterval = null;
        }
        if (pusherClient) {
            try { pusherClient.disconnect(); } catch(e) {}
            pusherClient = null;
        }
        if (mqttClient) {
            try { mqttClient.end(true); } catch(e) {}
            mqttClient = null;
        }
        if (window.Echo && dryerId) {
            try {
                window.Echo.leaveChannel(`dryer.${dryerId}`);
            } catch(e) {}
        }
        if (sprMonitoringChart) {
            sprMonitoringChart.destroy();
            sprMonitoringChart = null;
        }
        if (sphaMonitoringChart) {
            sphaMonitoringChart.destroy();
            sphaMonitoringChart = null;
        }
    }

    function startAutoRefreshPolling() {
        if (autoPollingInterval) clearInterval(autoPollingInterval);
        // Hybrid auto-polling fallback: refresh every 5s if process is active
        if (dryerStatus === 'on going') {
            autoPollingInterval = setInterval(async () => {
                await loadInitialData();
            }, 5000);
        }
    }

    // ============================================
    // WEBSOCKET LOGIC (HYBRID WEBSOCKET & POLLING)
    // ============================================
    function initWebSocket() {
        const pusherKey = '{{ config('reverb.apps.apps.0.key') ?: env('REVERB_APP_KEY') ?: env('PUSHER_APP_KEY') }}';
        
        let eventBatch = [];
        let batchTimeout = null;
        const queueEvent = (event) => {
            let payload = event;
            if (typeof payload === 'string') {
                try { payload = JSON.parse(payload); } catch(e) {}
            }
            eventBatch.push(payload);
            
            if (batchTimeout) clearTimeout(batchTimeout);
            
            batchTimeout = setTimeout(() => {
                if (eventBatch.length > 0) {
                    processEventBatch(eventBatch);
                    eventBatch = [];
                }
                batchTimeout = null;
            }, 100);
        };

        // Try direct Pusher JS connection first
        if (typeof Pusher !== 'undefined' && pusherKey && pusherKey !== 'your-app-key' && pusherKey !== 'your-reverb-key-here') {
            try {
                pusherClient = new Pusher(pusherKey, {
                    cluster: '{{ env('PUSHER_APP_CLUSTER', 'mt1') }}',
                    wsHost: '{{ env('REVERB_HOST', '127.0.0.1') }}',
                    wsPort: {{ env('REVERB_PORT', 8080) }},
                    wssPort: {{ env('REVERB_PORT', 8080) }},
                    forceTLS: false,
                    enabledTransports: ['ws', 'wss'],
                    disabledTransports: []
                });

                const pusherChannel = pusherClient.subscribe(`dryer.${dryerId}`);
                pusherChannel.bind('dryer.data', queueEvent);
                pusherChannel.bind('.dryer.data', queueEvent);
                pusherChannel.bind('App\\Events\\DryerDataEvent', queueEvent);

                const processChannel = pusherClient.subscribe(`process.${dryerId}`);
                processChannel.bind('realtime.update', (data) => {
                    if (data && data.sensors) {
                        displayDataPoint(data.sensors);
                    }
                });

                pusherClient.connection.bind('state_change', (states) => {
                    if (states.current === 'connected') {
                        wsConnected = true;
                        updateConnectionStatus(true);
                    } else if (states.current === 'disconnected' || states.current === 'failed') {
                        wsConnected = false;
                        updateConnectionStatus(false);
                    }
                });

                wsConnected = true;
                updateConnectionStatus(true);
                return;
            } catch (err) {
                console.warn('Pusher client init error, falling back to Echo/polling:', err);
            }
        }

        // Fallback to Echo if defined
        if (window.Echo) {
            try {
                const channelName = `dryer.${dryerId}`;
                channel = window.Echo.channel(channelName);
                channel.listen('.dryer.data', queueEvent);
                channel.listen('dryer.data', queueEvent);
                
                updateConnectionStatus(true);
                wsConnected = true;
                return;
            } catch (error) {
                console.error('Error saat setup Laravel Echo:', error);
            }
        }

        // Default: update connection status badge to hybrid mode
        updateConnectionStatus(true);
    }

    function processEventBatch(events) {
        const groupedEvents = {};
        events.forEach(event => {
            if (!groupedEvents[event.type]) {
                groupedEvents[event.type] = [];
            }
            groupedEvents[event.type].push(event.data);
        });
        
        Object.keys(groupedEvents).forEach(type => {
            const dataArray = groupedEvents[type];
            if (type === 'new_data_point') {
                const latestData = dataArray[dataArray.length - 1];
                displayDataPoint(latestData);
            } else if (type === 'device_sensors') {
                const mergedSensors = {};
                dataArray.forEach(data => {
                    Object.keys(data).forEach(deviceId => {
                        if (!mqttLiveDeviceData[deviceId]) {
                            mergedSensors[deviceId] = data[deviceId];
                        }
                    });
                });
                if (Object.keys(mergedSensors).length > 0) {
                    updateDeviceSensors(mergedSensors);
                }
            } else if (type === 'agitator_stats') {
                updateAgitatorStats(dataArray[dataArray.length - 1]);
            } else if (type === 'dryer_completed') {
                if (window.toast) toast.success(dataArray[dataArray.length - 1].message || 'Proses pengeringan telah selesai.');
                setTimeout(() => window.location.reload(), 2000);
            }
        });
    }

    function updateConnectionStatus(connected) {
        if (domCache.connectionStatus) {
            if (connected) {
                domCache.connectionStatus.innerHTML = `
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping mr-2"></span>
                    <i class="fas fa-wifi text-[10px] mr-1.5"></i> Terkoneksi Real-time
                `;
                domCache.connectionStatus.className = 'inline-flex items-center px-3 py-1 text-xs font-medium rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/60 shadow-2xs';
            } else {
                domCache.connectionStatus.innerHTML = `
                    <i class="fas fa-exclamation-triangle text-[10px] mr-1.5"></i> Menghubungkan Ulang...
                `;
                domCache.connectionStatus.className = 'inline-flex items-center px-3 py-1 text-xs font-medium rounded-full bg-amber-50 text-amber-700 border border-amber-200/60 shadow-2xs';
            }
        }
    }

    // ============================================
    // DISPLAY METRICS & UPDATES
    // ============================================
    function displayDataPoint(data) {
        const now = Date.now();
        if (now - lastUpdateTime < UPDATE_THROTTLE) return;
        lastUpdateTime = now;
        
        if (!hasMqttLiveMetrics) {
            updateMetrics(data);
        }
        if (useToken) {
            addToChart(data);
            addToHistoryTable(data);
        }
        updateDurationDisplay();
    }

    function updateMetrics(data) {
        if (data.moisture_avg !== null && data.moisture_avg !== undefined && domCache.moistureValue) {
            domCache.moistureValue.innerHTML = data.moisture_avg + '%';
            domCache.moistureValue.classList.add('animate-pulse');
            setTimeout(() => domCache.moistureValue.classList.remove('animate-pulse'), 400);
            updateMoistureProgress(data.moisture_avg);
        }
        
        if (data.inlet_temperature_avg !== null && data.inlet_temperature_avg !== undefined && domCache.inletTempValue) {
            domCache.inletTempValue.innerHTML = data.inlet_temperature_avg + '°C';
        }
        
        if (data.grain_temperature_avg !== null && data.grain_temperature_avg !== undefined && domCache.grainTempValue) {
            domCache.grainTempValue.innerHTML = data.grain_temperature_avg + '°C';
        }
        
        if (data.room_temperature_avg !== null && data.room_temperature_avg !== undefined && domCache.roomTempValue) {
            domCache.roomTempValue.innerHTML = data.room_temperature_avg + '°C';
        }
        
        if (data.room_humidity_avg !== null && data.room_humidity_avg !== undefined && domCache.roomHumidityValue) {
            domCache.roomHumidityValue.innerHTML = data.room_humidity_avg + '%';
        }
        
        if (data.moisture_avg !== null && data.moisture_avg !== undefined) {
            updateEstimatedRemaining(data.moisture_avg);
        }
    }

    function updateMoistureProgress(currentMoisture) {
        if (!domCache.targetMoisture || !domCache.moistureProgress) return;
        
        const targetMoisture = parseFloat(domCache.targetMoisture.textContent) || 5;
        let progress = 0;
        
        if (currentMoisture <= targetMoisture) {
            progress = 100;
        } else {
            const initialMoistureEst = 25;
            const reductionNeeded = initialMoistureEst - targetMoisture;
            const currentReduction = initialMoistureEst - currentMoisture;
            progress = reductionNeeded > 0 ? Math.min(100, Math.max(0, (currentReduction / reductionNeeded) * 100)) : 0;
        }
        
        domCache.moistureProgress.style.width = Math.min(100, Math.max(0, progress)) + '%';
        
        const label = document.getElementById('moisture_status_label');
        if (label) {
            if (currentMoisture <= targetMoisture) {
                label.textContent = 'Target Tercapai';
                label.className = 'text-emerald-600 font-bold';
            } else {
                label.textContent = 'Proses Pengeringan';
                label.className = 'text-blue-600 font-semibold';
            }
        }
    }

    function updateEstimatedRemaining(currentMoisture) {
        if (!domCache.estimatedRemaining) return;
        domCache.estimatedRemaining.innerHTML = '-';
    }

    // ============================================
    // CHART FUNCTIONS (CHART.JS)
    // ============================================
    function initChart() {
        initSprChart();
        initSphaChart();
    }

    function initSprChart() {
        const ctx = document.getElementById('sprMonitoringChart');
        if (!ctx) return;
        
        if (sprMonitoringChart) sprMonitoringChart.destroy();
        
        sprMonitoringChart = new Chart(ctx.getContext('2d'), {
            type: 'line',
            data: {
                labels: [],
                datasets: [
                    { 
                        label: 'Kadar Air (%)', 
                        data: [], 
                        borderColor: 'rgb(37, 99, 235)', 
                        backgroundColor: 'rgba(37, 99, 235, 0.08)', 
                        tension: 0.35, 
                        fill: true, 
                        pointRadius: 2,
                        borderWidth: 2
                    },
                    { 
                        label: 'Target Kadar Air', 
                        data: [], 
                        borderColor: 'rgb(16, 185, 129)', 
                        borderDash: [6, 4], 
                        fill: false, 
                        pointRadius: 0, 
                        borderWidth: 2, 
                        tension: 0 
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 300, easing: 'easeOutQuad' },
                scales: { 
                    y: { 
                        min: 0, 
                        max: 30, 
                        title: { display: true, text: 'Kadar Air (%)', color: '#64748b', font: { size: 11, weight: 'bold' } },
                        grid: { color: 'rgba(0, 0, 0, 0.03)' },
                        ticks: { color: '#64748b', font: { size: 11 } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { maxTicksLimit: 12, color: '#64748b', font: { size: 11 } }
                    }
                },
                plugins: {
                    legend: { display: true, labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } }
                }
            }
        });
    }

    function initSphaChart() {
        const ctx = document.getElementById('sphaMonitoringChart');
        if (!ctx) return;
        
        if (sphaMonitoringChart) sphaMonitoringChart.destroy();
        
        sphaMonitoringChart = new Chart(ctx.getContext('2d'), {
            type: 'line',
            data: {
                labels: [],
                datasets: [
                    { 
                        label: 'Suhu Inlet (°C)', 
                        data: [], 
                        borderColor: 'rgb(225, 29, 72)', 
                        backgroundColor: 'rgba(225, 29, 72, 0.08)', 
                        tension: 0.35, 
                        fill: true, 
                        pointRadius: 2,
                        borderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 300, easing: 'easeOutQuad' },
                scales: { 
                    y: { 
                        min: 0, 
                        max: 120, 
                        title: { display: true, text: 'Suhu Inlet (°C)', color: '#64748b', font: { size: 11, weight: 'bold' } },
                        grid: { color: 'rgba(0, 0, 0, 0.03)' },
                        ticks: { color: '#64748b', font: { size: 11 } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { maxTicksLimit: 12, color: '#64748b', font: { size: 11 } }
                    }
                },
                plugins: {
                    legend: { display: true, labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } }
                }
            }
        });
    }

    function initializeChartData(chartData) {
        if (!chartData || chartData.length === 0) return;
        
        sprChartDataStore.labels = chartData.map(d => d.time);
        sprChartDataStore.moisture = chartData.map(d => d.moisture_avg !== null ? parseFloat(d.moisture_avg) : null);
        sprChartDataStore.grainTemp = chartData.map(d => d.grain_temperature_avg !== null ? parseFloat(d.grain_temperature_avg) : null);
        sprChartDataStore.roomTemp = chartData.map(d => (d.room_temperature_avg ?? d.room_temperature) !== null ? parseFloat(d.room_temperature_avg ?? d.room_temperature) : null);
        sprChartDataStore.roomHumidity = chartData.map(d => (d.room_humidity_avg ?? d.room_humidity) !== null ? parseFloat(d.room_humidity_avg ?? d.room_humidity) : null);

        sphaChartDataStore.labels = chartData.map(d => d.time);
        sphaChartDataStore.inletTemp = chartData.map(d => (d.inlet_temperature_avg ?? d.inlet_temperature_value) !== null ? parseFloat(d.inlet_temperature_avg ?? d.inlet_temperature_value) : null);
        sphaChartDataStore.airFlow = chartData.map(d => d.air_flow_avg !== null ? parseFloat(d.air_flow_avg) : null);

        updateSprChart();
        updateSphaChart();
    }

    function addToChart(dataPoint) {
        const timeLabel = dataPoint.time || new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        
        sprChartDataStore.labels.push(timeLabel);
        sprChartDataStore.moisture.push(dataPoint.moisture_avg !== null && dataPoint.moisture_avg !== undefined ? parseFloat(dataPoint.moisture_avg) : null);
        sprChartDataStore.grainTemp.push(dataPoint.grain_temperature_avg !== null && dataPoint.grain_temperature_avg !== undefined ? parseFloat(dataPoint.grain_temperature_avg) : null);
        sprChartDataStore.roomTemp.push((dataPoint.room_temperature_avg ?? dataPoint.room_temperature) !== null ? parseFloat(dataPoint.room_temperature_avg ?? dataPoint.room_temperature) : null);
        sprChartDataStore.roomHumidity.push((dataPoint.room_humidity_avg ?? dataPoint.room_humidity) !== null ? parseFloat(dataPoint.room_humidity_avg ?? dataPoint.room_humidity) : null);

        sphaChartDataStore.labels.push(timeLabel);
        sphaChartDataStore.inletTemp.push((dataPoint.inlet_temperature_avg ?? dataPoint.inlet_temperature_value) !== null ? parseFloat(dataPoint.inlet_temperature_avg ?? dataPoint.inlet_temperature_value) : null);
        sphaChartDataStore.airFlow.push(dataPoint.air_flow_avg !== null && dataPoint.air_flow_avg !== undefined ? parseFloat(dataPoint.air_flow_avg) : null);

        requestAnimationFrame(() => {
            if (sprMonitoringChart) updateSprChart();
            if (sphaMonitoringChart) updateSphaChart();
        });
    }

    function updateSprChart() {
        if (!sprMonitoringChart) return;
        
        let values, label, yMax = 30, yMin = 0, borderColor = 'rgb(37, 99, 235)';
        
        switch(currentSprChartView) {
            case 'moisture':
                values = sprChartDataStore.moisture;
                label = 'Kadar Air (%)';
                yMin = 0; yMax = 30; borderColor = 'rgb(37, 99, 235)';
                break;
            case 'grain_temp':
                values = sprChartDataStore.grainTemp;
                label = 'Suhu Gabah (°C)';
                yMin = 0; yMax = 80; borderColor = 'rgb(217, 119, 6)';
                break;
            case 'room_temp':
                values = sprChartDataStore.roomTemp;
                label = 'Suhu Ruang (°C)';
                yMin = 0; yMax = 80; borderColor = 'rgb(8, 145, 178)';
                break;
            case 'room_humidity':
            default:
                values = sprChartDataStore.roomHumidity;
                label = 'Kelembapan Ruang (%)';
                yMin = 0; yMax = 100; borderColor = 'rgb(13, 148, 136)';
                break;
        }

        sprMonitoringChart.data.labels = sprChartDataStore.labels;
        sprMonitoringChart.data.datasets[0].label = label;
        sprMonitoringChart.data.datasets[0].data = values;
        sprMonitoringChart.data.datasets[0].borderColor = borderColor;
        
        const targetVal = parseFloat(domCache.targetMoisture?.textContent) || 5;
        sprMonitoringChart.data.datasets[1].data = Array(sprChartDataStore.labels.length).fill(targetVal);
        sprMonitoringChart.data.datasets[1].hidden = currentSprChartView !== 'moisture';
        
        sprMonitoringChart.options.scales.y.title.text = label;
        sprMonitoringChart.options.scales.y.min = yMin;
        sprMonitoringChart.options.scales.y.max = yMax;
        
        sprMonitoringChart.update('none');
    }

    function updateSphaChart() {
        if (!sphaMonitoringChart) return;
        
        let values, label, yMax = 120, yMin = 0, borderColor = 'rgb(225, 29, 72)';
        
        switch(currentSphaChartView) {
            case 'air_flow':
                values = sphaChartDataStore.airFlow;
                label = 'Aliran Udara (m/s)';
                yMin = 0; yMax = 30; borderColor = 'rgb(13, 148, 136)';
                break;
            case 'inlet_temp':
            default:
                values = sphaChartDataStore.inletTemp;
                label = 'Suhu Inlet (°C)';
                yMin = 0; yMax = 120; borderColor = 'rgb(225, 29, 72)';
                break;
        }

        sphaMonitoringChart.data.labels = sphaChartDataStore.labels;
        sphaMonitoringChart.data.datasets[0].label = label;
        sphaMonitoringChart.data.datasets[0].data = values;
        sphaMonitoringChart.data.datasets[0].borderColor = borderColor;
        sphaMonitoringChart.options.scales.y.title.text = label;
        sphaMonitoringChart.options.scales.y.min = yMin;
        sphaMonitoringChart.options.scales.y.max = yMax;
        
        sphaMonitoringChart.update('none');
    }

    function toggleSprChartView(view) {
        currentSprChartView = view;
        ['moisture', 'grain_temp', 'room_temp', 'room_humidity'].forEach(v => {
            const btn = document.getElementById(`btn_spr_${v}`);
            if (btn) {
                if (v === view) {
                    btn.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg bg-blue-600 text-white transition-all shadow-2xs';
                } else {
                    btn.className = 'px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all';
                }
            }
        });
        requestAnimationFrame(() => updateSprChart());
    }

    function toggleSphaChartView(view) {
        currentSphaChartView = view;
        ['inlet_temp', 'air_flow'].forEach(v => {
            const btn = document.getElementById(`btn_spha_${v}`);
            if (btn) {
                if (v === view) {
                    btn.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg bg-rose-600 text-white transition-all shadow-2xs';
                } else {
                    btn.className = 'px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all';
                }
            }
        });
        requestAnimationFrame(() => updateSphaChart());
    }

    function toggleChartView(view) {
        if (['inlet_temp', 'air_flow'].includes(view)) {
            toggleSphaChartView(view);
        } else {
            toggleSprChartView(view);
        }
    }

    // ============================================
    // HISTORY TABLE (BAHASA INDONESIA)
    // ============================================
    function updateHistoryTable(history) {
        if (!domCache.historyTableBody) return;
        
        if (!history || !history.data || history.data.length === 0) {
            domCache.historyTableBody.innerHTML = '<tr><td colspan="10" class="px-4 py-8 text-center text-gray-400">Tidak ada data sensor tersedia</td></tr>';
            return;
        }
        
        const fragment = document.createDocumentFragment();
        history.data.forEach(item => {
            const row = createHistoryRow(item);
            fragment.appendChild(row);
        });
        
        domCache.historyTableBody.innerHTML = '';
        domCache.historyTableBody.appendChild(fragment);
        
        if (domCache.paginationInfo) {
            const start = ((history.current_page - 1) * history.per_page) + 1;
            const end = Math.min(history.current_page * history.per_page, history.total);
            domCache.paginationInfo.innerHTML = `Menampilkan <strong>${start}</strong> sampai <strong>${end}</strong> dari <strong>${history.total}</strong> data`;
        }
    }

    function addToHistoryTable(dataPoint) {
        if (!domCache.historyTableBody) return;
        const row = createHistoryRow(dataPoint, true);
        
        while (domCache.historyTableBody.children.length >= 100) {
            domCache.historyTableBody.removeChild(domCache.historyTableBody.lastChild);
        }
        domCache.historyTableBody.insertBefore(row, domCache.historyTableBody.firstChild);
    }

    function createHistoryRow(item, isNew = false) {
        let agitatorVal = item.or_agitator_status ?? item.agitator_status;
        let agitatorHtml = '<span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-gray-100 text-gray-500">-</span>';
        if (agitatorVal === true) {
            agitatorHtml = '<span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-emerald-100 text-emerald-700"><i class="fas fa-play-circle mr-1"></i> AKTIF</span>';
        } else if (agitatorVal === false) {
            agitatorHtml = '<span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-100 text-rose-700"><i class="fas fa-stop-circle mr-1"></i> MATI</span>';
        }

        let blowerVal = item.or_blower_status;
        let blowerHtml = '<span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-gray-100 text-gray-500">-</span>';
        if (blowerVal === true) {
            blowerHtml = '<span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-emerald-100 text-emerald-700"><i class="fas fa-fan mr-1"></i> AKTIF</span>';
        } else if (blowerVal === false) {
            blowerHtml = '<span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-100 text-rose-700"><i class="fas fa-stop-circle mr-1"></i> MATI</span>';
        }

        const targetVal = parseFloat(domCache.targetMoisture?.textContent) || 5;
        const moistureClass = (item.moisture_avg && item.moisture_avg <= targetVal) ? 'text-emerald-600 font-bold' : '';

        const row = document.createElement('tr');
        row.className = `hover:bg-gray-50/80 transition-colors ${isNew ? 'bg-blue-50/50 animate-pulse' : ''}`;
        row.innerHTML = `
            <td class="px-4 py-3 whitespace-nowrap font-semibold">${item.date || ''} ${item.time || ''}</td>
            <td class="px-4 py-3 whitespace-nowrap ${moistureClass}">${item.moisture_avg ?? '-'}%</td>
            <td class="px-4 py-3 whitespace-nowrap">${item.inlet_temperature_avg ?? item.inlet_temperature_value ?? '-'}°C</td>
            <td class="px-4 py-3 whitespace-nowrap">${item.grain_temperature_avg ?? '-'}°C</td>
            <td class="px-4 py-3 whitespace-nowrap">${item.room_temperature_avg ?? '-'}°C</td>
            <td class="px-4 py-3 whitespace-nowrap">${item.room_humidity_avg ?? '-'}%</td>
            <td class="px-4 py-3 whitespace-nowrap">${item.air_flow_avg !== null && item.air_flow_avg !== undefined ? item.air_flow_avg + ' m/s' : '-'}</td>
            <td class="px-4 py-3 whitespace-nowrap text-center">${agitatorHtml}</td>
            <td class="px-4 py-3 whitespace-nowrap text-center">${blowerHtml}</td>
            <td class="px-4 py-3 whitespace-nowrap">${item.duration_formatted || formatDuration(item.duration)}</td>
        `;
        return row;
    }

    function formatDuration(seconds) {
        if (!seconds) return '-';
        const hours = Math.floor(seconds / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);
        const secs = seconds % 60;
        return hours > 0 ? `${hours}j ${minutes}m ${secs}d` : `${minutes}m ${secs}d`;
    }

    // ============================================
    // PAGINATION
    // ============================================
    function updatePagination(history) {
        currentPage = history.current_page;
        totalPages = history.last_page;
        
        if (!domCache.paginationButtons) return;
        
        let html = '';
        html += `<button onclick="changePage(${currentPage - 1})" class="px-2.5 py-1 rounded-lg text-xs font-semibold ${currentPage <= 1 ? 'bg-gray-100 text-gray-300 cursor-not-allowed' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'} transition-all" ${currentPage <= 1 ? 'disabled' : ''}>
            <i class="fas fa-chevron-left"></i>
        </button>`;
        
        for (let i = Math.max(1, currentPage - 2); i <= Math.min(totalPages, currentPage + 2); i++) {
            html += `<button onclick="changePage(${i})" class="px-3 py-1 rounded-lg text-xs font-bold ${i === currentPage ? 'bg-primary text-white shadow-2xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'} transition-all">${i}</button>`;
        }
        
        html += `<button onclick="changePage(${currentPage + 1})" class="px-2.5 py-1 rounded-lg text-xs font-semibold ${currentPage >= totalPages ? 'bg-gray-100 text-gray-300 cursor-not-allowed' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'} transition-all" ${currentPage >= totalPages ? 'disabled' : ''}>
            <i class="fas fa-chevron-right"></i>
        </button>`;
        
        domCache.paginationButtons.innerHTML = html;
    }

    function changePage(page) {
        if (page < 1 || page > totalPages || page === currentPage) return;
        fetch(`/client/dryers/${dryerId}/history?page=${page}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    updateHistoryTable(data);
                    updatePagination(data);
                }
            })
            .catch(err => console.error('Error load history page:', err));
    }

    // ============================================
    // DEVICE SENSORS RENDER
    // ============================================
    function renderInstalledDevices(devices) {
        if (!domCache.devicesContainer) return;
        
        if (!devices || devices.length === 0) {
            domCache.devicesContainer.innerHTML = `
                <div class="p-6 text-center text-gray-400 bg-gray-50 rounded-xl border border-gray-100 col-span-full">
                    <i class="fas fa-plug text-xl mb-1"></i>
                    <p class="text-xs font-medium">Tidak ada perangkat IoT yang sedang aktif terpasang</p>
                </div>
            `;
            return;
        }

        const fragment = document.createDocumentFragment();
        devices.forEach(device => {
            const card = document.createElement('div');
            card.className = 'bg-gray-50/70 border border-gray-200/70 rounded-xl overflow-hidden hover:border-primary/40 transition-all';
            card.id = `device_${device.id}`;
            
            let sensorsHtml = '';
            const sensorNameMap = {
                'Moisture': 'Kadar Air',
                'Grain Temperature': 'Suhu Gabah',
                'Room Temperature': 'Suhu Ruangan',
                'Room Humidity': 'Kelembapan Ruangan',
                'Inlet Temperature': 'Suhu Inlet',
                'Inlet Humidity': 'Kelembapan Inlet',
                'Air Flow': 'Kecepatan Udara',
                'Agitator Status': 'Status Agitator',
                'Blower Status': 'Status Blower'
            };
            device.sensor_data_structure.forEach(sensor => {
                const liveOverride = mqttLiveDeviceData[device.id];
                const rawVal = (liveOverride && liveOverride[sensor.key] !== undefined)
                    ? liveOverride[sensor.key]
                    : device.latest_values[sensor.key];
                const val = formatSensorValue(rawVal, sensor.key);
                const displayName = sensorNameMap[sensor.name] || sensor.name;
                sensorsHtml += `
                    <div class="bg-white rounded-lg p-2.5 text-center border border-gray-100 shadow-2xs">
                        <div class="flex items-center justify-center gap-1 mb-0.5">
                            <i class="fas ${sensor.icon} text-primary text-xs"></i>
                            <span class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">${displayName}</span>
                        </div>
                        <div class="text-base font-extrabold text-gray-800" id="sensor_${device.id}_${sensor.key}">
                            ${val}
                        </div>
                    </div>
                `;
            });

            card.innerHTML = `
                <div class="bg-gray-100/80 px-4 py-2.5 border-b border-gray-200/60 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-microchip text-primary text-sm"></i>
                        <span class="font-bold text-gray-800 text-xs">${escapeHtml(device.device_name)}</span>
                        <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-blue-100 text-blue-700">${escapeHtml(device.iot_type_name)}</span>
                    </div>
                    <a href="/client/dryers/${dryerId}/device/${device.id}" class="px-2.5 py-1 text-[11px] font-semibold bg-primary text-white rounded-lg hover:bg-primary/90 transition-all flex items-center gap-1 shadow-2xs">
                        <i class="fas fa-chart-line text-[10px]"></i> Detail
                    </a>
                </div>
                <div class="p-3">
                    <div class="grid grid-cols-2 gap-2">
                        ${sensorsHtml}
                    </div>
                </div>
            `;
            fragment.appendChild(card);
        });

        domCache.devicesContainer.innerHTML = '';
        domCache.devicesContainer.appendChild(fragment);

        initMqttForDevices(devices);
    }

    function initMqttForDevices(devices) {
        if (typeof mqtt === 'undefined' || !devices || devices.length === 0) return;
        if (!['on going', 'ongoing', 'pending'].includes(dryerStatus)) return;

        const pendingTopics = [];
        devices.forEach(device => {
            if (!device.id || !device.iot_device_id || !device.iot_partner_id || !device.iot_type_name) return;
            const typeLower = String(device.iot_type_name).toLowerCase().trim();
            const topicType = ['spr', 'sensor all-in-one'].includes(typeLower) ? 'spr' : (['spha', 'burner'].includes(typeLower) ? 'spha' : typeLower);
            const topic = `proyek-dua/iot/sensor/${topicType}/${device.iot_device_id}/${device.iot_partner_id}/${device.id}`;
            mqttTopicToPairingId[topic] = String(device.id);
            mqttDeviceTypes[String(device.id)] = topicType;
            if (!mqttSubscribedTopics.has(topic)) {
                pendingTopics.push(topic);
            }
        });

        if (!mqttClient) {
            try {
                const wsUrl = window.location.protocol === 'https:'
                    ? `wss://${mqttBrokerHost}:8884/mqtt`
                    : `ws://${mqttBrokerHost}:8000/mqtt`;
                mqttClient = mqtt.connect(wsUrl, {
                    clientId: `web_dryer_${dryerId}_${Math.random().toString(16).slice(2, 10)}`,
                    clean: true,
                    reconnectPeriod: 3000,
                    connectTimeout: 10000
                });

                mqttClient.on('connect', () => {
                    updateConnectionStatus(true);
                    Object.keys(mqttTopicToPairingId).forEach(t => {
                        mqttClient.subscribe(t, { qos: 0 });
                        mqttSubscribedTopics.add(t);
                    });
                });

                mqttClient.on('message', (topic, message) => {
                    const pairingId = mqttTopicToPairingId[topic];
                    if (!pairingId) return;
                    let payload = null;
                    try {
                        payload = JSON.parse(message.toString());
                    } catch (e) {
                        return;
                    }
                    if (!payload || typeof payload !== 'object') return;

                    const type = mqttDeviceTypes[pairingId];
                    const liveObj = {};
                    if (type === 'spr') {
                        if (payload.moisture !== undefined) liveObj.moisture = payload.moisture;
                        if (payload.grain_temperature !== undefined) liveObj.grain_temperature = payload.grain_temperature;
                        if (payload.room_temperature !== undefined) liveObj.room_temperature = payload.room_temperature;
                        if (payload.room_humidity !== undefined) liveObj.room_humidity = payload.room_humidity;
                    } else {
                        if (payload.inlet_temperature !== undefined) liveObj.inlet_temperature = payload.inlet_temperature;
                        if (payload.inlet_humidity !== undefined) liveObj.inlet_humidity = payload.inlet_humidity;
                        if (payload.agitator_value !== undefined) liveObj.agitator_value = payload.agitator_value;
                        if (payload.agitator_status !== undefined) liveObj.agitator_status = payload.agitator_status;
                        if (payload.blower_value !== undefined) liveObj.blower_value = payload.blower_value;
                        if (payload.blower_status !== undefined) liveObj.blower_status = payload.blower_status;
                        if (payload.air_flow_value !== undefined) liveObj.air_flow_value = payload.air_flow_value;
                    }

                    mqttLiveDeviceData[pairingId] = Object.assign({}, mqttLiveDeviceData[pairingId] || {}, liveObj);
                    updateDeviceSensors({ [pairingId]: liveObj });
                    updateTopMetricsFromMqtt();
                });

                mqttClient.on('error', (err) => {
                    console.warn('[MQTT Live] Error:', err?.message || err);
                });
            } catch (e) {
                console.warn('[MQTT Live] Setup failed:', e);
            }
        } else if (mqttClient.connected && pendingTopics.length > 0) {
            pendingTopics.forEach(t => {
                mqttClient.subscribe(t, { qos: 0 });
                mqttSubscribedTopics.add(t);
            });
        }
    }

    function updateTopMetricsFromMqtt() {
        const avgOf = (key) => {
            const vals = Object.values(mqttLiveDeviceData)
                .map(d => d[key])
                .filter(v => v !== null && v !== undefined && v !== '' && !isNaN(parseFloat(v)))
                .map(v => parseFloat(v));
            if (vals.length === 0) return null;
            return (vals.reduce((a, b) => a + b, 0) / vals.length).toFixed(2);
        };

        const metrics = {
            moisture_avg: avgOf('moisture'),
            grain_temperature_avg: avgOf('grain_temperature'),
            room_temperature_avg: avgOf('room_temperature'),
            room_humidity_avg: avgOf('room_humidity'),
            inlet_temperature_avg: avgOf('inlet_temperature')
        };

        if (Object.values(metrics).some(v => v !== null)) {
            hasMqttLiveMetrics = true;
            updateMetrics(metrics);
        }
    }

    function updateDeviceSensors(sensorsData) {
        requestAnimationFrame(() => {
            Object.keys(sensorsData).forEach(deviceId => {
                const sensors = sensorsData[deviceId];
                Object.keys(sensors).forEach(sensorKey => {
                    const el = document.getElementById(`sensor_${deviceId}_${sensorKey}`);
                    if (el) {
                        const val = sensors[sensorKey];
                        el.innerHTML = formatSensorValue(val, sensorKey);
                        el.classList.add('animate-pulse');
                        setTimeout(() => el.classList.remove('animate-pulse'), 300);
                    }
                });
            });
        });
    }

    function formatSensorValue(value, sensorKey) {
        if (value === null || value === undefined) return '--';
        if (sensorKey === 'agitator_status' || sensorKey === 'blower_status') {
            return value ? '<span class="text-emerald-600 text-xs font-bold"><i class="fas fa-play-circle mr-1"></i> AKTIF</span>' : '<span class="text-rose-600 text-xs font-bold"><i class="fas fa-stop-circle mr-1"></i> MATI</span>';
        }
        if (sensorKey === 'inlet_temperature') return `${value}°C`;
        if (sensorKey === 'air_flow_value' || sensorKey === 'air_flow') return `${value} m/s`;
        if (sensorKey === 'moisture' || sensorKey === 'room_humidity') return `${value}%`;
        if (sensorKey === 'grain_temperature' || sensorKey === 'room_temperature') return `${value}°C`;
        return value;
    }

    // ============================================
    // AGITATOR & BLOWER STATS
    // ============================================
    function updateAgitatorStats(stats) {
        if (!stats) return;
        const agitator = stats.agitator || stats;
        const blower = stats.blower || null;

        if (domCache.agitatorPercentage) domCache.agitatorPercentage.innerHTML = (agitator.on_percentage ?? 0) + '%';
        if (domCache.agitatorOnCount) domCache.agitatorOnCount.innerHTML = agitator.on_count ?? 0;
        if (domCache.agitatorOffCount) domCache.agitatorOffCount.innerHTML = agitator.off_count ?? 0;
        
        if (domCache.agitatorTimeWindow && stats.time_window_start && stats.time_window_end) {
            domCache.agitatorTimeWindow.innerHTML = `Data dari ${stats.time_window_start} s/d ${stats.time_window_end}`;
        }
        
        const circumference = 339.29;
        const agitatorOffset = circumference - ((agitator.on_percentage ?? 0) / 100) * circumference;
        if (domCache.agitatorCircle) domCache.agitatorCircle.style.strokeDashoffset = agitatorOffset;

        if (blower) {
            if (domCache.blowerPercentage) domCache.blowerPercentage.innerHTML = (blower.on_percentage ?? 0) + '%';
            if (domCache.blowerOnCount) domCache.blowerOnCount.innerHTML = blower.on_count ?? 0;
            if (domCache.blowerOffCount) domCache.blowerOffCount.innerHTML = blower.off_count ?? 0;
            
            if (domCache.blowerTimeWindow && stats.time_window_start && stats.time_window_end) {
                domCache.blowerTimeWindow.innerHTML = `Data dari ${stats.time_window_start} s/d ${stats.time_window_end}`;
            }
            
            const blowerOffset = circumference - ((blower.on_percentage ?? 0) / 100) * circumference;
            if (domCache.blowerCircle) domCache.blowerCircle.style.strokeDashoffset = blowerOffset;
        }
    }

    // ============================================
    // DURATION TIMER (CLIENT SIDE ONLY)
    // ============================================
    function parseDateTimeStr(str) {
        if (!str) return null;
        const parts = str.trim().split(' ');
        if (parts.length < 2) return null;
        const d = parts[0].split('-');
        const t = parts[1].split(':');
        if (d.length === 3 && t.length >= 2) {
            return new Date(
                parseInt(d[0], 10),
                parseInt(d[1], 10) - 1,
                parseInt(d[2], 10),
                parseInt(t[0], 10),
                parseInt(t[1], 10),
                parseInt(t[2] || 0, 10)
            );
        }
        return null;
    }

    function updateDurationDisplay() {
        if (!domCache.durationDisplay) return;

        const isFinished = ['complete', 'on_finalization', 'stopped'].includes(dryerStatus);

        if (domCache.durationLabel) {
            domCache.durationLabel.textContent = isFinished ? 'Durasi' : 'Durasi Berjalan';
        }

        if (!startDateTimeStr) {
            domCache.durationDisplay.innerHTML = '-';
            return;
        }

        const start = parseDateTimeStr(startDateTimeStr);
        if (!start || isNaN(start.getTime())) {
            domCache.durationDisplay.innerHTML = '-';
            return;
        }

        let end;
        if (isFinished && endDateTimeStr) {
            end = parseDateTimeStr(endDateTimeStr);
        }
        if (!end || isNaN(end.getTime())) {
            end = new Date();
        }

        const diffMinutes = Math.max(0, Math.floor((end - start) / 60000));
        const hours = Math.floor(diffMinutes / 60);
        const minutes = diffMinutes % 60;

        if (hours > 0) {
            domCache.durationDisplay.innerHTML = `${hours} Jam ${minutes} Menit`;
        } else {
            domCache.durationDisplay.innerHTML = `${minutes} Menit`;
        }
    }

    function startDurationTimer() {
        if (durationInterval) clearInterval(durationInterval);
        updateDurationDisplay();
        const isFinished = ['complete', 'on_finalization', 'stopped'].includes(dryerStatus);
        if (!isFinished) {
            durationInterval = setInterval(updateDurationDisplay, 60000);
        }
    }

    // ============================================
    // INITIAL LOAD (SINGLE FETCH ON OPEN)
    // ============================================
    async function loadInitialData() {
        try {
            const response = await fetch(`/client/dryers/${dryerId}/websocket-data`);
            const data = await response.json();
            
            if (data.success) {
                if (data.dryer.warehouse_name) document.getElementById('warehouse_name').textContent = data.dryer.warehouse_name;
                if (data.dryer.target_moisture) document.getElementById('target_moisture').textContent = data.dryer.target_moisture;
                if (data.dryer.end_date && data.dryer.end_time) {
                    const endText = document.getElementById('end_datetime_text');
                    if (endText) {
                        const dParts = data.dryer.end_date.split('-');
                        const formattedDate = dParts.length === 3 ? `${dParts[2]}/${dParts[1]}/${dParts[0]}` : data.dryer.end_date;
                        const tFormatted = data.dryer.end_time.substring(0, 5);
                        endText.textContent = `${formattedDate} ${tFormatted}`;
                    }
                }

                // Update PIC Info
                if (data.dryer.pic_start_name) {
                    const el = document.getElementById('pic_start_name');
                    if (el) el.textContent = data.dryer.pic_start_name;
                }
                if (data.dryer.pic_end_name && data.dryer.pic_end_name !== '-') {
                    const el = document.getElementById('pic_end_name');
                    if (el) el.textContent = data.dryer.pic_end_name;
                }
                if (data.dryer.final_weight) {
                    const fwVal = document.getElementById('final_weight_value');
                    const fwInfo = document.getElementById('final_weight_info');
                    if (fwVal) fwVal.textContent = data.dryer.final_weight;
                    if (fwInfo) fwInfo.style.display = 'flex';
                }

                // Update Status Badge
                const statusClass = data.dryer.status === 'on going' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' :
                                   (data.dryer.status === 'complete' ? 'bg-blue-100 text-blue-800 border border-blue-200' :
                                   (data.dryer.status === 'on_finalization' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-rose-100 text-rose-800 border border-rose-200'));
                const statusIcon = data.dryer.status === 'on going' ? '<i class="fas fa-bolt text-emerald-600 mr-1.5"></i>' :
                                 (data.dryer.status === 'complete' ? '<i class="fas fa-check-circle text-blue-600 mr-1.5"></i>' :
                                 (data.dryer.status === 'on_finalization' ? '<i class="fas fa-hourglass-half text-amber-600 mr-1.5"></i>' : '<i class="fas fa-stop-circle text-rose-600 mr-1.5"></i>'));
                const statusText = data.dryer.status === 'on going' ? 'BERJALAN (LIVE)' :
                                 (data.dryer.status === 'complete' ? 'SELESAI' :
                                 (data.dryer.status === 'on_finalization' ? 'PROSES FINALISASI' : 'DIHENTIKAN'));
                
                if (domCache.statusBadge) {
                    domCache.statusBadge.innerHTML = `${statusIcon} ${statusText}`;
                    domCache.statusBadge.className = `inline-flex items-center px-3 py-1 text-xs font-bold rounded-full ${statusClass}`;
                }

                // Composition Cards
                const compositionSection = document.getElementById('grain_composition_section');
                const compositionList = document.getElementById('grain_composition_list');
                if (compositionSection && compositionList && data.dryer.grain_types_details && data.dryer.grain_types_details.length > 0) {
                    compositionList.innerHTML = '';
                    data.dryer.grain_types_details.forEach(item => {
                        const card = document.createElement('div');
                        card.className = 'bg-gray-50 border border-gray-200/80 rounded-xl p-2.5 flex justify-between items-center';
                        card.innerHTML = `
                            <div>
                                <span class="text-[10px] text-gray-400 font-semibold uppercase block">Jenis</span>
                                <strong class="text-xs text-gray-800 block">${escapeHtml(item.name)}</strong>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] text-gray-400 font-semibold uppercase block">Berat & Porsi</span>
                                <strong class="text-xs text-primary block">${parseFloat(item.weight_composition).toLocaleString('id-ID')} kg <span class="text-[10px] text-gray-500">(${parseFloat(item.percent_composition)}%)</span></strong>
                            </div>
                        `;
                        compositionList.appendChild(card);
                    });
                    compositionSection.classList.remove('hidden');
                }

                useToken = data.dryer.use_token;
                dryerStatus = data.dryer.status;
                if (data.dryer.start_date && data.dryer.start_time) {
                    startDateTimeStr = `${data.dryer.start_date} ${data.dryer.start_time}`;
                }
                if (data.dryer.end_date && data.dryer.end_time) {
                    endDateTimeStr = `${data.dryer.end_date} ${data.dryer.end_time}`;
                }
                if (data.dryer.actual_duration) {
                    const actText = document.getElementById('actual_duration_text');
                    if (actText) actText.textContent = `${data.dryer.actual_duration} Menit`;
                }
                updateDurationDisplay();
                
                if (data.dryer.status === 'on going' && domCache.actionButtons) {
                    domCache.actionButtons.innerHTML = `
                        <button onclick="openCompleteModal()" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-semibold text-sm rounded-xl transition-all shadow-md shadow-emerald-600/20 flex items-center justify-center gap-2">
                            <i class="fas fa-check-circle"></i> Selesaikan Pengeringan
                        </button>
                    `;
                } else if (data.dryer.status === 'on_finalization' && domCache.actionButtons) {
                    domCache.actionButtons.innerHTML = `
                        <button onclick="openFinalWeightModal()" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 active:scale-95 text-white font-semibold text-sm rounded-xl transition-all shadow-md shadow-amber-600/20 flex items-center justify-center gap-2">
                            <i class="fas fa-weight-hanging"></i> Isi Berat Akhir
                        </button>
                    `;
                } else if (domCache.actionButtons) {
                    domCache.actionButtons.innerHTML = '';
                }
                
                if (data.latest_data && !hasMqttLiveMetrics) updateMetrics(data.latest_data);
                if (useToken && data.chart_data && data.chart_data.length > 0) initializeChartData(data.chart_data);
                if (data.paired_devices) renderInstalledDevices(data.paired_devices);
                if (data.agitator_stats) updateAgitatorStats(data.agitator_stats);
                if (useToken && data.history) {
                    updateHistoryTable(data.history);
                    updatePagination(data.history);
                }
            }
        } catch (error) {
            console.error('Error saat memuat data awal:', error);
        }
    }

    // ============================================
    // MODALS & VALIDATIONS
    // ============================================
    function openFinalWeightModal() {
        const modal = document.getElementById('finalWeightModal');
        if (modal) { modal.classList.remove('hidden'); modal.classList.add('flex'); }
    }

    function closeFinalWeightModal() {
        const modal = document.getElementById('finalWeightModal');
        if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }
    }

    function openCompleteModal() {
        const modal = document.getElementById('completeModal');
        if (modal) { modal.classList.remove('hidden'); modal.classList.add('flex'); }
    }

    function closeModal() {
        const modal = document.getElementById('completeModal');
        if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }
    }

    function toggleFinishOption() {
        const completeOption = document.getElementById('option_complete');
        const weightContainer = document.getElementById('final_weight_container');
        const weightInput = document.getElementById('final_weight');
        const calibrationContainer = document.getElementById('complete_calibration_container');
        const completeCalibration = window.SprRemoteCalibration?.instances?.['complete'];

        if (completeOption && completeOption.checked) {
            if (weightContainer) weightContainer.style.display = 'block';
            if (weightInput) weightInput.required = true;
            if (calibrationContainer) calibrationContainer.style.display = 'block';
            completeCalibration?.setRequired(true);
        } else {
            if (weightContainer) weightContainer.style.display = 'none';
            if (weightInput) weightInput.required = false;
            if (calibrationContainer) calibrationContainer.style.display = 'none';
            completeCalibration?.setRequired(false);
        }
    }

    function initModalValidation() {
        const weightInput = document.getElementById('final_weight');
        const customDatetimeCheckbox = document.getElementById('use_custom_datetime');
        const customFields = document.getElementById('custom_datetime_fields');
        const completeForm = document.getElementById('completeForm');

        if (customDatetimeCheckbox && customFields) {
            customDatetimeCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    customFields.classList.remove('hidden');
                } else {
                    customFields.classList.add('hidden');
                }
            });
        }

        if (completeForm) {
            completeForm.addEventListener('submit', function(e) {
                const isCompleteOption = document.getElementById('option_complete')?.checked;
                if (isCompleteOption && weightInput) {
                    const val = parseFloat(weightInput.value);
                    if (isNaN(val) || val <= 0 || val > initialWeight) {
                        e.preventDefault();
                        if (window.toast) toast.warning(`Berat akhir harus valid dan tidak boleh melebihi berat awal (${initialWeight} kg).`);
                        return false;
                    }
                }
                return true;
            });
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>]/g, function(m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[m] || m;
        });
    }

    // Attach global functions to window
    window.openCompleteModal = openCompleteModal;
    window.closeModal = closeModal;
    window.openFinalWeightModal = openFinalWeightModal;
    window.closeFinalWeightModal = closeFinalWeightModal;
    window.toggleSprChartView = toggleSprChartView;
    window.toggleSphaChartView = toggleSphaChartView;
    window.toggleChartView = toggleChartView;
    window.changePage = changePage;
    window.toggleFinishOption = toggleFinishOption;
</script>

<style>
    @keyframes fadeIn {
        from { opacity: 0; transform: scale(0.97); }
        to { opacity: 1; transform: scale(1); }
    }
    .animate-fade-in { animation: fadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1); }
</style>
@endpush