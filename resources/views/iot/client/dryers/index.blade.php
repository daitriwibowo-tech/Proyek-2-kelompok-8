@extends('iot.client.layouts.app')

@section('title', 'Manajemen Pengeringan')
@section('header', 'Manajemen Pengeringan')

@push('styles')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
@endpush

@section('content')
<div class="space-y-6">
    {{-- Header Actions & Title --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-900 tracking-tight">Proses Pengeringan Saya</h2>
            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Pantau, filter, dan kelola seluruh siklus operasi pengeringan gabah Anda</p>
        </div>
        <a href="{{ route('iot.client.dryers.create') }}"
           class="inline-flex items-center justify-center px-4 py-2.5 bg-gradient-to-r from-[#46863C] to-[#214019] text-white rounded-xl hover:shadow-lg transition-all duration-200 shadow-sm font-semibold text-sm gap-2 shrink-0">
            <span class="material-symbols-outlined text-lg text-[#F6C430]">add_circle</span>
            Mulai Pengeringan Baru
        </a>
    </div>

    {{-- Stats Cards dengan Desain Modern --}}
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total Proses Card -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-primary/5 rounded-full blur-xl group-hover:bg-primary/10 transition-all"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Total Pengeringan</p>
                    <h3 class="text-2xl font-bold text-gray-900">{{ number_format($totalCount ?? 0) }}</h3>
                    <span class="inline-flex items-center gap-1 text-[11px] font-medium text-primary mt-1">
                        <span class="material-symbols-outlined text-xs">analytics</span> Total Operasi
                    </span>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-2xl">dataset</span>
                </div>
            </div>
        </div>

        <!-- Berlangsung Card -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-blue-500/5 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1">Sedang Berlangsung</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-blue-700">{{ number_format($ongoingCount ?? 0) }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-blue-600 mt-0.5 sm:mt-1">
                        <span class="material-symbols-outlined text-xs animate-spin">sync</span> Proses Aktif
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <span class="material-symbols-outlined text-xl sm:text-2xl">local_fire_department</span>
                </div>
            </div>
        </div>

        <!-- Perlu Finalisasi Card -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-amber-500/5 rounded-full blur-xl group-hover:bg-amber-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1">Perlu Finalisasi</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-amber-700">{{ number_format($finalizationCount ?? 0) }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-amber-600 mt-0.5 sm:mt-1">
                        <span class="material-symbols-outlined text-xs">edit_note</span> Input Berat Akhir
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <span class="material-symbols-outlined text-xl sm:text-2xl">pending_actions</span>
                </div>
            </div>
        </div>

        <!-- Selesai Card -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-emerald-500/5 rounded-full blur-xl group-hover:bg-emerald-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1">Selesai</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-emerald-700">{{ number_format($completeCount ?? 0) }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-emerald-600 mt-0.5 sm:mt-1">
                        <span class="material-symbols-outlined text-xs">task_alt</span> Selesai Pengeringan
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <span class="material-symbols-outlined text-xl sm:text-2xl">check_circle</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Bar Multi-Level & Search --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5">
        <form method="GET" action="{{ route('iot.client.dryers.index') }}" id="filterForm" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <!-- Search Input -->
                <div class="relative">
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Cari Pengeringan</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-lg pointer-events-none">search</span>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari beras, gudang..."
                               class="pl-9 pr-4 py-2.5 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs sm:text-sm w-full bg-gray-50/50 focus:bg-white transition-all">
                    </div>
                </div>

                <!-- Filter Alamat -->
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Pilih Alamat</label>
                    <select name="address_id" id="addressSelect"
                            class="w-full py-2.5 px-3 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs sm:text-sm bg-gray-50/50 focus:bg-white transition-all">
                        <option value="">Semua Alamat</option>
                        @foreach($addresses as $address)
                            <option value="{{ $address->id }}" {{ request('address_id') == $address->id ? 'selected' : '' }}>
                                {{ $address->label ?? 'Alamat' }} ({{ $address->city_name ?? $address->district_name ?? 'Lokasi' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Gudang -->
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Pilih Gudang</label>
                    <select name="warehouse_id" id="warehouseSelect"
                            class="w-full py-2.5 px-3 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs sm:text-sm bg-gray-50/50 focus:bg-white transition-all">
                        <option value="">Semua Gudang</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" data-address-id="{{ $warehouse->address_id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Bed Dryer -->
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Pilih Bed Dryer</label>
                    <select name="bed_dryer_id" id="bedDryerSelect"
                            class="w-full py-2.5 px-3 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs sm:text-sm bg-gray-50/50 focus:bg-white transition-all">
                        <option value="">Semua Bed Dryer</option>
                        @foreach($bedDryers as $bd)
                            <option value="{{ $bd->id }}" data-warehouse-id="{{ $bd->warehouse_id }}" {{ request('bed_dryer_id') == $bd->id ? 'selected' : '' }}>
                                {{ $bd->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-gray-100">
                <!-- Status Filter Pills -->
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-400 mr-2">Status:</span>
                    <input type="hidden" name="status" id="statusInput" value="{{ request('status', 'all') }}">
                    
                    <button type="button" class="status-btn px-3 py-1.5 rounded-lg text-xs font-medium transition-all {{ request('status', 'all') == 'all' ? 'bg-primary text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}" data-status="all">
                        Semua Status
                    </button>
                    <button type="button" class="status-btn px-3 py-1.5 rounded-lg text-xs font-medium transition-all {{ request('status') == 'on going' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}" data-status="on going">
                        <span class="material-symbols-outlined text-xs align-middle mr-1">local_fire_department</span>Berlangsung
                    </button>
                    <button type="button" class="status-btn px-3 py-1.5 rounded-lg text-xs font-medium transition-all {{ request('status') == 'on_finalization' ? 'bg-amber-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}" data-status="on_finalization">
                        <span class="material-symbols-outlined text-xs align-middle mr-1">pending_actions</span>Finalisasi
                    </button>
                    <button type="button" class="status-btn px-3 py-1.5 rounded-lg text-xs font-medium transition-all {{ request('status') == 'complete' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}" data-status="complete">
                        <span class="material-symbols-outlined text-xs align-middle mr-1">check_circle</span>Selesai
                    </button>
                </div>

                <!-- Submit & Reset Buttons -->
                <div class="flex items-center gap-2">
                    @if(request()->hasAny(['search', 'address_id', 'warehouse_id', 'bed_dryer_id', 'status']))
                        <a href="{{ route('iot.client.dryers.index') }}"
                           class="inline-flex items-center px-3 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50 rounded-xl transition-colors gap-1">
                            <span class="material-symbols-outlined text-base">filter_alt_off</span>
                            Reset Filter
                        </a>
                    @endif
                    <button type="submit"
                            class="inline-flex items-center px-4 py-2 bg-primary text-white text-xs sm:text-sm font-medium rounded-xl hover:bg-primary/90 transition-all gap-1.5 shadow-sm">
                        <span class="material-symbols-outlined text-base">filter_list</span>
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- Main Container Section --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gradient-to-r from-gray-50/50 to-white">
            <h3 class="font-bold text-gray-800 text-sm sm:text-base flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">table_chart</span>
                Daftar Seluruh Pengeringan
            </h3>
            <span class="text-xs text-gray-500 font-medium">
                Menampilkan {{ $dryers->firstItem() ?? 0 }} - {{ $dryers->lastItem() ?? 0 }} dari {{ $dryers->total() }} data
            </span>
        </div>

        @if($dryers->count() > 0)
            {{-- DESKTOP TABLE VIEW (hidden di mobile, tampil di md ke atas) --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-100 text-[11px] font-semibold uppercase tracking-wider text-gray-400">
                            <th class="py-3.5 px-5">Bed Dryer & Lokasi</th>
                            <th class="py-3.5 px-4">Jenis Butir</th>
                            <th class="py-3.5 px-4 text-center">Kelembapan (Moisture)</th>
                            <th class="py-3.5 px-4">Waktu Mulai</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs sm:text-sm">
                        @foreach($dryers as $dryer)
                            @php
                                $latestDetail = $dryer->dryerDetails->first();
                                $currentMoisture = $latestDetail?->moisture_avg;
                                $isOngoing = $dryer->status === \App\Models\Dryer::STATUS_ONGOING;
                                $isFinalization = $dryer->status === \App\Models\Dryer::STATUS_ON_FINALIZATION;
                                $isComplete = $dryer->status === \App\Models\Dryer::STATUS_COMPLETE;
                                
                                $formattedStartTime = $dryer->start_date 
                                    ? \Carbon\Carbon::parse($dryer->start_date)->format('d M Y') . ($dryer->start_time ? ' ' . \Carbon\Carbon::parse($dryer->start_time)->format('H:i') : '')
                                    : '-';
                            @endphp
                            <tr class="hover:bg-gray-50/70 transition-colors group">
                                <!-- Bed Dryer & Lokasi -->
                                <td class="py-4 px-5">
                                    <div class="flex items-start gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-gray-100 text-gray-600 flex items-center justify-center shrink-0 font-bold group-hover:bg-primary/10 group-hover:text-primary transition-colors">
                                            <span class="material-symbols-outlined text-xl">grain</span>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-bold text-gray-900 text-sm truncate">{{ $dryer->bedDryer->name ?? 'Bed Dryer #' . $dryer->bed_dryer_id }}</p>
                                            <p class="text-xs text-gray-500 flex items-center gap-1 mt-0.5 truncate">
                                                <span class="material-symbols-outlined text-xs text-gray-400">warehouse</span>
                                                {{ $dryer->bedDryer->warehouse->name ?? 'Gudang' }}
                                            </p>
                                            <p class="text-[11px] text-gray-400 truncate">
                                                {{ $dryer->bedDryer->warehouse->address->label ?? '' }} ({{ $dryer->bedDryer->warehouse->address->city_name ?? '' }})
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <!-- Jenis Butir -->
                                <td class="py-4 px-4">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse($dryer->grainTypes as $gt)
                                            <span class="inline-flex items-center px-2.5 py-1 bg-amber-50 text-amber-800 rounded-lg text-[11px] font-semibold border border-amber-200/50">
                                                {{ $gt->name }}
                                            </span>
                                        @empty
                                            <span class="text-gray-400 text-xs">-</span>
                                        @endforelse
                                    </div>
                                </td>

                                <!-- Kelembapan (Moisture) -->
                                <td class="py-4 px-4 text-center">
                                    <div class="inline-flex flex-col gap-1 text-xs items-start">
                                        <!-- Target -->
                                        <div class="flex items-center gap-1.5 bg-gray-50 px-2.5 py-1 rounded-lg border border-gray-200/80 w-full justify-between">
                                            <span class="text-gray-500 font-medium">Target:</span>
                                            <span class="font-bold text-gray-800">{{ number_format($dryer->target_moisture, 2) }}%</span>
                                        </div>
                                        <!-- Realtime / Result -->
                                        @if($isOngoing)
                                            <div class="flex items-center gap-1.5 bg-blue-50 px-2.5 py-1 rounded-lg border border-blue-200/80 w-full justify-between">
                                                <span class="text-blue-600 font-medium">Berlangsung:</span>
                                                <span class="font-bold text-blue-700 moisture-value-ongoing-{{ $dryer->id }}">
                                                    {{ $currentMoisture !== null ? number_format($currentMoisture, 2) . '%' : '-- %' }}
                                                </span>
                                            </div>
                                        @else
                                            <div class="flex items-center gap-1.5 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200/80 w-full justify-between">
                                                <span class="text-emerald-600 font-medium">Data selesai:</span>
                                                <span class="font-bold text-emerald-700">
                                                    {{ $currentMoisture !== null ? number_format($currentMoisture, 2) . '%' : '-- %' }}
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                <!-- Waktu Mulai & Durasi -->
                                <td class="py-4 px-4">
                                    <div>
                                        <p class="font-bold text-gray-800 text-xs">
                                            {{ $formattedStartTime }}
                                        </p>
                                        @if(!$isOngoing && $dryer->actual_duration)
                                            <p class="text-[11px] text-gray-500 mt-1">
                                                Total: {{ number_format($dryer->actual_duration) }} menit
                                            </p>
                                        @endif
                                    </div>
                                </td>

                                <!-- Status -->
                                <td class="py-4 px-4 text-center">
                                    @if($isOngoing)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                            <span class="w-2 h-2 rounded-full bg-blue-500 animate-ping"></span>
                                            Berlangsung
                                        </span>
                                    @elseif($isFinalization)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                            <span class="material-symbols-outlined text-xs">edit_note</span>
                                            Finalisasi
                                        </span>
                                    @elseif($isComplete)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="material-symbols-outlined text-xs">check_circle</span>
                                            Selesai
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                            {{ ucfirst($dryer->status) }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="py-4 px-5 text-right">
                                    <div class="inline-flex items-center gap-2 justify-end">
                                        @if($isOngoing)
                                            <a href="{{ route('iot.client.dryers.show', $dryer->id) }}"
                                               class="inline-flex items-center px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-medium shadow-sm transition-all gap-1">
                                                <span class="material-symbols-outlined text-sm">monitor</span>
                                                Monitor
                                            </a>
                                        @elseif($isFinalization)
                                            <a href="{{ route('iot.client.dryers.show', $dryer->id) }}"
                                               class="inline-flex items-center px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-medium shadow-sm transition-all gap-1">
                                                <span class="material-symbols-outlined text-sm">edit_square</span>
                                                Isi Berat Akhir
                                            </a>
                                        @else
                                            <a href="{{ route('iot.client.dryers.show', $dryer->id) }}"
                                               class="inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-medium transition-all gap-1">
                                                <span class="material-symbols-outlined text-sm">visibility</span>
                                                Detail
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- MOBILE CARD VIEW (Tampil di layar HP / small screens, hidden di md ke atas) --}}
            <div class="block md:hidden divide-y divide-gray-100">
                @foreach($dryers as $dryer)
                    @php
                        $latestDetail = $dryer->dryerDetails->first();
                        $currentMoisture = $latestDetail?->moisture_avg;
                        $isOngoing = $dryer->status === \App\Models\Dryer::STATUS_ONGOING;
                        $isFinalization = $dryer->status === \App\Models\Dryer::STATUS_ON_FINALIZATION;
                        $isComplete = $dryer->status === \App\Models\Dryer::STATUS_COMPLETE;
                        
                        $formattedStartTime = $dryer->start_date 
                            ? \Carbon\Carbon::parse($dryer->start_date)->format('d M Y') . ($dryer->start_time ? ' ' . \Carbon\Carbon::parse($dryer->start_time)->format('H:i') : '')
                            : '-';
                    @endphp
                    <div class="p-4 space-y-3.5 hover:bg-gray-50/50 transition-colors">
                        <!-- Top Header: Bed Dryer & Status Badge -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-start gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-gray-100 text-gray-600 flex items-center justify-center shrink-0 font-bold">
                                    <span class="material-symbols-outlined text-lg">grain</span>
                                </div>
                                <div class="min-w-0">
                                    <h4 class="font-bold text-gray-900 text-sm">{{ $dryer->bedDryer->name ?? 'Bed Dryer #' . $dryer->bed_dryer_id }}</h4>
                                    <p class="text-xs text-gray-500 flex items-center gap-1 mt-0.5">
                                        <span class="material-symbols-outlined text-xs text-gray-400">warehouse</span>
                                        {{ $dryer->bedDryer->warehouse->name ?? 'Gudang' }}
                                    </p>
                                    <p class="text-[11px] text-gray-400">
                                        {{ $dryer->bedDryer->warehouse->address->label ?? '' }} ({{ $dryer->bedDryer->warehouse->address->city_name ?? '' }})
                                    </p>
                                </div>
                            </div>
                            <div class="shrink-0">
                                @if($isOngoing)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        <span class="w-2 h-2 rounded-full bg-blue-500 animate-ping"></span>
                                        Berlangsung
                                    </span>
                                @elseif($isFinalization)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                        <span class="material-symbols-outlined text-xs">edit_note</span>
                                        Finalisasi
                                    </span>
                                @elseif($isComplete)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="material-symbols-outlined text-xs">check_circle</span>
                                        Selesai
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-gray-100 text-gray-600">
                                        {{ ucfirst($dryer->status) }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Jenis Butir -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[11px] text-gray-400 font-medium">Jenis Butir:</span>
                            @forelse($dryer->grainTypes as $gt)
                                <span class="inline-flex items-center px-2.5 py-0.5 bg-amber-50 text-amber-800 rounded-md text-[11px] font-semibold border border-amber-200/50">
                                    {{ $gt->name }}
                                </span>
                            @empty
                                <span class="text-gray-400 text-xs">-</span>
                            @endforelse
                        </div>

                        <!-- Moisture & Waktu Mulai Grid -->
                        <div class="grid grid-cols-2 gap-2 bg-gray-50/70 p-3 rounded-xl border border-gray-100">
                            <!-- Kelembapan -->
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Kelembapan</p>
                                <div class="space-y-1 text-xs">
                                    <div class="flex items-center justify-between gap-1 bg-white px-2 py-0.5 rounded border border-gray-200/80">
                                        <span class="text-gray-500">Target:</span>
                                        <span class="font-bold text-gray-800">{{ number_format($dryer->target_moisture, 2) }}%</span>
                                    </div>
                                    @if($isOngoing)
                                        <div class="flex items-center justify-between gap-1 bg-blue-50 px-2 py-0.5 rounded border border-blue-200/80">
                                            <span class="text-blue-600">Berlangsung:</span>
                                            <span class="font-bold text-blue-700 moisture-value-ongoing-{{ $dryer->id }}">
                                                {{ $currentMoisture !== null ? number_format($currentMoisture, 2) . '%' : '-- %' }}
                                            </span>
                                        </div>
                                    @else
                                        <div class="flex items-center justify-between gap-1 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200/80">
                                            <span class="text-emerald-600">Data selesai:</span>
                                            <span class="font-bold text-emerald-700">
                                                {{ $currentMoisture !== null ? number_format($currentMoisture, 2) . '%' : '-- %' }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Waktu Mulai -->
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Waktu Mulai</p>
                                <p class="font-bold text-gray-800 text-xs leading-snug">
                                    {{ $formattedStartTime }}
                                </p>
                                @if(!$isOngoing && $dryer->actual_duration)
                                    <p class="text-[11px] text-gray-500 mt-1">
                                        Total: {{ number_format($dryer->actual_duration) }}m
                                    </p>
                                @endif
                            </div>
                        </div>

                        <!-- Action Button -->
                        <div class="pt-1 flex justify-end">
                            @if($isOngoing)
                                <a href="{{ route('iot.client.dryers.show', $dryer->id) }}"
                                   class="w-full inline-flex items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-medium shadow-sm transition-all gap-1.5">
                                    <span class="material-symbols-outlined text-base">monitor</span>
                                    Monitor Pengeringan
                                </a>
                            @elseif($isFinalization)
                                <a href="{{ route('iot.client.dryers.show', $dryer->id) }}"
                                   class="w-full inline-flex items-center justify-center px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-medium shadow-sm transition-all gap-1.5">
                                    <span class="material-symbols-outlined text-base">edit_square</span>
                                    Isi Berat Akhir
                                </a>
                            @else
                                <a href="{{ route('iot.client.dryers.show', $dryer->id) }}"
                                   class="w-full inline-flex items-center justify-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-medium transition-all gap-1.5">
                                    <span class="material-symbols-outlined text-base">visibility</span>
                                    Lihat Detail
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Custom Pagination Footer (Limit 10 Data) -->
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-xs text-gray-500">
                    Menampilkan <span class="font-semibold text-gray-800">{{ $dryers->firstItem() ?? 0 }}</span> sampai <span class="font-semibold text-gray-800">{{ $dryers->lastItem() ?? 0 }}</span> dari <span class="font-semibold text-gray-800">{{ $dryers->total() }}</span> total pengeringan
                </div>
                <div>
                    {{ $dryers->links() }}
                </div>
            </div>
        @else
            <div class="p-12 text-center">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-400">
                    <span class="material-symbols-outlined text-3xl">inbox</span>
                </div>
                <h4 class="text-base font-bold text-gray-700">Tidak Ada Data Pengeringan</h4>
                <p class="text-xs text-gray-500 mt-1">
                    {{ request()->hasAny(['search', 'address_id', 'warehouse_id', 'bed_dryer_id', 'status']) ? 'Tidak ditemukan data pengeringan yang sesuai dengan filter.' : 'Anda belum memiliki riwayat pengeringan saat ini.' }}
                </p>
                @if(request()->hasAny(['search', 'address_id', 'warehouse_id', 'bed_dryer_id', 'status']))
                    <a href="{{ route('iot.client.dryers.index') }}" class="inline-flex items-center px-4 py-2 mt-4 bg-gray-100 text-gray-700 rounded-xl text-xs font-medium hover:bg-gray-200 transition-colors gap-1">
                        <span class="material-symbols-outlined text-sm">filter_alt_off</span> Bersihkan Filter
                    </a>
                @else
                    <a href="{{ route('iot.client.dryers.create') }}" class="inline-flex items-center px-4 py-2 mt-4 bg-primary text-white rounded-xl text-xs font-medium hover:bg-primary/90 transition-colors gap-1 shadow-sm">
                        <span class="material-symbols-outlined text-sm">add_circle</span> Mulai Pengeringan Pertama
                    </a>
                @endif
            </div>
        @endif
    </div>

    <!-- Panduan Manajemen Pengeringan -->
    <div class="bg-[#EBF5FA]/70 border border-[#1C6B98]/20 rounded-3xl p-5 sm:p-6">
        <div class="flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-[#1C6B98] text-[#F6C430] flex items-center justify-center shrink-0 shadow-sm">
                <span class="material-symbols-outlined text-xl">info</span>
            </div>
            <div class="space-y-1">
                <h4 class="text-sm font-extrabold text-[#1A2421]">Panduan Proses Pengeringan</h4>
                <p class="text-xs text-[#60706B] leading-relaxed">
                    Gunakan filter Alamat, Gudang, Bed Dryer, dan Status untuk menelusuri batch pengeringan. Klik <strong>Monitor</strong> pada sesi yang sedang berlangsung untuk membuka grafik sensor SPR &amp; SPHA secara live, atau <strong>Isi Berat Akhir</strong> pada batch berstatus Finalisasi.
                </p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://js.pusher.com/7.2/pusher.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const addressSelect = document.getElementById('addressSelect');
        const warehouseSelect = document.getElementById('warehouseSelect');
        const bedDryerSelect = document.getElementById('bedDryerSelect');
        const filterForm = document.getElementById('filterForm');
        const statusInput = document.getElementById('statusInput');
        const statusBtns = document.querySelectorAll('.status-btn');

        // Status Button Clicks
        statusBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const status = btn.dataset.status;
                statusInput.value = status;
                filterForm.submit();
            });
        });

        // Cascading Select: Address -> Warehouse
        if (addressSelect && warehouseSelect) {
            addressSelect.addEventListener('change', () => {
                const selectedAddressId = addressSelect.value;
                const warehouseOptions = warehouseSelect.querySelectorAll('option');

                warehouseOptions.forEach(opt => {
                    if (!opt.value) return; // Keep "Semua Gudang"
                    const optAddressId = opt.dataset.addressId;
                    if (!selectedAddressId || optAddressId === selectedAddressId) {
                        opt.style.display = '';
                    } else {
                        opt.style.display = 'none';
                    }
                });

                if (selectedAddressId && warehouseSelect.value) {
                    const activeOpt = warehouseSelect.querySelector(`option[value="${warehouseSelect.value}"]`);
                    if (activeOpt && activeOpt.dataset.addressId !== selectedAddressId) {
                        warehouseSelect.value = '';
                        if (bedDryerSelect) bedDryerSelect.value = '';
                    }
                }
            });
        }

        // Cascading Select: Warehouse -> Bed Dryer
        if (warehouseSelect && bedDryerSelect) {
            warehouseSelect.addEventListener('change', () => {
                const selectedWarehouseId = warehouseSelect.value;
                const bedDryerOptions = bedDryerSelect.querySelectorAll('option');

                bedDryerOptions.forEach(opt => {
                    if (!opt.value) return; // Keep "Semua Bed Dryer"
                    const optWarehouseId = opt.dataset.warehouseId;
                    if (!selectedWarehouseId || optWarehouseId === selectedWarehouseId) {
                        opt.style.display = '';
                    } else {
                        opt.style.display = 'none';
                    }
                });

                if (selectedWarehouseId && bedDryerSelect.value) {
                    const activeOpt = bedDryerSelect.querySelector(`option[value="${bedDryerSelect.value}"]`);
                    if (activeOpt && activeOpt.dataset.warehouseId !== selectedWarehouseId) {
                        bedDryerSelect.value = '';
                    }
                }
            });
        }

        // Real-time WebSocket listener for ongoing dryers moisture updates
        setupOngoingDryersWebSocket();
    });

    function setupOngoingDryersWebSocket() {
        const ongoingDryerIds = [
            @foreach($dryers as $dryer)
                @if($dryer->status === \App\Models\Dryer::STATUS_ONGOING)
                    {{ $dryer->id }},
                @endif
            @endforeach
        ];

        if (ongoingDryerIds.length === 0) return;

        const updateMoistureUI = (dryerId, moistureAvg) => {
            if (moistureAvg === undefined || moistureAvg === null) return;
            const val = parseFloat(moistureAvg).toFixed(2) + '%';
            const targets = document.querySelectorAll(`.moisture-value-ongoing-${dryerId}`);
            targets.forEach(el => {
                if (el.textContent !== val) {
                    el.textContent = val;
                    el.classList.add('bg-blue-200', 'text-blue-900');
                    setTimeout(() => el.classList.remove('bg-blue-200', 'text-blue-900'), 1200);
                }
            });
        };

        const pusherKey = '{{ env('PUSHER_APP_KEY') }}';
        if (typeof Pusher !== 'undefined' && pusherKey && pusherKey !== 'your-app-key' && pusherKey !== 'your-reverb-key-here') {
            try {
                const pusherClient = new Pusher(pusherKey, {
                    cluster: '{{ env('PUSHER_APP_CLUSTER', 'mt1') }}',
                    wsHost: '{{ env('REVERB_HOST', '127.0.0.1') }}',
                    wsPort: {{ env('REVERB_PORT', 8080) }},
                    wssPort: {{ env('REVERB_PORT', 8080) }},
                    forceTLS: false,
                    enabledTransports: ['ws', 'wss'],
                    disabledTransports: []
                });

                ongoingDryerIds.forEach(dryerId => {
                    const pusherChannel = pusherClient.subscribe(`dryer.${dryerId}`);
                    const handlePayload = (data) => {
                        let payload = data;
                        if (typeof payload === 'string') {
                            try { payload = JSON.parse(payload); } catch(e) {}
                        }
                        if (payload && payload.type === 'new_data_point' && payload.data) {
                            updateMoistureUI(dryerId, payload.data.moisture_avg);
                        } else if (payload && (payload.moisture_avg !== undefined || payload.moisture !== undefined)) {
                            updateMoistureUI(dryerId, payload.moisture_avg ?? payload.moisture);
                        }
                    };

                    pusherChannel.bind('dryer.data', handlePayload);
                    pusherChannel.bind('.dryer.data', handlePayload);
                    pusherChannel.bind('App\\Events\\DryerDataEvent', handlePayload);
                });
            } catch(e) {
                console.error('Pusher setup error in dryers index:', e);
            }
        } else if (window.Echo) {
            ongoingDryerIds.forEach(dryerId => {
                try {
                    const channel = window.Echo.channel(`dryer.${dryerId}`);
                    const handlePayload = (data) => {
                        let payload = data;
                        if (typeof payload === 'string') {
                            try { payload = JSON.parse(payload); } catch(e) {}
                        }
                        if (payload && payload.type === 'new_data_point' && payload.data) {
                            updateMoistureUI(dryerId, payload.data.moisture_avg);
                        } else if (payload && (payload.moisture_avg !== undefined || payload.moisture !== undefined)) {
                            updateMoistureUI(dryerId, payload.moisture_avg ?? payload.moisture);
                        }
                    };

                    channel.listen('.dryer.data', handlePayload);
                    channel.listen('dryer.data', handlePayload);
                    channel.listen('App\\Events\\DryerDataEvent', handlePayload);
                } catch(e) {
                    console.error('Echo bind error:', e);
                }
            });
        }

        // Fallback polling every 4 seconds for ongoing dryers
        setInterval(() => {
            ongoingDryerIds.forEach(dryerId => {
                fetch(`/client/dryers/${dryerId}/history?page=1`)
                    .then(res => res.json())
                    .then(res => {
                        if (res && res.data && res.data.length > 0) {
                            const latest = res.data[0];
                            if (latest && latest.moisture_avg !== undefined) {
                                updateMoistureUI(dryerId, latest.moisture_avg);
                            }
                        }
                    })
                    .catch(() => {});
            });
        }, 4000);
    }
</script>
@endpush
@endsection