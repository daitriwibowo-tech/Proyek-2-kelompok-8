@extends('iot.admin.layouts.app')

@section('title', 'Dashboard')
@section('header', 'Overview System Admin')

@section('content')
<div class="space-y-6 md:space-y-8">
    <!-- Welcome Banner Section -->
    <div class="relative overflow-hidden bg-gradient-to-r from-primary via-dark to-slate-900 dark:from-slate-900 dark:via-indigo-950 dark:to-slate-900 rounded-3xl shadow-xl p-6 sm:p-8 text-white border border-white/10 dark:border-slate-700/60">
        <!-- Background decorative elements -->
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-secondary/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute right-1/3 top-0 w-32 h-32 bg-primary/20 rounded-full blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2">
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Selamat Datang, {{ Auth::user()->name }}! 👋</h2>
                <p class="text-white/80 text-xs sm:text-sm max-w-xl leading-relaxed">
                    Kelola data master, perangkat IoT, klaim perangkat, serta konfigurasi sistem pengering gabah dari panel admin ini.
                </p>
            </div>

            <div class="flex items-center space-x-3 self-start md:self-auto">
                <div class="bg-white/10 backdrop-blur-md border border-white/15 dark:border-white/10 rounded-2xl px-4 py-2.5 flex items-center space-x-3 text-xs sm:text-sm">
                    <i class="far fa-calendar-alt text-secondary text-base"></i>
                    <span class="font-medium">{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Navigation Hub Menu (Menu-Menu Sidebar) -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl shadow-sm border border-gray-100/90 dark:border-slate-700/60 p-5 sm:p-7">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
            <div>
                <h3 class="text-base sm:text-xl font-extrabold text-gray-900 dark:text-slate-100 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-primary/10 dark:bg-primary/20 text-primary dark:text-secondary flex items-center justify-center text-sm">
                        <i class="fas fa-th-large"></i>
                    </div>
                    <span>Menu Utama Administrator</span>
                </h3>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-slate-400 mt-1">Akses cepat ke seluruh modul yang tersedia pada sidebar</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 bg-primary/10 dark:bg-primary/20 text-primary dark:text-secondary text-xs font-bold rounded-full border border-primary/20 dark:border-primary/30 self-start sm:self-auto">
                6 Modul Aktif
            </span>
        </div>

        <!-- Grid Menu Hub (Responsive: 1 col on mobile, 2 on sm, 3 on lg) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            
            <!-- 1. Tipe IoT -->
            <a href="{{ route('iot.admin.iot_types.index') }}" 
               class="group p-5 bg-gradient-to-br from-blue-50/80 to-blue-100/40 dark:from-blue-950/30 dark:to-slate-800/90 hover:from-blue-600 hover:to-blue-700 rounded-2xl border border-blue-100 dark:border-blue-900/40 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-blue-500/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-blue-600 dark:bg-blue-500 group-hover:bg-white/20 text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-tags"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-blue-200/80 dark:bg-blue-900/60 text-blue-900 dark:text-blue-200 group-hover:bg-white/20 group-hover:text-white transition-colors">
                        {{ number_format($totalIoTTypes ?? 0) }} Tipe
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Tipe IOT</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Kelola jenis & kategori tipe hardware IoT</p>
                <div class="mt-4 pt-3 border-t border-blue-200/50 dark:border-slate-700/50 group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-blue-700 dark:text-blue-300 group-hover:text-white transition-colors">
                    <span>Buka Kelola Tipe IoT</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- 2. Tipe Gabah -->
            <a href="{{ route('iot.admin.grain_types.index') }}" 
               class="group p-5 bg-gradient-to-br from-emerald-50/80 to-emerald-100/40 dark:from-emerald-950/30 dark:to-slate-800/90 hover:from-emerald-600 hover:to-emerald-700 rounded-2xl border border-emerald-100 dark:border-emerald-900/40 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-emerald-500/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-emerald-600 dark:bg-emerald-500 group-hover:bg-white/20 text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-seedling"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-emerald-200/80 dark:bg-emerald-900/60 text-emerald-900 dark:text-emerald-200 group-hover:bg-white/20 group-hover:text-white transition-colors">
                        {{ number_format($totalGrainTypes ?? 0) }} Varietas
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Tipe Gabah</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Kelola varietas & standar pengeringan gabah</p>
                <div class="mt-4 pt-3 border-t border-emerald-200/50 dark:border-slate-700/50 group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-emerald-700 dark:text-emerald-300 group-hover:text-white transition-colors">
                    <span>Buka Tipe Gabah</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- 3. Operasi & Threshold -->
            <a href="{{ route('iot.admin.operation_thresholds.index') }}" 
               class="group p-5 bg-gradient-to-br from-amber-50/80 to-amber-100/40 dark:from-amber-950/30 dark:to-slate-800/90 hover:from-amber-600 hover:to-amber-700 rounded-2xl border border-amber-100 dark:border-amber-900/40 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-amber-500/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-amber-500 dark:bg-amber-500 group-hover:bg-white/20 text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-sliders-h"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-amber-200/80 dark:bg-amber-900/60 text-amber-900 dark:text-amber-200 group-hover:bg-white/20 group-hover:text-white transition-colors">
                        {{ number_format($totalOperationTypes ?? 0) }} Operasi
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Operasi & Threshold</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Konfigurasi batas operasi blower & agitator</p>
                <div class="mt-4 pt-3 border-t border-amber-200/50 dark:border-slate-700/50 group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-amber-700 dark:text-amber-300 group-hover:text-white transition-colors">
                    <span>Buka Threshold Operasi</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- 4. Perangkat IoT -->
            <a href="{{ route('iot.admin.iot_devices.index') }}" 
               class="group p-5 bg-gradient-to-br from-cyan-50/80 to-cyan-100/40 dark:from-cyan-950/30 dark:to-slate-800/90 hover:from-cyan-600 hover:to-cyan-700 rounded-2xl border border-cyan-100 dark:border-cyan-900/40 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-cyan-500/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-cyan-600 dark:bg-cyan-500 group-hover:bg-white/20 text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-microchip"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-cyan-200/80 dark:bg-cyan-900/60 text-cyan-900 dark:text-cyan-200 group-hover:bg-white/20 group-hover:text-white transition-colors">
                        {{ number_format($totalIoTDevices ?? 0) }} Perangkat
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Perangkat IOT</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Daftar & status seluruh unit hardware IoT</p>
                <div class="mt-4 pt-3 border-t border-cyan-200/50 dark:border-slate-700/50 group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-cyan-700 dark:text-cyan-300 group-hover:text-white transition-colors">
                    <span>Kelola Perangkat IoT</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- 5. Klaim Perangkat -->
            <a href="{{ route('iot.admin.device-claim.index') }}" 
               class="group p-5 bg-gradient-to-br from-violet-50/80 to-violet-100/40 dark:from-violet-950/30 dark:to-slate-800/90 hover:from-violet-600 hover:to-violet-700 rounded-2xl border border-violet-100 dark:border-violet-900/40 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-violet-500/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-violet-600 dark:bg-violet-500 group-hover:bg-white/20 text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-violet-200/80 dark:bg-violet-900/60 text-violet-900 dark:text-violet-200 group-hover:bg-white/20 group-hover:text-white transition-colors">
                        {{ number_format($totalAssignments ?? 0) }} Klaim
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Klaim Perangkat</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Registrasi & penetapan kepemilikan perangkat</p>
                <div class="mt-4 pt-3 border-t border-violet-200/50 dark:border-slate-700/50 group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-violet-700 dark:text-violet-300 group-hover:text-white transition-colors">
                    <span>Buka Klaim Perangkat</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- 6. Pengaturan -->
            <a href="{{ route('iot.admin.settings.index') }}" 
               class="group p-5 bg-gradient-to-br from-slate-50 to-slate-100/70 dark:from-slate-800 dark:to-slate-800/90 hover:from-slate-700 hover:to-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-500/20 block text-left">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-slate-700 dark:bg-slate-600 group-hover:bg-white/20 text-white rounded-2xl flex items-center justify-center transition-colors shadow-md text-xl">
                        <i class="fas fa-cog"></i>
                    </div>
                    <span class="px-3 py-1 text-xs font-extrabold rounded-full bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-200 group-hover:bg-white/20 group-hover:text-white transition-colors">
                        Pengaturan
                    </span>
                </div>
                <h4 class="font-extrabold text-base text-gray-900 dark:text-slate-100 group-hover:text-white transition-colors">Pengaturan</h4>
                <p class="text-xs text-gray-500 dark:text-slate-400 group-hover:text-white/80 transition-colors mt-1">Konfigurasi & parameter umum aplikasi</p>
                <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-700 group-hover:border-white/20 flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-slate-300 group-hover:text-white transition-colors">
                    <span>Pengaturan Sistem</span>
                    <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

        </div>
    </div>

    <!-- Overview Statistics Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <!-- Total Perangkat IoT -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm card-hover">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-cyan-100/80 dark:bg-cyan-900/40 rounded-2xl flex items-center justify-center text-cyan-600 dark:text-cyan-400 text-xl">
                    <i class="fas fa-microchip"></i>
                </div>
                <span class="text-xs font-bold text-cyan-700 dark:text-cyan-300 bg-cyan-50 dark:bg-cyan-900/40 px-2.5 py-1 rounded-full border border-cyan-100 dark:border-cyan-800/50">Hardware</span>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-slate-100">{{ number_format($totalIoTDevices ?? 0) }}</p>
            <p class="text-xs font-semibold text-gray-700 dark:text-slate-300 mt-1">Perangkat IoT</p>
            <p class="text-[11px] text-gray-400 dark:text-slate-400 mt-0.5">Total unit terdaftar</p>
        </div>

        <!-- Total Tipe IoT -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm card-hover">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-blue-100/80 dark:bg-blue-900/40 rounded-2xl flex items-center justify-center text-blue-600 dark:text-blue-400 text-xl">
                    <i class="fas fa-tags"></i>
                </div>
                <span class="text-xs font-bold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-900/40 px-2.5 py-1 rounded-full border border-blue-100 dark:border-blue-800/50">Tipe</span>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-slate-100">{{ number_format($totalIoTTypes ?? 0) }}</p>
            <p class="text-xs font-semibold text-gray-700 dark:text-slate-300 mt-1">Tipe IoT</p>
            <p class="text-[11px] text-gray-400 dark:text-slate-400 mt-0.5">Jenis modul terdaftar</p>
        </div>

        <!-- Total Klaim Perangkat -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm card-hover">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-violet-100/80 dark:bg-violet-900/40 rounded-2xl flex items-center justify-center text-violet-600 dark:text-violet-400 text-xl">
                    <i class="fas fa-handshake"></i>
                </div>
                <span class="text-xs font-bold text-violet-700 dark:text-violet-300 bg-violet-50 dark:bg-violet-900/40 px-2.5 py-1 rounded-full border border-violet-100 dark:border-violet-800/50">Klaim</span>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-slate-100">{{ number_format($totalAssignments ?? 0) }}</p>
            <p class="text-xs font-semibold text-gray-700 dark:text-slate-300 mt-1">Klaim Perangkat</p>
            <p class="text-[11px] text-gray-400 dark:text-slate-400 mt-0.5">Penetapan ke klien</p>
        </div>

        <!-- Total Tipe Gabah -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm card-hover">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-emerald-100/80 dark:bg-emerald-900/40 rounded-2xl flex items-center justify-center text-emerald-600 dark:text-emerald-400 text-xl">
                    <i class="fas fa-seedling"></i>
                </div>
                <span class="text-xs font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-900/40 px-2.5 py-1 rounded-full border border-emerald-100 dark:border-emerald-800/50">Gabah</span>
            </div>
            <p class="text-3xl font-black text-gray-900 dark:text-slate-100">{{ number_format($totalGrainTypes ?? 0) }}</p>
            <p class="text-xs font-semibold text-gray-700 dark:text-slate-300 mt-1">Tipe Gabah</p>
            <p class="text-[11px] text-gray-400 dark:text-slate-400 mt-0.5">Varietas gabah terdaftar</p>
        </div>
    </div>

    <!-- Recent Devices Section -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl shadow-sm border border-gray-100 dark:border-slate-700/60 overflow-hidden">
        <div class="px-6 py-5 bg-gradient-to-r from-primary to-dark dark:from-indigo-950 dark:to-slate-900 border-b border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
            <div>
                <h3 class="text-white font-extrabold text-base">Perangkat IoT Terbaru</h3>
                <p class="text-white/70 text-xs mt-0.5">Unit perangkat yang baru saja ditambahkan</p>
            </div>
            <a href="{{ route('iot.admin.iot_devices.index') }}" class="px-3 py-1.5 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-semibold transition-colors flex items-center gap-1.5">
                <span>Lihat Semua</span>
                <i class="fas fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <div class="divide-y divide-gray-100 dark:divide-slate-700/60">
            @forelse($recentDevices ?? [] as $device)
            <div class="p-4 sm:px-6 hover:bg-slate-50/80 dark:hover:bg-slate-700/40 transition-colors">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center space-x-3.5 min-w-0">
                        <div class="w-10 h-10 bg-cyan-50 dark:bg-cyan-900/30 text-cyan-600 dark:text-cyan-400 rounded-xl flex items-center justify-center flex-shrink-0 font-bold">
                            <i class="fas fa-microchip text-base"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="font-extrabold text-sm text-gray-900 dark:text-slate-100 truncate">{{ $device->device_name }}</p>
                            <p class="text-xs text-gray-500 dark:text-slate-400 truncate">{{ $device->iotType->name ?? 'Tipe Hardware' }}</p>
                        </div>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300">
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
</div>
@endsection