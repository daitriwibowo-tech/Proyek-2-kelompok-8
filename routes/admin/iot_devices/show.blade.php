@extends('iot.admin.layouts.app')

@section('title', 'Detail Perangkat IoT')
@section('header', 'Detail Perangkat IoT')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Breadcrumb -->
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
        <span class="text-gray-900 dark:text-slate-100 font-semibold">Detail Perangkat</span>
    </nav>

    <!-- Main Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-blue-50 via-indigo-50/30 to-white dark:from-indigo-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-br from-primary to-secondary rounded-2xl flex items-center justify-center text-white shadow-md shadow-primary/20">
                    <i class="fas fa-microchip text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">{{ $iotDevice->device_name }}</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">ID: #{{ $iotDevice->id }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @if(!$iotDevice->isClaimed())
                    <a href="{{ route('iot.admin.iot_devices.edit', $iotDevice) }}" 
                       class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5 shadow-sm">
                        <i class="fas fa-edit text-[11px]"></i>
                        <span>Edit</span>
                    </a>
                @endif
                {{-- <a href="{{ route('iot.admin.iot_devices.index') }}" 
                   class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                    <i class="fas fa-arrow-left text-[11px]"></i>
                    <span>Kembali</span>
                </a> --}}
            </div>
        </div>

        <!-- Content -->
        <div class="p-6 md:p-8 space-y-6">
            <!-- Status Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-gray-400 dark:text-slate-400 uppercase tracking-wider">Status Perangkat</span>
                        <i class="fas fa-chart-line text-gray-400 dark:text-slate-500"></i>
                    </div>
                    <div class="flex items-center">
                        @if($iotDevice->isOnline() || $iotDevice->status === \App\Models\IotDevice::STATUS_ON)
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-teal-100 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300">
                                <i class="fas fa-circle text-[6px] mr-1 text-teal-400 animate-pulse"></i> Online
                            </span>
                        @elseif($iotDevice->status === \App\Models\IotDevice::STATUS_CLAIMED)
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300">
                                <i class="fas fa-user-check mr-1 text-blue-500"></i> Diklaim
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-700/60 text-slate-600 dark:text-slate-300">
                                <i class="fas fa-power-off text-[9px] mr-1 text-slate-400"></i> Offline
                            </span>
                        @endif
                    </div>
                </div>

                <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-gray-400 dark:text-slate-400 uppercase tracking-wider">Status Koneksi</span>
                        <i class="fas fa-wifi text-gray-400 dark:text-slate-500"></i>
                    </div>
                    <div>
                        @if($iotDevice->isOnline())
                            <span class="inline-flex items-center text-emerald-600 dark:text-emerald-400 font-bold text-sm">
                                <i class="fas fa-circle text-[8px] mr-2 animate-pulse"></i> Online
                            </span>
                            <p class="text-xs text-gray-400 dark:text-slate-400 mt-1 font-mono">
                                Ping terakhir: {{ $iotDevice->last_ping_at ? $iotDevice->last_ping_at->diffForHumans() : '-' }}
                            </p>
                        @else
                            <span class="inline-flex items-center text-gray-500 dark:text-slate-400 font-bold text-sm">
                                <i class="fas fa-circle text-[8px] mr-2 text-gray-400 dark:text-slate-500"></i> Offline
                            </span>
                            @if($iotDevice->last_ping_at)
                                <p class="text-xs text-gray-400 dark:text-slate-400 mt-1 font-mono">
                                    Ping terakhir: {{ $iotDevice->last_ping_at->diffForHumans() }}
                                </p>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-gray-400 dark:text-slate-400 uppercase tracking-wider">Kepemilikan</span>
                        <i class="fas fa-user text-gray-400 dark:text-slate-500"></i>
                    </div>
                    @if($iotDevice->iotPartner && $iotDevice->iotPartner->client)
                        <div class="flex items-center space-x-2">
                            <div class="w-8 h-8 bg-primary/10 dark:bg-primary/20 rounded-full flex items-center justify-center">
                                <i class="fas fa-user-check text-primary dark:text-secondary text-sm"></i>
                            </div>
                            <div>
                                <p class="font-bold text-gray-800 dark:text-slate-100 text-sm">{{ $iotDevice->iotPartner->client->user->name ?? '-' }}</p>
                                <p class="text-xs text-gray-400 dark:text-slate-400">{{ $iotDevice->iotPartner->client->user->email ?? '-' }}</p>
                            </div>
                        </div>
                    @else
                        <p class="text-xs text-gray-400 dark:text-slate-500 font-medium italic mt-1">
                            <i class="fas fa-clock mr-1"></i> Belum Dimiliki
                        </p>
                    @endif
                </div>
            </div>

            <!-- Detail Information -->
            <div class="space-y-3">
                <h3 class="text-sm font-bold text-gray-900 dark:text-slate-100 uppercase tracking-wider flex items-center gap-2 border-b border-gray-100 dark:border-slate-700/60 pb-2">
                    <i class="fas fa-info-circle text-primary dark:text-secondary text-base"></i>
                    <span>Informasi Detail</span>
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60">
                        <label class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Tipe IoT</label>
                        <p class="text-gray-800 dark:text-slate-100 font-bold text-sm mt-1">{{ $iotDevice->iotType->name ?? '-' }}</p>
                    </div>

                    <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60">
                        <label class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Dibuat Pada</label>
                        <p class="text-gray-800 dark:text-slate-100 font-bold text-sm mt-1">{{ $iotDevice->created_at ? $iotDevice->created_at->format('d/m/Y H:i') : '-' }}</p>
                    </div>

                    <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60">
                        <label class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Terakhir Diupdate</label>
                        <p class="text-gray-800 dark:text-slate-100 font-bold text-sm mt-1">{{ $iotDevice->updated_at ? $iotDevice->updated_at->format('d/m/Y H:i') : '-' }}</p>
                    </div>

                    <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60">
                        <label class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Ping Terakhir</label>
                        <p class="text-gray-800 dark:text-slate-100 font-bold text-sm mt-1">
                            {{ $iotDevice->last_ping_at ? $iotDevice->last_ping_at->format('d/m/Y H:i:s') : 'Belum pernah ping' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Claim History -->
            @if($iotDevice->claimRequests && $iotDevice->claimRequests->count() > 0)
            <div class="space-y-3 pt-2">
                <h3 class="text-sm font-bold text-gray-900 dark:text-slate-100 uppercase tracking-wider flex items-center gap-2 border-b border-gray-100 dark:border-slate-700/60 pb-2">
                    <i class="fas fa-history text-primary dark:text-secondary text-base"></i>
                    <span>Riwayat Klaim</span>
                </h3>
                <div class="space-y-2">
                    @foreach($iotDevice->claimRequests as $request)
                    <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl p-3.5 border border-gray-100 dark:border-slate-700/60">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-semibold text-gray-800 dark:text-slate-100 flex items-center gap-1.5">
                                    <i class="fas fa-user text-xs text-primary dark:text-secondary"></i> {{ $request->client->user->name ?? '-' }}
                                </p>
                                <p class="text-xs text-gray-400 dark:text-slate-400 mt-1 font-mono">
                                    <i class="far fa-calendar-alt mr-1"></i> {{ $request->created_at->format('d/m/Y H:i') }}
                                </p>
                            </div>
                            <div>
                                @if($request->status === 'approved')
                                    <span class="px-2.5 py-1 bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 rounded-full text-xs font-semibold">
                                        <i class="fas fa-check"></i> Disetujui
                                    </span>
                                @elseif($request->status === 'pending')
                                    <span class="px-2.5 py-1 bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 rounded-full text-xs font-semibold">
                                        <i class="fas fa-clock"></i> Pending
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 rounded-full text-xs font-semibold">
                                        <i class="fas fa-times"></i> Ditolak
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection