@extends('iot.admin.layouts.app')

@section('title', 'Klaim Perangkat IoT')
@section('header', 'Klaim Perangkat IoT')

@section('content')
<div class="space-y-6">
    {{-- Stats Cards with Auto-refresh (4 Cards) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Total Sudah Diklaim -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-blue-500/5 dark:bg-blue-500/10 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5">Total Sudah Diklaim</p>
                    <h3 class="text-2xl font-bold text-blue-700 dark:text-blue-400" id="stat-total-claimed">{{ $stats['total_claimed'] ?? 0 }}</h3>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-user-check"></i>
                </div>
            </div>
            <div class="flex items-center gap-1 pt-2 border-t border-gray-100 dark:border-slate-700/60 text-xs text-gray-500 dark:text-slate-400 font-medium">
                <i class="fas fa-check-circle text-[10px] text-blue-500"></i> Memiliki Pemilik
            </div>
        </div>

        <!-- Card 2: SPR (Online & Sudah Diklaim) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-purple-500/5 dark:bg-purple-500/10 rounded-full blur-xl group-hover:bg-purple-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5">Perangkat SPR</p>
                    <h3 class="text-2xl font-bold text-purple-700 dark:text-purple-400" id="stat-spr-total">{{ $stats['spr_total'] ?? 0 }}</h3>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-pen-fancy"></i>
                </div>
            </div>
            <div class="flex items-center gap-2 pt-2 border-t border-gray-100 dark:border-slate-700/60 text-xs">
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-medium">
                    <i class="fas fa-wifi text-[9px] mr-1"></i> <strong id="stat-spr-online" class="mr-1">{{ $stats['spr_online'] ?? 0 }}</strong> Online
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 font-medium">
                    <i class="fas fa-user-check text-[9px] mr-1"></i> <strong id="stat-spr-claimed" class="mr-1">{{ $stats['spr_claimed'] ?? 0 }}</strong> Sudah Diklaim
                </span>
            </div>
        </div>

        <!-- Card 3: SPHA (Online & Sudah Diklaim) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-orange-500/5 dark:bg-orange-500/10 rounded-full blur-xl group-hover:bg-orange-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5">Perangkat SPHA</p>
                    <h3 class="text-2xl font-bold text-orange-700 dark:text-orange-400" id="stat-spha-total">{{ $stats['spha_total'] ?? 0 }}</h3>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-orange-50 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-fire"></i>
                </div>
            </div>
            <div class="flex items-center gap-2 pt-2 border-t border-gray-100 dark:border-slate-700/60 text-xs">
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-medium">
                    <i class="fas fa-wifi text-[9px] mr-1"></i> <strong id="stat-spha-online" class="mr-1">{{ $stats['spha_online'] ?? 0 }}</strong> Online
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 font-medium">
                    <i class="fas fa-user-check text-[9px] mr-1"></i> <strong id="stat-spha-claimed" class="mr-1">{{ $stats['spha_claimed'] ?? 0 }}</strong> Sudah Diklaim
                </span>
            </div>
        </div>

        <!-- Card 4: Terakhir Diperbarui -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-slate-500/5 dark:bg-slate-500/10 rounded-full blur-xl group-hover:bg-slate-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5">Terakhir Diperbarui</p>
                    <h3 class="text-xl font-bold font-mono text-gray-800 dark:text-slate-100" id="lastUpdated">{{ $stats['last_updated'] ?? '--:--:--' }}</h3>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-700/60 text-slate-600 dark:text-slate-300 flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-sync-alt" id="refreshIcon"></i>
                </div>
            </div>
            <div class="flex items-center gap-1 pt-2 border-t border-gray-100 dark:border-slate-700/60 text-xs text-gray-500 dark:text-slate-400 font-medium">
                <i class="fas fa-rss text-[10px] text-emerald-500"></i> Sinkronisasi Langsung
            </div>
        </div>
    </div>
    
    {{-- Available Devices Table (Auto-refresh) --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-emerald-50 via-teal-50/30 to-white dark:from-emerald-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl flex items-center justify-center text-white shadow-md shadow-emerald-500/20">
                    <i class="fas fa-wifi text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">Perangkat Online - Siap Diklaim</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Data terupdate secara real-time</p>
                </div>
            </div>
        </div>
        
        <!-- Search and Filter Bar (Siap Diklaim) -->
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 bg-slate-50/40 dark:bg-slate-800/50">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1 relative">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-slate-500 text-sm"></i>
                    <input type="text"
                           id="searchAvailable"
                           placeholder="Cari nama atau ID perangkat..."
                           class="w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                </div>
                
                <select id="filterAvailableType" class="px-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    <option value="">Semua Tipe IoT</option>
                    @foreach($iotTypes as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>

                <button id="resetAvailableBtn" class="px-3 py-2 text-gray-500 dark:text-slate-400 hover:text-primary dark:hover:text-sky-400 transition-all duration-200" title="Reset Filter">
                    <i class="fas fa-undo-alt"></i>
                </button>
            </div>
        </div>

        <div>
            <!-- Table for Desktop -->
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-slate-700/60" id="availableDevicesTable">
                    <thead class="bg-gray-50/80 dark:bg-slate-800/90 border-b border-gray-100 dark:border-slate-700/60">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">No</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Nama Perangkat</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Tipe IoT</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Ping Terakhir</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800" id="availableDevicesBody">
                        <tr>
                            <td colspan="6" class="text-center py-12">
                                <div class="flex justify-center">
                                    <svg class="animate-spin h-8 w-8 text-primary dark:text-secondary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                </div>
                                <p class="text-gray-500 dark:text-slate-400 mt-2 font-medium text-sm">Memuat data...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Card View for Mobile -->
            <div class="md:hidden divide-y divide-gray-100 dark:divide-slate-700/60" id="availableDevicesMobileContainer">
                <div class="text-center py-8">
                    <p class="text-gray-500 dark:text-slate-400 font-medium text-sm">Memuat data...</p>
                </div>
            </div>
        </div>
    </div>
    
    {{-- Claimed Devices Table (Auto-refresh & Pagination) --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700/60 overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-gradient-to-r from-slate-50/50 via-white to-white dark:from-slate-800/80 dark:via-slate-800 dark:to-slate-800">
            <div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-slate-100">Perangkat Sudah Diklaim</h2>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Perangkat yang telah memiliki pemilik terverifikasi</p>
            </div>
        </div>
        
        <!-- Search and Filter Bar (Diklaim) -->
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 bg-slate-50/40 dark:bg-slate-800/50">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1 relative">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-slate-500 text-sm"></i>
                    <input type="text"
                           id="searchClaimed"
                           placeholder="Cari nama, ID perangkat, atau klien..."
                           class="w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                </div>
                
                <select id="filterClaimedType" class="px-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    <option value="">Semua Tipe IoT</option>
                    @foreach($iotTypes as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>

                <button id="resetClaimedBtn" class="px-3 py-2 text-gray-500 dark:text-slate-400 hover:text-primary dark:hover:text-sky-400 transition-all duration-200" title="Reset Filter">
                    <i class="fas fa-undo-alt"></i>
                </button>
            </div>
        </div>
        
        <div>
            <!-- Table for Desktop -->
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-slate-700/60" id="claimedDevicesTable">
                    <thead class="bg-gray-50 dark:bg-slate-800/90 border-b border-gray-100 dark:border-slate-700/60">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">No</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Nama Perangkat</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Tipe IoT</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Klien</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800" id="claimedDevicesBody">
                        <tr>
                            <td colspan="6" class="text-center py-12">
                                <div class="flex justify-center">
                                    <svg class="animate-spin h-8 w-8 text-primary dark:text-secondary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                </div>
                                <p class="text-gray-500 dark:text-slate-400 mt-2 font-medium text-sm">Memuat data...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Card View for Mobile -->
            <div class="md:hidden divide-y divide-gray-100 dark:divide-slate-700/60" id="claimedDevicesMobileContainer">
                <div class="text-center py-8">
                    <p class="text-gray-500 dark:text-slate-400 font-medium text-sm">Memuat data...</p>
                </div>
            </div>
        </div>

        <!-- Pagination for Claimed Devices -->
        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/60 bg-slate-50/40 dark:bg-slate-800/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs" id="claimedPaginationContainer">
        </div>
    </div>
</div>

{{-- Modal Detail Perangkat --}}
<div id="deviceDetailModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen p-4 text-center sm:items-center sm:p-0">
        <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeDeviceDetailModal()"></div>
        
        <div class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-slate-800 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100 dark:border-slate-700">
            <!-- Header Modal -->
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-blue-50 via-indigo-50/30 to-white dark:from-indigo-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl flex items-center justify-center text-white shadow-md shadow-blue-500/20">
                        <i class="fas fa-microchip text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-slate-100">Detail Klaim Perangkat</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400" id="modalDetailSub">Informasi kepemilikan & sanding</p>
                    </div>
                </div>
                <button type="button" onclick="closeDeviceDetailModal()" class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-500 dark:text-slate-300 flex items-center justify-center transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <!-- Body Modal -->
            <div class="p-6 space-y-4">
                <!-- Section Perangkat -->
                <div class="p-4 bg-slate-50 dark:bg-slate-700/40 rounded-xl border border-gray-100 dark:border-slate-700/60 space-y-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-400 flex items-center gap-1.5">
                        <i class="fas fa-info-circle text-blue-500"></i> Informasi Perangkat
                    </p>
                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div>
                            <span class="text-xs text-gray-400 dark:text-slate-400 block">ID & Nama</span>
                            <span class="text-sm font-bold text-gray-800 dark:text-slate-100 font-mono" id="detailDeviceId">#</span>
                            <p class="text-sm font-semibold text-gray-800 dark:text-slate-100" id="detailDeviceName">-</p>
                        </div>
                        <div>
                            <span class="text-xs text-gray-400 dark:text-slate-400 block">Tipe IoT</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300 mt-1" id="detailIotType">-</span>
                        </div>
                    </div>
                </div>

                <!-- Section Pemilik / Klien -->
                <div class="p-4 bg-slate-50 dark:bg-slate-700/40 rounded-xl border border-gray-100 dark:border-slate-700/60 space-y-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-400 flex items-center gap-1.5">
                        <i class="fas fa-user-check text-emerald-500"></i> Pemilik / Klien
                    </p>
                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div>
                            <span class="text-xs text-gray-400 dark:text-slate-400 block">Nama Klien</span>
                            <p class="text-sm font-bold text-gray-800 dark:text-slate-100" id="detailClientName">-</p>
                            <p class="text-xs text-gray-500 dark:text-slate-400" id="detailClientEmail">-</p>
                        </div>
                        <div>
                            <span class="text-xs text-gray-400 dark:text-slate-400 block">RMU / Perusahaan</span>
                            <p class="text-sm font-semibold text-gray-800 dark:text-slate-100" id="detailRmuName">-</p>
                        </div>
                    </div>
                </div>

                <!-- Section Sanding & Riwayat Pengeringan -->
                <div class="p-4 bg-slate-50 dark:bg-slate-700/40 rounded-xl border border-gray-100 dark:border-slate-700/60 space-y-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-400 flex items-center gap-1.5">
                        <i class="fas fa-fire text-amber-500"></i> Status Sanding & Pengeringan
                    </p>
                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div>
                            <span class="text-xs text-gray-400 dark:text-slate-400 block">Bed Dryer</span>
                            <p class="text-sm font-bold text-gray-800 dark:text-slate-100 flex items-center gap-1" id="detailBedDryer">
                                -
                            </p>
                            <span class="text-xs text-gray-500 dark:text-slate-400" id="detailWarehouse">-</span>
                        </div>
                        <div>
                            <span class="text-xs text-gray-400 dark:text-slate-400 block">Total Pengeringan</span>
                            <div class="mt-1">
                                <span class="inline-flex items-center px-3 py-1 bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 rounded-full text-xs font-bold gap-1" id="detailDryingCount">
                                    <i class="fas fa-sync-alt text-[10px]"></i> 0x Selesai
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="bg-gray-50 dark:bg-slate-700/40 px-6 py-3 sm:flex sm:flex-row-reverse border-t border-gray-100 dark:border-slate-700/60">
                <button type="button" onclick="closeDeviceDetailModal()" class="w-full sm:w-auto inline-flex justify-center rounded-xl bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 px-4 py-2 text-xs font-semibold text-gray-700 dark:text-slate-200 transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://js.pusher.com/7.2/pusher.min.js"></script>
<script>
    let pollingInterval = null;
    let currentRequestId = null;
    let autoRefreshInterval = null;
    let pusherClient = null;
    
    let allAvailableDevices = [];
    let allClaimedDevices = [];

    // Pagination for Claimed Devices
    let claimedCurrentPage = 1;
    let claimedPerPage = 10;
    let filteredClaimedDevices = [];
    
    // ==================== AUTO-REFRESH DATA REAL-TIME ====================
    
    function refreshDevicesData() {
        fetch('{{ route("iot.admin.device-claim.data") }}', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStats(data.stats);
                allAvailableDevices = data.available_devices || [];
                allClaimedDevices = data.claimed_devices || [];
                applyFiltersAvailable();
                applyFiltersClaimed(false);
                animateRefreshIcon();
            }
        })
        .catch(error => {
            console.error('Error fetching data:', error);
        });
    }

    function setupPusherListener() {
        const pusherKey = '{{ env('PUSHER_APP_KEY') }}';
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

                const channel = pusherClient.subscribe('admin.device-claims');
                const handleUpdate = () => refreshDevicesData();
                channel.bind('device.claims.updated', handleUpdate);
                channel.bind('.device.claims.updated', handleUpdate);
                channel.bind('App\\Events\\DeviceClaimListUpdated', handleUpdate);
                return;
            } catch (e) {
                console.error('Pusher setup error in device claims index:', e);
            }
        }

        if (window.Echo) {
            window.Echo.channel('admin.device-claims')
                .listen('.device.claims.updated', function() {
                    refreshDevicesData();
                });
        }
    }

    function applyFiltersAvailable() {
        const searchQuery = (document.getElementById('searchAvailable')?.value || '').toLowerCase().trim();
        const typeFilter = document.getElementById('filterAvailableType')?.value || '';

        const filtered = allAvailableDevices.filter(device => {
            const matchesSearch = !searchQuery || 
                String(device.device_name || '').toLowerCase().includes(searchQuery) ||
                String(device.id || '').toLowerCase().includes(searchQuery);
            const matchesType = !typeFilter || String(device.iot_type_id) === String(typeFilter);
            return matchesSearch && matchesType;
        });

        updateAvailableDevicesTable(filtered);
    }

    function applyFiltersClaimed(resetPage = false) {
        if (resetPage) {
            claimedCurrentPage = 1;
        }

        const searchQuery = (document.getElementById('searchClaimed')?.value || '').toLowerCase().trim();
        const typeFilter = document.getElementById('filterClaimedType')?.value || '';

        filteredClaimedDevices = allClaimedDevices.filter(device => {
            const matchesSearch = !searchQuery || 
                String(device.device_name || '').toLowerCase().includes(searchQuery) ||
                String(device.id || '').toLowerCase().includes(searchQuery) ||
                String(device.client_name || '').toLowerCase().includes(searchQuery) ||
                String(device.rmu_name || '').toLowerCase().includes(searchQuery);
            const matchesType = !typeFilter || String(device.iot_type_id) === String(typeFilter);
            return matchesSearch && matchesType;
        });

        updateClaimedDevicesTable();
    }

    function changeClaimedPage(newPage) {
        claimedCurrentPage = newPage;
        updateClaimedDevicesTable();
    }
    
    function updateStats(stats) {
        if (!stats) return;
        const totalClaimedEl = document.getElementById('stat-total-claimed');
        const sprTotalEl = document.getElementById('stat-spr-total');
        const sprOnlineEl = document.getElementById('stat-spr-online');
        const sprClaimedEl = document.getElementById('stat-spr-claimed');
        const sphaTotalEl = document.getElementById('stat-spha-total');
        const sphaOnlineEl = document.getElementById('stat-spha-online');
        const sphaClaimedEl = document.getElementById('stat-spha-claimed');
        const lastUpdatedEl = document.getElementById('lastUpdated');
        
        if (totalClaimedEl && stats.total_claimed !== undefined) animateNumber(totalClaimedEl, stats.total_claimed);
        if (sprTotalEl && stats.spr_total !== undefined) animateNumber(sprTotalEl, stats.spr_total);
        if (sprOnlineEl && stats.spr_online !== undefined) animateNumber(sprOnlineEl, stats.spr_online);
        if (sprClaimedEl && stats.spr_claimed !== undefined) animateNumber(sprClaimedEl, stats.spr_claimed);
        if (sphaTotalEl && stats.spha_total !== undefined) animateNumber(sphaTotalEl, stats.spha_total);
        if (sphaOnlineEl && stats.spha_online !== undefined) animateNumber(sphaOnlineEl, stats.spha_online);
        if (sphaClaimedEl && stats.spha_claimed !== undefined) animateNumber(sphaClaimedEl, stats.spha_claimed);
        if (lastUpdatedEl && stats.last_updated) lastUpdatedEl.textContent = stats.last_updated;
    }
    
    function animateNumber(element, newValue) {
        const oldValue = parseInt(element.textContent) || 0;
        if (oldValue === newValue) return;
        
        const duration = 300;
        const steps = 20;
        const increment = (newValue - oldValue) / steps;
        let currentStep = 0;
        
        const timer = setInterval(() => {
            currentStep++;
            const currentValue = Math.round(oldValue + (increment * currentStep));
            element.textContent = currentValue;
            
            if (currentStep >= steps) {
                element.textContent = newValue;
                clearInterval(timer);
            }
        }, duration / steps);
    }
    
    function animateRefreshIcon() {
        const icon = document.getElementById('refreshIcon');
        if (icon) {
            icon.classList.add('fa-spin');
            setTimeout(() => {
                icon.classList.remove('fa-spin');
            }, 500);
        }
    }
    
    function updateAvailableDevicesTable(devices) {
        const tbody = document.getElementById('availableDevicesBody');
        const mobileContainer = document.getElementById('availableDevicesMobileContainer');
        if (!tbody && !mobileContainer) return;
        
        if (!devices || devices.length === 0) {
            const emptyHtml = `
                <div class="p-8 text-center">
                    <i class="fas fa-check-circle text-emerald-500/40 text-4xl mb-3"></i>
                    <p class="text-gray-600 dark:text-slate-300 font-semibold text-sm">Tidak ada perangkat online yang sesuai</p>
                </div>
            `;
            if (tbody) tbody.innerHTML = `<tr><td colspan="6">${emptyHtml}</td></tr>`;
            if (mobileContainer) mobileContainer.innerHTML = emptyHtml;
            return;
        }
        
        // Desktop Table Rows
        if (tbody) {
            tbody.innerHTML = devices.map((device, index) => `
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors border-b border-gray-100 dark:border-slate-700/60">
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-600 dark:text-slate-300">
                        ${index + 1}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-slate-300">
                        <div class="flex items-center space-x-2">
                            <div class="w-6 h-6 bg-primary/10 dark:bg-primary/20 rounded-lg flex items-center justify-center">
                                <span class="text-xs font-bold text-primary dark:text-secondary">#</span>
                            </div>
                            <span class="text-sm font-mono text-gray-600 dark:text-slate-300">${device.id}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                                <i class="fas fa-microchip text-primary dark:text-secondary text-sm"></i>
                            </div>
                            <span class="font-bold text-gray-800 dark:text-slate-100 text-sm">${escapeHtml(device.device_name)}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2.5 py-1 bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-300 rounded-full text-xs font-semibold">${escapeHtml(device.iot_type)}</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500 dark:text-slate-400 font-mono">
                        ${escapeHtml(device.last_ping_at)}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        <a href="{{ route('iot.admin.device-claim.create') }}?device_id=${device.id}" 
                           class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg transition-all duration-200 text-xs font-semibold">
                            <i class="fas fa-handshake mr-1.5"></i> Klaim Perangkat
                        </a>
                    </td>
                </tr>
            `).join('');
        }

        // Mobile Cards
        if (mobileContainer) {
            mobileContainer.innerHTML = devices.map(device => `
                <div class="p-4 hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors border-b border-gray-100 dark:border-slate-700/60">
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                                <i class="fas fa-microchip text-primary dark:text-secondary text-base"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800 dark:text-slate-100 text-sm">${escapeHtml(device.device_name)}</h4>
                                <p class="text-xs text-gray-500 dark:text-slate-400 font-mono">ID: #${device.id}</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-300 rounded-full text-xs font-semibold">${escapeHtml(device.iot_type)}</span>
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-gray-100 dark:border-slate-700/60 text-xs">
                        <span class="text-gray-500 dark:text-slate-400 font-mono"><i class="fas fa-clock text-[10px] mr-1"></i>${escapeHtml(device.last_ping_at)}</span>
                        <a href="{{ route('iot.admin.device-claim.create') }}?device_id=${device.id}" class="inline-flex items-center px-3.5 py-1.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl text-xs font-semibold">
                            <i class="fas fa-handshake mr-1.5"></i> Klaim
                        </a>
                    </div>
                </div>
            `).join('');
        }
    }
    
    function updateClaimedDevicesTable() {
        const tbody = document.getElementById('claimedDevicesBody');
        const mobileContainer = document.getElementById('claimedDevicesMobileContainer');
        const paginationContainer = document.getElementById('claimedPaginationContainer');
        if (!tbody && !mobileContainer) return;
        
        const devices = filteredClaimedDevices;

        if (!devices || devices.length === 0) {
            const emptyHtml = `
                <div class="p-8 text-center">
                    <i class="fas fa-info-circle text-blue-500/40 text-4xl mb-3"></i>
                    <p class="text-gray-600 dark:text-slate-300 font-semibold text-sm">Tidak ada perangkat diklaim yang sesuai</p>
                </div>
            `;
            if (tbody) tbody.innerHTML = `<tr><td colspan="6">${emptyHtml}</td></tr>`;
            if (mobileContainer) mobileContainer.innerHTML = emptyHtml;
            if (paginationContainer) paginationContainer.innerHTML = '';
            return;
        }

        const totalItems = devices.length;
        const totalPages = Math.ceil(totalItems / claimedPerPage) || 1;
        if (claimedCurrentPage > totalPages) claimedCurrentPage = totalPages;
        if (claimedCurrentPage < 1) claimedCurrentPage = 1;

        const startIndex = (claimedCurrentPage - 1) * claimedPerPage;
        const endIndex = Math.min(startIndex + claimedPerPage, totalItems);
        const pageDevices = devices.slice(startIndex, endIndex);
        
        // Desktop Table Rows
        if (tbody) {
            tbody.innerHTML = pageDevices.map((device, index) => {
                let iconClass = 'fa-microchip';
                let iconColor = 'text-primary dark:text-secondary';
                if (device.iot_type_id == 1) {
                    iconClass = 'fa-pen-fancy';
                    iconColor = 'text-purple-600 dark:text-purple-400';
                } else if (device.iot_type_id == 2) {
                    iconClass = 'fa-fire';
                    iconColor = 'text-orange-600 dark:text-orange-400';
                }

                return `
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors border-b border-gray-100 dark:border-slate-700/60">
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-600 dark:text-slate-300">
                        ${startIndex + index + 1}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-slate-300">
                        <div class="flex items-center space-x-2">
                            <div class="w-6 h-6 bg-primary/10 dark:bg-primary/20 rounded-lg flex items-center justify-center">
                                <span class="text-xs font-bold text-primary dark:text-secondary">#</span>
                            </div>
                            <span class="text-sm font-mono text-gray-600 dark:text-slate-300">${device.id}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-primary/10 to-secondary/10 dark:from-indigo-950/60 dark:to-sky-950/60 rounded-xl flex items-center justify-center">
                                <i class="fas ${iconClass} ${iconColor} text-sm"></i>
                            </div>
                            <div>
                                <span class="font-bold text-gray-800 dark:text-slate-100 text-sm">${escapeHtml(device.device_name)}</span>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="text-sm font-medium text-gray-700 dark:text-slate-200">${escapeHtml(device.iot_type)}</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div>
                            <p class="font-bold text-gray-800 dark:text-slate-100 text-sm">${escapeHtml(device.client_name)}</p>
                            <p class="text-xs text-gray-500 dark:text-slate-400">${escapeHtml(device.rmu_name)}</p>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        <button onclick="showDeviceDetail(${device.id})" 
                                class="inline-flex items-center px-3 py-1.5 bg-blue-50 dark:bg-blue-950/60 hover:bg-blue-100 dark:hover:bg-blue-900/80 text-blue-600 dark:text-blue-400 rounded-xl transition-colors text-xs font-semibold border border-blue-200/60 dark:border-blue-800/60 gap-1.5">
                            <i class="fas fa-eye text-[11px]"></i> Detail
                        </button>
                    </td>
                </tr>
                `;
            }).join('');
        }

        // Mobile Cards
        if (mobileContainer) {
            mobileContainer.innerHTML = pageDevices.map(device => {
                let iconClass = 'fa-microchip';
                let iconColor = 'text-primary dark:text-secondary';
                if (device.iot_type_id == 1) {
                    iconClass = 'fa-pen-fancy';
                    iconColor = 'text-purple-600 dark:text-purple-400';
                } else if (device.iot_type_id == 2) {
                    iconClass = 'fa-fire';
                    iconColor = 'text-orange-600 dark:text-orange-400';
                }

                return `
                <div class="p-4 hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors border-b border-gray-100 dark:border-slate-700/60">
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-primary/10 to-secondary/10 dark:from-indigo-950/60 dark:to-sky-950/60 rounded-xl flex items-center justify-center">
                                <i class="fas ${iconClass} ${iconColor} text-sm"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800 dark:text-slate-100 text-sm">${escapeHtml(device.device_name)}</h4>
                                <p class="text-xs text-gray-500 dark:text-slate-400 font-mono">ID: #${device.id}</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 bg-blue-50 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 rounded-full text-xs font-semibold">${escapeHtml(device.iot_type)}</span>
                    </div>
                    <div class="space-y-1 text-xs text-gray-600 dark:text-slate-300 mb-3 bg-slate-50 dark:bg-slate-700/40 p-2.5 rounded-xl border border-gray-100 dark:border-slate-700/60">
                        <div class="flex justify-between">
                            <span class="text-gray-400 font-medium">Klien:</span>
                            <span class="font-bold text-gray-800 dark:text-slate-100">${escapeHtml(device.client_name)}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400 font-medium">RMU:</span>
                            <span>${escapeHtml(device.rmu_name)}</span>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-gray-100 dark:border-slate-700/60">
                        <button onclick="showDeviceDetail(${device.id})" class="w-full inline-flex items-center justify-center px-3 py-2 bg-blue-50 dark:bg-blue-950/60 hover:bg-blue-100 dark:hover:bg-blue-900/80 text-blue-600 dark:text-blue-400 rounded-xl text-xs font-semibold border border-blue-200/60 dark:border-blue-800/60 gap-1.5">
                            <i class="fas fa-eye text-[11px]"></i> Detail Perangkat
                        </button>
                    </div>
                </div>
                `;
            }).join('');
        }

        // Pagination UI
        if (paginationContainer) {
            let pageBtns = '';
            for (let i = 1; i <= totalPages; i++) {
                const isActive = i === claimedCurrentPage;
                pageBtns += `
                    <button onclick="changeClaimedPage(${i})" 
                            class="w-8 h-8 rounded-lg text-xs font-semibold transition-all ${
                                isActive 
                                ? 'bg-primary dark:bg-indigo-600 text-white shadow-sm' 
                                : 'bg-white dark:bg-slate-700 text-gray-700 dark:text-slate-200 hover:bg-gray-100 dark:hover:bg-slate-600 border border-gray-200 dark:border-slate-600'
                            }">
                        ${i}
                    </button>
                `;
            }

            paginationContainer.innerHTML = `
                <div class="text-gray-500 dark:text-slate-400 font-medium">
                    Menampilkan <span class="font-bold text-gray-800 dark:text-slate-200">${startIndex + 1}</span> - <span class="font-bold text-gray-800 dark:text-slate-200">${endIndex}</span> dari <span class="font-bold text-gray-800 dark:text-slate-200">${totalItems}</span> perangkat diklaim
                </div>
                <div class="flex items-center space-x-1">
                    <button onclick="changeClaimedPage(${claimedCurrentPage - 1})" 
                            ${claimedCurrentPage === 1 ? 'disabled' : ''}
                            class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-gray-700 dark:text-slate-200 hover:bg-gray-100 dark:hover:bg-slate-600 disabled:opacity-40 disabled:cursor-not-allowed transition-all">
                        <i class="fas fa-chevron-left text-[10px] mr-1"></i> Prev
                    </button>
                    <div class="flex items-center space-x-1 px-1">
                        ${pageBtns}
                    </div>
                    <button onclick="changeClaimedPage(${claimedCurrentPage + 1})" 
                            ${claimedCurrentPage === totalPages ? 'disabled' : ''}
                            class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-gray-700 dark:text-slate-200 hover:bg-gray-100 dark:hover:bg-slate-600 disabled:opacity-40 disabled:cursor-not-allowed transition-all">
                        Next <i class="fas fa-chevron-right text-[10px] ml-1"></i>
                    </button>
                </div>
            `;
        }
    }

    function showDeviceDetail(deviceId) {
        const device = allClaimedDevices.find(d => d.id == deviceId);
        if (!device) return;

        document.getElementById('detailDeviceId').textContent = '#' + device.id;
        document.getElementById('detailDeviceName').textContent = device.device_name || '-';
        document.getElementById('detailIotType').textContent = device.iot_type || '-';
        document.getElementById('detailClientName').textContent = device.client_name || '-';
        document.getElementById('detailClientEmail').textContent = device.client_email || '-';
        document.getElementById('detailRmuName').textContent = device.rmu_name || '-';

        const bedDryerEl = document.getElementById('detailBedDryer');
        if (device.has_pairing && device.bed_dryer_name !== 'Belum Di-sanding') {
            bedDryerEl.innerHTML = `<i class="fas fa-check-circle text-emerald-500 text-xs"></i> ${escapeHtml(device.bed_dryer_name)}`;
        } else {
            bedDryerEl.innerHTML = `<i class="fas fa-times-circle text-rose-400 text-xs"></i> Belum Di-sanding`;
        }

        document.getElementById('detailWarehouse').textContent = device.warehouse_name !== '-' ? 'Gudang: ' + device.warehouse_name : 'Belum Terhubung Gudang';
        
        const dryingCountEl = document.getElementById('detailDryingCount');
        dryingCountEl.innerHTML = `<i class="fas fa-sync-alt text-[10px]"></i> ${device.drying_count}x Selesai`;

        const modal = document.getElementById('deviceDetailModal');
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeDeviceDetailModal() {
        const modal = document.getElementById('deviceDetailModal');
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }
    
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // ==================== INITIALIZATION & EVENT LISTENERS ====================
    
    document.addEventListener('DOMContentLoaded', function() {
        // Event Listeners Filter & Search Available
        document.getElementById('searchAvailable')?.addEventListener('input', applyFiltersAvailable);
        document.getElementById('filterAvailableType')?.addEventListener('change', applyFiltersAvailable);
        document.getElementById('resetAvailableBtn')?.addEventListener('click', () => {
            if (document.getElementById('searchAvailable')) document.getElementById('searchAvailable').value = '';
            if (document.getElementById('filterAvailableType')) document.getElementById('filterAvailableType').value = '';
            applyFiltersAvailable();
        });

        // Event Listeners Filter & Search Claimed
        document.getElementById('searchClaimed')?.addEventListener('input', () => applyFiltersClaimed(true));
        document.getElementById('filterClaimedType')?.addEventListener('change', () => applyFiltersClaimed(true));
        document.getElementById('resetClaimedBtn')?.addEventListener('click', () => {
            if (document.getElementById('searchClaimed')) document.getElementById('searchClaimed').value = '';
            if (document.getElementById('filterClaimedType')) document.getElementById('filterClaimedType').value = '';
            applyFiltersClaimed(true);
        });

        // Initial load
        refreshDevicesData();
        setupPusherListener();

        // Hybrid auto-polling fallback every 5s
        autoRefreshInterval = setInterval(() => {
            refreshDevicesData();
        }, 5000);
    });
</script>
@endpush
@endsection