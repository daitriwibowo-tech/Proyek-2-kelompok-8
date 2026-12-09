@extends('iot.client.layouts.app')

@section('title', 'Dashboard Client')
@section('header', 'Dashboard Operasional IoT Client')

@section('content')
<div class="space-y-6">
    @php
        $heroBgPath = 'images/bgauthiot.jpg';
        $hasHeroBg = file_exists(public_path($heroBgPath));
    @endphp
    <!-- Welcome Banner Section -->
    <div class="relative overflow-hidden bg-gradient-to-r from-[#1C6B98] via-[#185C83] to-[#214019] rounded-3xl shadow-lg p-6 sm:p-8 text-white border border-white/10 {{ !$hasHeroBg ? 'pcb-pattern' : '' }}">
        @if($hasHeroBg)
            <img src="{{ asset($heroBgPath) }}" alt="Bed Dryer SRI PINTAR" class="absolute inset-0 w-full h-full object-cover object-center z-0">
            <div class="absolute inset-0 bg-gradient-to-r from-[#13384F]/88 via-[#185C83]/62 to-[#214019]/42 z-0"></div>
        @endif
        <!-- Background decorative elements -->
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-[#F6C430]/15 rounded-full blur-3xl pointer-events-none z-0"></div>
        <div class="absolute right-1/3 top-0 w-32 h-32 bg-[#46863C]/25 rounded-full blur-2xl pointer-events-none z-0"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-bold text-[#FEF9E6] uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-[#F6C430] animate-pulse"></span>
                    Portal Monitoring SRI PINTAR
                </div>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Selamat Datang, {{ Auth::user()->name }}!</h2>
                <p class="text-white/80 text-xs sm:text-sm max-w-xl leading-relaxed">
                    Kelola alat pengering gabah, pantau sesi pengeringan aktif secara real-time, dan periksa kondisi perangkat sensor SPR &amp; SPHA Anda.
                </p>
            </div>

            <div class="flex items-center space-x-3 self-start md:self-auto">
                <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl px-4 py-2.5 flex items-center space-x-3 text-xs sm:text-sm">
                    <i class="far fa-calendar-alt text-[#F6C430] text-base"></i>
                    <span class="font-semibold">{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Navigation Hub (Modul Utama Client) -->
    <div class="bg-white rounded-3xl shadow-sm border border-[#E5E9E2] p-5 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base sm:text-lg font-extrabold text-[#1A2421] flex items-center gap-2">
                    <i class="fas fa-th-large text-[#1C6B98] text-sm sm:text-base"></i>
                    <span>Modul Utama &amp; Navigasi Cepat</span>
                </h3>
                <p class="text-xs text-[#60706B] mt-0.5">Akses cepat ke pengelolaan mesin pengering dan modul sistem Anda</p>
            </div>
            <span class="hidden sm:inline-flex px-3 py-1 bg-[#EBF5FA] text-[#1C6B98] text-xs font-bold rounded-full border border-[#1C6B98]/20">
                Akses Klien
            </span>
        </div>

        <!-- Grid Menu Hub (Responsive 2 cols on mobile, 3 on sm, 6 on lg) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
            <!-- 1. Pengeringan -->
            <a href="{{ route('iot.client.dryers.index') }}" 
               class="group p-3.5 sm:p-4 bg-[#FEF2E6]/80 hover:bg-[#F08519] rounded-2xl border border-[#F08519]/25 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg hover:shadow-[#F08519]/20 block text-left">
                <div class="flex items-center justify-between mb-2 sm:mb-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 bg-[#F08519] group-hover:bg-white/20 text-white rounded-xl flex items-center justify-center transition-colors shadow-sm">
                        <i class="fas fa-temperature-high text-sm sm:text-base"></i>
                    </div>
                    <span id="quickHubActiveCount" class="px-2 py-0.5 text-[10px] sm:text-xs font-bold rounded-full bg-[#F08519]/15 text-[#C86A0B] group-hover:bg-white/20 group-hover:text-white transition-colors tabular-nums">
                        {{ $statistics['active_dryers'] ?? 0 }} Aktif
                    </span>
                </div>
                <h4 class="font-bold text-xs sm:text-sm text-[#1A2421] group-hover:text-white transition-colors truncate">Pengeringan</h4>
                <p class="text-[10px] sm:text-xs text-[#60706B] group-hover:text-white/80 transition-colors truncate">Sesi Pengeringan</p>
            </a>

            <!-- 2. Bed Dryer -->
            <a href="{{ route('iot.client.bed_dryers.index') }}" 
               class="group p-3.5 sm:p-4 bg-[#EBF5FA]/80 hover:bg-[#1C6B98] rounded-2xl border border-[#1C6B98]/20 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg hover:shadow-[#1C6B98]/20 block text-left">
                <div class="flex items-center justify-between mb-2 sm:mb-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 bg-[#1C6B98] group-hover:bg-white/20 text-white rounded-xl flex items-center justify-center transition-colors shadow-sm">
                        <i class="fas fa-wind text-sm sm:text-base"></i>
                    </div>
                    <span class="px-2 py-0.5 text-[10px] sm:text-xs font-bold rounded-full bg-[#1C6B98]/15 text-[#1C6B98] group-hover:bg-white/20 group-hover:text-white transition-colors tabular-nums">
                        {{ $statistics['bed_dryers'] ?? 0 }}
                    </span>
                </div>
                <h4 class="font-bold text-xs sm:text-sm text-[#1A2421] group-hover:text-white transition-colors truncate">Bed Dryer</h4>
                <p class="text-[10px] sm:text-xs text-[#60706B] group-hover:text-white/80 transition-colors truncate">Mesin Pengering</p>
            </a>

            <!-- 3. Warehouse -->
            <a href="{{ route('iot.client.warehouses.index') }}" 
               class="group p-3.5 sm:p-4 bg-[#EDF6EC]/80 hover:bg-[#46863C] rounded-2xl border border-[#46863C]/20 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg hover:shadow-[#46863C]/20 block text-left">
                <div class="flex items-center justify-between mb-2 sm:mb-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 bg-[#46863C] group-hover:bg-white/20 text-white rounded-xl flex items-center justify-center transition-colors shadow-sm">
                        <i class="fas fa-warehouse text-sm sm:text-base"></i>
                    </div>
                    <span class="px-2 py-0.5 text-[10px] sm:text-xs font-bold rounded-full bg-[#46863C]/15 text-[#214019] group-hover:bg-white/20 group-hover:text-white transition-colors tabular-nums">
                        {{ $statistics['warehouses'] ?? 0 }}
                    </span>
                </div>
                <h4 class="font-bold text-xs sm:text-sm text-[#1A2421] group-hover:text-white transition-colors truncate">Gudang</h4>
                <p class="text-[10px] sm:text-xs text-[#60706B] group-hover:text-white/80 transition-colors truncate">Gudang Penyimpanan</p>
            </a>

            <!-- 4. Perangkat IoT -->
            <a href="{{ route('iot.client.devices.index') }}" 
               class="group p-3.5 sm:p-4 bg-[#FEF9E6]/90 hover:bg-[#13384F] rounded-2xl border border-[#F6C430]/40 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg hover:shadow-[#13384F]/20 block text-left">
                <div class="flex items-center justify-between mb-2 sm:mb-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 bg-[#13384F] group-hover:bg-white/20 text-[#F6C430] rounded-xl flex items-center justify-center transition-colors shadow-sm">
                        <i class="fas fa-microchip text-sm sm:text-base"></i>
                    </div>
                    <span class="px-2 py-0.5 text-[10px] sm:text-xs font-bold rounded-full bg-[#F6C430]/30 text-[#7A5E06] group-hover:bg-white/20 group-hover:text-white transition-colors tabular-nums">
                        {{ $statistics['total_devices'] ?? 0 }}
                    </span>
                </div>
                <h4 class="font-bold text-xs sm:text-sm text-[#1A2421] group-hover:text-white transition-colors truncate">Device Saya</h4>
                <p class="text-[10px] sm:text-xs text-[#60706B] group-hover:text-white/80 transition-colors truncate">Unit Sensor SPR &amp; SPHA</p>
            </a>

            <!-- 5. Pairing Device -->
            <a href="{{ route('iot.client.device_pairings.index') }}" 
               class="group p-3.5 sm:p-4 bg-[#F4F6F1] hover:bg-[#155275] rounded-2xl border border-[#E5E9E2] transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg hover:shadow-[#155275]/20 block text-left">
                <div class="flex items-center justify-between mb-2 sm:mb-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 bg-[#155275] group-hover:bg-white/20 text-white rounded-xl flex items-center justify-center transition-colors shadow-sm">
                        <i class="fas fa-link text-sm sm:text-base"></i>
                    </div>
                    <span class="px-2 py-0.5 text-[10px] sm:text-xs font-bold rounded-full bg-[#1C6B98]/15 text-[#1C6B98] group-hover:bg-white/20 group-hover:text-white transition-colors">
                        Pairing
                    </span>
                </div>
                <h4 class="font-bold text-xs sm:text-sm text-[#1A2421] group-hover:text-white transition-colors truncate">Pairing Perangkat</h4>
                <p class="text-[10px] sm:text-xs text-[#60706B] group-hover:text-white/80 transition-colors truncate">Hubungkan Mesin</p>
            </a>

            <!-- 6. Mulai Pengeringan Baru -->
            <a href="{{ route('iot.client.dryers.create') }}" 
               class="group p-3.5 sm:p-4 bg-gradient-to-br from-[#46863C] to-[#214019] hover:from-[#3B7332] hover:to-[#183012] rounded-2xl border border-[#46863C]/40 text-white transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg hover:shadow-[#46863C]/30 block text-left">
                <div class="flex items-center justify-between mb-2 sm:mb-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 bg-white/15 text-[#F6C430] rounded-xl flex items-center justify-center transition-colors shadow-sm">
                        <i class="fas fa-play text-sm sm:text-base"></i>
                    </div>
                    <span class="px-2 py-0.5 text-[10px] sm:text-xs font-bold rounded-full bg-[#F6C430]/20 text-[#FEF9E6] transition-colors">
                        <i class="fas fa-plus text-[10px]"></i> Baru
                    </span>
                </div>
                <h4 class="font-bold text-xs sm:text-sm text-white truncate">Mulai Pengeringan</h4>
                <p class="text-[10px] sm:text-xs text-white/80 truncate">Buat Batch Baru</p>
            </a>
        </div>
    </div>

    <!-- Main Stats Cards Row -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Active Dryers -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E5E9E2] shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-2 sm:mb-3">
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-[#FEF2E6] rounded-xl flex items-center justify-center">
                    <i class="fas fa-fire text-[#F08519] text-lg sm:text-xl"></i>
                </div>
                <span class="text-[10px] sm:text-xs text-[#C86A0B] bg-[#FEF2E6] px-2.5 py-1 rounded-full font-bold border border-[#F08519]/20">Proses</span>
            </div>
            <div>
                <p id="statActiveDryers" class="text-2xl sm:text-3xl font-extrabold text-[#1A2421] tabular-nums">{{ number_format($statistics['active_dryers'] ?? 0) }}</p>
                <p class="text-xs sm:text-sm font-semibold text-gray-700 mt-1">Pengeringan Aktif</p>
                <p class="text-[11px] text-[#60706B] hidden sm:block">Sedang beroperasi</p>
            </div>
        </div>

        <!-- Completed This Month -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E5E9E2] shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-2 sm:mb-3">
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-[#EDF6EC] rounded-xl flex items-center justify-center">
                    <i class="fas fa-check-circle text-[#46863C] text-lg sm:text-xl"></i>
                </div>
                <span class="text-[10px] sm:text-xs text-[#214019] bg-[#EDF6EC] px-2.5 py-1 rounded-full font-bold border border-[#46863C]/20">Bulan Ini</span>
            </div>
            <div>
                <p id="statCompletedDryers" class="text-2xl sm:text-3xl font-extrabold text-[#1A2421] tabular-nums">{{ number_format($statistics['completed_dryers'] ?? 0) }}</p>
                <p class="text-xs sm:text-sm font-semibold text-gray-700 mt-1">Pengeringan Selesai</p>
                <p class="text-[11px] text-[#60706B] hidden sm:block">Total batch selesai</p>
            </div>
        </div>

        <!-- Bed Dryer & Warehouse -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E5E9E2] shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-2 sm:mb-3">
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-[#EBF5FA] rounded-xl flex items-center justify-center">
                    <i class="fas fa-industry text-[#1C6B98] text-lg sm:text-xl"></i>
                </div>
                <span class="text-[10px] sm:text-xs text-[#1C6B98] bg-[#EBF5FA] px-2.5 py-1 rounded-full font-bold border border-[#1C6B98]/20">Mesin</span>
            </div>
            <div>
                <p class="text-2xl sm:text-3xl font-extrabold text-[#1A2421] tabular-nums">{{ number_format($statistics['bed_dryers'] ?? 0) }}</p>
                <p class="text-xs sm:text-sm font-semibold text-gray-700 mt-1">Bed Dryer Aktif</p>
                <p class="text-[11px] text-[#60706B] hidden sm:block">Di {{ $statistics['warehouses'] ?? 0 }} Gudang</p>
            </div>
        </div>

        <!-- Offline Devices on Active Drying -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E5E9E2] shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-2 sm:mb-3">
                <div id="statOfflineBoxIcon" class="w-10 h-10 sm:w-12 sm:h-12 {{ ($statistics['offline_active_devices'] ?? 0) > 0 ? 'bg-rose-50' : 'bg-[#EDF6EC]' }} rounded-xl flex items-center justify-center">
                    <i id="statOfflineIcon" class="fas {{ ($statistics['offline_active_devices'] ?? 0) > 0 ? 'fa-wifi-slash text-rose-600' : 'fa-wifi text-[#46863C]' }} text-lg sm:text-xl"></i>
                </div>
                <span id="statOfflineBadge" class="text-[10px] sm:text-xs {{ ($statistics['offline_active_devices'] ?? 0) > 0 ? 'text-rose-700 bg-rose-50 border-rose-200' : 'text-[#214019] bg-[#EDF6EC] border-[#46863C]/20' }} px-2.5 py-1 rounded-full font-bold border">
                    {{ ($statistics['offline_active_devices'] ?? 0) > 0 ? 'Peringatan' : 'Normal' }}
                </span>
            </div>
            <div>
                <p id="statOfflineActiveDevices" class="text-2xl sm:text-3xl font-extrabold tabular-nums {{ ($statistics['offline_active_devices'] ?? 0) > 0 ? 'text-rose-600' : 'text-[#1A2421]' }}">
                    {{ number_format($statistics['offline_active_devices'] ?? 0) }}
                </p>
                <p class="text-xs sm:text-sm font-semibold text-gray-700 mt-1">Device Offline (Pengeringan)</p>
                <p class="text-[11px] text-[#60706B] hidden sm:block">Perangkat pengeringan mati</p>
            </div>
        </div>
    </div>

    <!-- TAMPILAN UTAMA: RINGKASAN PENGERINGAN (MAIN FEATURE - REALTIME) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-7 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-100">
            <div>
                <h3 class="text-lg sm:text-xl font-extrabold text-gray-900 flex items-center gap-2.5">
                    <i class="fas fa-fire-alt text-primary"></i>
                    <span>Ringkasan Pengeringan Aktif</span>
                </h3>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    Monitoring utama proses penurunan kadar air gabah yang sedang berlangsung (diperbarui secara real-time)
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span id="realtimeLiveIndicator" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                    <span>Realtime Live</span>
                </span>
                <span id="activeSessionsHeaderBadge" class="px-3.5 py-1.5 bg-primary/10 text-primary text-xs sm:text-sm font-bold rounded-full border border-primary/20">
                    {{ count($activeDryingSessions) }} Batch Berjalan
                </span>
                <a href="{{ route('iot.client.dryers.index') }}" class="text-xs font-bold text-primary hover:underline flex items-center gap-1">
                    <span>Lihat Semua Sesi</span>
                    <i class="fas fa-chevron-right text-[10px]"></i>
                </a>
            </div>
        </div>

        <!-- Container Dynamic activeDryingSessions -->
        <div id="activeDryingContainer">
            @if (count($activeDryingSessions) > 0)
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    @foreach ($activeDryingSessions as $session)
                        <div id="dryer-card-{{ $session['id'] }}" class="bg-gray-50/70 rounded-2xl p-5 sm:p-6 border border-gray-200/80 shadow-sm hover:shadow-md transition-all space-y-4 relative overflow-hidden">
                            <!-- Header Card -->
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="text-xs font-mono font-bold text-primary px-2 py-0.5 bg-primary/10 rounded-md">
                                            {{ $session['dryer_code'] }}
                                        </span>
                                        <span class="text-xs text-gray-400">• {{ $session['started_ago'] }}</span>
                                    </div>
                                    <h4 class="text-base sm:text-lg font-bold text-gray-900">
                                        {{ $session['warehouse_name'] }}
                                    </h4>
                                    <p class="text-xs text-gray-500 flex items-center gap-1.5 mt-0.5">
                                        <i class="fas fa-wind text-sky-500"></i> {{ $session['bed_dryer_name'] }}
                                    </p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider
                                    @if($session['status'] === 'ongoing') bg-blue-100 text-blue-800 border border-blue-200
                                    @elseif($session['status'] === 'on_finalization') bg-amber-100 text-amber-800 border border-amber-200
                                    @else bg-gray-100 text-gray-700 @endif">
                                    {{ $session['status_label'] }}
                                </span>
                            </div>

                            <!-- Grain Type Badges -->
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-semibold text-gray-500">Varietas Gabah:</span>
                                <span class="text-xs font-bold text-gray-800 bg-gray-200 px-2.5 py-0.5 rounded-lg">
                                    {{ $session['grain_types'] }}
                                </span>
                            </div>

                            <!-- Progress Bar Section -->
                            <div class="space-y-1.5 bg-white p-4 rounded-xl border border-gray-100">
                                <div class="flex justify-between items-center text-xs">
                                    <span class="font-medium text-gray-600">Estimasi Progress Pengeringan</span>
                                    <span class="font-extrabold text-primary text-sm session-progress-text">{{ $session['progress'] }}%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden p-0.5">
                                    <div class="bg-gradient-to-r from-primary to-accent rounded-full h-2 transition-all duration-700 shadow-sm session-progress-bar"
                                         style="width: {{ $session['progress'] }}%"></div>
                                </div>
                            </div>

                            <!-- Moisture & Telemetry Grid -->
                            <div class="grid grid-cols-3 gap-2.5 text-center">
                                <!-- Current Moisture -->
                                <div class="p-3 bg-blue-50 rounded-xl border border-blue-100">
                                    <p class="text-[10px] font-bold text-blue-600 uppercase tracking-wide">Kadar Air Saat Ini</p>
                                    <p class="text-base sm:text-xl font-extrabold text-blue-900 mt-0.5 session-moisture-val">
                                        {{ $session['current_moisture'] !== null ? number_format($session['current_moisture'], 1) . '%' : '—' }}
                                    </p>
                                </div>

                                <!-- Target Moisture -->
                                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-100">
                                    <p class="text-[10px] font-bold text-emerald-600 uppercase tracking-wide">Target Akhir</p>
                                    <p class="text-base sm:text-xl font-extrabold text-emerald-900 mt-0.5">
                                        {{ $session['target_moisture'] }}%
                                    </p>
                                </div>

                                <!-- Suhu Inlet -->
                                <div class="p-3 bg-amber-50 rounded-xl border border-amber-100">
                                    <p class="text-[10px] font-bold text-amber-600 uppercase tracking-wide">Suhu Inlet</p>
                                    <p class="text-base sm:text-xl font-extrabold text-amber-900 mt-0.5 session-temp-inlet-val">
                                        {{ $session['temp_inlet'] ? number_format($session['temp_inlet'], 1) . '°C' : '—' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Paired Devices Status Summary -->
                            <div class="pt-2 border-t border-gray-200">
                                <p class="text-[11px] font-semibold text-gray-500 mb-2">Status Perangkat Terhubung:</p>
                                @if (count($session['paired_devices']) > 0)
                                    <div class="flex flex-wrap gap-2 session-paired-devices">
                                        @foreach ($session['paired_devices'] as $dev)
                                            <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded-xl border
                                                @if($dev['is_online']) bg-emerald-50 text-emerald-800 border-emerald-200
                                                @else bg-rose-50 text-rose-800 border-rose-200 font-bold @endif">
                                                <span class="w-2 h-2 rounded-full @if($dev['is_online']) bg-emerald-500 @else bg-rose-500 animate-ping @endif"></span>
                                                <span>{{ $dev['type_name'] }} ({{ $dev['device_name'] }})</span>
                                                @if(!$dev['is_online'])
                                                    <span class="text-[10px] opacity-80">({{ $dev['last_seen_ago'] }})</span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-xs text-gray-400 italic">Belum ada perangkat terpasang di bed dryer ini.</p>
                                @endif
                            </div>

                            <!-- Card Action -->
                            <div class="pt-2">
                                <a href="{{ route('iot.client.dryers.show', $session['id']) }}" 
                                   class="w-full py-2.5 px-4 bg-primary hover:bg-primary/90 text-white font-semibold text-xs sm:text-sm rounded-xl text-center flex items-center justify-center gap-2 shadow-sm transition-all">
                                    <span>Buka Monitoring Detail</span>
                                    <i class="fas fa-arrow-right text-xs"></i>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <!-- EMPTY STATE ACTIVE DRYERS -->
                <div class="text-center py-12 bg-gray-50 rounded-2xl border border-dashed border-gray-200 p-6">
                    <div class="w-16 h-16 bg-gray-100 text-gray-400 rounded-2xl flex items-center justify-center mx-auto mb-4 text-3xl">
                        <i class="fas fa-temperature-high"></i>
                    </div>
                    <h4 class="text-base sm:text-lg font-bold text-gray-800">Tidak Ada Proses Pengeringan Berlangsung</h4>
                    <p class="text-xs sm:text-sm text-gray-500 max-w-md mx-auto mt-1 mb-6">
                        Mesin bed dryer Anda saat ini dalam kondisi idle. Anda dapat memulai sesi pengeringan gabah baru kapan saja.
                    </p>
                    <a href="{{ route('iot.client.dryers.create') }}" 
                       class="px-6 py-3 bg-primary hover:bg-primary/90 text-white text-xs sm:text-sm font-bold rounded-xl inline-flex items-center gap-2 shadow-md transition-all">
                        <i class="fas fa-plus"></i>
                        <span>Mulai Pengeringan Baru</span>
                    </a>
                </div>
            @endif
        </div>
    </div>

    <!-- GRAFIK PENGERINGAN (STATISTIK 7 HARI TERAKHIR) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
            <div>
                <h3 class="text-base sm:text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-chart-line text-primary"></i>
                    <span>Grafik & Tren Pengeringan (7 Hari Terakhir)</span>
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">Perbandingan jumlah batch selesai dan rata-rata penurunan kadar air harian</p>
            </div>
            <div class="flex items-center gap-4 text-xs font-semibold">
                <div class="flex items-center gap-1.5">
                    <div class="w-3 h-3 rounded-full bg-[#1C6B98]"></div>
                    <span class="text-gray-600">Batch Selesai</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <div class="w-3 h-3 rounded-full bg-[#F08519]"></div>
                    <span class="text-gray-600">Rata-rata Kadar Air (%)</span>
                </div>
            </div>
        </div>
        
        <div class="h-72 w-full">
            <canvas id="dailyDryersChart"></canvas>
        </div>
    </div>

    <!-- PERINGATAN KHUSUS: DEVICE OFFLINE SAAT PENGERINGAN BERLANGSUNG -->
    <div id="offlineWarningContainer">
        @if (count($offlineActiveDryerDevices) > 0)
            <div class="bg-rose-50 rounded-2xl p-5 sm:p-6 border border-rose-200 shadow-sm">
                <div class="flex items-start gap-4">
                    <div class="w-11 h-11 bg-rose-600 text-white rounded-xl flex items-center justify-center flex-shrink-0 shadow-md animate-pulse">
                        <i class="fas fa-exclamation-triangle text-xl"></i>
                    </div>
                    <div class="flex-1">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2">
                            <h3 class="text-base sm:text-lg font-extrabold text-rose-800">
                                PERINGATAN: Perangkat IoT Offline Saat Pengeringan Berlangsung!
                            </h3>
                            <span class="px-3 py-1 bg-rose-600 text-white text-xs font-bold rounded-full self-start sm:self-auto">
                                {{ count($offlineActiveDryerDevices) }} Perangkat Terdeteksi Offline
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-gray-700 leading-relaxed mb-4">
                            Mesin pengering berikut sedang beroperasi tetapi perangkat IoT pendukungnya terputus/offline (tidak mengirim sinyal &gt; 5 menit). Segera periksa koneksi daya atau jaringan pada alat tersebut agar pembacaan sensor dan pemantauan status motor tetap akurat.
                        </p>

                        <!-- List of Offline Devices on Active Dryers -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach ($offlineActiveDryerDevices as $offlineItem)
                                <div class="bg-white rounded-xl p-4 border border-rose-200 shadow-sm flex flex-col justify-between gap-3">
                                    <div>
                                        <div class="flex justify-between items-center mb-1">
                                            <span class="text-xs font-bold text-rose-600 flex items-center gap-1.5">
                                                <i class="fas fa-wifi-slash"></i> {{ $offlineItem['type_name'] }} - {{ $offlineItem['device_name'] }}
                                            </span>
                                            <span class="text-[10px] bg-rose-100 text-rose-700 px-2 py-0.5 rounded-full font-semibold">
                                                {{ $offlineItem['dryer_code'] }}
                                            </span>
                                        </div>
                                        <h4 class="font-bold text-sm text-gray-900">{{ $offlineItem['warehouse_name'] }} — {{ $offlineItem['bed_dryer_name'] }}</h4>
                                        <p class="text-xs text-gray-500 mt-1">
                                            Terakhir Online: <span class="font-medium text-rose-600">{{ $offlineItem['last_seen_ago'] }}</span>
                                        </p>
                                    </div>
                                    <a href="{{ route('iot.client.dryers.show', $offlineItem['dryer_id']) }}" 
                                       class="px-3 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl text-center transition-colors flex items-center justify-center gap-2">
                                        <span>Periksa Mesin Pengering ini</span>
                                        <i class="fas fa-arrow-right text-[10px]"></i>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @else
            <!-- ALL DEVICES ONLINE BANNER -->
            <div class="bg-[#EDF6EC] rounded-2xl p-4 sm:p-5 border border-[#46863C]/25 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 bg-[#46863C] text-white rounded-xl flex items-center justify-center flex-shrink-0 shadow-sm">
                        <i class="fas fa-shield-check text-lg"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-sm text-[#214019]">Seluruh Perangkat IoT Pengeringan Berjalan Normal</h4>
                        <p class="text-xs text-[#46863C] mt-0.5">Semua sensor SPR dan SPHA pada bed dryer aktif terhubung secara stabil.</p>
                    </div>
                </div>
                <span class="hidden sm:inline-flex px-3 py-1 bg-[#46863C]/15 text-[#214019] text-xs font-bold rounded-full">
                    Sistem Stabil
                </span>
            </div>
        @endif
    </div>

    <!-- RIWAYAT PENGERINGAN TERBARU & AKTIVITAS -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Riwayat Pengeringan Terbaru (2 Cols) -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-history text-primary"></i>
                        <span>Riwayat Pengeringan Terbaru</span>
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Daftar batch pengeringan gabah yang pernah dipproses</p>
                </div>
                <a href="{{ route('iot.client.dryers.index') }}" class="text-xs font-bold text-primary hover:underline">
                    Lihat Semua →
                </a>
            </div>

            @if(count($recentDryers) > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 text-gray-400 text-[11px] uppercase tracking-wider">
                                <th class="py-3 px-3">Kode</th>
                                <th class="py-3 px-3">Lokasi / Bed</th>
                                <th class="py-3 px-3">Varietas</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($recentDryers as $rd)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="py-3 px-3 font-mono font-bold text-primary">
                                        DRY-{{ str_pad($rd->id, 5, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td class="py-3 px-3">
                                        <p class="font-bold text-gray-800">{{ $rd->bedDryer->warehouse->name ?? 'Gudang' }}</p>
                                        <p class="text-[11px] text-gray-500">{{ $rd->bedDryer->name ?? 'Bed Dryer' }}</p>
                                    </td>
                                    <td class="py-3 px-3 font-medium text-gray-700">
                                        {{ $rd->grainTypes->pluck('name')->implode(', ') ?: 'Gabah' }}
                                    </td>
                                    <td class="py-3 px-3">
                                        @if($rd->status === 'complete')
                                            <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 rounded-full text-[11px] font-bold">Selesai</span>
                                        @elseif($rd->status === 'ongoing')
                                            <span class="px-2.5 py-1 bg-blue-100 text-blue-800 rounded-full text-[11px] font-bold">Berlangsung</span>
                                        @elseif($rd->status === 'on_finalization')
                                            <span class="px-2.5 py-1 bg-amber-100 text-amber-800 rounded-full text-[11px] font-bold">Finalisasi</span>
                                        @else
                                            <span class="px-2.5 py-1 bg-gray-100 text-gray-700 rounded-full text-[11px] font-bold">{{ $rd->status }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <a href="{{ route('iot.client.dryers.show', $rd->id) }}" 
                                           class="px-2.5 py-1.5 bg-gray-100 hover:bg-primary hover:text-white text-gray-700 rounded-lg text-xs font-semibold transition-colors inline-flex items-center gap-1">
                                            <span>Detail</span>
                                            <i class="fas fa-arrow-right text-[10px]"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-6 text-gray-400 text-xs">Belum ada riwayat pengeringan.</div>
            @endif
        </div>

        <!-- Aktivitas Terbaru System (1 Col) -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-6 space-y-4">
            <div>
                <h3 class="text-base sm:text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-stream text-primary"></i>
                    <span>Aktivitas Terbaru</span>
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">Catatan kejadian sistem terakhir</p>
            </div>

            @if (count($recentActivities) > 0)
                <div class="space-y-3">
                    @foreach ($recentActivities as $activity)
                        <div class="flex items-start gap-3 p-2.5 rounded-xl hover:bg-gray-50 transition-colors">
                            <div class="w-8 h-8 rounded-xl {{ $activity['bg_color'] }} flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i class="fas {{ $activity['icon'] }} {{ $activity['icon_color'] }} text-xs"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold text-gray-900 truncate">{{ $activity['title'] }}</p>
                                <p class="text-[11px] text-gray-500 leading-tight mt-0.5">{{ $activity['description'] }}</p>
                                <p class="text-[10px] text-gray-400 mt-1">{{ $activity['time_ago'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 text-gray-400 text-xs">Belum ada aktivitas.</div>
            @endif
        </div>
    </div>

    <!-- Panduan Dashboard Operasional -->
    <div class="bg-[#EBF5FA]/70 border border-[#1C6B98]/20 rounded-3xl p-5 sm:p-6">
        <div class="flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-[#1C6B98] text-[#F6C430] flex items-center justify-center shrink-0 shadow-sm">
                <i class="fas fa-circle-info"></i>
            </div>
            <div class="space-y-1">
                <h4 class="text-sm font-extrabold text-[#1A2421]">Panduan Dashboard Operasional</h4>
                <p class="text-xs text-[#60706B] leading-relaxed">
                    Pantau sesi pengeringan aktif secara langsung dari kartu ringkasan di atas. Gunakan menu <strong>Bed Dryer</strong> untuk mengatur pasangan sensor <strong>SPR</strong> &amp; <strong>SPHA</strong>, dan menu <strong>Device Saya</strong> untuk memeriksa status koneksi maupun kompensasi kadar air.
                </p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Render 7-day Drying Chart
            const dailyDryersCtx = document.getElementById('dailyDryersChart');
            if (dailyDryersCtx) {
                const dailyDryersData = @json($chartData['daily_dryers'] ?? []);
                const dailyMoistureData = @json($chartData['daily_moisture'] ?? []);

                new Chart(dailyDryersCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: dailyDryersData.map(item => item.date),
                        datasets: [
                            {
                                label: 'Pengeringan Selesai',
                                data: dailyDryersData.map(item => item.count),
                                backgroundColor: '#1C6B98',
                                borderRadius: 6,
                                yAxisID: 'y'
                            },
                            {
                                label: 'Rata-rata Kadar Air (%)',
                                data: dailyMoistureData.map(item => item.moisture),
                                type: 'line',
                                borderColor: '#F08519',
                                backgroundColor: 'rgba(240, 133, 25, 0.14)',
                                borderWidth: 2.5,
                                fill: true,
                                tension: 0.4,
                                yAxisID: 'y1'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: { mode: 'index', intersect: false }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: { display: true, text: 'Jumlah Batch' },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            y1: {
                                position: 'right',
                                beginAtZero: true,
                                max: 30,
                                title: { display: true, text: 'Kadar Air (%)' },
                                grid: { drawOnChartArea: false }
                            },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }

            // ============================================================
            // HYBRID REAL-TIME ENGINE (WEBSOCKETS + POLLING FALLBACK)
            // ============================================================
            const realtimeEndpoint = "{{ route('iot.client.dashboard.realtime-active-dryers') }}";
            let activeDryersList = @json($activeDryingSessions);
            let isFetching = false;

            async function fetchRealtimeDashboardData() {
                if (isFetching) return;
                isFetching = true;
                try {
                    const response = await fetch(realtimeEndpoint, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    if (response.ok) {
                        const data = await response.json();
                        updateDashboardDOM(data);
                    }
                } catch (err) {
                    console.warn('Realtime fetch error:', err);
                } finally {
                    isFetching = false;
                }
            }

            function updateDashboardDOM(data) {
                if (!data) return;

                // Update Stats Counter Cards
                if (data.statistics) {
                    const statActive = document.getElementById('statActiveDryers');
                    if (statActive) statActive.innerText = data.statistics.active_dryers ?? 0;

                    const quickHubCount = document.getElementById('quickHubActiveCount');
                    if (quickHubCount) quickHubCount.innerText = (data.statistics.active_dryers ?? 0) + ' Aktif';

                    const statCompleted = document.getElementById('statCompletedDryers');
                    if (statCompleted) statCompleted.innerText = data.statistics.completed_dryers ?? 0;

                    const statOffline = document.getElementById('statOfflineActiveDevices');
                    if (statOffline) statOffline.innerText = data.statistics.offline_active_devices ?? 0;

                    const activeHeaderBadge = document.getElementById('activeSessionsHeaderBadge');
                    if (activeHeaderBadge) activeHeaderBadge.innerText = (data.statistics.active_dryers ?? 0) + ' Batch Berjalan';

                    // Update Top Card Offline Badge style
                    const offlineCount = data.statistics.offline_active_devices ?? 0;
                    const statOfflineBoxIcon = document.getElementById('statOfflineBoxIcon');
                    const statOfflineIcon = document.getElementById('statOfflineIcon');
                    const statOfflineBadge = document.getElementById('statOfflineBadge');

                    if (offlineCount > 0) {
                        if (statOfflineBoxIcon) statOfflineBoxIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 bg-rose-50 rounded-xl flex items-center justify-center';
                        if (statOfflineIcon) statOfflineIcon.className = 'fas fa-wifi-slash text-rose-600 text-lg sm:text-xl';
                        if (statOfflineBadge) {
                            statOfflineBadge.className = 'text-[10px] sm:text-xs text-rose-700 bg-rose-50 border-rose-200 px-2 py-1 rounded-full font-semibold border';
                            statOfflineBadge.innerText = 'Peringatan';
                        }
                        if (statOffline) statOffline.className = 'text-2xl sm:text-3xl font-extrabold text-rose-600';
                    } else {
                        if (statOfflineBoxIcon) statOfflineBoxIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 bg-emerald-50 rounded-xl flex items-center justify-center';
                        if (statOfflineIcon) statOfflineIcon.className = 'fas fa-wifi text-emerald-600 text-lg sm:text-xl';
                        if (statOfflineBadge) {
                            statOfflineBadge.className = 'text-[10px] sm:text-xs text-emerald-700 bg-emerald-50 border-emerald-200 px-2 py-1 rounded-full font-semibold border';
                            statOfflineBadge.innerText = 'Normal';
                        }
                        if (statOffline) statOffline.className = 'text-2xl sm:text-3xl font-extrabold text-gray-900';
                    }
                }

                // Render / Update Active Drying Sessions Grid
                const container = document.getElementById('activeDryingContainer');
                if (container && data.activeDryingSessions) {
                    activeDryersList = data.activeDryingSessions;
                    if (data.activeDryingSessions.length === 0) {
                        container.innerHTML = `
                            <div class="text-center py-12 bg-gray-50 rounded-2xl border border-dashed border-gray-200 p-6">
                                <div class="w-16 h-16 bg-gray-100 text-gray-400 rounded-2xl flex items-center justify-center mx-auto mb-4 text-3xl">
                                    <i class="fas fa-temperature-high"></i>
                                </div>
                                <h4 class="text-base sm:text-lg font-bold text-gray-800">Tidak Ada Proses Pengeringan Berlangsung</h4>
                                <p class="text-xs sm:text-sm text-gray-500 max-w-md mx-auto mt-1 mb-6">
                                    Mesin bed dryer Anda saat ini dalam kondisi idle. Anda dapat memulai sesi pengeringan gabah baru kapan saja.
                                </p>
                                <a href="{{ route('iot.client.dryers.create') }}" 
                                   class="px-6 py-3 bg-primary hover:bg-primary/90 text-white text-xs sm:text-sm font-bold rounded-xl inline-flex items-center gap-2 shadow-md transition-all">
                                    <i class="fas fa-plus"></i>
                                    <span>Mulai Pengeringan Baru</span>
                                </a>
                            </div>
                        `;
                    } else {
                        let html = '<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">';
                        data.activeDryingSessions.forEach(session => {
                            const statusBg = session.status === 'ongoing' ? 'bg-blue-100 text-blue-800 border border-blue-200' :
                                            (session.status === 'on_finalization' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-gray-100 text-gray-700');
                            
                            const moistureText = session.current_moisture !== null && session.current_moisture !== undefined ?
                                                parseFloat(session.current_moisture).toFixed(1) + '%' : '—';
                            
                            const tempInletText = session.temp_inlet !== null && session.temp_inlet !== undefined ?
                                                parseFloat(session.temp_inlet).toFixed(1) + '°C' : '—';

                            let devicesHtml = '';
                            if (session.paired_devices && session.paired_devices.length > 0) {
                                devicesHtml = '<div class="flex flex-wrap gap-2">';
                                session.paired_devices.forEach(dev => {
                                    const devClass = dev.is_online ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200 font-bold';
                                    const dotClass = dev.is_online ? 'bg-emerald-500' : 'bg-rose-500 animate-ping';
                                    const agoText = !dev.is_online ? `<span class="text-[10px] opacity-80">(${dev.last_seen_ago})</span>` : '';
                                    devicesHtml += `
                                        <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded-xl border ${devClass}">
                                            <span class="w-2 h-2 rounded-full ${dotClass}"></span>
                                            <span>${dev.type_name} (${dev.device_name})</span>
                                            ${agoText}
                                        </span>
                                    `;
                                });
                                devicesHtml += '</div>';
                            } else {
                                devicesHtml = '<p class="text-xs text-gray-400 italic">Belum ada perangkat terpasang di bed dryer ini.</p>';
                            }

                            const showUrl = "{{ url('/client/dryers') }}/" + session.id;

                            html += `
                                <div id="dryer-card-${session.id}" class="bg-gray-50/70 rounded-2xl p-5 sm:p-6 border border-gray-200/80 shadow-sm hover:shadow-md transition-all space-y-4 relative overflow-hidden">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <div class="flex items-center gap-2 mb-1">
                                                <span class="text-xs font-mono font-bold text-primary px-2 py-0.5 bg-primary/10 rounded-md">
                                                    ${session.dryer_code}
                                                </span>
                                                <span class="text-xs text-gray-400">• ${session.started_ago}</span>
                                            </div>
                                            <h4 class="text-base sm:text-lg font-bold text-gray-900">${session.warehouse_name}</h4>
                                            <p class="text-xs text-gray-500 flex items-center gap-1.5 mt-0.5">
                                                <i class="fas fa-wind text-sky-500"></i> ${session.bed_dryer_name}
                                            </p>
                                        </div>
                                        <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider ${statusBg}">
                                            ${session.status_label}
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <span class="text-[11px] font-semibold text-gray-500">Varietas Gabah:</span>
                                        <span class="text-xs font-bold text-gray-800 bg-gray-200 px-2.5 py-0.5 rounded-lg">
                                            ${session.grain_types}
                                        </span>
                                    </div>

                                    <div class="space-y-1.5 bg-white p-4 rounded-xl border border-gray-100">
                                        <div class="flex justify-between items-center text-xs">
                                            <span class="font-medium text-gray-600">Estimasi Progress Pengeringan</span>
                                            <span class="font-extrabold text-primary text-sm">${session.progress}%</span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden p-0.5">
                                            <div class="bg-gradient-to-r from-primary to-accent rounded-full h-2 transition-all duration-700 shadow-sm" style="width: ${session.progress}%"></div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-3 gap-2.5 text-center">
                                        <div class="p-3 bg-blue-50 rounded-xl border border-blue-100">
                                            <p class="text-[10px] font-bold text-blue-600 uppercase tracking-wide">Kadar Air Saat Ini</p>
                                            <p class="text-base sm:text-xl font-extrabold text-blue-900 mt-0.5">${moistureText}</p>
                                        </div>
                                        <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-100">
                                            <p class="text-[10px] font-bold text-emerald-600 uppercase tracking-wide">Target Akhir</p>
                                            <p class="text-base sm:text-xl font-extrabold text-emerald-900 mt-0.5">${session.target_moisture}%</p>
                                        </div>
                                        <div class="p-3 bg-amber-50 rounded-xl border border-amber-100">
                                            <p class="text-[10px] font-bold text-amber-600 uppercase tracking-wide">Suhu Inlet</p>
                                            <p class="text-base sm:text-xl font-extrabold text-amber-900 mt-0.5">${tempInletText}</p>
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-gray-200">
                                        <p class="text-[11px] font-semibold text-gray-500 mb-2">Status Perangkat Terhubung:</p>
                                        ${devicesHtml}
                                    </div>

                                    <div class="pt-2">
                                        <a href="${showUrl}" class="w-full py-2.5 px-4 bg-primary hover:bg-primary/90 text-white font-semibold text-xs sm:text-sm rounded-xl text-center flex items-center justify-center gap-2 shadow-sm transition-all">
                                            <span>Buka Monitoring Detail</span>
                                            <i class="fas fa-arrow-right text-xs"></i>
                                        </a>
                                    </div>
                                </div>
                            `;
                        });
                        html += '</div>';
                        container.innerHTML = html;
                    }
                }

                // Render / Update Offline Warning Container
                const warningContainer = document.getElementById('offlineWarningContainer');
                if (warningContainer && data.offlineActiveDryerDevices) {
                    if (data.offlineActiveDryerDevices.length > 0) {
                        let offlineListHtml = '';
                        data.offlineActiveDryerDevices.forEach(item => {
                            const itemShowUrl = "{{ url('/client/dryers') }}/" + item.dryer_id;
                            offlineListHtml += `
                                <div class="bg-white rounded-xl p-4 border border-rose-200 shadow-sm flex flex-col justify-between gap-3">
                                    <div>
                                        <div class="flex justify-between items-center mb-1">
                                            <span class="text-xs font-bold text-rose-600 flex items-center gap-1.5">
                                                <i class="fas fa-wifi-slash"></i> ${item.type_name} - ${item.device_name}
                                            </span>
                                            <span class="text-[10px] bg-rose-100 text-rose-700 px-2 py-0.5 rounded-full font-semibold">
                                                ${item.dryer_code}
                                            </span>
                                        </div>
                                        <h4 class="font-bold text-sm text-gray-900">${item.warehouse_name} — ${item.bed_dryer_name}</h4>
                                        <p class="text-xs text-gray-500 mt-1">
                                            Terakhir Online: <span class="font-medium text-rose-600">${item.last_seen_ago}</span>
                                        </p>
                                    </div>
                                    <a href="${itemShowUrl}" class="px-3 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl text-center transition-colors flex items-center justify-center gap-2">
                                        <span>Periksa Mesin Pengering ini</span>
                                        <i class="fas fa-arrow-right text-[10px]"></i>
                                    </a>
                                </div>
                            `;
                        });

                        warningContainer.innerHTML = `
                            <div class="bg-rose-50 rounded-2xl p-5 sm:p-6 border border-rose-200 shadow-sm">
                                <div class="flex items-start gap-4">
                                    <div class="w-11 h-11 bg-rose-600 text-white rounded-xl flex items-center justify-center flex-shrink-0 shadow-md animate-pulse">
                                        <i class="fas fa-exclamation-triangle text-xl"></i>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2">
                                            <h3 class="text-base sm:text-lg font-extrabold text-rose-800">
                                                PERINGATAN: Perangkat IoT Offline Saat Pengeringan Berlangsung!
                                            </h3>
                                            <span class="px-3 py-1 bg-rose-600 text-white text-xs font-bold rounded-full self-start sm:self-auto">
                                                ${data.offlineActiveDryerDevices.length} Perangkat Terdeteksi Offline
                                            </span>
                                        </div>
                                        <p class="text-xs sm:text-sm text-gray-700 leading-relaxed mb-4">
                                            Mesin pengering berikut sedang beroperasi tetapi perangkat IoT pendukungnya terputus/offline (tidak mengirim sinyal > 5 menit). Segera periksa koneksi daya atau jaringan pada alat tersebut agar pembacaan sensor dan pemantauan status motor tetap akurat.
                                        </p>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            ${offlineListHtml}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    } else {
                        warningContainer.innerHTML = `
                            <div class="bg-[#EDF6EC] rounded-2xl p-4 sm:p-5 border border-[#46863C]/25 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-10 h-10 bg-[#46863C] text-white rounded-xl flex items-center justify-center flex-shrink-0 shadow-sm">
                                        <i class="fas fa-shield-check text-lg"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-sm text-[#214019]">Seluruh Perangkat IoT Pengeringan Berjalan Normal</h4>
                                        <p class="text-xs text-[#46863C] mt-0.5">Semua sensor SPR dan SPHA pada bed dryer aktif terhubung secara stabil.</p>
                                    </div>
                                </div>
                                <span class="hidden sm:inline-flex px-3 py-1 bg-[#46863C]/15 text-[#214019] text-xs font-bold rounded-full">
                                    Sistem Stabil
                                </span>
                            </div>
                        `;
                    }
                }
            }

            // 1. Setup Automatic Hybrid Polling (runs every 4 seconds)
            setInterval(() => {
                fetchRealtimeDashboardData();
            }, 4000);

            // 2. Setup WebSockets listening if Laravel Echo is active
            if (window.Echo) {
                try {
                    // Listen on active dryers channels
                    activeDryersList.forEach(session => {
                        window.Echo.channel(`dryer.${session.id}`)
                            .listen('.dryer.data', () => fetchRealtimeDashboardData())
                            .listen('dryer.data', () => fetchRealtimeDashboardData());
                    });

                    // Listen on client channel
                    const clientId = "{{ $client->id ?? '' }}";
                    if (clientId) {
                        window.Echo.channel(`iot.client.${clientId}`)
                            .listen('.device.status', () => fetchRealtimeDashboardData())
                            .listen('.dryer.status', () => fetchRealtimeDashboardData());
                    }
                } catch(err) {
                    console.warn('Echo setup warning:', err);
                }
            }
        });
    </script>
@endpush
@endsection
