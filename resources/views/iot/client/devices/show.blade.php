@extends('iot.client.layouts.app')

@section('title', $device->iotDevice->device_name ?? 'Detail Perangkat')
@section('header', 'Detail Perangkat')

@push('styles')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
@endpush

@section('content')
    @php
        $pairingData = null;
        if ($device->devicePairing) {
            $bedDryer = $device->devicePairing->bedDryer;
            $warehouse = $bedDryer?->warehouse;
            $address = $warehouse?->address;
            $pairingData = [
                'id' => $device->devicePairing->id,
                'bed_dryer_id' => $device->devicePairing->bed_dryer_id,
                'bed_dryer_name' => $bedDryer?->name ?? 'Bed Dryer #' . $device->devicePairing->bed_dryer_id,
                'warehouse_name' => $warehouse?->name ?? 'Gudang Tidak Diketahui',
                'full_address' => $address?->formatted_address ?? $address?->full_address ?? '-',
                'paired_at' => $device->devicePairing->created_at?->toIso8601String(),
            ];
        }
    @endphp
    <div class="space-y-4 sm:space-y-5">
        {{-- Breadcrumb Navigation --}}
        <div class="flex items-center space-x-2 text-xs sm:text-sm text-gray-500">
            <a href="{{ route('iot.client.devices.index') }}" class="hover:text-primary transition flex items-center gap-1.5 font-medium">
                <span class="material-symbols-outlined text-[16px]">devices</span> Perangkat Saya
            </a>
            <span class="material-symbols-outlined text-xs text-gray-400">chevron_right</span>
            <span class="text-gray-900 font-semibold truncate max-w-[200px] sm:max-w-xs">
                Detail: {{ $device->iotDevice->device_name ?? 'Perangkat #' . $device->id }}
            </span>
        </div>

        {{-- 1. Header Banner & Device Metrics Card --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 overflow-hidden">
            {{-- Header Banner --}}
            <div class="bg-gradient-to-r from-[#1C6B98] via-[#154A69] to-[#214019] pcb-pattern px-4 sm:px-6 py-4 sm:py-5 text-white relative overflow-hidden">
                <div class="absolute -right-6 -bottom-6 w-32 h-32 sm:w-40 sm:h-40 bg-[#F6C430]/15 rounded-full blur-2xl pointer-events-none"></div>
                <div class="flex justify-between items-center flex-wrap gap-4 relative z-10">
                    <div class="flex items-center space-x-3 sm:space-x-4">
                        <div class="w-11 h-11 sm:w-14 sm:h-14 bg-white/15 backdrop-blur-md rounded-2xl flex items-center justify-center text-white text-lg sm:text-2xl shadow-inner shrink-0 border border-white/10">
                            <span class="material-symbols-outlined text-2xl sm:text-3xl">{{ $device->iot_type_id == 1 ? 'water_drop' : 'local_fire_department' }}</span>
                        </div>
                        <div>
                            <h1 class="text-lg sm:text-2xl font-bold tracking-tight text-white">
                                {{ $device->iotDevice->device_name ?? 'Perangkat Tidak Diketahui' }}
                            </h1>
                            <div class="flex items-center gap-2 mt-1 flex-wrap">
                                <span class="bg-white/15 backdrop-blur-md px-2.5 py-0.5 rounded-lg text-[11px] sm:text-xs font-medium text-white border border-white/10">
                                    {{ $device->iotDevice->iotType->name ?? 'Tipe Tidak Diketahui' }}
                                </span>
                                <span id="deviceStatusBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold shadow-sm"></span>
                                @if($device->is_active)
                                    <span class="bg-emerald-500/80 backdrop-blur-md px-2.5 py-0.5 rounded-full text-xs font-semibold text-white border border-white/20">Aktif</span>
                                @else
                                    <span class="bg-amber-500/80 backdrop-blur-md px-2.5 py-0.5 rounded-full text-xs font-semibold text-white border border-white/20">Nonaktif</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('iot.client.devices.toggle-active', $device->id) }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="px-3.5 py-2 rounded-xl transition text-xs font-semibold inline-flex items-center justify-center gap-1.5 active:scale-95 shadow-sm {{ $device->is_active ? 'bg-amber-500/30 hover:bg-amber-500 text-white border border-white/20' : 'bg-emerald-500/30 hover:bg-emerald-500 text-white border border-white/20' }}"
                                    onclick="return confirm('{{ $device->is_active ? 'Apakah Anda yakin ingin menonaktifkan device IoT ini?' : 'Aktifkan device IoT ini?' }}')">
                                <span class="material-symbols-outlined text-base">{{ $device->is_active ? 'toggle_on' : 'toggle_off' }}</span>
                                <span>{{ $device->is_active ? 'Nonaktifkan Perangkat' : 'Aktifkan Perangkat' }}</span>
                            </button>
                        </form>
                        <div id="quickActions" class="flex gap-2"></div>
                    </div>
                </div>
            </div>

            <div class="p-4 sm:p-6">
                {{-- Device Info Grid --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 {{ $device->iot_type_id == 2 ? 'lg:grid-cols-5' : 'lg:grid-cols-4' }} gap-3 sm:gap-4">
                    <div class="bg-gray-50/80 border border-gray-100 rounded-2xl p-4 transition-all hover:bg-gray-50">
                        <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-gray-400">Status Perangkat</p>
                        <p id="deviceOnlineStatus" class="text-base sm:text-lg font-semibold mt-1.5 flex items-center gap-2"></p>
                    </div>
                    <div class="bg-gray-50/80 border border-gray-100 rounded-2xl p-4 transition-all hover:bg-gray-50">
                        <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-gray-400">Terakhir Terlihat</p>
                        <p id="lastSeenText" class="text-base sm:text-lg font-semibold mt-1.5 text-gray-800">
                            {{ $device->last_seen_at ? $device->last_seen_at->diffForHumans() : 'Belum Pernah' }}
                        </p>
                        <p id="lastSeenExact" class="text-xs text-gray-400 mt-0.5">
                            {{ $device->last_seen_at ? $device->last_seen_at->format('d/m/Y H:i:s') : '-' }}
                        </p>
                    </div>
                    <div class="bg-gray-50/80 border border-gray-100 rounded-2xl p-4 transition-all hover:bg-gray-50">
                        <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-gray-400">Status Operasional</p>
                        <p id="operationalStatus" class="text-base sm:text-lg font-semibold mt-1.5"></p>
                    </div>
                    @if ($device->iot_type_id == 1)
                        <div class="bg-gray-50/80 border border-gray-100 rounded-2xl p-4 transition-all hover:bg-gray-50">
                            <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-gray-400">Kompensasi Moisture</p>
                            <p id="currentOffset" class="text-xl sm:text-2xl font-bold mt-1.5 text-gray-800 tabular-nums">
                                {{ number_format($device->current_moisture_offset, 2) }} %
                            </p>
                        </div>
                    @elseif ($device->iot_type_id == 2)
                        <div class="bg-gray-50/80 border border-gray-100 rounded-2xl p-4 transition-all hover:bg-gray-50">
                            <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-gray-400">Kompensasi Agitator</p>
                            <p id="topAgitatorOffset" class="text-lg sm:text-xl font-bold mt-1.5 text-[#F08519] tabular-nums">
                                @if($currentAgitatorCalibration)
                                    <span class="font-mono">{{ $currentAgitatorCalibration->operatorType->symbol }}</span> {{ number_format($currentAgitatorCalibration->threshold_value, 2) }}
                                @else
                                    <span class="text-gray-400 text-xs sm:text-sm italic font-normal">Belum Diatur</span>
                                @endif
                            </p>
                        </div>
                        <div class="bg-gray-50/80 border border-gray-100 rounded-2xl p-4 transition-all hover:bg-gray-50">
                            <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-gray-400">Kompensasi Blower</p>
                            <p id="topBlowerOffset" class="text-lg sm:text-xl font-bold mt-1.5 text-[#1C6B98] tabular-nums">
                                @if($currentBlowerCalibration)
                                    <span class="font-mono">{{ $currentBlowerCalibration->operatorType->symbol }}</span> {{ number_format($currentBlowerCalibration->threshold_value, 2) }}
                                @else
                                    <span class="text-gray-400 text-xs sm:text-sm italic font-normal">Belum Diatur</span>
                                @endif
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- 2. Installation Section --}}
        <div id="pairingSection"></div>

        {{-- 3. Calibration / Kompensasi Section --}}
        @if ($device->iot_type_id == 1)
            <div class="border border-[#E5E9E2] rounded-2xl overflow-hidden shadow-sm bg-white">
                <div class="bg-[#F8F9F4] px-4 sm:px-5 py-3.5 border-b border-[#E5E9E2] flex justify-between items-center flex-wrap gap-2">
                    <div>
                        <h3 class="font-bold text-gray-800 flex items-center text-sm sm:text-base gap-2">
                            <span class="material-symbols-outlined text-[#1C6B98] text-xl">speed</span>
                            Kompensasi Sensor Moisture
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Offset Aktif saat ini: 
                            <span class="font-semibold {{ ($device->current_moisture_offset ?? 0) >= 0 ? 'text-[#46863C]' : 'text-red-600' }}">
                                {{ ($device->current_moisture_offset ?? 0) >= 0 ? '+' : '' }}{{ number_format($device->current_moisture_offset ?? 0, 2) }}%
                            </span>
                        </p>
                    </div>
                    <div id="calibrationButton"></div>
                </div>
                <div class="p-4">
                    <div id="calibrationHistoryContainer" class="space-y-2 max-h-80 overflow-y-auto">
                        <div class="text-center py-4 text-gray-500 text-xs sm:text-sm">Memuat data kompensasi...</div>
                    </div>
                </div>
            </div>
        @elseif ($device->iot_type_id == 2)
            {{-- SPHA Kompensasi Section (Agitator & Blower) --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                {{-- Agitator Kompensasi Card --}}
                <div class="border border-[#E5E9E2] rounded-2xl overflow-hidden bg-white shadow-sm">
                    <div class="bg-[#F8F9F4] px-4 sm:px-5 py-3.5 border-b border-[#E5E9E2] flex justify-between items-center flex-wrap gap-2">
                        <h3 class="font-bold text-gray-800 flex items-center gap-2 text-sm sm:text-base">
                            <span class="material-symbols-outlined text-[#F08519] text-xl">sync</span>
                            Kompensasi Sensor Agitator
                        </h3>
                        <div id="agitatorCalBtnContainer">
                            @if ($device->is_drying)
                                <button type="button" disabled title="Perangkat sedang melakukan proses pengeringan. Kompensasi agitator tidak dapat dilakukan." class="px-3 py-1.5 bg-gray-300 text-gray-500 text-xs font-semibold rounded-xl cursor-not-allowed flex items-center gap-1.5 shadow-sm">
                                    <span class="material-symbols-outlined text-sm">tune</span> Set Kompensasi
                                </button>
                            @else
                                <button type="button" onclick="openAgitatorModal()" class="px-3.5 py-1.5 bg-[#F08519] text-white text-xs font-semibold rounded-xl hover:bg-[#D97310] transition-all flex items-center gap-1.5 shadow-sm">
                                    <span class="material-symbols-outlined text-sm">tune</span> Set Kompensasi
                                </button>
                            @endif
                        </div>
                    </div>
                    <div class="p-4 sm:p-5 space-y-4">
                        <div class="bg-[#FEF2E6]/70 border border-[#F08519]/20 rounded-2xl p-3.5 flex justify-between items-center">
                            <div>
                                <p class="text-[10px] sm:text-xs text-gray-500 uppercase tracking-wider font-bold">Aturan Server (Aktif)</p>
                                <p class="text-xl font-bold text-gray-800 mt-0.5 tabular-nums" id="currentAgitatorRule">
                                    @if($currentAgitatorCalibration)
                                        <span class="text-[#F08519] font-mono text-2xl font-black mr-1">{{ $currentAgitatorCalibration->operatorType->symbol }}</span> {{ number_format($currentAgitatorCalibration->threshold_value, 2) }}
                                    @else
                                        <span class="text-gray-400 text-xs sm:text-sm italic font-normal">Belum Dikonfigurasi</span>
                                    @endif
                                </p>
                            </div>
                            @if($currentAgitatorCalibration)
                                <div class="text-right text-xs text-gray-500">
                                    <p class="font-medium text-gray-700 flex items-center justify-end gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">edit</span> {{ $currentAgitatorCalibration->user->name ?? 'User' }}</p>
                                    <p class="text-gray-400 mt-0.5 flex items-center justify-end gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">schedule</span> {{ $currentAgitatorCalibration->created_at->format('d/m/Y H:i') }}</p>
                                </div>
                            @endif
                        </div>

                        <div>
                            <h4 class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Riwayat Kompensasi Agitator</h4>
                            <div class="space-y-2 max-h-48 overflow-y-auto pr-1" id="agitatorHistoryList">
                                @forelse($agitatorCalibrationHistory as $item)
                                    <div class="flex justify-between items-center p-2.5 bg-gray-50 hover:bg-gray-100/80 rounded-xl text-xs transition-colors border border-gray-100">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-lg bg-[#FEF2E6] text-[#F08519] flex items-center justify-center font-mono font-bold">{{ $item->operatorType->symbol }}</span>
                                            <span class="font-semibold text-gray-800 text-sm tabular-nums">{{ number_format($item->threshold_value, 2) }}</span>
                                        </div>
                                        <div class="text-right text-gray-500">
                                            <span class="font-medium text-gray-700">{{ $item->user->name ?? 'System' }}</span> &bull; 
                                            <span>{{ $item->created_at->format('d/m/Y H:i') }}</span>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-400 italic text-center py-3">Belum ada riwayat kompensasi agitator.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Blower Kompensasi Card --}}
                <div class="border border-[#E5E9E2] rounded-2xl overflow-hidden bg-white shadow-sm">
                    <div class="bg-[#F8F9F4] px-4 sm:px-5 py-3.5 border-b border-[#E5E9E2] flex justify-between items-center flex-wrap gap-2">
                        <h3 class="font-bold text-gray-800 flex items-center gap-2 text-sm sm:text-base">
                            <span class="material-symbols-outlined text-[#1C6B98] text-xl">air</span>
                            Kompensasi Sensor Blower
                        </h3>
                        <div id="blowerCalBtnContainer">
                            @if ($device->is_drying)
                                <button type="button" disabled title="Perangkat sedang melakukan proses pengeringan. Kompensasi blower tidak dapat dilakukan." class="px-3 py-1.5 bg-gray-300 text-gray-500 text-xs font-semibold rounded-xl cursor-not-allowed flex items-center gap-1.5 shadow-sm">
                                    <span class="material-symbols-outlined text-sm">tune</span> Set Kompensasi
                                </button>
                            @else
                                <button type="button" onclick="openBlowerModal()" class="px-3.5 py-1.5 bg-[#1C6B98] text-white text-xs font-semibold rounded-xl hover:bg-[#155275] transition-all flex items-center gap-1.5 shadow-sm">
                                    <span class="material-symbols-outlined text-sm">tune</span> Set Kompensasi
                                </button>
                            @endif
                        </div>
                    </div>
                    <div class="p-4 sm:p-5 space-y-4">
                        <div class="bg-[#EBF5FA]/70 border border-[#1C6B98]/20 rounded-2xl p-3.5 flex justify-between items-center">
                            <div>
                                <p class="text-[10px] sm:text-xs text-gray-500 uppercase tracking-wider font-bold">Aturan Server (Aktif)</p>
                                <p class="text-xl font-bold text-gray-800 mt-0.5 tabular-nums" id="currentBlowerRule">
                                    @if($currentBlowerCalibration)
                                        <span class="text-[#1C6B98] font-mono text-2xl font-black mr-1">{{ $currentBlowerCalibration->operatorType->symbol }}</span> {{ number_format($currentBlowerCalibration->threshold_value, 2) }}
                                    @else
                                        <span class="text-gray-400 text-xs sm:text-sm italic font-normal">Belum Dikonfigurasi</span>
                                    @endif
                                </p>
                            </div>
                            @if($currentBlowerCalibration)
                                <div class="text-right text-xs text-gray-500">
                                    <p class="font-medium text-gray-700 flex items-center justify-end gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">edit</span> {{ $currentBlowerCalibration->user->name ?? 'User' }}</p>
                                    <p class="text-gray-400 mt-0.5 flex items-center justify-end gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">schedule</span> {{ $currentBlowerCalibration->created_at->format('d/m/Y H:i') }}</p>
                                </div>
                            @endif
                        </div>

                        <div>
                            <h4 class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Riwayat Kompensasi Blower</h4>
                            <div class="space-y-2 max-h-48 overflow-y-auto pr-1" id="blowerHistoryList">
                                @forelse($blowerCalibrationHistory as $item)
                                    <div class="flex justify-between items-center p-2.5 bg-gray-50 hover:bg-gray-100/80 rounded-xl text-xs transition-colors border border-gray-100">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-lg bg-[#EBF5FA] text-[#1C6B98] flex items-center justify-center font-mono font-bold">{{ $item->operatorType->symbol }}</span>
                                            <span class="font-semibold text-gray-800 text-sm tabular-nums">{{ number_format($item->threshold_value, 2) }}</span>
                                        </div>
                                        <div class="text-right text-gray-500">
                                            <span class="font-medium text-gray-700">{{ $item->user->name ?? 'System' }}</span> &bull; 
                                            <span>{{ $item->created_at->format('d/m/Y H:i') }}</span>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-400 italic text-center py-3">Belum ada riwayat kompensasi blower.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- 4. Status History Chart & Timeline Card --}}
        <div class="border border-gray-200/80 rounded-2xl overflow-hidden bg-white shadow-sm">
            <div class="bg-gray-50/80 px-4 sm:px-5 py-3.5 border-b border-gray-200/80 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                <h3 class="font-bold text-gray-800 flex items-center text-sm sm:text-base gap-2">
                    <span class="material-symbols-outlined text-primary text-xl">monitoring</span>
                    Riwayat Status Perangkat (7 Hari Terakhir)
                </h3>
                <div class="flex items-center gap-3 text-[11px] text-gray-500 font-medium">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> 100% Online</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span> Parsial</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Offline</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span> Belum Terdaftar</span>
                </div>
            </div>
            <div class="p-4 sm:p-5">
                <!-- 7-Day Status Heatmap Badges -->
                <div class="grid grid-cols-7 gap-1.5 sm:gap-2.5 mb-5" id="dailyStatusGrid">
                    <div class="col-span-7 text-center py-4 text-xs text-gray-400 animate-pulse">Memuat timeline status...</div>
                </div>

                <!-- Bar Chart (Uptime % per hari) -->
                <div class="relative w-full h-56 sm:h-64">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        {{-- 5. Status Logs Table Card --}}
        <div class="border border-gray-200/80 rounded-2xl overflow-hidden bg-white shadow-sm">
            <div class="bg-gray-50/80 px-4 sm:px-5 py-3.5 border-b border-gray-200/80 flex justify-between items-center flex-wrap gap-2">
                <h3 class="font-bold text-gray-800 flex items-center text-sm sm:text-base gap-2">
                    <span class="material-symbols-outlined text-primary text-xl">format_list_bulleted</span>
                    Log Status Perangkat
                </h3>
                <div class="text-xs sm:text-sm text-gray-500 font-medium">
                    Menampilkan <span id="logFrom" class="font-bold text-gray-700">0</span> - <span id="logTo" class="font-bold text-gray-700">0</span> dari <span id="logTotal" class="font-bold text-gray-700">0</span> data
                </div>
            </div>
            <div class="overflow-x-auto">
                <div class="max-h-96 overflow-y-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50/90 sticky top-0 z-10 shadow-sm backdrop-blur-sm">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Waktu</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Durasi</th>
                            </tr>
                        </thead>
                        <tbody id="statusLogsTable" class="divide-y divide-gray-200 bg-white">
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-gray-500 text-sm">Memuat data...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="px-4 py-3 border-t border-gray-200/80 bg-gray-50/80" id="logPaginationContainer">
                <!-- Pagination akan di-render oleh JavaScript -->
            </div>
        </div>
    </div>

    {{-- MODAL INSTALL --}}
    <div id="pairModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
            <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100">
                <div class="bg-white px-5 pb-5 pt-6 sm:p-6 sm:pb-5">
                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-primary/10 mb-4">
                            <span class="material-symbols-outlined text-primary text-3xl">link</span>
                        </div>
                        <h3 class="text-lg font-bold leading-6 text-gray-900">Pasang Perangkat</h3>
                        <p class="text-xs text-gray-500 mt-1">Pilih Gudang dan Bed Dryer untuk memasang perangkat ini.</p>
                        
                        <div class="mt-4 text-left space-y-3">
                            <!-- 1. Pilih Gudang -->
                            <div>
                                <label for="warehouse_id_modal" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                    Pilih Gudang <span class="text-red-500">*</span>
                                </label>
                                <select id="warehouse_id_modal" class="w-full rounded-xl border border-gray-200 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 bg-gray-50/50 py-2.5 px-3">
                                    <option value="">-- Pilih Gudang --</option>
                                    @php
                                        $warehouses = $bedDryers->pluck('warehouse')->filter()->unique('id')->values();
                                    @endphp
                                    @foreach ($warehouses as $wh)
                                        <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- 2. Pilih Bed Dryer -->
                            <div>
                                <label for="bed_dryer_id_modal" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                    Pilih Bed Dryer <span class="text-red-500">*</span>
                                </label>
                                <select id="bed_dryer_id_modal" disabled class="w-full rounded-xl border border-gray-200 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 bg-gray-50/50 py-2.5 px-3 disabled:opacity-50 disabled:cursor-not-allowed">
                                    <option value="">-- Pilih Gudang Terlebih Dahulu --</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50/80 px-5 py-3.5 sm:flex sm:flex-row-reverse sm:px-6 gap-2 border-t border-gray-100">
                    <button type="button" id="confirmInstallBtn" class="inline-flex w-full justify-center rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90 transition-all sm:w-auto">
                        Pasang
                    </button>
                    <button type="button" id="closeInstallModalBtn" class="mt-2 sm:mt-0 inline-flex w-full justify-center rounded-xl bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 transition-all sm:w-auto">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL CALIBRATION --}}
    <div id="calibrationModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
            <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md border border-gray-100">
                <div class="bg-white px-5 pb-5 pt-6 sm:p-6 sm:pb-5">
                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-primary/10 mb-4">
                            <span class="material-symbols-outlined text-primary text-3xl">tune</span>
                        </div>
                        <h3 class="text-lg font-bold leading-6 text-gray-900">Kompensasi Moisture</h3>
                        <div class="mt-4 text-left">
                            <label for="calibration_offset" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                Offset Kompensasi (%) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" id="calibration_offset" step="0.1" class="w-full rounded-xl border border-gray-200 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 bg-gray-50/50 py-2.5 px-3" placeholder="-50 s/d 50" value="0">
                            <p class="text-xs text-gray-400 mt-1.5">Nilai negatif mengurangi pembacaan, positif menambah</p>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50/80 px-5 py-3.5 sm:flex sm:flex-row-reverse sm:px-6 gap-2 border-t border-gray-100">
                    <button type="button" id="confirmCalibrationBtn" class="inline-flex w-full justify-center rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90 transition-all sm:w-auto">
                        Kirim Kompensasi
                    </button>
                    <button type="button" id="closeCalibrationModalBtn" class="mt-2 sm:mt-0 inline-flex w-full justify-center rounded-xl bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 transition-all sm:w-auto">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL PROGRESS (Loading) --}}
    <div id="progressModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
            <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100">
                <div class="bg-white px-5 pb-5 pt-6 sm:p-6 sm:pb-5">
                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-primary/10 mb-4">
                            <svg class="animate-spin h-7 w-7 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-bold leading-6 text-gray-900" id="progressTitle">Sedang Memproses</h3>
                        <div class="mt-1">
                            <p class="text-xs sm:text-sm text-gray-500" id="progressMessage">Mengirim permintaan ke perangkat...</p>
                        </div>
                        <div class="mt-5 space-y-2.5 text-left bg-gray-50/80 p-4 rounded-xl border border-gray-100">
                            <div class="flex items-center text-xs sm:text-sm" id="step1">
                                <div class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center mr-3 font-semibold text-gray-600">
                                    <span class="text-xs" id="step1Icon">1</span>
                                </div>
                                <span class="text-gray-600 font-medium" id="step1Text">Mengirim permintaan ke perangkat</span>
                            </div>
                            <div class="flex items-center text-xs sm:text-sm" id="step2">
                                <div class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center mr-3 font-semibold text-gray-600">
                                    <span class="text-xs" id="step2Icon">2</span>
                                </div>
                                <span class="text-gray-600 font-medium" id="step2Text">Menunggu konfirmasi dari perangkat</span>
                            </div>
                            <div class="flex items-center text-xs sm:text-sm" id="step3">
                                <div class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center mr-3 font-semibold text-gray-600">
                                    <span class="text-xs" id="step3Icon">3</span>
                                </div>
                                <span class="text-gray-600 font-medium" id="step3Text">Menyimpan data ke basis data</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50/80 px-5 py-3.5 sm:flex sm:flex-row-reverse sm:px-6 border-t border-gray-100">
                    <button type="button" id="cancelProgressBtn" class="inline-flex w-full justify-center rounded-xl bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 transition-all sm:w-auto">
                        Batalkan
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL SUCCESS --}}
    <div id="successModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
            <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md border border-gray-100">
                <div class="bg-white px-5 pb-5 pt-6 sm:p-6 sm:pb-5">
                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-green-100 mb-4">
                            <span class="material-symbols-outlined text-green-600 text-3xl">check_circle</span>
                        </div>
                        <h3 class="text-lg font-bold leading-6 text-gray-900" id="successTitle">Berhasil!</h3>
                        <div class="mt-1">
                            <p class="text-xs sm:text-sm text-gray-500" id="successMessage">Operasi berhasil dilakukan.</p>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50/80 px-5 py-3.5 sm:flex sm:flex-row-reverse sm:px-6 border-t border-gray-100">
                    <button type="button" id="closeSuccessBtn" class="inline-flex w-full justify-center rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90 transition-all sm:w-auto">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL ERROR --}}
    <div id="errorModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
            <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md border border-gray-100">
                <div class="bg-white px-5 pb-5 pt-6 sm:p-6 sm:pb-5">
                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-red-100 mb-4">
                            <span class="material-symbols-outlined text-red-600 text-3xl">cancel</span>
                        </div>
                        <h3 class="text-lg font-bold leading-6 text-gray-900">Gagal!</h3>
                        <div class="mt-1">
                            <p class="text-xs sm:text-sm text-gray-500" id="errorMessage">Terjadi kesalahan saat memproses permintaan.</p>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50/80 px-5 py-3.5 sm:flex sm:flex-row-reverse sm:px-6 border-t border-gray-100">
                    <button type="button" id="closeErrorBtn" class="inline-flex w-full justify-center rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90 transition-all sm:w-auto">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if ($device->iot_type_id == 2)
        {{-- MODAL AGITATOR CALIBRATION --}}
        <div id="agitatorModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="closeAgitatorModal()"></div>
                <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md border border-gray-100">
                    <div class="bg-white px-5 pb-5 pt-6 sm:p-6 sm:pb-5">
                        <div class="text-center sm:text-left">
                            <div class="mx-auto sm:mx-0 flex h-12 w-12 items-center justify-center rounded-2xl bg-primary/10 mb-4">
                                <span class="material-symbols-outlined text-primary text-2xl">sync</span>
                            </div>
                            <h3 class="text-lg font-bold leading-6 text-gray-900">Kompensasi Sensor Agitator</h3>
                            <p class="text-xs text-gray-500 mt-1">Tentukan kondisi threshold server untuk mendeteksi status AKTIF (true) pada sensor Agitator SPHA.</p>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="agitator_operator_type_id" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                        Operator Perbandingan <span class="text-red-500">*</span>
                                    </label>
                                    <select id="agitator_operator_type_id" class="w-full rounded-xl border border-gray-200 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 bg-gray-50/50 py-2.5 px-3">
                                        <option value="">-- Pilih Operator --</option>
                                        @foreach($operationTypes as $op)
                                            <option value="{{ $op->id }}" {{ ($currentAgitatorCalibration && $currentAgitatorCalibration->operator_type_id == $op->id) ? 'selected' : '' }}>
                                                {{ $op->symbol }} ({{ $op->name }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="agitator_threshold_value" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                        Threshold Value <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number" id="agitator_threshold_value" step="0.01" class="w-full rounded-xl border border-gray-200 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 bg-gray-50/50 py-2.5 px-3" placeholder="Contoh: 10.0" value="{{ $currentAgitatorCalibration ? $currentAgitatorCalibration->threshold_value : '0' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50/80 px-5 py-3.5 sm:flex sm:flex-row-reverse sm:px-6 gap-2 border-t border-gray-100">
                        <button type="button" id="confirmAgitatorCalBtn" onclick="submitAgitatorCalibration()" class="inline-flex w-full justify-center rounded-xl bg-[#F08519] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#D97310] transition-all sm:w-auto">
                            Simpan Kompensasi
                        </button>
                        <button type="button" onclick="closeAgitatorModal()" class="mt-2 sm:mt-0 inline-flex w-full justify-center rounded-xl bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 transition-all sm:w-auto">
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- MODAL BLOWER CALIBRATION --}}
        <div id="blowerModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="closeBlowerModal()"></div>
                <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md border border-gray-100">
                    <div class="bg-white px-5 pb-5 pt-6 sm:p-6 sm:pb-5">
                        <div class="text-center sm:text-left">
                            <div class="mx-auto sm:mx-0 flex h-12 w-12 items-center justify-center rounded-2xl bg-primary/10 mb-4">
                                <span class="material-symbols-outlined text-primary text-2xl">air</span>
                            </div>
                            <h3 class="text-lg font-bold leading-6 text-gray-900">Kompensasi Sensor Blower</h3>
                            <p class="text-xs text-gray-500 mt-1">Tentukan kondisi threshold server untuk mendeteksi status AKTIF (true) pada sensor Blower SPHA.</p>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="blower_operator_type_id" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                        Operator Perbandingan <span class="text-red-500">*</span>
                                    </label>
                                    <select id="blower_operator_type_id" class="w-full rounded-xl border border-gray-200 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 bg-gray-50/50 py-2.5 px-3">
                                        <option value="">-- Pilih Operator --</option>
                                        @foreach($operationTypes as $op)
                                            <option value="{{ $op->id }}" {{ ($currentBlowerCalibration && $currentBlowerCalibration->operator_type_id == $op->id) ? 'selected' : '' }}>
                                                {{ $op->symbol }} ({{ $op->name }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="blower_threshold_value" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                        Threshold Value <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number" id="blower_threshold_value" step="0.01" class="w-full rounded-xl border border-gray-200 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 bg-gray-50/50 py-2.5 px-3" placeholder="Contoh: 5.0" value="{{ $currentBlowerCalibration ? $currentBlowerCalibration->threshold_value : '0' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50/80 px-5 py-3.5 sm:flex sm:flex-row-reverse sm:px-6 gap-2 border-t border-gray-100">
                        <button type="button" id="confirmBlowerCalBtn" onclick="submitBlowerCalibration()" class="inline-flex w-full justify-center rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90 transition-all sm:w-auto">
                            Simpan Kompensasi
                        </button>
                        <button type="button" onclick="closeBlowerModal()" class="mt-2 sm:mt-0 inline-flex w-full justify-center rounded-xl bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 transition-all sm:w-auto">
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        // ==================== KONSTANTA ====================
        const deviceId = {{ $device->id }};
        const clientId = {{ Auth::user()->client->id ?? 0 }};
        const isSpr = {{ $device->iot_type_id == 1 ? 'true' : 'false' }};
        const initialIsInstalled = {{ $device->is_paired ? 'true' : 'false' }};
        const initialInstallation = @json($pairingData);

        // ==================== VARIABEL GLOBAL ====================
        let statusChart = null;
        let pollingTimer = null;
        let currentRequestId = null;
        let currentAction = null;
        let pusher = null;
        let channel = null;
        let currentLogPage = 1;
        let totalLogPages = 1;
        let currentIsDrying = {{ $device->is_drying ? 'true' : 'false' }};

        // ==================== FUNGSI BANTUAN ====================
        function formatDuration(seconds) {
            if (!seconds && seconds !== 0) return '-';
            if (seconds < 0) seconds = Math.abs(seconds);

            const days = Math.floor(seconds / 86400);
            const hours = Math.floor((seconds % 86400) / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            const secs = seconds % 60;

            const parts = [];
            if (days > 0) parts.push(`${days} hari`);
            if (hours > 0) parts.push(`${hours} jam`);
            if (minutes > 0) parts.push(`${minutes} menit`);
            if (secs > 0 || parts.length === 0) parts.push(`${secs} detik`);

            return parts.join(' ');
        }

        function getRelativeTime(date) {
            const now = new Date();
            const diffSeconds = Math.floor((now - date) / 1000);
            if (diffSeconds < 60) return `${diffSeconds} detik yang lalu`;
            const diffMinutes = Math.floor(diffSeconds / 60);
            if (diffMinutes < 60) return `${diffMinutes} menit yang lalu`;
            const diffHours = Math.floor(diffMinutes / 60);
            if (diffHours < 24) return `${diffHours} jam yang lalu`;
            return date.toLocaleDateString('id-ID');
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }

        function getActivePairingStatus() {
            // Cek apakah ada pairing aktif
            const pairSection = document.getElementById('pairingSection');
            if (pairSection) {
                const isPaired = pairSection.innerHTML.includes('Lokasi Terpair');
                return isPaired;
            }
            return false;
        }

        function setCancelButtonDisabled(disabled) {
            const cancelBtn = document.getElementById('cancelProgressBtn');
            if (cancelBtn) {
                if (disabled) {
                    cancelBtn.disabled = true;
                    cancelBtn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin mr-1.5">sync</span>Tunggu...';
                    cancelBtn.classList.add('opacity-50', 'cursor-not-allowed');
                    cancelBtn.classList.remove('hover:bg-gray-50');
                } else {
                    cancelBtn.disabled = false;
                    cancelBtn.innerHTML = 'Batalkan';
                    cancelBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                    cancelBtn.classList.add('hover:bg-gray-50');
                }
            }
        }

        // ==================== RENDER LOG STATUS DENGAN DURASI & PAGINATION ====================
        async function loadStatusLogsWithDuration(page = 1) {
            try {
                const response = await fetch(`/client/devices/${deviceId}/status-logs-with-duration?page=${page}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                const data = await response.json();
                if (data.success) {
                    renderStatusLogsTable(data.logs);
                    renderPagination(data.pagination);
                    currentLogPage = data.pagination.current_page;
                    totalLogPages = data.pagination.last_page;

                    // Update info jumlah data
                    document.getElementById('logFrom').innerText = data.pagination.from || 0;
                    document.getElementById('logTo').innerText = data.pagination.to || 0;
                    document.getElementById('logTotal').innerText = data.pagination.total;
                }
            } catch (error) {
                console.error('Error loading status logs with duration:', error);
                const tbody = document.getElementById('statusLogsTable');
                if (tbody) {
                    tbody.innerHTML =
                        '<tr><td colspan="3" class="px-4 py-8 text-center text-red-500">Gagal memuat data</td></tr>';
                }
            }
        }

        function renderStatusLogsTable(logs) {
            const tbody = document.getElementById('statusLogsTable');
            if (!tbody) return;

            if (!logs || logs.length === 0) {
                tbody.innerHTML =
                    '<tr><td colspan="3" class="px-4 py-8 text-center text-gray-500">Belum ada data log</td></tr>';
                return;
            }

            let html = '';
            logs.forEach(log => {
                const date = new Date(log.created_at);
                const isOnline = (log.status === 'online' || log.status === 'on');
                const statusClass = isOnline ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
                const statusText = isOnline ? 'ONLINE' : 'OFFLINE';
                const durationText = log.duration ? formatDuration(log.duration) : '-';

                html += `
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-4 py-2 text-sm text-gray-600">${date.toLocaleString('id-ID')}</td>
                    <td class="px-4 py-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ${statusClass}">
                            ${statusText}
                        </span>
                    </td>
                    <td class="px-4 py-2 text-sm font-mono ${durationText !== '-' ? (isOnline ? 'text-green-600' : 'text-red-600') : 'text-gray-400'}">
                        ${durationText}
                    </td>
                </tr>
            `;
            });

            tbody.innerHTML = html;
        }

        function renderPagination(pagination) {
            const container = document.getElementById('logPaginationContainer');
            if (!container) return;

            if (!pagination || pagination.last_page <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = '<div class="flex justify-center gap-2">';

            // Previous button
            if (pagination.current_page > 1) {
                html += `<button onclick="loadStatusLogsWithDuration(${pagination.current_page - 1})" class="px-3 py-1 rounded-xl text-sm bg-white border border-gray-300 hover:bg-gray-100 transition-colors inline-flex items-center">
                        <span class="material-symbols-outlined text-sm">chevron_left</span>
                    </button>`;
            } else {
                html += `<button disabled class="px-3 py-1 rounded-xl text-sm bg-gray-100 text-gray-400 cursor-not-allowed inline-flex items-center">
                        <span class="material-symbols-outlined text-sm">chevron_left</span>
                    </button>`;
            }

            // Page numbers
            const startPage = Math.max(1, pagination.current_page - 2);
            const endPage = Math.min(pagination.last_page, startPage + 4);

            for (let i = startPage; i <= endPage; i++) {
                if (i === pagination.current_page) {
                    html += `<button class="px-3 py-1 rounded-xl text-sm bg-primary text-white font-medium">${i}</button>`;
                } else {
                    html +=
                        `<button onclick="loadStatusLogsWithDuration(${i})" class="px-3 py-1 rounded-xl text-sm bg-white border border-gray-300 hover:bg-gray-100 transition-colors font-medium">${i}</button>`;
                }
            }

            // Next button
            if (pagination.current_page < pagination.last_page) {
                html += `<button onclick="loadStatusLogsWithDuration(${pagination.current_page + 1})" class="px-3 py-1 rounded-xl text-sm bg-white border border-gray-300 hover:bg-gray-100 transition-colors inline-flex items-center">
                        <span class="material-symbols-outlined text-sm">chevron_right</span>
                    </button>`;
            } else {
                html += `<button disabled class="px-3 py-1 rounded-xl text-sm bg-gray-100 text-gray-400 cursor-not-allowed inline-flex items-center">
                        <span class="material-symbols-outlined text-sm">chevron_right</span>
                    </button>`;
            }

            html += '</div>';
            container.innerHTML = html;
        }

        // ==================== LOAD DATA DEVICE ====================
        async function loadDeviceData() {
            try {
                const response = await fetch(`/client/devices/${deviceId}/data`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                const data = await response.json();
                if (data.success) {
                    updateUI(data.device);
                    renderInstallationSection(data.device.is_paired, data.device.pairing);
                    if (isSpr) renderCalibrationButton(data.device);
                    if (!isSpr) renderSphaCalibrationButtons(data.device);
                }
            } catch (error) {
                console.error('Error loading device data:', error);
            }
        }

        function updateUI(device) {
            currentIsDrying = device.is_drying;
            const badgeEl = document.getElementById('deviceStatusBadge');
            const onlineStatusEl = document.getElementById('deviceOnlineStatus');
            const operationalEl = document.getElementById('operationalStatus');

            if (device.has_pending_request) {
                badgeEl.innerHTML =
                    `<span class="material-symbols-outlined text-xs animate-spin mr-1">sync</span> ${device.pending_request?.action === 'pair' ? 'MEMASANG...' : 'MELEPAS...'}`;
                badgeEl.className =
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-yellow-500 text-white';
                onlineStatusEl.innerHTML =
                    `<span class="material-symbols-outlined text-yellow-500 text-base animate-spin">sync</span> <span class="text-yellow-600">${device.pending_request?.action === 'pair' ? 'Proses Pemasangan...' : 'Proses Pelepasan...'}</span>`;
                operationalEl.innerHTML =
                    `<span class="text-yellow-600 inline-flex items-center"><span class="material-symbols-outlined text-sm mr-1">hourglass_empty</span> ${device.pending_request?.action === 'pair' ? 'Memasang...' : 'Melepas...'}</span>`;
            } else if (device.is_drying) {
                badgeEl.innerHTML = `<span class="material-symbols-outlined text-xs mr-1">local_fire_department</span> DRYING`;
                badgeEl.className =
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-500 text-white';
                onlineStatusEl.innerHTML =
                    `<span class="material-symbols-outlined text-orange-500 text-base">local_fire_department</span> <span class="text-orange-600">Sedang melakukan pengeringan</span>`;
                operationalEl.innerHTML =
                    `<span class="text-orange-600 inline-flex items-center"><span class="material-symbols-outlined text-sm mr-1">local_fire_department</span> Sedang Mengering</span>`;
            } else if (device.is_online) {
                badgeEl.innerHTML = `<span class="w-1.5 h-1.5 bg-white rounded-full animate-pulse mr-1"></span> ONLINE`;
                badgeEl.className =
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-500 text-white';
                onlineStatusEl.innerHTML =
                    `<span class="material-symbols-outlined text-emerald-500 text-base">wifi</span> <span class="text-emerald-600">Online</span>`;
                operationalEl.innerHTML =
                    `<span class="text-emerald-600 inline-flex items-center"><span class="material-symbols-outlined text-sm mr-1">check_circle</span> Siap Digunakan</span>`;
            } else {
                badgeEl.innerHTML = `<span class="w-1.5 h-1.5 bg-white rounded-full mr-1"></span> OFFLINE`;
                badgeEl.className =
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-500 text-white';
                onlineStatusEl.innerHTML =
                    `<span class="material-symbols-outlined text-gray-500 text-base">wifi_off</span> <span class="text-gray-600">Offline</span>`;
                operationalEl.innerHTML =
                    `<span class="text-gray-500 inline-flex items-center"><span class="material-symbols-outlined text-sm mr-1">cancel</span> Tidak Tersedia</span>`;
            }

            if (device.last_seen_at) {
                const lastSeenDate = new Date(device.last_seen_at);
                document.getElementById('lastSeenText').innerHTML = getRelativeTime(lastSeenDate);
                document.getElementById('lastSeenExact').innerHTML = lastSeenDate.toLocaleString('id-ID');
            }

            if (isSpr && device.current_moisture_offset !== undefined) {
                const offsetEl = document.getElementById('currentOffset');
                if (offsetEl) {
                    const offset = parseFloat(device.current_moisture_offset).toFixed(2);
                    offsetEl.innerHTML = `${offset} %`;
                    offsetEl.className =
                        `text-2xl font-bold mt-1 ${offset == 0 ? 'text-gray-600' : (offset > 0 ? 'text-green-600' : 'text-red-600')}`;
                }
            }
        }

        // ==================== RENDER INSTALLATION SECTION ====================
        function renderInstallationSection(isPaired, pairing) {
            const container = document.getElementById('pairingSection');
            if (!container) return;

            const badgeHtml = document.getElementById('deviceStatusBadge')?.innerHTML || '';
            const isOnline = badgeHtml.includes('ONLINE');
            const isDrying = document.getElementById('operationalStatus')?.innerHTML?.includes('Mengering') || false;
            const hasPending = badgeHtml.includes('MEMASANG') || badgeHtml.includes('MELEPAS') || badgeHtml.includes('INSTALLING') || badgeHtml.includes('UNINSTALLING');

            if (isPaired && !hasPending && pairing) {
                const bedDryerName = pairing.bed_dryer_name || 'Bed Dryer Tidak Diketahui';
                const warehouseName = pairing.warehouse_name || 'Gudang Tidak Diketahui';
                const fullAddress = pairing.full_address || '-';

                container.innerHTML = `
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-2xl p-4 sm:p-5 border border-blue-100/80">
                        <div class="flex items-start justify-between flex-wrap gap-4">
                            <div class="flex items-start space-x-3 sm:space-x-4">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-100 rounded-2xl flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-blue-600 text-xl sm:text-2xl">location_on</span>
                                </div>
                                <div class="space-y-1">
                                    <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-blue-500">Lokasi Terpasang</p>
                                    <p class="text-base sm:text-lg font-bold text-gray-900 flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-primary text-base">thermostat</span>
                                        ${escapeHtml(bedDryerName)}
                                    </p>
                                    <p class="text-xs sm:text-sm font-semibold text-gray-700 flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-gray-500 text-base">warehouse</span>
                                        ${escapeHtml(warehouseName)}
                                    </p>
                                    <p class="text-xs text-gray-500 flex items-start gap-1.5 mt-0.5">
                                        <span class="material-symbols-outlined text-gray-400 text-base shrink-0 mt-0.5">map</span>
                                        <span>${escapeHtml(fullAddress)}</span>
                                    </p>
                                </div>
                            </div>
                            <div id="unpairButton"></div>
                        </div>
                    </div>
                `;
                renderUnpairButton(isOnline, isDrying, hasPending);
            } else if (!isPaired && !hasPending) {
                let disabledMsg = '';
                let canInstall = true;

                if (!isOnline) {
                    disabledMsg = 'Perangkat offline';
                    canInstall = false;
                } else if (isDrying) {
                    disabledMsg = 'Perangkat sedang mengering';
                    canInstall = false;
                }

                container.innerHTML = `
                    <div class="bg-gradient-to-r from-gray-50 to-gray-100 rounded-2xl p-4 sm:p-5 border border-gray-200/80">
                        <div class="flex items-start justify-between flex-wrap gap-4">
                            <div class="flex items-start space-x-3 sm:space-x-4">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-gray-200 rounded-2xl flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-gray-500 text-xl sm:text-2xl">warning</span>
                                </div>
                                <div>
                                    <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-gray-400">Belum Terpasang</p>
                                    <p class="text-base sm:text-lg font-semibold text-gray-700 mt-0.5">Perangkat belum dipasang ke Bed Dryer</p>
                                    ${disabledMsg ? `<p class="text-xs text-red-500 mt-1 font-medium">${disabledMsg}</p>` : ''}
                                </div>
                            </div>
                            <div id="pairButton"></div>
                        </div>
                    </div>
                `;
                renderInstallButton(canInstall);
            }
        }

        function renderInstallButton(canInstall) {
            const container = document.getElementById('pairButton');
            if (!container) return;

            if (canInstall) {
                container.innerHTML =
                    `<button onclick="showInstallModal()" class="px-4 py-2 bg-primary text-white text-sm rounded-xl hover:bg-primary/90 transition-all font-semibold shadow-sm inline-flex items-center"><span class="material-symbols-outlined text-base mr-1.5">link</span>Pasang Perangkat</button>`;
            } else {
                container.innerHTML =
                    `<button disabled class="px-4 py-2 bg-gray-300 text-gray-500 text-sm rounded-xl cursor-not-allowed font-semibold shadow-sm inline-flex items-center"><span class="material-symbols-outlined text-base mr-1.5">link</span>Pasang Perangkat</button>`;
            }
        }

        function renderUnpairButton(isOnline, isDrying, hasPending) {
            const container = document.getElementById('unpairButton');
            if (!container) return;

            if (isOnline && !isDrying && !hasPending) {
                container.innerHTML =
                    `<button onclick="confirmUnpair()" class="px-4 py-2 bg-red-500 text-white text-sm rounded-xl hover:bg-red-600 transition-all font-semibold shadow-sm inline-flex items-center"><span class="material-symbols-outlined text-base mr-1.5">link_off</span>Lepas Perangkat</button>`;
            } else {
                container.innerHTML =
                    `<button disabled class="px-4 py-2 bg-gray-300 text-gray-500 text-sm rounded-xl cursor-not-allowed font-semibold shadow-sm inline-flex items-center"><span class="material-symbols-outlined text-base mr-1.5">link_off</span>Lepas Perangkat</button>`;
            }
        }

        // ==================== KALIBRASI ====================
        function renderCalibrationButton(device) {
            const container = document.getElementById('calibrationButton');
            if (!container || !isSpr) return;

            const isOnline = device.is_online;
            const isDrying = device.is_drying;
            const hasPendingCal = device.has_pending_calibration;

            if (isOnline && !isDrying && !hasPendingCal) {
                container.innerHTML =
                    `<button onclick="showCalibrationModal()" class="px-4 py-2 bg-[#1C6B98] text-white text-sm rounded-xl hover:bg-[#155275] transition-all font-semibold shadow-sm inline-flex items-center"><span class="material-symbols-outlined text-base mr-1.5">tune</span>Set Kompensasi</button>`;
            } else {
                let title = '';
                if (!isOnline) title = 'Perangkat offline';
                else if (isDrying) title = 'Perangkat sedang mengering';
                else if (hasPendingCal) title = 'Sedang proses kompensasi';
                container.innerHTML =
                    `<button disabled class="px-4 py-2 bg-gray-300 text-gray-500 text-sm rounded-xl cursor-not-allowed font-semibold shadow-sm inline-flex items-center" title="${title}"><span class="material-symbols-outlined text-base mr-1.5">tune</span>Set Kompensasi</button>`;
            }
        }

        async function loadCalibrationHistory(page = 1) {
            if (!isSpr) return;

            try {
                const response = await fetch(`/client/devices/${deviceId}/calibration-history?page=${page}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                const data = await response.json();

                const container = document.getElementById('calibrationHistoryContainer');
                if (data.success && data.data && data.data.length > 0) {
                    let html = '<div class="space-y-2">';
                    data.data.forEach(cal => {
                        const dateStr = cal.created_at || cal.calibrated_at;
                        const date = dateStr ? new Date(dateStr) : null;
                        const formattedDate = date && !isNaN(date.getTime()) ? date.toLocaleString('id-ID') : '-';

                        const offsetNum = parseFloat(cal.calibration_offset || 0);
                        const offsetFormatted = (offsetNum >= 0 ? '+' : '') + offsetNum.toFixed(2) + '%';
                        const offsetClass = offsetNum == 0 ? 'text-gray-700 font-semibold' : (offsetNum > 0 ? 'text-green-600 font-bold' : 'text-red-600 font-bold');

                        let statusBadge = '';
                        if (cal.is_success === true) {
                            statusBadge = '<span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-medium bg-green-100 text-green-800"><span class="material-symbols-outlined text-xs mr-1">check_circle</span>Berhasil</span>';
                        } else if (cal.is_success === false) {
                            statusBadge = '<span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-medium bg-red-100 text-red-800"><span class="material-symbols-outlined text-xs mr-1">cancel</span>Gagal</span>';
                        } else {
                            statusBadge = '<span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-medium bg-yellow-100 text-yellow-800"><span class="material-symbols-outlined text-xs animate-spin mr-1">sync</span>Pending</span>';
                        }

                        const userName = cal.user ? cal.user.name : (cal.user_name || 'System');

                        html += `
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded-xl hover:bg-gray-100 transition-colors border border-gray-100">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm ${offsetClass}">${offsetFormatted}</span>
                                    ${statusBadge}
                                </div>
                                <p class="text-xs text-gray-500 inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-gray-400 text-xs">person</span> ${userName}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-500 inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-gray-400 text-xs">schedule</span>${formattedDate}
                                </p>
                            </div>
                        </div>
                    `;
                    });
                    html += '</div>';

                    if (data.pagination && data.pagination.last_page > 1) {
                        html += '<div class="flex justify-center gap-2 mt-4">';
                        for (let i = 1; i <= data.pagination.last_page; i++) {
                            html +=
                                `<button onclick="loadCalibrationHistory(${i})" class="px-3 py-1 rounded text-sm ${i === data.pagination.current_page ? 'bg-primary text-white' : 'bg-gray-200 hover:bg-gray-300'}">${i}</button>`;
                        }
                        html += '</div>';
                    }
                    container.innerHTML = html;
                } else {
                    container.innerHTML =
                        '<div class="text-center py-6 text-gray-500"><span class="material-symbols-outlined text-gray-300 text-4xl mb-2 block">history</span>Belum ada riwayat kompensasi</div>';
                }
            } catch (error) {
                console.error('Error loading calibration history:', error);
                document.getElementById('calibrationHistoryContainer').innerHTML =
                    '<div class="text-center py-4 text-red-500">Gagal memuat riwayat kompensasi</div>';
            }
        }

        // ==================== STATUS HISTORY CHART & TIMELINE ====================
        async function loadStatusHistory() {
            try {
                const response = await fetch(`/client/devices/${deviceId}/status-history?days=7`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                const data = await response.json();
                if (data.success && data.data.daily_data) {
                    renderDailyStatusGrid(data.data.daily_data);
                    renderStatusChart(data.data.daily_data);
                }
            } catch (error) {
                console.error('Error loading status history:', error);
            }
        }

        function renderDailyStatusGrid(dailyData) {
            const grid = document.getElementById('dailyStatusGrid');
            if (!grid) return;

            let html = '';
            dailyData.forEach(item => {
                let bgClass = 'bg-slate-100 text-slate-400 border-slate-200';
                let barClass = 'bg-slate-300';
                let statusText = 'Belum Terdaftar';

                if (item.is_registered) {
                    if (item.status_summary === 'online') {
                        bgClass = 'bg-emerald-50 text-emerald-700 border-emerald-200/80';
                        barClass = 'bg-emerald-500';
                        statusText = '100% Online';
                    } else if (item.status_summary === 'partial') {
                        bgClass = 'bg-amber-50 text-amber-700 border-amber-200/80';
                        barClass = 'bg-amber-400';
                        statusText = `${item.online_percentage}% Online`;
                    } else {
                        bgClass = 'bg-rose-50 text-rose-700 border-rose-200/80';
                        barClass = 'bg-rose-500';
                        statusText = 'Offline';
                    }
                }

                html += `
                    <div class="p-2 sm:p-2.5 rounded-xl border text-center ${bgClass} transition-all duration-200 hover:scale-[1.02]">
                        <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">${escapeHtml(item.day_name)}</p>
                        <p class="text-xs font-bold text-gray-800 my-0.5">${escapeHtml(item.label)}</p>
                        <div class="w-full ${barClass} h-1.5 rounded-full mt-1"></div>
                        <p class="text-[9px] font-semibold mt-1.5 truncate">${statusText}</p>
                    </div>
                `;
            });

            grid.innerHTML = html;
        }

        function renderStatusChart(dailyData) {
            const canvas = document.getElementById('statusChart');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');

            if (statusChart) {
                statusChart.destroy();
            }

            const labels = dailyData.map(d => `${d.day_name} (${d.label})`);
            const percentages = dailyData.map(d => d.is_registered ? d.online_percentage : 0);
            const barColors = dailyData.map(d => {
                if (!d.is_registered) return 'rgba(203, 213, 225, 0.4)'; // Slate 300
                if (d.status_summary === 'online') return '#10b981'; // Emerald 500
                if (d.status_summary === 'partial') return '#f59e0b'; // Amber 500
                return '#f43f5e'; // Rose 500
            });

            statusChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Persentase Uptime (%)',
                        data: percentages,
                        backgroundColor: barColors,
                        borderRadius: 8,
                        borderSkipped: false,
                        barThickness: 24
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            min: 0,
                            max: 100,
                            grid: {
                                color: 'rgba(226, 232, 240, 0.7)',
                                borderDash: [4, 4],
                                drawBorder: false
                            },
                            ticks: {
                                stepSize: 25,
                                color: '#64748b',
                                font: { family: 'Inter, system-ui, sans-serif', size: 10, weight: '500' },
                                callback: (val) => `${val}%`
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: {
                                color: '#475569',
                                font: { family: 'Inter, system-ui, sans-serif', size: 10, weight: '600' }
                            }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#f8fafc',
                            bodyColor: '#f8fafc',
                            titleFont: { family: 'Inter, system-ui, sans-serif', size: 11, weight: 'bold' },
                            bodyFont: { family: 'Inter, system-ui, sans-serif', size: 12 },
                            padding: 12,
                            cornerRadius: 10,
                            displayColors: false,
                            callbacks: {
                                title: (items) => items[0] ? items[0].label : '',
                                label: (context) => {
                                    const index = context.dataIndex;
                                    const item = dailyData[index];
                                    if (!item.is_registered) {
                                        return 'Status: ⚪ Belum Terdaftar';
                                    }
                                    return `Uptime Harian: ${item.online_percentage}% (${item.status_summary.toUpperCase()})`;
                                }
                            }
                        }
                    }
                }
            });
        }

        // ==================== MODAL HANDLERS ====================
        const allBedDryersModal = [
            @foreach ($bedDryers as $bd)
            {
                id: {{ $bd->id }},
                warehouse_id: {{ $bd->warehouse_id }},
                name: "{{ addslashes($bd->name) }}"
            },
            @endforeach
        ];

        const modalWarehouseSelect = document.getElementById('warehouse_id_modal');
        const modalBedDryerSelect = document.getElementById('bed_dryer_id_modal');

        if (modalWarehouseSelect && modalBedDryerSelect) {
            modalWarehouseSelect.addEventListener('change', function() {
                const selectedWarehouseId = this.value;
                modalBedDryerSelect.innerHTML = '';

                if (!selectedWarehouseId) {
                    modalBedDryerSelect.disabled = true;
                    modalBedDryerSelect.innerHTML = '<option value="">-- Pilih Gudang Terlebih Dahulu --</option>';
                    return;
                }

                const filtered = allBedDryersModal.filter(bd => bd.warehouse_id == selectedWarehouseId);

                if (filtered.length === 0) {
                    modalBedDryerSelect.disabled = true;
                    modalBedDryerSelect.innerHTML = '<option value="">Tidak ada Bed Dryer di gudang ini</option>';
                    return;
                }

                modalBedDryerSelect.disabled = false;
                let options = '<option value="">-- Pilih Bed Dryer --</option>';
                filtered.forEach(bd => {
                    options += `<option value="${bd.id}">${escapeHtml(bd.name)}</option>`;
                });
                modalBedDryerSelect.innerHTML = options;
            });
        }

        function showInstallModal() {
            if (modalWarehouseSelect) modalWarehouseSelect.value = '';
            if (modalBedDryerSelect) {
                modalBedDryerSelect.disabled = true;
                modalBedDryerSelect.innerHTML = '<option value="">-- Pilih Gudang Terlebih Dahulu --</option>';
            }
            document.getElementById('pairModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeInstallModal() {
            document.getElementById('pairModal').classList.add('hidden');
            document.body.style.overflow = '';
        }

        async function confirmInstall() {
            const bedDryerId = document.getElementById('bed_dryer_id_modal').value;
            if (!bedDryerId) {
                showErrorModal('Silakan pilih Bed Dryer terlebih dahulu');
                return;
            }
            closeInstallModal();
            showProgressModal('Pasang Perangkat', 'pair');

            try {
                const response = await fetch(`/client/devices/${deviceId}/pair`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        bed_dryer_id: bedDryerId
                    })
                });
                const data = await response.json();
                if (data.success) {
                    currentRequestId = data.request_id;
                    currentAction = 'pair';
                    startPolling();
                    updateProgressStep(1, 'success', 'Permintaan terkirim');
                    updateProgressStep(2, 'loading', 'Menunggu konfirmasi...');
                    setCancelButtonDisabled(true);
                } else {
                    hideProgressModal();
                    showErrorModal(data.message || 'Gagal mengirim permintaan');
                }
            } catch (error) {
                hideProgressModal();
                showErrorModal('Terjadi kesalahan jaringan');
            }
        }

        async function confirmUnpair() {
            if (!confirm('Apakah Anda yakin ingin melepas (unpair) perangkat ini?\n\nCatatan: Data pemasangan akan tetap tersimpan sebagai riwayat.')) return;

            showProgressModal('Lepas Perangkat', 'unpair');

            try {
                const response = await fetch(`/client/devices/${deviceId}/unpair`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    currentRequestId = data.request_id;
                    currentAction = 'unpair';
                    startPolling();
                    updateProgressStep(1, 'success', 'Permintaan terkirim');
                    updateProgressStep(2, 'loading', 'Menunggu konfirmasi...');
                    setCancelButtonDisabled(true);
                } else {
                    hideProgressModal();
                    showErrorModal(data.message || 'Gagal mengirim permintaan');
                }
            } catch (error) {
                hideProgressModal();
                showErrorModal('Terjadi kesalahan jaringan');
            }
        }

        function showCalibrationModal() {
            const offsetInput = document.getElementById('calibration_offset');
            if (offsetInput) offsetInput.value = 0;
            document.getElementById('calibrationModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeCalibrationModal() {
            document.getElementById('calibrationModal').classList.add('hidden');
            document.body.style.overflow = '';
        }

        async function confirmCalibration() {
            const offset = parseFloat(document.getElementById('calibration_offset').value);
            if (isNaN(offset) || offset < -50 || offset > 50) {
                showErrorModal('Offset harus antara -50 dan 50');
                return;
            }
            closeCalibrationModal();
            showProgressModal('Kompensasi Moisture', 'calibration');

            try {
                const response = await fetch(`/client/devices/${deviceId}/calibrate`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        calibration_offset: offset
                    })
                });
                const data = await response.json();
                if (data.success) {
                    currentRequestId = data.request_id;
                    currentAction = 'calibration';
                    startPolling();
                    updateProgressStep(1, 'success', 'Permintaan terkirim');
                    updateProgressStep(2, 'loading', 'Menunggu konfirmasi...');
                    setCancelButtonDisabled(true);
                } else {
                    hideProgressModal();
                    showErrorModal(data.message || 'Gagal mengirim permintaan');
                }
            } catch (error) {
                hideProgressModal();
                showErrorModal('Terjadi kesalahan jaringan');
            }
        }

        // ==================== POLLING & PROGRESS MODAL ====================
        function startPolling() {
            if (pollingTimer) clearInterval(pollingTimer);

            pollingTimer = setInterval(async () => {
                try {
                    let url;
                    if (currentAction === 'calibration') {
                        url = `/client/devices/calibration/${currentRequestId}/status`;
                    } else {
                        url = `/client/devices/request/${currentRequestId}/status`;
                    }

                    const response = await fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await response.json();

                    if (data.status === 'confirmed') {
                        clearInterval(pollingTimer);
                        updateProgressStep(2, 'success', 'Perangkat mengkonfirmasi');
                        updateProgressStep(3, 'success', 'Data tersimpan');

                        setTimeout(() => {
                            hideProgressModal();
                            showSuccessModal(currentAction === 'calibration' ? 'Kompensasi berhasil!' : (
                                currentAction === 'pair' ? 'Pemasangan berhasil!' :
                                'Pelepasan berhasil!'));
                            setTimeout(() => window.location.reload(), 2000);
                        }, 1500);
                    } else if (data.status === 'failed' || data.status === 'timeout') {
                        clearInterval(pollingTimer);
                        hideProgressModal();
                        showErrorModal(data.error_message || 'Permintaan gagal');
                        setTimeout(() => window.location.reload(), 2000);
                    } else if (data.status === 'cancelled') {
                        clearInterval(pollingTimer);
                        hideProgressModal();
                        showErrorModal('Permintaan dibatalkan');
                        setTimeout(() => window.location.reload(), 2000);
                    }
                } catch (error) {
                    console.error('Polling error:', error);
                }
            }, 2000);
        }

        function showProgressModal(title, action) {
            document.getElementById('progressTitle').innerHTML = title;
            document.getElementById('progressMessage').innerHTML =
                `Mengirim permintaan ${action === 'pair' ? 'pemasangan' : (action === 'unpair' ? 'pelepasan' : 'kompensasi')} ke perangkat...`;

            // Reset steps
            for (let i = 1; i <= 3; i++) {
                const iconEl = document.getElementById(`step${i}Icon`);
                if (iconEl) {
                    iconEl.innerHTML = `<span class="text-xs">${i}</span>`;
                    iconEl.parentElement.classList.remove('bg-primary', 'bg-green-500', 'bg-red-500');
                    iconEl.parentElement.classList.add('bg-gray-200');
                }
                const textEl = document.getElementById(`step${i}Text`);
                if (textEl) {
                    if (i === 1) textEl.innerHTML = 'Mengirim permintaan ke perangkat';
                    else if (i === 2) textEl.innerHTML = 'Menunggu konfirmasi dari perangkat';
                    else textEl.innerHTML = 'Menyimpan data ke basis data';
                }
            }

            document.getElementById('progressModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';

            // Reset cancel button to enabled initially
            setCancelButtonDisabled(false);

            // Step 1: Loading (Sending request to device)
            updateProgressStep(1, 'loading', 'Mengirim permintaan ke perangkat...');
        }

        function updateProgressStep(step, status, message) {
            const iconEl = document.getElementById(`step${step}Icon`);
            const textEl = document.getElementById(`step${step}Text`);

            if (!iconEl || !textEl) return;

            textEl.innerHTML = message;

            if (status === 'loading') {
                iconEl.innerHTML =
                    `<svg class="animate-spin h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>`;
                iconEl.parentElement.classList.remove('bg-gray-200', 'bg-green-500', 'bg-red-500');
                iconEl.parentElement.classList.add('bg-primary');
            } else if (status === 'success') {
                iconEl.innerHTML = `<span class="material-symbols-outlined text-xs text-white">check</span>`;
                iconEl.parentElement.classList.remove('bg-gray-200', 'bg-primary', 'bg-red-500');
                iconEl.parentElement.classList.add('bg-green-500');
            } else if (status === 'error') {
                iconEl.innerHTML = `<span class="material-symbols-outlined text-xs text-white">close</span>`;
                iconEl.parentElement.classList.remove('bg-gray-200', 'bg-primary', 'bg-green-500');
                iconEl.parentElement.classList.add('bg-red-500');
            }
        }

        function hideProgressModal() {
            if (pollingTimer) clearInterval(pollingTimer);
            document.getElementById('progressModal').classList.add('hidden');
            document.body.style.overflow = '';
            setCancelButtonDisabled(false);
        }

        async function cancelCurrentRequest() {
            if (!currentRequestId) return;

            try {
                let url;
                if (currentAction === 'calibration') {
                    url = `/client/devices/calibration/${currentRequestId}/cancel`;
                } else {
                    url = `/client/devices/request/${currentRequestId}/cancel`;
                }

                await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                clearInterval(pollingTimer);
                hideProgressModal();
                showErrorModal('Request dibatalkan');
                setTimeout(() => window.location.reload(), 2000);
            } catch (error) {
                console.error('Cancel error:', error);
            }
        }

        // ==================== MODAL SUCCESS/ERROR ====================
        function showSuccessModal(message) {
            document.getElementById('successTitle').innerHTML = 'Berhasil!';
            document.getElementById('successMessage').innerHTML = message;
            document.getElementById('successModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function showErrorModal(message) {
            document.getElementById('errorMessage').innerHTML = message;
            document.getElementById('errorModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeSuccessModal() {
            document.getElementById('successModal').classList.add('hidden');
            document.body.style.overflow = '';
        }

        function closeErrorModal() {
            document.getElementById('errorModal').classList.add('hidden');
            document.body.style.overflow = '';
        }

        // ==================== SPHA AGITATOR & BLOWER CALIBRATION ====================
        function renderSphaCalibrationButtons(device) {
            const agitatorContainer = document.getElementById('agitatorCalBtnContainer');
            const blowerContainer = document.getElementById('blowerCalBtnContainer');

            if (device.is_drying) {
                if (agitatorContainer) {
                    agitatorContainer.innerHTML = `<button type="button" disabled title="Perangkat sedang melakukan proses pengeringan. Kompensasi agitator tidak dapat dilakukan." class="px-3 py-1.5 bg-gray-300 text-gray-500 text-xs font-semibold rounded-xl cursor-not-allowed flex items-center gap-1.5 shadow-sm"><span class="material-symbols-outlined text-sm">tune</span> Set Kompensasi</button>`;
                }
                if (blowerContainer) {
                    blowerContainer.innerHTML = `<button type="button" disabled title="Perangkat sedang melakukan proses pengeringan. Kompensasi blower tidak dapat dilakukan." class="px-3 py-1.5 bg-gray-300 text-gray-500 text-xs font-semibold rounded-xl cursor-not-allowed flex items-center gap-1.5 shadow-sm"><span class="material-symbols-outlined text-sm">tune</span> Set Kompensasi</button>`;
                }
            } else {
                if (agitatorContainer) {
                    agitatorContainer.innerHTML = `<button type="button" onclick="openAgitatorModal()" class="px-3.5 py-1.5 bg-[#F08519] text-white text-xs font-semibold rounded-xl hover:bg-[#D97310] transition-all flex items-center gap-1.5 shadow-sm"><span class="material-symbols-outlined text-sm">tune</span> Set Kompensasi</button>`;
                }
                if (blowerContainer) {
                    blowerContainer.innerHTML = `<button type="button" onclick="openBlowerModal()" class="px-3.5 py-1.5 bg-[#1C6B98] text-white text-xs font-semibold rounded-xl hover:bg-[#155275] transition-all flex items-center gap-1.5 shadow-sm"><span class="material-symbols-outlined text-sm">tune</span> Set Kompensasi</button>`;
                }
            }
        }

        function openAgitatorModal() {
            if (currentIsDrying) {
                showErrorModal('Perangkat sedang melakukan proses pengeringan. Kompensasi agitator tidak dapat dilakukan. Silakan tunggu hingga proses pengeringan selesai.');
                return;
            }
            const modal = document.getElementById('agitatorModal');
            if (modal) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeAgitatorModal() {
            const modal = document.getElementById('agitatorModal');
            if (modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }
        }

        async function submitAgitatorCalibration() {
            if (currentIsDrying) {
                showErrorModal('Perangkat sedang melakukan proses pengeringan. Kompensasi agitator tidak dapat dilakukan. Silakan tunggu hingga proses pengeringan selesai.');
                return;
            }
            const operatorTypeId = document.getElementById('agitator_operator_type_id')?.value;
            const thresholdValue = document.getElementById('agitator_threshold_value')?.value || document.getElementById('agitator_current_offset')?.value;

            if (!operatorTypeId || thresholdValue === '' || thresholdValue === undefined) {
                showErrorModal('Silakan isi operator dan threshold value agitator dengan benar.');
                return;
            }

            const btn = document.getElementById('confirmAgitatorCalBtn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin mr-1.5">sync</span>Menyimpan...';
            }

            try {
                const response = await fetch(`/client/devices/${deviceId}/calibrate-agitator`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        operator_type_id: operatorTypeId,
                        threshold_value: parseFloat(thresholdValue)
                    })
                });

                const data = await response.json();
                closeAgitatorModal();

                if (data.success) {
                    showSuccessModal(data.message || 'Kompensasi Agitator berhasil disimpan.');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    showErrorModal(data.message || 'Gagal menyimpan kompensasi agitator.');
                }
            } catch (error) {
                console.error('Error calibrating agitator:', error);
                closeAgitatorModal();
                showErrorModal('Terjadi kesalahan koneksi saat menyimpan kompensasi agitator.');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = 'Simpan Kompensasi';
                }
            }
        }

        function openBlowerModal() {
            if (currentIsDrying) {
                showErrorModal('Perangkat sedang melakukan proses pengeringan. Kompensasi blower tidak dapat dilakukan. Silakan tunggu hingga proses pengeringan selesai.');
                return;
            }
            const modal = document.getElementById('blowerModal');
            if (modal) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeBlowerModal() {
            const modal = document.getElementById('blowerModal');
            if (modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }
        }

        async function submitBlowerCalibration() {
            if (currentIsDrying) {
                showErrorModal('Perangkat sedang melakukan proses pengeringan. Kompensasi blower tidak dapat dilakukan. Silakan tunggu hingga proses pengeringan selesai.');
                return;
            }
            const operatorTypeId = document.getElementById('blower_operator_type_id')?.value;
            const thresholdValue = document.getElementById('blower_threshold_value')?.value || document.getElementById('blower_current_offset')?.value;

            if (!operatorTypeId || thresholdValue === '' || thresholdValue === undefined) {
                showErrorModal('Silakan isi operator dan threshold value blower dengan benar.');
                return;
            }

            const btn = document.getElementById('confirmBlowerCalBtn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin mr-1.5">sync</span>Menyimpan...';
            }

            try {
                const response = await fetch(`/client/devices/${deviceId}/calibrate-blower`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        operator_type_id: operatorTypeId,
                        threshold_value: parseFloat(thresholdValue)
                    })
                });

                const data = await response.json();
                closeBlowerModal();

                if (data.success) {
                    showSuccessModal(data.message || 'Kompensasi Blower berhasil disimpan.');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    showErrorModal(data.message || 'Gagal menyimpan kompensasi blower.');
                }
            } catch (error) {
                console.error('Error calibrating blower:', error);
                closeBlowerModal();
                showErrorModal('Terjadi kesalahan koneksi saat menyimpan kompensasi blower.');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = 'Simpan Kompensasi';
                }
            }
        }

        // ==================== WEBSOCKET & AUTO REFRESH ====================
        function setupWebSocket() {
            if (!window.Echo) {
                console.warn('Laravel Echo not found. WebSockets will not work.');
                return;
            }

            try {
                const channelName = `iot.client.${clientId}`;
                channel = window.Echo.channel(channelName);

                channel.listen('.device.pairing', () => {
                    loadDeviceData();
                    loadStatusHistory();
                    loadStatusLogsWithDuration(currentLogPage);
                });

                channel.listen('.DevicePairingEvent', () => {
                    loadDeviceData();
                    loadStatusHistory();
                    loadStatusLogsWithDuration(currentLogPage);
                });

                channel.listen('.moisture.calibration', () => {
                    loadDeviceData();
                    if (isSpr) loadCalibrationHistory(1);
                    loadStatusLogsWithDuration(currentLogPage);
                });

                channel.listen('.MoistureCalibrationEvent', () => {
                    loadDeviceData();
                    if (isSpr) loadCalibrationHistory(1);
                    loadStatusLogsWithDuration(currentLogPage);
                });

                channel.listen('.DeviceStatusChanged', () => {
                    loadDeviceData();
                    loadStatusHistory();
                    loadStatusLogsWithDuration(currentLogPage);
                });

                channel.listen('.device.status', () => {
                    loadDeviceData();
                    loadStatusHistory();
                    loadStatusLogsWithDuration(currentLogPage);
                });
            } catch (error) {
                console.error('WebSocket setup error:', error);
            }
        }
 
        function startAutoRefresh() {
            setInterval(() => {
                loadDeviceData();
                if (isSpr) loadCalibrationHistory(1);
                loadStatusHistory();
                loadStatusLogsWithDuration(currentLogPage);
            }, 5000);
        }
 
        // ==================== INITIALIZATION ====================
        document.addEventListener('DOMContentLoaded', async () => {
            await loadDeviceData();
            if (isSpr) await loadCalibrationHistory(1);
            await loadStatusHistory();
            await loadStatusLogsWithDuration(1);
            setupWebSocket();
            startAutoRefresh();
            renderInstallationSection(initialIsInstalled, initialInstallation);

            // Cleanup on page unload
            window.addEventListener('beforeunload', cleanup);
        });

        function cleanup() {
            if (window.Echo && clientId) {
                try {
                    window.Echo.leaveChannel(`iot.client.${clientId}`);
                } catch(e) {}
            }
            if (statusChart) {
                statusChart.destroy();
                statusChart = null;
            }
        }

        // ==================== EVENT LISTENERS ====================
        document.getElementById('confirmInstallBtn')?.addEventListener('click', confirmInstall);
        document.getElementById('closeInstallModalBtn')?.addEventListener('click', closeInstallModal);
        document.getElementById('confirmCalibrationBtn')?.addEventListener('click', confirmCalibration);
        document.getElementById('closeCalibrationModalBtn')?.addEventListener('click', closeCalibrationModal);
        document.getElementById('cancelProgressBtn')?.addEventListener('click', cancelCurrentRequest);
        document.getElementById('closeSuccessBtn')?.addEventListener('click', closeSuccessModal);
        document.getElementById('closeErrorBtn')?.addEventListener('click', closeErrorModal);
    </script>
@endpush
