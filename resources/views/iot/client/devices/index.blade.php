@extends('iot.client.layouts.app')

@section('title', 'Perangkat Saya')
@section('header', 'Manajemen Perangkat Saya')

@push('styles')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
@endpush

@section('content')
    <div class="space-y-6">
        {{-- Header Stats dengan desain modern --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
            <!-- Total Devices Card -->
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group col-span-2 sm:col-span-1 lg:col-span-1">
                <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-primary/5 rounded-full blur-xl group-hover:bg-primary/10 transition-all"></div>
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">Total Perangkat</p>
                        <h3 class="text-2xl font-bold text-gray-900" id="totalDevices">0</h3>
                        <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-600 mt-1">
                            <span class="material-symbols-outlined text-xs">check_circle</span> Perangkat Terhubung
                        </span>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-2xl">developer_board</span>
                    </div>
                </div>
                <div class="mt-2.5">
                    <div class="h-1.5 w-full bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-primary rounded-full transition-all duration-300" id="totalProgress" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <!-- Device Online Card -->
            <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
                <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-emerald-500/5 rounded-full blur-xl group-hover:bg-emerald-500/10 transition-all"></div>
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1">Perangkat Online</p>
                        <h3 class="text-xl sm:text-2xl font-bold text-emerald-700" id="onlineDevices">0</h3>
                        <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-emerald-600 mt-0.5 sm:mt-1">
                            <span class="material-symbols-outlined text-xs">wifi</span> Aktif
                        </span>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform shrink-0">
                        <span class="material-symbols-outlined text-xl sm:text-2xl">wifi</span>
                    </div>
                </div>
                <div class="mt-2.5">
                    <div class="h-1.5 w-full bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-500 rounded-full transition-all duration-300" id="onlineProgress" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <!-- Device Offline Card -->
            <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
                <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-gray-500/5 rounded-full blur-xl group-hover:bg-gray-500/10 transition-all"></div>
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1">Perangkat Offline</p>
                        <h3 class="text-xl sm:text-2xl font-bold text-gray-600" id="offlineDevices">0</h3>
                        <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-gray-500 mt-0.5 sm:mt-1">
                            <span class="material-symbols-outlined text-xs">wifi_off</span> Terputus
                        </span>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-gray-100 text-gray-500 flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform shrink-0">
                        <span class="material-symbols-outlined text-xl sm:text-2xl">wifi_off</span>
                    </div>
                </div>
            </div>

            <!-- Terpair Card -->
            <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
                <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-blue-500/5 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1">Terpasang</p>
                        <h3 class="text-xl sm:text-2xl font-bold text-blue-700" id="pairedDevices">0</h3>
                        <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-blue-600 mt-0.5 sm:mt-1">
                            <span class="material-symbols-outlined text-xs">link</span> Terpasang
                        </span>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform shrink-0">
                        <span class="material-symbols-outlined text-xl sm:text-2xl">link</span>
                    </div>
                </div>
            </div>

            <!-- Dalam Pengeringan Card -->
            <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
                <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-amber-500/5 rounded-full blur-xl group-hover:bg-amber-500/10 transition-all"></div>
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1">Dalam Pengeringan</p>
                        <h3 class="text-xl sm:text-2xl font-bold text-amber-600" id="dryingDevices">0</h3>
                        <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-amber-600 mt-0.5 sm:mt-1">
                            <span class="material-symbols-outlined text-xs">local_fire_department</span> Pengeringan Aktif
                        </span>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform shrink-0">
                        <span class="material-symbols-outlined text-xl sm:text-2xl">local_fire_department</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filter & Search Bar --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
            <div class="flex flex-col sm:flex-row gap-4 justify-between items-center">
                <div class="flex gap-2 flex-wrap">
                    <button class="filter-btn active px-4 py-2 rounded-xl text-sm font-medium transition-all duration-200 inline-flex items-center"
                        data-filter="all">
                        <span class="material-symbols-outlined text-base mr-1.5">grid_view</span>Semua
                    </button>
                    <button class="filter-btn px-4 py-2 rounded-xl text-sm font-medium transition-all duration-200 inline-flex items-center"
                        data-filter="online">
                        <span class="material-symbols-outlined text-base text-emerald-500 mr-1.5">wifi</span>Online
                    </button>
                    <button class="filter-btn px-4 py-2 rounded-xl text-sm font-medium transition-all duration-200 inline-flex items-center"
                        data-filter="offline">
                        <span class="material-symbols-outlined text-base text-gray-500 mr-1.5">wifi_off</span>Offline
                    </button>
                    <button class="filter-btn px-4 py-2 rounded-xl text-sm font-medium transition-all duration-200 inline-flex items-center"
                        data-filter="paired">
                        <span class="material-symbols-outlined text-base text-blue-500 mr-1.5">link</span>Terpasang
                    </button>
                    <button class="filter-btn px-4 py-2 rounded-xl text-sm font-medium transition-all duration-200 inline-flex items-center"
                        data-filter="drying">
                        <span class="material-symbols-outlined text-base text-amber-500 mr-1.5">local_fire_department</span>Dalam Pengeringan
                    </button>
                </div>
                <div class="relative w-full sm:w-auto">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-lg pointer-events-none">search</span>
                    <input type="text" id="searchDevice" placeholder="Cari perangkat..."
                        class="pl-9 pr-4 py-2 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-sm w-full sm:w-64">
                </div>
            </div>
        </div>

        {{-- Devices Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6" id="devicesGrid">
            <div class="col-span-full text-center py-12">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
                <p class="mt-2 text-gray-500">Memuat data perangkat...</p>
            </div>
        </div>

        <!-- Panduan Device Saya -->
        <div class="bg-[#EBF5FA]/70 border border-[#1C6B98]/20 rounded-3xl p-5 sm:p-6">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-[#1C6B98] text-[#F6C430] flex items-center justify-center shrink-0 shadow-sm">
                    <span class="material-symbols-outlined text-xl">info</span>
                </div>
                <div class="space-y-1">
                    <h4 class="text-sm font-extrabold text-[#1A2421]">Panduan Manajemen Device Saya</h4>
                    <p class="text-xs text-[#60706B] leading-relaxed">
                        Klik pada kartu perangkat untuk membuka halaman detail, mengatur pemasangan ke unit Bed Dryer, melihat riwayat status koneksi 7 hari terakhir, serta menyesuaikan nilai <strong>Kompensasi</strong> sensor SPR maupun threshold sensor status SPHA.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <style>
        .device-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .device-card:hover {
            transform: translateY(-4px);
        }

        .filter-btn.active {
            background: linear-gradient(135deg, #1C6B98 0%, #13384F 100%);
            color: white;
        }

        .filter-btn:not(.active):hover {
            background-color: #f3f4f6;
        }

        .status-pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.5;
            }
        }
    </style>
@endsection

@push('scripts')
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>
    <script>
        let devicesData = {};
        let currentFilter = 'all';
        let currentSearch = '';
        let pusher = null;
        let channel = null;
        let refreshInterval = null;
        let isUpdating = false;

        document.addEventListener('DOMContentLoaded', async () => {
            await loadAllDevices();
            setupWebSocket();
            startAutoRefresh();
            setupFilters();
        });

        async function loadAllDevices() {
            if (isUpdating) return;
            isUpdating = true;

            try {
                const response = await fetch('{{ route('iot.client.devices.all-data') }}', {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                if (!response.ok) throw new Error('Network response was not ok');
                const data = await response.json();
                if (data.success) {
                    const newDevicesData = {};
                    data.devices.forEach(device => {
                        newDevicesData[device.id] = device;
                    });

                    // Update only changed devices
                    const oldDeviceIds = Object.keys(devicesData);
                    const newDeviceIds = Object.keys(newDevicesData);

                    // Check for changes and update only affected cards
                    let hasChanges = false;
                    for (const id of newDeviceIds) {
                        const oldDevice = devicesData[id];
                        const newDevice = newDevicesData[id];
                        if (!oldDevice || JSON.stringify(oldDevice) !== JSON.stringify(newDevice)) {
                            hasChanges = true;
                            updateSingleDeviceCard(newDevice);
                        }
                    }

                    // Remove cards for devices that no longer exist
                    for (const id of oldDeviceIds) {
                        if (!newDevicesData[id]) {
                            hasChanges = true;
                            const card = document.querySelector(`.device-card[data-device-id="${id}"]`);
                            if (card) card.remove();
                        }
                    }

                    devicesData = newDevicesData;

                    if (hasChanges) {
                        // Re-render to ensure consistency
                        renderDevices();
                        updateStatsFromDevices();
                    }
                } else {
                    console.error('Failed to load data:', data.message);
                    showErrorGrid();
                }
            } catch (error) {
                console.error('Error loading devices:', error);
                showErrorGrid();
            } finally {
                isUpdating = false;
            }
        }

        function updateSingleDeviceCard(device) {
            const existingCard = document.querySelector(`.device-card[data-device-id="${device.id}"]`);
            if (existingCard) {
                const newCardHtml = renderDeviceCard(device);
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = newCardHtml;
                const newCard = tempDiv.firstElementChild;
                existingCard.replaceWith(newCard);
            } else {
                // If card doesn't exist, re-render all to maintain order
                renderDevices();
            }
        }

        function renderDevices() {
            const grid = document.getElementById('devicesGrid');
            if (!grid) return;

            let filteredDevices = Object.values(devicesData);

            // Apply filter
            if (currentFilter === 'online') {
                filteredDevices = filteredDevices.filter(d => d.is_online);
            } else if (currentFilter === 'offline') {
                filteredDevices = filteredDevices.filter(d => !d.is_online);
            } else if (currentFilter === 'paired') {
                filteredDevices = filteredDevices.filter(d => d.is_paired);
            } else if (currentFilter === 'drying') {
                filteredDevices = filteredDevices.filter(d => d.is_drying);
            }

            // Apply search
            if (currentSearch) {
                const searchLower = currentSearch.toLowerCase();
                filteredDevices = filteredDevices.filter(d =>
                    d.name.toLowerCase().includes(searchLower) ||
                    (d.type && d.type.toLowerCase().includes(searchLower))
                );
            }

            if (filteredDevices.length === 0) {
                grid.innerHTML = `
                <div class="col-span-full bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <span class="material-symbols-outlined text-4xl text-gray-400">devices</span>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-700 mb-2">Tidak Ada Perangkat</h3>
                    <p class="text-gray-500">${currentSearch ? 'Tidak ditemukan perangkat yang sesuai dengan pencarian.' : 'Anda belum memiliki perangkat apapun.'}</p>
                    <p class="text-sm text-gray-400 mt-1">Silakan hubungi admin untuk mendapatkan perangkat IoT.</p>
                </div>
            `;
                return;
            }

            const cardsHtml = filteredDevices.map(device => renderDeviceCard(device)).join('');
            grid.innerHTML = cardsHtml;
        }

        function renderDeviceCard(device) {
            const hasPending = device.has_pending_request;
            const isOnline = device.is_online;
            const isPaired = device.is_paired;
            const isDrying = device.is_drying;
            const isSpr = device.iot_type_id === 1;
            const showCalibration = isSpr;
            const showUrl = `/client/devices/${device.id}`;

            // Status badge
            let statusBadge = '';
            let statusColor = '';
            let statusIcon = '';
            let isSpin = false;

            if (hasPending) {
                statusBadge = 'Proses...';
                statusColor = 'bg-amber-500';
                statusIcon = 'sync';
                isSpin = true;
            } else if (isDrying) {
                statusBadge = '';
                statusColor = 'bg-orange-500';
                statusIcon = 'local_fire_department';
            } else if (isOnline) {
                statusBadge = '';
                statusColor = 'bg-emerald-500';
                statusIcon = 'wifi';
            } else {
                statusBadge = '';
                statusColor = 'bg-gray-400';
                statusIcon = 'wifi_off';
            }

            // Status message
            let statusMessage = '';
            if (hasPending) {
                statusMessage =
                    `${device.pending_request_action === 'pair' ? 'Pemasangan' : 'Pelepasan'} sedang diproses...`;
            } else if (isDrying) {
                statusMessage = 'Sedang melakukan pengeringan';
            } else if (isOnline) {
                statusMessage = 'Perangkat siap digunakan';
            } else {
                statusMessage = 'Perangkat offline / tidak tersedia';
            }

            // Installation info
            let pairingInfo = '';
            if (isPaired && !hasPending && device.pairing) {
                pairingInfo = `
                <div class="mt-3 pt-3 border-t border-gray-100">
                    <div class="flex items-center gap-2 text-xs text-gray-500">
                        <span class="material-symbols-outlined text-blue-400 text-base">location_on</span>
                        <span class="truncate">${escapeHtml(device.pairing.warehouse_name || 'Gudang Tidak Diketahui')}</span>
                    </div>
                </div>
            `;
            }

            // Calibration info (Unified theme for Spr & Spha)
            let calibrationInfo = '';
            if (isSpr) {
                let moistureText = 'Belum Diatur';
                let moistureClass = 'text-gray-800';
                if (device.current_moisture_offset !== undefined && device.current_moisture_offset !== null) {
                    const offsetVal = parseFloat(device.current_moisture_offset);
                    moistureText = (offsetVal >= 0 ? '+' : '') + offsetVal.toFixed(2) + '%';
                    moistureClass = offsetVal == 0 ? 'text-gray-700' : (offsetVal > 0 ? 'text-emerald-600' : 'text-rose-600');
                }

                calibrationInfo = `
                <div class="mt-3 pt-3 border-t border-gray-100 text-xs">
                    <div class="flex items-center gap-2 bg-gray-50/80 p-2 rounded-xl border border-gray-100">
                        <div class="w-6 h-6 bg-primary/10 text-primary rounded-lg flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-xs">water_drop</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[10px] text-gray-400 font-medium">Kompensasi Moisture</p>
                            <p class="font-bold text-xs truncate ${moistureClass}">${escapeHtml(moistureText)}</p>
                        </div>
                    </div>
                </div>
            `;
            } else {
                const agitatorText = device.current_agitator_offset || 'Belum Diatur';
                const blowerText = device.current_blower_offset || 'Belum Diatur';

                calibrationInfo = `
                <div class="mt-3 pt-3 border-t border-gray-100 grid grid-cols-2 gap-2 text-xs">
                    <div class="flex items-center gap-2 bg-gray-50/80 p-2 rounded-xl border border-gray-100">
                        <div class="w-6 h-6 bg-[#FEF2E6] text-[#F08519] rounded-lg flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-xs">sync</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] text-gray-400 font-medium">Kompensasi Agitator</p>
                            <p class="font-bold text-gray-800 text-xs truncate">${escapeHtml(agitatorText)}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 bg-gray-50/80 p-2 rounded-xl border border-gray-100">
                        <div class="w-6 h-6 bg-[#EBF5FA] text-[#1C6B98] rounded-lg flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-xs">air</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] text-gray-400 font-medium">Kompensasi Blower</p>
                            <p class="font-bold text-gray-800 text-xs truncate">${escapeHtml(blowerText)}</p>
                        </div>
                    </div>
                </div>
            `;
            }

            return `
            <a href="${showUrl}" class="device-card block bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-lg transition-all duration-300 group" data-device-id="${device.id}">
                <div class="relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-primary/5 to-transparent rounded-full -mr-16 -mt-16"></div>
                    <div class="p-5">
                        <div class="flex justify-between items-start">
                            <div class="flex items-center gap-3">
                                <div class="relative">
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center shadow-sm bg-gradient-to-br from-primary/20 to-primary/10">
                                        <span class="material-symbols-outlined text-2xl text-primary">${isSpr ? 'water_drop' : 'local_fire_department'}</span>
                                    </div>
                                    ${isOnline ? '<div class="absolute -top-1 -right-1 w-3 h-3 bg-emerald-500 rounded-full ring-2 ring-white status-pulse"></div>' : ''}
                                </div>
                                <div>
                                    <h3 class="font-semibold text-gray-800 text-base">${escapeHtml(device.name)}</h3>
                                    <div class="flex items-center gap-2 mt-0.5">
                                        <span class="text-xs text-gray-400">${escapeHtml(device.type)}</span>
                                        <span class="w-1 h-1 bg-gray-300 rounded-full"></span>
                                        <span class="text-xs inline-flex items-center ${isPaired ? 'text-blue-500' : 'text-gray-400'}">
                                            <span class="material-symbols-outlined text-xs mr-1">${isPaired ? 'link' : 'link_off'}</span>
                                            ${isPaired ? 'Terpasang' : 'Belum Terpasang'}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-1">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium ${statusColor} text-white shadow-sm">
                                    <span class="material-symbols-outlined text-xs ${isSpin ? 'animate-spin' : ''}">${statusIcon}</span>
                                    ${statusBadge}
                                </span>
                            </div>
                        </div>

                        <div class="mt-4">
                            <div class="flex items-center gap-2 text-sm">
                                <div class="flex-1">
                                    <div class="flex items-center gap-1.5">
                                        ${isOnline ? `
                                                    <span class="material-symbols-outlined text-emerald-500 text-base">wifi</span>
                                                    <span class="text-emerald-600 text-sm font-medium">${statusMessage}</span>
                                                ` : `
                                                    <span class="material-symbols-outlined text-gray-400 text-base">wifi_off</span>
                                                    <span class="text-gray-500 text-sm">${statusMessage}</span>
                                                `}
                                    </div>
                                </div>
                                ${device.last_seen_at && isOnline ? `
                                            <div class="text-right">
                                                <p class="text-xs text-gray-400 inline-flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-xs">schedule</span>
                                                    ${new Date(device.last_seen_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })}
                                                </p>
                                            </div>
                                        ` : ''}
                            </div>
                        </div>

                        ${pairingInfo}
                        ${calibrationInfo}
                    </div>
                </div>
            </a>
        `;
        }

        function updateStatsFromDevices() {
            const devices = Object.values(devicesData);
            const total = devices.length;
            const online = devices.filter(d => d.is_online).length;
            const offline = total - online;
            const paired = devices.filter(d => d.is_paired).length;
            const drying = devices.filter(d => d.is_drying).length;

            document.getElementById('totalDevices').textContent = total;
            document.getElementById('onlineDevices').textContent = online;
            document.getElementById('offlineDevices').textContent = offline;
            document.getElementById('pairedDevices').textContent = paired;
            const dryingEl = document.getElementById('dryingDevices');
            if (dryingEl) dryingEl.textContent = drying;

            // Update progress bars
            const totalProgress = total > 0 ? (online / total) * 100 : 0;
            document.getElementById('totalProgress').style.width = `${totalProgress}%`;
            document.getElementById('onlineProgress').style.width = `${totalProgress}%`;
        }

        function setupWebSocket() {
            const pusherKey = '{{ env('PUSHER_APP_KEY') }}';
            if (!pusherKey || pusherKey === 'your-app-key' || pusherKey === 'your-reverb-key-here') {
                console.warn('Pusher not configured. Using polling mode only.');
                return;
            }
            try {
                if (pusher) {
                    try {
                        pusher.disconnect();
                    } catch (e) {}
                }
                pusher = new Pusher(pusherKey, {
                    cluster: '{{ env('PUSHER_APP_CLUSTER', 'mt1') }}',
                    wsHost: '{{ env('REVERB_HOST', '127.0.0.1') }}',
                    wsPort: {{ env('REVERB_PORT', 8080) }},
                    wssPort: {{ env('REVERB_PORT', 8080) }},
                    forceTLS: false,
                    enabledTransports: ['ws', 'wss'],
                    disabledTransports: []
                });
                const clientId = {{ Auth::user()->client->id ?? 0 }};
                const channelName = `iot.client.${clientId}`;
                channel = pusher.subscribe(channelName);

                channel.bind('DevicePairingEvent', async (event) => {
                    console.log('📡 WebSocket event received:', event);
                    await loadAllDevices();
                });
                channel.bind('device.pairing', async (event) => {
                    console.log('📡 WebSocket event (device.pairing):', event);
                    await loadAllDevices();
                });
                channel.bind('MoistureCalibrationEvent', async (event) => {
                    console.log('📡 WebSocket calibration event:', event);
                    await loadAllDevices();
                });
            } catch (error) {
                console.error('WebSocket setup error:', error);
            }
        }

        function setupFilters() {
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    currentFilter = btn.dataset.filter;
                    renderDevices();
                });
            });

            document.getElementById('searchDevice').addEventListener('input', (e) => {
                currentSearch = e.target.value;
                renderDevices();
            });
        }

        function startAutoRefresh() {
            // Refresh every 5 seconds instead of 10 for faster updates
            refreshInterval = setInterval(async () => {
                await loadAllDevices();
            }, 5000);
        }

        function showErrorGrid() {
            const grid = document.getElementById('devicesGrid');
            if (grid) {
                grid.innerHTML = `
                <div class="col-span-full bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                    <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <span class="material-symbols-outlined text-4xl text-red-500">warning</span>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-700 mb-2">Gagal Memuat Data</h3>
                    <p class="text-gray-500">Terjadi kesalahan saat memuat data device.</p>
                    <button onclick="location.reload()" class="mt-4 inline-flex items-center px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/80">
                        <span class="material-symbols-outlined text-sm mr-1.5">refresh</span> Muat Ulang
                    </button>
                </div>
            `;
            }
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
    </script>
@endpush
