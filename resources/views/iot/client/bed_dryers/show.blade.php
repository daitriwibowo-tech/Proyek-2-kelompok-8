@extends('iot.client.layouts.app')

@section('title', 'Detail Bed Dryer - ' . $bedDryer->name)
@section('header', 'Detail Bed Dryer: ' . $bedDryer->name)

@section('content')
@php
    $L = floatval($bedDryer->length ?? 0);
    $W = floatval($bedDryer->width ?? 0);
    $H = floatval($bedDryer->height ?? 0);

    // Fallback jika dimensi 0
    if ($L <= 0) $L = 6.0;
    if ($W <= 0) $W = 2.0;
    if ($H <= 0) $H = 1.2;

    $volume = $L * $W * $H;

    // Isometri 3D SVG Projection
    $spanX = ($L + $W) * 0.866;
    $spanY = ($L + $W) * 0.5 + $H;
    
    $maxSpan = max($spanX, $spanY);
    $S = 180 / ($maxSpan > 0 ? $maxSpan : 1);
    
    $l = $L * $S;
    $w = $W * $S;
    $h = $H * $S;
    
    $dx_l = $l * 0.866;
    $dy_l = $l * 0.5;
    $dx_w = -$w * 0.866;
    $dy_w = $w * 0.5;
    
    $x0 = 200 - ($dx_l + $dx_w) / 2;
    $y0 = 150 - ($dy_l + $dy_w - $h) / 2;
    
    $p0 = ['x' => $x0, 'y' => $y0];
    $p1 = ['x' => $x0 + $dx_l, 'y' => $y0 + $dy_l];
    $p2 = ['x' => $x0 + $dx_l + $dx_w, 'y' => $y0 + $dy_l + $dy_w];
    $p3 = ['x' => $x0 + $dx_w, 'y' => $y0 + $dy_w];
    
    $p4 = ['x' => $p0['x'], 'y' => $p0['y'] - $h];
    $p5 = ['x' => $p1['x'], 'y' => $p1['y'] - $h];
    $p6 = ['x' => $p2['x'], 'y' => $p2['y'] - $h];
    $p7 = ['x' => $p3['x'], 'y' => $p3['y'] - $h];

    $topFace = "{$p4['x']},{$p4['y']} {$p5['x']},{$p5['y']} {$p6['x']},{$p6['y']} {$p7['x']},{$p7['y']}";
    $leftFace = "{$p3['x']},{$p3['y']} {$p0['x']},{$p0['y']} {$p4['x']},{$p4['y']} {$p7['x']},{$p7['y']}";
    $rightFace = "{$p0['x']},{$p0['y']} {$p1['x']},{$p1['y']} {$p5['x']},{$p5['y']} {$p4['x']},{$p4['y']}";

    $l_offset_x = 12;
    $l_offset_y = 20;
    $dimL_start = ['x' => $p0['x'] + $l_offset_x, 'y' => $p0['y'] + $l_offset_y];
    $dimL_end   = ['x' => $p1['x'] + $l_offset_x, 'y' => $p1['y'] + $l_offset_y];

    $w_offset_x = -12;
    $w_offset_y = 20;
    $dimW_start = ['x' => $p3['x'] + $w_offset_x, 'y' => $p3['y'] + $w_offset_y];
    $dimW_end   = ['x' => $p0['x'] + $w_offset_x, 'y' => $p0['y'] + $w_offset_y];

    $h_offset_x = 25;
    $dimH_start = ['x' => $p1['x'] + $h_offset_x, 'y' => $p1['y']];
    $dimH_end   = ['x' => $p5['x'] + $h_offset_x, 'y' => $p5['y']];

    // Cek Relasi untuk Disable Tombol Hapus
    $activeDryer = $bedDryer->activeDryer;
    $isDrying = $activeDryer && $activeDryer->status === \App\Models\Dryer::STATUS_ONGOING;
    $hasActivePairing = $bedDryer->activeDevicePairings()->exists();
    $hasDryerHistory = $bedDryer->dryers()->exists();
    $isRelated = $isDrying || $hasActivePairing || $hasDryerHistory;

    $disabledTitle = 'Hapus Bed Dryer';
    if ($isDrying) {
        $disabledTitle = 'Bed Dryer tidak dapat dihapus karena sedang melakukan proses pengeringan';
    } elseif ($hasActivePairing) {
        $disabledTitle = 'Bed Dryer tidak dapat dihapus karena masih memiliki perangkat IoT terpasang';
    } elseif ($hasDryerHistory) {
        $disabledTitle = 'Bed Dryer tidak dapat dihapus karena memiliki riwayat pengeringan';
    }
@endphp

<div class="space-y-4 sm:space-y-6">
    <!-- Breadcrumb Navigation -->
    <div class="flex items-center space-x-2 text-xs sm:text-sm text-gray-500">
        <a href="{{ route('iot.client.bed_dryers.index') }}" class="hover:text-primary transition flex items-center gap-1 font-medium">
            <span class="material-symbols-outlined text-sm">local_fire_department</span> Bed Dryer
        </a>
        <span class="material-symbols-outlined text-xs text-gray-400">chevron_right</span>
        <span class="text-gray-900 font-semibold truncate max-w-[200px] sm:max-w-xs">{{ $bedDryer->name }}</span>
    </div>

    <!-- Header Panel -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 p-4 sm:p-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 sm:gap-4">
        <div class="flex items-center space-x-3 sm:space-x-4 min-w-0">
            <div class="w-10 h-10 sm:w-12 sm:h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center shrink-0 shadow-2xs">
                <span class="material-symbols-outlined text-2xl sm:text-3xl">local_fire_department</span>
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-lg sm:text-xl font-bold text-gray-900 truncate">{{ $bedDryer->name }}</h1>
                    @if($bedDryer->is_active)
                        <span class="px-2.5 py-0.5 text-xs font-bold bg-emerald-100 text-emerald-800 rounded-full">Aktif</span>
                    @else
                        <span class="px-2.5 py-0.5 text-xs font-bold bg-amber-100 text-amber-800 rounded-full">Nonaktif</span>
                    @endif
                </div>
                {{-- <p class="text-xs sm:text-sm text-gray-500 truncate flex items-center gap-1 mt-0.5">
                    <span>Lokasi Gudang:</span>
                    <span class="font-semibold text-gray-800">{{ $bedDryer->warehouse->name }}</span>
                </p> --}}
            </div>
        </div>

        <!-- Action Options (Edit & Hapus) -->
        <div class="flex items-center space-x-2 w-full sm:w-auto">
            <form method="POST" action="{{ route('iot.client.bed_dryers.toggle_active', $bedDryer) }}" class="flex-1 sm:flex-none">
                @csrf
                <button type="submit"
                        class="w-full text-center px-4 py-2 rounded-xl transition text-xs sm:text-sm font-semibold inline-flex items-center justify-center gap-1.5 active:scale-95 shadow-2xs {{ $bedDryer->is_active ? 'bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-600 hover:text-white' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-600 hover:text-white' }}"
                        onclick="return confirm('{{ $bedDryer->is_active ? 'Apakah Anda yakin ingin menonaktifkan bed dryer ini?' : 'Aktifkan bed dryer ini?' }}')">
                    <span class="material-symbols-outlined text-base">{{ $bedDryer->is_active ? 'toggle_on' : 'toggle_off' }}</span>
                    <span>{{ $bedDryer->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                </button>
            </form>
            <a href="{{ route('iot.client.bed_dryers.edit', $bedDryer) }}" 
               class="flex-1 sm:flex-none text-center px-4 py-2 bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-600 hover:text-white rounded-xl transition text-xs sm:text-sm font-semibold inline-flex items-center justify-center gap-1.5 active:scale-95 shadow-2xs">
                <span class="material-symbols-outlined text-base">edit</span> Edit Bed Dryer
            </a>
            
            <form method="POST" action="{{ route('iot.client.bed_dryers.destroy', $bedDryer) }}"
                  class="flex-1 sm:flex-none"
                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus Bed Dryer {{ $bedDryer->name }}?')">
                @csrf @method('DELETE')
                <button type="submit"
                        class="w-full text-center px-4 py-2 bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-600 hover:text-white rounded-xl transition text-xs sm:text-sm font-semibold inline-flex items-center justify-center gap-1.5 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-rose-50 disabled:hover:text-rose-700 shadow-2xs"
                        title="{{ $disabledTitle }}"
                        @if($isRelated) disabled @endif>
                    <span class="material-symbols-outlined text-base">delete</span> Hapus Bed Dryer
                </button>
            </form>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
        
        <!-- Left Side: Dimensions & 3D Visualization -->
        <div class="lg:col-span-7 space-y-5 sm:space-y-6">
            <!-- 3D Visualization Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 p-4 sm:p-6 flex flex-col">
                <h3 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-gray-800 mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-lg">view_in_ar</span> Visualisasi Dimensi 3D Proporsional
                </h3>

                <div class="w-full max-w-md h-64 sm:h-72 mx-auto flex items-center justify-center bg-gradient-to-br from-[#F8F9F4] to-[#EBF5FA]/50 rounded-2xl border border-[#E5E9E2] overflow-hidden relative shadow-inner">
                    <!-- Dynamic SVG Isometric Box (SRI PINTAR Brand Colors) -->
                    <svg viewBox="0 0 400 300" class="w-full h-full object-contain">
                        <defs>
                            <pattern id="gridPattern" width="20" height="20" patternUnits="userSpaceOnUse">
                                <path d="M 20 0 L 0 0 0 20" fill="none" stroke="#E5E9E2" stroke-width="0.6" />
                            </pattern>
                            
                            <linearGradient id="topGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#F6C430" stop-opacity="0.92" />
                                <stop offset="100%" stop-color="#F08519" stop-opacity="0.72" />
                            </linearGradient>
                            <linearGradient id="leftGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#46863C" stop-opacity="0.90" />
                                <stop offset="100%" stop-color="#214019" stop-opacity="0.95" />
                            </linearGradient>
                            <linearGradient id="rightGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#1C6B98" stop-opacity="0.92" />
                                <stop offset="100%" stop-color="#13384F" stop-opacity="0.96" />
                            </linearGradient>

                            <marker id="arrow" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                                <path d="M 0 1.5 L 10 5 L 0 8.5 z" fill="#13384F" />
                            </marker>
                        </defs>

                        <rect width="100%" height="100%" fill="url(#gridPattern)" />

                        <polygon points="{{$p0['x']}},{{$p0['y']}} {{$p1['x']}},{{$p1['y']}} {{$p2['x']}},{{$p2['y']}} {{$p3['x']}},{{$p3['y']}}" fill="#13384F" opacity="0.14" />

                        <polygon points="{{$leftFace}}" fill="url(#leftGrad)" stroke="#ffffff" stroke-width="1.5" stroke-linejoin="round" />
                        <polygon points="{{$rightFace}}" fill="url(#rightGrad)" stroke="#ffffff" stroke-width="1.5" stroke-linejoin="round" />
                        <polygon points="{{$topFace}}" fill="url(#topGrad)" stroke="#ffffff" stroke-width="1.5" stroke-linejoin="round" />

                        <line x1="{{$dimL_start['x']}}" y1="{{$dimL_start['y']}}" x2="{{$dimL_end['x']}}" y2="{{$dimL_end['y']}}" stroke="#1C6B98" stroke-width="1.2" stroke-dasharray="3,3" marker-start="url(#arrow)" marker-end="url(#arrow)" />
                        <text x="{{($dimL_start['x'] + $dimL_end['x'])/2}}" y="{{($dimL_start['y'] + $dimL_end['y'])/2 + 15}}" font-size="10.5" font-weight="bold" fill="#1C6B98" text-anchor="middle">
                            P: {{$L}}m
                        </text>

                        <line x1="{{$dimW_start['x']}}" y1="{{$dimW_start['y']}}" x2="{{$dimW_end['x']}}" y2="{{$dimW_end['y']}}" stroke="#46863C" stroke-width="1.2" stroke-dasharray="3,3" marker-start="url(#arrow)" marker-end="url(#arrow)" />
                        <text x="{{($dimW_start['x'] + $dimW_end['x'])/2 - 12}}" y="{{($dimW_start['y'] + $dimW_end['y'])/2 + 15}}" font-size="10.5" font-weight="bold" fill="#46863C" text-anchor="middle">
                            L: {{$W}}m
                        </text>

                        <line x1="{{$dimH_start['x']}}" y1="{{$dimH_start['y']}}" x2="{{$dimH_end['x']}}" y2="{{$dimH_end['y']}}" stroke="#F08519" stroke-width="1.2" stroke-dasharray="3,3" marker-start="url(#arrow)" marker-end="url(#arrow)" />
                        <text x="{{$dimH_start['x'] + 15}}" y="{{($dimH_start['y'] + $dimH_end['y'])/2}}" font-size="10.5" font-weight="bold" fill="#F08519" text-anchor="start" dominant-baseline="middle">
                            T: {{$H}}m
                        </text>
                    </svg>
                </div>
            </div>

            <!-- Detail Specs Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 p-4 sm:p-6">
                <h3 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-gray-800 mb-3 sm:mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-lg">info</span> Rincian Spesifikasi & Dimensi
                </h3>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                    <div class="bg-slate-50/80 rounded-xl p-3 sm:p-3.5 border border-slate-100">
                        <span class="text-[11px] text-gray-500 block mb-0.5">Panjang</span>
                        <span class="text-sm sm:text-base font-bold text-gray-800">{{ $L }} m</span>
                    </div>
                    <div class="bg-slate-50/80 rounded-xl p-3 sm:p-3.5 border border-slate-100">
                        <span class="text-[11px] text-gray-500 block mb-0.5">Lebar</span>
                        <span class="text-sm sm:text-base font-bold text-gray-800">{{ $W }} m</span>
                    </div>
                    <div class="bg-slate-50/80 rounded-xl p-3 sm:p-3.5 border border-slate-100">
                        <span class="text-[11px] text-gray-500 block mb-0.5">Tinggi</span>
                        <span class="text-sm sm:text-base font-bold text-gray-800">{{ $H }} m</span>
                    </div>
                    <div class="bg-primary/5 rounded-xl p-3 sm:p-3.5 border border-primary/10">
                        <span class="text-[11px] text-primary font-bold block mb-0.5">Volume Ruang</span>
                        <span class="text-sm sm:text-base font-extrabold text-primary">{{ number_format($volume, 2) }} m³</span>
                    </div>
                </div>

                <div class="mt-5 border-t border-gray-100 pt-4 space-y-3 text-xs sm:text-sm">
                    <div class="flex justify-between items-center py-1 border-b border-gray-50">
                        <span class="text-gray-500">Tanggal Dibuat</span>
                        <span class="font-semibold text-gray-800">{{ $bedDryer->created_at ? $bedDryer->created_at->translatedFormat('d F Y H:i') : '-' }}</span>
                    </div>
                    <div class="flex justify-between items-center py-1 border-b border-gray-50">
                        <span class="text-gray-500">Gudang Tempat Berada</span>
                        <span class="font-semibold text-gray-800">{{ $bedDryer->warehouse->name }}</span>
                    </div>
                    <div class="flex justify-between items-center py-1">
                        <span class="text-gray-500">Alamat Gudang</span>
                        <span class="font-semibold text-gray-800 text-right max-w-xs truncate" title="{{ $bedDryer->warehouse->address->full_address }}">
                            {{ $bedDryer->warehouse->address->label ?? 'Alamat' }} - {{ $bedDryer->warehouse->address->full_address }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Device Connection & Settings -->
        <div class="lg:col-span-5 space-y-5 sm:space-y-6">
            
            <!-- Active Device Card (Redirects to Device Show on Click) -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 p-4 sm:p-6">
                <h3 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-gray-800 mb-3.5 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-lg">memory</span> Perangkat IoT Terpasang
                </h3>

                @if($activePairings->isEmpty())
                    <div class="bg-gray-50/80 rounded-2xl p-6 text-center border border-gray-200/60">
                        <div class="w-12 h-12 bg-gray-100 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-3">
                            <span class="material-symbols-outlined text-2xl">link_off</span>
                        </div>
                        <h4 class="font-bold text-gray-700 text-sm">Belum Ada Perangkat IoT Terpasang</h4>
                        <p class="text-xs text-gray-500 mt-1">Unit bed dryer ini belum terhubung dengan perangkat sensor IoT mana pun.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($activePairings as $pairing)
                            @php
                                $iotPartner = $pairing->iotPartner ?? null;
                                $device = $iotPartner->iotDevice ?? null;
                                $iotTypeId = $device->iot_type_id ?? 1;
                            @endphp
                            @if($iotPartner)
                                <a href="{{ route('iot.client.devices.show', $iotPartner->id) }}"
                                   class="block bg-emerald-50/60 hover:bg-emerald-100/70 rounded-2xl p-4 border border-emerald-200/80 transition group shadow-2xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center space-x-3 min-w-0">
                                            <div class="w-10 h-10 bg-emerald-100 text-emerald-700 rounded-xl flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                                @if ($iotTypeId == 1)
                                                    <span class="material-symbols-outlined text-xl">edit_note</span>
                                                @elseif ($iotTypeId == 2)
                                                    <span class="material-symbols-outlined text-xl">local_fire_department</span>
                                                @else
                                                    <span class="material-symbols-outlined text-xl">memory</span>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <p class="font-bold text-gray-900 text-sm truncate group-hover:text-primary transition">{{ $device->device_name ?? 'Perangkat Tidak Diketahui' }}</p>
                                                <p class="text-xs text-gray-500 truncate">{{ $device->iotType->name ?? 'Tipe Tidak Diketahui' }}</p>
                                            </div>
                                        </div>
                                        <div class="flex items-center space-x-1.5 shrink-0">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1.5 animate-pulse"></span> Terpasang
                                            </span>
                                            <span class="material-symbols-outlined text-gray-400 text-base group-hover:text-primary group-hover:translate-x-0.5 transition-transform">chevron_right</span>
                                        </div>
                                    </div>

                                     {{-- <div class="bg-white/80 rounded-xl p-3 border border-emerald-100 text-xs space-y-1.5 mt-3">
                                         <div class="flex justify-between">
                                             <span class="text-gray-500">Dipasang Pada:</span>
                                             <span class="font-semibold text-gray-700">{{ $pairing->created_at ? $pairing->created_at->translatedFormat('d M Y H:i') : '-' }}</span>
                                         </div>
                                     </div> --}}
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Available Devices to Pair -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 p-4 sm:p-6">
                <h3 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-gray-800 mb-3.5 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-lg">link</span> Perangkat IoT Siap Dipasang
                </h3>
                
                <div id="available-devices-list" class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                    <div class="text-center py-6 text-gray-500 text-xs flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-base animate-spin">progress_activity</span> Memuat data perangkat...
                    </div>
                </div>
            </div>

            <!-- Riwayat Pemasangan & Pelepasan Perangkat IoT -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 p-4 sm:p-6">
                <h3 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-gray-800 mb-3.5 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-lg">history</span> Riwayat Pemasangan & Pelepasan
                </h3>

                @if(!isset($pairingHistory) || $pairingHistory->isEmpty())
                    <div class="text-center py-6 bg-slate-50 border border-slate-100 rounded-xl">
                        <span class="material-symbols-outlined text-2xl text-slate-300 mb-1 block mx-auto">history_toggle_off</span>
                        <p class="text-xs text-gray-500">Belum ada riwayat aktivitas pemasangan atau pelepasan.</p>
                    </div>
                @else
                    <div class="space-y-3 max-h-80 overflow-y-auto pr-1">
                        @foreach($pairingHistory as $history)
                            @php
                                $partner = $history->iotPartner ?? null;
                                $device = $partner->iotDevice ?? null;
                                $deviceName = $device->device_name ?? ('Perangkat #' . ($history->iot_partner_id ?? '-'));
                                $typeName = $device->iotType->name ?? 'IoT Device';

                                $isPairAction = $history->pairing_status === \App\Models\DevicePairing::STATUS_PAIRED;
                                $isUnpairAction = $history->pairing_status === \App\Models\DevicePairing::STATUS_UNPAIRED;
                                $isSuccess = $history->is_success;
                            @endphp
                            <div class="p-3.5 rounded-xl border text-xs transition {{ $isSuccess === false ? 'bg-rose-50/50 border-rose-100' : ($isPairAction && $isSuccess ? 'bg-emerald-50/40 border-emerald-100' : 'bg-slate-50 border-slate-100') }}">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center space-x-2 min-w-0">
                                        <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ $isSuccess === false ? 'bg-rose-100 text-rose-700' : ($isPairAction && $isSuccess ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700') }}">
                                            @if($isSuccess === false)
                                                <span class="material-symbols-outlined text-base">error_outline</span>
                                            @elseif($isPairAction)
                                                <span class="material-symbols-outlined text-base">link</span>
                                            @else
                                                <span class="material-symbols-outlined text-base">link_off</span>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-bold text-gray-800 text-xs truncate">{{ $deviceName }}</p>
                                            <p class="text-[10px] text-gray-500 truncate">{{ $typeName }}</p>
                                        </div>
                                    </div>
                                    
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold shrink-0 {{ $isSuccess === false ? 'bg-rose-100 text-rose-800 border border-rose-200' : ($isPairAction && $isSuccess ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-slate-200 text-slate-700 border border-slate-300') }}">
                                        @if($isSuccess === null)
                                            Menunggu Konfirmasi
                                        @elseif($isSuccess === false)
                                            {{ $isPairAction ? 'Gagal Pasang' : 'Gagal Lepas' }}
                                        @elseif($isPairAction)
                                            Berhasil Dipasang
                                        @else
                                            Berhasil Dilepas
                                        @endif
                                    </span>
                                </div>

                                <div class="flex justify-between items-center text-[10px] text-gray-500 pt-1 border-t border-gray-100/80">
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[12px] text-gray-400">schedule</span>
                                        {{ $history->created_at ? $history->created_at->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                                    </span>
                                    <span class="text-gray-400 font-mono">{{ $history->created_at ? $history->created_at->diffForHumans() : '' }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($pairingHistory->hasPages())
                        <div class="mt-4 pt-3 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-gray-500">
                            <p class="text-center sm:text-left">
                                Menampilkan <span class="font-bold text-gray-800">{{ $pairingHistory->firstItem() }}</span> 
                                - <span class="font-bold text-gray-800">{{ $pairingHistory->lastItem() }}</span> 
                                dari <span class="font-bold text-gray-800">{{ $pairingHistory->total() }}</span> data
                            </p>

                            <div class="flex items-center space-x-1">
                                {{-- Previous Page Link --}}
                                @if ($pairingHistory->onFirstPage())
                                    <span class="w-7 h-7 rounded-lg bg-gray-100 text-gray-400 flex items-center justify-center cursor-not-allowed">
                                        <span class="material-symbols-outlined text-sm">chevron_left</span>
                                    </span>
                                @else
                                    <a href="{{ $pairingHistory->previousPageUrl() }}" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-primary hover:text-white text-gray-700 flex items-center justify-center transition">
                                        <span class="material-symbols-outlined text-sm">chevron_left</span>
                                    </a>
                                @endif

                                {{-- Page Links --}}
                                @foreach ($pairingHistory->getUrlRange(1, $pairingHistory->lastPage()) as $page => $url)
                                    @if ($page == $pairingHistory->currentPage())
                                        <span class="w-7 h-7 rounded-lg bg-primary text-white font-bold flex items-center justify-center text-xs shadow-2xs">{{ $page }}</span>
                                    @else
                                        <a href="{{ $url }}" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-gray-700 font-medium flex items-center justify-center text-xs transition">{{ $page }}</a>
                                    @endif
                                @endforeach

                                {{-- Next Page Link --}}
                                @if ($pairingHistory->hasMorePages())
                                    <a href="{{ $pairingHistory->nextPageUrl() }}" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-primary hover:text-white text-gray-700 flex items-center justify-center transition">
                                        <span class="material-symbols-outlined text-sm">chevron_right</span>
                                    </a>
                                @else
                                    <span class="w-7 h-7 rounded-lg bg-gray-100 text-gray-400 flex items-center justify-center cursor-not-allowed">
                                        <span class="material-symbols-outlined text-sm">chevron_right</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif
                @endif
            </div>

            <!-- Pairing Request Progress Panel -->
            <div id="polling-status-card" class="hidden bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-2xl p-4 shadow-sm">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-base animate-spin">sync</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h4 class="text-xs font-bold text-blue-900">Menghubungi Perangkat...</h4>
                        <p class="text-[11px] text-blue-700 mt-0.5 truncate" id="polling-message">Mengirimkan sinyal instruksi via MQTT. Menunggu konfirmasi.</p>
                        <div class="w-full bg-blue-100 rounded-full h-1.5 mt-2 overflow-hidden">
                            <div id="polling-progress-bar" class="bg-blue-600 h-1.5 rounded-full transition-all duration-300" style="width: 5%"></div>
                        </div>
                    </div>
                    <button id="cancel-request-btn" class="text-rose-600 hover:text-rose-800 text-xs font-bold px-2 py-1 shrink-0">
                        Batal
                    </button>
                </div>
            </div>
            
        </div>
    </div>
</div>

@push('scripts')
<script>
    const bedDryerId = "{{ $bedDryer->id }}";
    const csrfToken = "{{ csrf_token() }}";
    let pollingInterval = null;
    let progressInterval = null;
    let currentRequestId = null;

    document.addEventListener('DOMContentLoaded', function() {
        loadAvailableDevices();
    });

    async function loadAvailableDevices() {
        const listContainer = document.getElementById('available-devices-list');
        try {
            const response = await fetch(`/client/bed_dryers/${bedDryerId}/available-devices`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) throw new Error('Gagal mengambil data perangkat');
            const data = await response.json();

            if (!data.success) throw new Error(data.message || 'Gagal memuat data');

            if (data.is_drying) {
                listContainer.innerHTML = `
                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-center">
                        <span class="material-symbols-outlined text-amber-500 text-2xl mb-1 block mx-auto">local_fire_department</span>
                        <p class="font-bold text-amber-900 text-xs">Sedang Melakukan Pengeringan</p>
                        <p class="text-[11px] text-amber-700 mt-0.5">Unit bed dryer ini sedang mengeringkan beras/gabah. Pemasangan perangkat baru dinonaktifkan sementara.</p>
                    </div>
                `;
                return;
            }

            const unassignedDevices = data.allDevices.filter(d => !d.is_paired && d.can_pair);

            if (unassignedDevices.length === 0) {
                listContainer.innerHTML = `
                    <div class="text-center py-6 bg-slate-50 border border-slate-100 rounded-xl">
                        <span class="material-symbols-outlined text-2xl text-slate-300 mb-1 block mx-auto">block</span>
                        <p class="text-xs text-gray-500">Tidak ada perangkat IoT yang siap dipasang saat ini.</p>
                    </div>
                `;
                return;
            }

            function getDeviceIcon(iotTypeId) {
                if (iotTypeId == 1) return '<span class="material-symbols-outlined text-blue-600 text-base">edit_note</span>';
                if (iotTypeId == 2) return '<span class="material-symbols-outlined text-amber-500 text-base">local_fire_department</span>';
                return '<span class="material-symbols-outlined text-primary text-base">memory</span>';
            }

            listContainer.innerHTML = unassignedDevices.map(device => `
                <div class="bg-gray-50/80 rounded-xl p-3 border border-gray-200/80 flex items-center justify-between gap-2 hover:shadow-2xs transition">
                    <div class="flex items-center space-x-2.5 min-w-0">
                        <div class="w-8 h-8 bg-white rounded-lg flex items-center justify-center border border-gray-200 shrink-0">
                            ${getDeviceIcon(device.iot_type_id || 1)}
                        </div>
                        <div class="min-w-0">
                            <p class="font-bold text-gray-800 text-xs truncate">${escapeHtml(device.device_name)}</p>
                            <p class="text-[10px] text-gray-500 truncate">${escapeHtml(device.iot_type_name)}</p>
                        </div>
                    </div>
                    <button onclick="pairDevice(${device.id})" class="px-3 py-1.5 bg-primary text-white rounded-lg hover:bg-primary/90 transition text-xs font-semibold flex items-center gap-1 shrink-0 shadow-2xs active:scale-95">
                        <span class="material-symbols-outlined text-xs">link</span> Pasang
                    </button>
                </div>
            `).join('');

        } catch (err) {
            console.error(err);
            listContainer.innerHTML = `
                <div class="text-center py-4 bg-rose-50 text-rose-700 rounded-xl text-xs font-medium">
                    <span class="material-symbols-outlined text-xl mb-1 block mx-auto">warning</span>
                    Gagal memuat daftar perangkat tersedia.
                </div>
            `;
        }
    }

    async function pairDevice(deviceId) {
        if (!confirm('Apakah Anda yakin ingin memasang perangkat IoT ini ke unit Bed Dryer?')) return;

        try {
            const response = await fetch('/client/device-pairings/quick-pair', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    bed_dryer_id: bedDryerId,
                    iot_device_id: deviceId
                })
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                alert(data.message || 'Gagal memulai proses pemasangan perangkat.');
                return;
            }

            if (data.request_id) {
                startPolling(data.request_id);
            } else {
                alert('Pemasangan perangkat berhasil!');
                window.location.reload();
            }
        } catch (err) {
            console.error(err);
            alert('Terjadi kesalahan jaringan saat memasang perangkat.');
        }
    }

    function startPolling(requestId) {
        currentRequestId = requestId;
        const statusCard = document.getElementById('polling-status-card');
        const progressBar = document.getElementById('polling-progress-bar');
        const messageEl = document.getElementById('polling-message');
        const cancelBtn = document.getElementById('cancel-request-btn');

        if (statusCard) statusCard.classList.remove('hidden');

        let progress = 5;
        if (progressInterval) clearInterval(progressInterval);
        progressInterval = setInterval(() => {
            if (progress < 90) {
                progress += 5;
                if (progressBar) progressBar.style.width = progress + '%';
            }
        }, 500);

        if (cancelBtn) {
            cancelBtn.onclick = function() {
                cancelPairingRequest(requestId);
            };
        }

        if (pollingInterval) clearInterval(pollingInterval);
        pollingInterval = setInterval(async () => {
            try {
                const res = await fetch(`/client/device-pairings/request/${requestId}/status`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const result = await res.json();

                if (result.success && result.status) {
                    if (result.status === 'success') {
                        clearInterval(pollingInterval);
                        clearInterval(progressInterval);
                        if (progressBar) progressBar.style.width = '100%';
                        if (messageEl) messageEl.textContent = 'Pemasangan perangkat berhasil!';
                        setTimeout(() => window.location.reload(), 1000);
                    } else if (result.status === 'failed' || result.status === 'rejected' || result.status === 'timeout') {
                        clearInterval(pollingInterval);
                        clearInterval(progressInterval);
                        if (messageEl) messageEl.textContent = result.message || 'Proses pemasangan gagal.';
                        alert(result.message || 'Proses pemasangan gagal.');
                        if (statusCard) statusCard.classList.add('hidden');
                    }
                }
            } catch (e) {
                console.error('Error polling status:', e);
            }
        }, 2000);
    }

    async function cancelPairingRequest(requestId) {
        if (!confirm('Batal memproses pemasangan?')) return;
        try {
            await fetch(`/client/device-pairings/request/${requestId}/cancel`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
        } catch (e) {
            console.error(e);
        } finally {
            if (pollingInterval) clearInterval(pollingInterval);
            if (progressInterval) clearInterval(progressInterval);
            const statusCard = document.getElementById('polling-status-card');
            if (statusCard) statusCard.classList.add('hidden');
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
</script>
@endpush

@endsection
