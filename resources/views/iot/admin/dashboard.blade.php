@extends('iot.admin.layouts.app')

@section('title', 'Dashboard')
@section('header', 'Overview System Admin')

@section('content')
<div class="space-y-6 md:space-y-8">
    @php
        $heroBgPath = 'images/bgauthiot.jpg';
        $hasHeroBg = file_exists(public_path($heroBgPath));
    @endphp
    <!-- Welcome Banner Section -->
    <div class="relative overflow-hidden bg-gradient-to-r from-[#1C6B98] via-[#154A69] to-[#214019] rounded-3xl shadow-xl p-6 sm:p-8 text-white border border-white/10 {{ !$hasHeroBg ? 'pcb-pattern' : '' }}">
        @if($hasHeroBg)
            <img src="{{ asset($heroBgPath) }}" alt="Bed Dryer SRI PINTAR" class="absolute inset-0 w-full h-full object-cover object-center z-0">
            <div class="absolute inset-0 bg-gradient-to-r from-[#13384F]/88 via-[#154A69]/65 to-[#214019]/45 z-0"></div>
        @endif
        <!-- Background decorative elements -->
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-[#F6C430]/15 rounded-full blur-3xl pointer-events-none z-0"></div>
        <div class="absolute right-1/3 top-0 w-32 h-32 bg-[#46863C]/25 rounded-full blur-2xl pointer-events-none z-0"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-bold text-[#FEF9E6] uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-[#F6C430] animate-pulse"></span>
                    Panel Administrator SRI PINTAR
                </div>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Selamat Datang, {{ Auth::user()->name }}!</h2>
                <p class="text-white/80 text-xs sm:text-sm max-w-xl leading-relaxed">
                    Kelola data master, perangkat IoT, klaim perangkat, serta konfigurasi threshold sistem pengering gabah dari panel admin ini.
                </p>
            </div>

            <div class="flex items-center space-x-3 self-start md:self-auto">
                <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl px-4 py-2.5 flex items-center space-x-3 text-xs sm:text-sm">
                    <i class="far fa-calendar-alt text-[#F6C430] text-base"></i>
                    <span class="font-semibold">{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Navigation Hub Menu (Menu-Menu Sidebar) -->
    <div class="bg-white dark:bg-[#152533] rounded-3xl shadow-sm border border-[#E5E9E2] dark:border-[#243B4D] p-5 sm:p-7">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
            <div>
                <h3 class="text-base sm:text-xl font-extrabold text-gray-900 dark:text-slate-100 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-[#EBF5FA] dark:bg-[#1C6B98]/20 text-[#1C6B98] dark:text-[#F6C430] flex items-center justify-center text-sm">
                        <i class="fas fa-th-large"></i>
                    </div>
                    <span>Menu Utama Administrator</span>
                </h3>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-slate-400 mt-1">Akses cepat ke seluruh modul yang tersedia pada sidebar</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 bg-[#EBF5FA] dark:bg-[#1C6B98]/25 text-[#1C6B98] dark:text-[#F6C430] text-xs font-bold rounded-full border border-[#1C6B98]/20 self-start sm:self-auto">
                6 Modul Aktif
            </span>
        </div>

        <!-- Grid Menu Hub (Responsive: 1 col on mobile, 2 on sm, 3 on lg) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            
            <!-- 1. Tipe IoT -->
            <a href="{{ route('iot.admin.iot_types.index') }}" 
               class="group p-5 bg-gradient-to-br from-[#EBF5FA] to-white dark:from-[#1C6B98]/20 dark:to-[#152533] hover:from-[#1C6B98] hover:to-[#155275] rounded-2xl border border-[#1C6B98]/20 dark:border-[#243B4D] transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-[#1C6B98]/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-[#1C6B98] group-hover:bg-white/20 text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-tags"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-[#1C6B98]/15 dark:bg-[#1C6B98]/30 text-[#1C6B98] dark:text-[#9CD5FF] group-hover:bg-white/20 group-hover:text-white transition-colors tabular-nums">
                        {{ number_format($totalIoTTypes ?? 0) }} Tipe
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Tipe IOT</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Kelola jenis &amp; kategori tipe hardware IoT</p>
                <div class="mt-4 pt-3 border-t border-[#1C6B98]/15 dark:border-[#243B4D] group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-[#1C6B98] dark:text-[#9CD5FF] group-hover:text-[#F6C430] transition-colors">
                    <span>Buka Kelola Tipe IoT</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- 2. Tipe Gabah -->
            <a href="{{ route('iot.admin.grain_types.index') }}" 
               class="group p-5 bg-gradient-to-br from-[#EDF6EC] to-white dark:from-[#46863C]/20 dark:to-[#152533] hover:from-[#46863C] hover:to-[#214019] rounded-2xl border border-[#46863C]/20 dark:border-[#243B4D] transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-[#46863C]/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-[#46863C] group-hover:bg-white/20 text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-seedling"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-[#46863C]/15 dark:bg-[#46863C]/30 text-[#214019] dark:text-emerald-300 group-hover:bg-white/20 group-hover:text-white transition-colors tabular-nums">
                        {{ number_format($totalGrainTypes ?? 0) }} Varietas
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Tipe Gabah</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Kelola varietas &amp; standar pengeringan gabah</p>
                <div class="mt-4 pt-3 border-t border-[#46863C]/15 dark:border-[#243B4D] group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-[#46863C] dark:text-emerald-300 group-hover:text-[#F6C430] transition-colors">
                    <span>Buka Tipe Gabah</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- 3. Operasi & Threshold -->
            <a href="{{ route('iot.admin.operation_thresholds.index') }}" 
               class="group p-5 bg-gradient-to-br from-[#FEF2E6] to-white dark:from-[#F08519]/20 dark:to-[#152533] hover:from-[#F08519] hover:to-[#C86A0B] rounded-2xl border border-[#F08519]/25 dark:border-[#243B4D] transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-[#F08519]/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-[#F08519] group-hover:bg-white/20 text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-sliders-h"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-[#F08519]/15 dark:bg-[#F08519]/30 text-[#C86A0B] dark:text-amber-300 group-hover:bg-white/20 group-hover:text-white transition-colors tabular-nums">
                        {{ number_format($totalOperationTypes ?? 0) }} Operasi
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Operasi &amp; Threshold</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Konfigurasi batas status sensor blower &amp; agitator</p>
                <div class="mt-4 pt-3 border-t border-[#F08519]/20 dark:border-[#243B4D] group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-[#F08519] dark:text-amber-300 group-hover:text-white transition-colors">
                    <span>Buka Threshold Operasi</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- 4. Perangkat IoT -->
            <a href="{{ route('iot.admin.iot_devices.index') }}" 
               class="group p-5 bg-gradient-to-br from-[#FEF9E6] to-white dark:from-[#F6C430]/15 dark:to-[#152533] hover:from-[#1C6B98] hover:to-[#13384F] rounded-2xl border border-[#F6C430]/40 dark:border-[#243B4D] transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-[#1C6B98]/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-[#13384F] group-hover:bg-white/20 text-[#F6C430] group-hover:text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-microchip"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-[#F6C430]/25 dark:bg-[#F6C430]/20 text-[#7A5E06] dark:text-[#F6C430] group-hover:bg-white/20 group-hover:text-white transition-colors tabular-nums">
                        {{ number_format($totalIoTDevices ?? 0) }} Perangkat
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Perangkat IOT</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Daftar &amp; status seluruh unit hardware IoT</p>
                <div class="mt-4 pt-3 border-t border-[#F6C430]/30 dark:border-[#243B4D] group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-[#13384F] dark:text-[#F6C430] group-hover:text-[#F6C430] transition-colors">
                    <span>Kelola Perangkat IoT</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- 5. Klaim Perangkat -->
            <a href="{{ route('iot.admin.device-claim.index') }}" 
               class="group p-5 bg-gradient-to-br from-[#EBF5FA] to-white dark:from-[#1C6B98]/15 dark:to-[#152533] hover:from-[#155275] hover:to-[#214019] rounded-2xl border border-[#1C6B98]/20 dark:border-[#243B4D] transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-[#1C6B98]/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-[#155275] group-hover:bg-white/20 text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-[#1C6B98]/15 dark:bg-[#1C6B98]/30 text-[#155275] dark:text-[#9CD5FF] group-hover:bg-white/20 group-hover:text-white transition-colors tabular-nums">
                        {{ number_format($totalAssignments ?? 0) }} Klaim
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Klaim Perangkat</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Registrasi &amp; penetapan kepemilikan perangkat</p>
                <div class="mt-4 pt-3 border-t border-[#1C6B98]/15 dark:border-[#243B4D] group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-[#155275] dark:text-[#9CD5FF] group-hover:text-[#F6C430] transition-colors">
                    <span>Buka Klaim Perangkat</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- 6. Pengaturan -->
            <a href="{{ route('iot.admin.settings.index') }}" 
               class="group p-5 bg-gradient-to-br from-[#F4F6F1] to-white dark:from-[#1B3042] dark:to-[#152533] hover:from-[#13384F] hover:to-[#0D1821] rounded-2xl border border-[#E5E9E2] dark:border-[#243B4D] transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-500/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-[#214019] group-hover:bg-white/20 text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-cog"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-[#E5E9E2] dark:bg-[#243B4D] text-[#1A2421] dark:text-slate-200 group-hover:bg-white/20 group-hover:text-white transition-colors">
                        Pengaturan
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Pengaturan</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Konfigurasi tema &amp; parameter umum aplikasi</p>
                <div class="mt-4 pt-3 border-t border-[#E5E9E2] dark:border-[#243B4D] group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-[#214019] dark:text-slate-300 group-hover:text-[#F6C430] transition-colors">
                    <span>Pengaturan Sistem</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

        </div>
    </div>

    <!-- Overview Statistics Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <!-- Total Perangkat IoT -->
        <div class="bg-white dark:bg-[#152533] rounded-2xl p-5 border border-[#E5E9E2] dark:border-[#243B4D] shadow-sm card-hover">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-[#EBF5FA] dark:bg-[#1C6B98]/25 rounded-2xl flex items-center justify-center text-[#1C6B98] dark:text-[#9CD5FF] text-xl">
                    <i class="fas fa-microchip"></i>
                </div>
                <span class="text-xs font-bold text-[#1C6B98] dark:text-[#9CD5FF] bg-[#EBF5FA] dark:bg-[#1C6B98]/20 px-2.5 py-1 rounded-full border border-[#1C6B98]/15">Hardware</span>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-slate-100 tabular-nums">{{ number_format($totalIoTDevices ?? 0) }}</p>
            <p class="text-xs font-semibold text-gray-700 dark:text-slate-300 mt-1">Perangkat IoT</p>
            <p class="text-[11px] text-gray-400 dark:text-slate-400 mt-0.5">Total unit terdaftar</p>
        </div>

        <!-- Total Tipe IoT -->
        <div class="bg-white dark:bg-[#152533] rounded-2xl p-5 border border-[#E5E9E2] dark:border-[#243B4D] shadow-sm card-hover">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-[#FEF9E6] dark:bg-[#F6C430]/20 rounded-2xl flex items-center justify-center text-[#B08408] dark:text-[#F6C430] text-xl">
                    <i class="fas fa-tags"></i>
                </div>
                <span class="text-xs font-bold text-[#946E04] dark:text-[#F6C430] bg-[#FEF9E6] dark:bg-[#F6C430]/15 px-2.5 py-1 rounded-full border border-[#F6C430]/30">Tipe</span>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-slate-100 tabular-nums">{{ number_format($totalIoTTypes ?? 0) }}</p>
            <p class="text-xs font-semibold text-gray-700 dark:text-slate-300 mt-1">Tipe IoT</p>
            <p class="text-[11px] text-gray-400 dark:text-slate-400 mt-0.5">Jenis modul terdaftar</p>
        </div>

        <!-- Total Klaim Perangkat -->
        <div class="bg-white dark:bg-[#152533] rounded-2xl p-5 border border-[#E5E9E2] dark:border-[#243B4D] shadow-sm card-hover">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-[#FEF2E6] dark:bg-[#F08519]/20 rounded-2xl flex items-center justify-center text-[#F08519] text-xl">
                    <i class="fas fa-handshake"></i>
                </div>
                <span class="text-xs font-bold text-[#C86A0B] dark:text-[#F08519] bg-[#FEF2E6] dark:bg-[#F08519]/15 px-2.5 py-1 rounded-full border border-[#F08519]/25">Klaim</span>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-slate-100 tabular-nums">{{ number_format($totalAssignments ?? 0) }}</p>
            <p class="text-xs font-semibold text-gray-700 dark:text-slate-300 mt-1">Klaim Perangkat</p>
            <p class="text-[11px] text-gray-400 dark:text-slate-400 mt-0.5">Penetapan ke klien</p>
        </div>

        <!-- Total Tipe Gabah -->
        <div class="bg-white dark:bg-[#152533] rounded-2xl p-5 border border-[#E5E9E2] dark:border-[#243B4D] shadow-sm card-hover">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-[#EDF6EC] dark:bg-[#46863C]/25 rounded-2xl flex items-center justify-center text-[#46863C] dark:text-emerald-400 text-xl">
                    <i class="fas fa-seedling"></i>
                </div>
                <span class="text-xs font-bold text-[#46863C] dark:text-emerald-300 bg-[#EDF6EC] dark:bg-[#46863C]/20 px-2.5 py-1 rounded-full border border-[#46863C]/20">Gabah</span>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-slate-100 tabular-nums">{{ number_format($totalGrainTypes ?? 0) }}</p>
            <p class="text-xs font-semibold text-gray-700 dark:text-slate-300 mt-1">Tipe Gabah</p>
            <p class="text-[11px] text-gray-400 dark:text-slate-400 mt-0.5">Varietas gabah terdaftar</p>
        </div>
    </div>

    <!-- Recent Devices Section -->
    <div class="bg-white dark:bg-[#152533] rounded-3xl shadow-sm border border-[#E5E9E2] dark:border-[#243B4D] overflow-hidden">
        <div class="px-6 py-5 bg-gradient-to-r from-[#1C6B98] to-[#13384F] border-b border-white/10 flex items-center justify-between">
            <div>
                <h3 class="text-white font-extrabold text-base">Perangkat IoT Terbaru</h3>
                <p class="text-white/75 text-xs mt-0.5">Unit perangkat yang baru saja ditambahkan</p>
            </div>
            <a href="{{ route('iot.admin.iot_devices.index') }}" class="px-3.5 py-1.5 bg-white/15 hover:bg-white/25 text-white rounded-xl text-xs font-semibold transition-colors flex items-center gap-1.5 border border-white/15">
                <span>Lihat Semua</span>
                <i class="fas fa-arrow-right text-[10px] text-[#F6C430]"></i>
            </a>
        </div>

        <div class="divide-y divide-gray-100 dark:divide-[#243B4D]">
            @forelse($recentDevices ?? [] as $device)
            <div class="p-4 sm:px-6 hover:bg-[#F8F9F4] dark:hover:bg-[#1B3042]/60 transition-colors">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center space-x-3.5 min-w-0">
                        <div class="w-10 h-10 bg-[#EBF5FA] dark:bg-[#1C6B98]/25 text-[#1C6B98] dark:text-[#9CD5FF] rounded-xl flex items-center justify-center flex-shrink-0 font-bold">
                            <i class="fas fa-microchip text-base"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="font-extrabold text-sm text-gray-900 dark:text-slate-100 truncate">{{ $device->device_name }}</p>
                            <p class="text-xs text-gray-500 dark:text-slate-400 truncate">{{ $device->iotType->name ?? 'Tipe Hardware' }}</p>
                        </div>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#F4F6F1] dark:bg-[#1B3042] text-[#1C6B98] dark:text-[#F6C430] font-mono">
                            ID: #{{ $device->id }}
                        </span>
                    </div>
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-gray-400 dark:text-slate-400">
                <i class="fas fa-microchip text-3xl mb-2 text-gray-300 dark:text-slate-600"></i>
                <p class="text-xs font-medium">Belum ada perangkat terdaftar</p>
            </div>
            @endforelse
        </div>
    </div>

    <!-- Panduan Panel Administrator -->
    <div class="bg-[#EBF5FA]/70 dark:bg-[#152533] border border-[#1C6B98]/20 dark:border-[#243B4D] rounded-3xl p-5 sm:p-6">
        <div class="flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-[#1C6B98] text-[#F6C430] flex items-center justify-center shrink-0 shadow-sm">
                <i class="fas fa-circle-info"></i>
            </div>
            <div class="space-y-1">
                <h4 class="text-sm font-extrabold text-[#1A2421] dark:text-white">Panduan Panel Administrator</h4>
                <p class="text-xs text-[#60706B] dark:text-slate-300 leading-relaxed">
                    Pastikan master <strong>Tipe IoT</strong> (SPR &amp; SPHA), <strong>Tipe Gabah</strong>, serta <strong>Operasi &amp; Threshold</strong> telah terkonfigurasi sebelum mendaftarkan <strong>Perangkat IoT</strong> baru dan menetapkannya ke akun klien melalui menu <strong>Klaim Perangkat</strong>.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection