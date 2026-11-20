@extends('iot.client.layouts.app')

@section('title', 'Kalibrasi Moisture')
@section('header', 'Kalibrasi Sensor Moisture')

@section('content')
    <div class="space-y-4 sm:space-y-6">
        <!-- WebSocket Status Bar -->
        <div class="flex justify-between items-center">
            <div class="bg-blue-50 border-l-4 border-blue-500 rounded-lg p-3 sm:p-4 flex-1 mr-4">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-500 text-lg sm:text-xl"></i>
                    </div>
                    <div class="ml-2 sm:ml-3">
                        <p class="text-xs sm:text-sm text-blue-700">
                            <strong>Informasi Kalibrasi Moisture:</strong> Fitur ini memungkinkan Anda menyesuaikan
                            pembacaan sensor moisture pada device tipe Spr.
                        </p>
                        <p class="text-xs text-blue-600 mt-1 hidden sm:block">
                            Nilai offset positif akan menambah pembacaan, nilai negatif akan mengurangi pembacaan.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Devices List -->
        <div class="space-y-3 sm:space-y-4" id="devicesContainer">
            <div class="text-center py-12">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
                <p class="mt-2 text-gray-500">Memuat data device...</p>
            </div>
        </div>
    </div>

    <!-- History Modal -->
    <div id="historyModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-xl max-w-2xl w-full max-h-[80vh] overflow-hidden">
            <div class="flex justify-between items-center p-4 border-b border-gray-100">
                <h3 class="text-lg font-semibold text-gray-800">Riwayat Kalibrasi</h3>
                <button onclick="closeHistoryModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div id="historyContent" class="p-4 overflow-y-auto max-h-[calc(80vh-70px)]">
                <div class="text-center py-8">
                    <i class="fas fa-spinner fa-spin text-primary text-2xl"></i>
                    <p class="text-gray-500 mt-2">Memuat data...</p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>
    <script>
        // Device data store
        let devicesData = {};
        let pollingIntervals = {};
        let pusher = null;
        let channel = null;
        let isLoading = false;

        // Initialize
        document.addEventListener('DOMContentLoaded', async () => {
            await loadInitialData();
            setupWebSocket();
            startHeartbeat();
        });

        async function loadInitialData() {
            if (isLoading) return;
            isLoading = true;

            try {
                const response = await fetch('{{ route('iot.client.moisture_calibration.realtime.data') }}', {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) throw new Error('Network response was not ok');

                const data = await response.json();

                if (data.success) {
                    devicesData = {};
                    data.devices.forEach(device => {
                        devicesData[device.id] = device;
                    });

                    renderDevices(data.devices);
                    startPollingForPendingRequests();
                }
            } catch (error) {
                console.error('Error loading initial data:', error);
                document.getElementById('devicesContainer').innerHTML = `
                <div class="bg-white rounded-xl shadow-sm p-8 sm:p-12 text-center">
                    <i class="fas fa-exclamation-triangle text-red-400 text-4xl sm:text-5xl mb-4"></i>
                    <p class="text-gray-500">Gagal memuat data device.</p>
                    <button onclick="location.reload()" class="mt-4 px-4 py-2 bg-primary text-white rounded-lg">Muat Ulang</button>
                </div>
            `;
            } finally {
                isLoading = false;
            }
        }

        function setupWebSocket() {
            const pusherKey = '{{ env('PUSHER_APP_KEY') }}';

            if (!pusherKey || pusherKey === 'your-app-key' || pusherKey === 'your-reverb-key-here') {
                console.warn('Pusher not configured. Using polling mode only.');
                updateWsStatus(false);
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
                    enabledTransports: ['ws', 'wss']
                });

                const clientId = {{ Auth::user()->client->id ?? 0 }};
                const channelName = `iot.client.${clientId}`;

                channel = pusher.subscribe(channelName);

                channel.bind('moisture.calibration', (event) => {
                    console.log('📡 Calibration WebSocket event:', event);
                    handleWebSocketEvent(event);
                });

                pusher.connection.bind('state_change', (states) => {
                    const isConnected = states.current === 'connected';
                    updateWsStatus(isConnected);
                    if (isConnected) console.log('✅ WebSocket connected');
                });

                pusher.connection.bind('error', (err) => {
                    console.error('❌ WebSocket error:', err);
                    updateWsStatus(false);
                });

            } catch (error) {
                console.error('WebSocket setup error:', error);
                updateWsStatus(false);
            }
        }

        function updateWsStatus(isConnected) {
            const wsStatus = document.getElementById('ws-status');
            if (!wsStatus) return;
        }

        function handleWebSocketEvent(event) {
            const {
                type,
                data
            } = event;

            switch (type) {
                case 'calibration_request_created':
                case 'calibration_status_update':
                    if (data.device_id && devicesData[data.device_id]) {
                        handleStatusUpdate(data);
                    }
                    break;
                case 'calibration_completed':
                    if (data.device_id && devicesData[data.device_id]) {
                        handleCalibrationCompleted(data);
                    }
                    break;
                case 'calibration_failed':
                    if (data.device_id && devicesData[data.device_id]) {
                        handleCalibrationFailed(data);
                    }
                    break;
                default:
                    setTimeout(() => loadInitialData(), 500);
            }
        }

        function handleStatusUpdate(data) {
            const device = devicesData[data.device_id];
            if (device) {
                device.has_pending_request = true;
                device.pending_request_id = data.request_id;

                updateDeviceCard(data.device_id, device);

                if (!pollingIntervals[data.device_id]) {
                    startPolling(data.device_id, data.request_id);
                }

                showToast('info', `Kalibrasi sedang diproses...`);
            }
        }

        function handleCalibrationCompleted(data) {
            const device = devicesData[data.device_id];
            if (device) {
                device.current_offset = data.calibration_offset;
                device.has_pending_request = false;
                device.pending_request_id = null;

                updateDeviceCard(data.device_id, device);
                stopPolling(data.device_id);

                showToast('success',
                    `✅ Kalibrasi berhasil! Nilai offset: ${data.calibration_offset >= 0 ? '+' : ''}${data.calibration_offset}%`
                );
            }
        }

        function handleCalibrationFailed(data) {
            const device = devicesData[data.device_id];
            if (device) {
                device.has_pending_request = false;
                device.pending_request_id = null;

                updateDeviceCard(data.device_id, device);
                stopPolling(data.device_id);

                showToast('error', `❌ Kalibrasi gagal: ${data.error}`);
            }
        }

        function renderDevices(devices) {
            const container = document.getElementById('devicesContainer');
            if (!container) return;

            if (devices.length === 0) {
                container.innerHTML = `
                <div class="bg-white rounded-xl shadow-sm p-8 sm:p-12 text-center">
                    <i class="fas fa-microchip text-gray-300 text-4xl sm:text-5xl mb-4"></i>
                    <p class="text-gray-500">Tidak ada device tipe Spr yang ditemukan.</p>
                    <p class="text-sm text-gray-400 mt-1">Pastikan Anda memiliki device yang terdaftar dengan tipe Spr.</p>
                </div>
            `;
                return;
            }

            container.innerHTML = devices.map(device => renderDeviceCard(device)).join('');
        }

        function renderDeviceCard(device) {
            const hasPending = device.has_pending_request;
            const isOnline = device.is_online;
            const isPaired = device.is_paired;
            const isDrying = device.is_drying;

            let statusBadge = '';
            let actionButton = '';

            if (hasPending) {
                statusBadge = `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-500 text-white">
                <i class="fas fa-spinner fa-pulse mr-1.5 text-xs"></i>
                PROCESSING
            </span>`;
                actionButton = `
                <div class="flex-1 bg-yellow-50 rounded-lg p-2 sm:p-3">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center space-x-2">
                            <i class="fas fa-spinner fa-spin text-yellow-600 text-sm"></i>
                            <span class="text-xs sm:text-sm text-yellow-700">Kalibrasi sedang diproses...</span>
                        </div>
                        <div class="flex space-x-2">
                            <button onclick="checkRequestStatus('${device.pending_request_id}')" 
                                    class="text-xs text-blue-600 hover:text-blue-800 px-2 py-1 rounded hover:bg-blue-50">
                                <i class="fas fa-sync-alt mr-1"></i> Cek
                            </button>
                            <button onclick="cancelCalibrationRequest('${device.pending_request_id}')" 
                                    class="text-xs text-red-600 hover:text-red-800 px-2 py-1 rounded hover:bg-red-50">
                                <i class="fas fa-times mr-1"></i> Batal
                            </button>
                        </div>
                    </div>
                </div>
            `;
            } else if (!isOnline) {
                statusBadge = `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-500 text-white">
                <i class="fas fa-power-off mr-1.5 text-xs"></i>
                OFFLINE
            </span>`;
                actionButton = `
                <button disabled class="flex-1 px-4 py-2.5 bg-gray-200 text-gray-500 rounded-lg text-sm font-medium cursor-not-allowed flex items-center justify-center space-x-2">
                    <i class="fas fa-plug"></i>
                    <span>Device Offline</span>
                </button>
            `;
            } else if (isDrying) {
                statusBadge = `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-orange-500 text-white">
                <i class="fas fa-fire mr-1.5 text-xs"></i>
                DRYING
            </span>`;
                actionButton = `
                <button disabled class="flex-1 px-4 py-2.5 bg-orange-200 text-orange-700 rounded-lg text-sm font-medium cursor-not-allowed flex items-center justify-center space-x-2">
                    <i class="fas fa-fire"></i>
                    <span>Sedang Mengering</span>
                </button>
            `;
            } else {
                statusBadge = `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-500 text-white">
                <span class="w-1.5 h-1.5 bg-white rounded-full animate-pulse mr-1.5"></span>
                ONLINE
            </span>`;
                actionButton = `
                <a href="/iot/client/moisture-calibration/create/${device.id}" 
                   class="flex-1 px-4 py-2.5 bg-primary text-white rounded-lg text-sm font-medium hover:bg-primary/90 transition-colors text-center flex items-center justify-center space-x-2">
                    <i class="fas fa-sliders-h"></i>
                    <span>Kalibrasi</span>
                </a>
            `;
            }

            return `
            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-shadow duration-200 overflow-hidden" data-device-id="${device.id}">
                <div class="p-3 sm:p-5 border-b border-gray-100">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 sm:w-12 sm:h-12 bg-primary/10 rounded-xl flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-microchip text-primary text-lg sm:text-xl"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-semibold text-gray-800 text-sm sm:text-base truncate">
                                    ${escapeHtml(device.name)}
                                </h3>
                                <p class="text-xs text-gray-500 truncate">
                                    Spr
                                    ${isPaired ? '• Terpair' : '• Belum Terpair'}
                                </p>
                            </div>
                        </div>
                        ${statusBadge}
                    </div>
                </div>
                
                <div class="p-3 sm:p-5">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center space-x-2">
                            <i class="fas fa-sliders-h text-gray-400 text-sm"></i>
                            <span class="text-xs sm:text-sm text-gray-500">Offset Saat Ini:</span>
                        </div>
                        <div class="bg-gray-100 rounded-lg px-3 py-1.5">
                            <span class="font-semibold text-sm sm:text-base ${device.current_offset >= 0 ? 'text-green-600' : 'text-red-600'} offset-value">
                                ${device.current_offset >= 0 ? '+' : ''}${device.current_offset}%
                            </span>
                        </div>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row gap-2 sm:gap-3">
                        ${actionButton}
                        <button type="button" 
                                onclick="showHistory(${device.id})"
                                class="sm:flex-none px-4 py-2.5 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition-colors flex items-center justify-center space-x-2">
                            <i class="fas fa-history"></i>
                            <span class="hidden sm:inline">Riwayat</span>
                            <span class="sm:hidden">Riwayat</span>
                        </button>
                    </div>
                </div>
            </div>
        `;
        }

        function updateDeviceCard(deviceId, device) {
            const card = document.querySelector(`[data-device-id="${deviceId}"]`);
            if (card) {
                const newCardHtml = renderDeviceCard(device);
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = newCardHtml;
                const newCard = tempDiv.firstElementChild;
                card.replaceWith(newCard);
            }
        }

        function startPollingForPendingRequests() {
            Object.values(devicesData).forEach(device => {
                if (device.has_pending_request && device.pending_request_id) {
                    startPolling(device.id, device.pending_request_id);
                }
            });
        }

        function startPolling(deviceId, requestId) {
            if (pollingIntervals[deviceId]) {
                clearInterval(pollingIntervals[deviceId]);
            }

            pollingIntervals[deviceId] = setInterval(async () => {
                await checkRequestStatus(requestId, deviceId);
            }, 5000);
        }

        function stopPolling(deviceId) {
            if (pollingIntervals[deviceId]) {
                clearInterval(pollingIntervals[deviceId]);
                delete pollingIntervals[deviceId];
            }
        }

        async function checkRequestStatus(requestId, deviceId) {
            try {
                const response = await fetch(`/iot/client/moisture-calibration/status/${requestId}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.status === 'confirmed') {
                    stopPolling(deviceId);
                    await loadInitialData();
                    showToast('success',
                        `Kalibrasi berhasil! Nilai offset: ${data.calibration_offset >= 0 ? '+' : ''}${data.calibration_offset}%`
                    );
                } else if (data.status === 'failed' || data.status === 'timeout') {
                    stopPolling(deviceId);
                    await loadInitialData();
                    showToast('error', `Kalibrasi gagal: ${data.error_message || 'Request timeout'}`);
                } else if (data.status === 'cancelled') {
                    stopPolling(deviceId);
                    await loadInitialData();
                    showToast('info', 'Request kalibrasi dibatalkan');
                }
            } catch (error) {
                console.error('Error checking status:', error);
            }
        }

        async function checkRequestStatusManual(requestId) {
            showToast('info', 'Mengecek status request...');
            await checkRequestStatus(requestId, null);
        }

        async function cancelCalibrationRequest(requestId) {
            if (!confirm('Apakah Anda yakin ingin membatalkan request kalibrasi ini?')) return;

            try {
                const response = await fetch(`/iot/client/moisture-calibration/cancel/${requestId}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    showToast('success', 'Request kalibrasi dibatalkan');
                    await loadInitialData();
                } else {
                    showToast('error', data.message || 'Gagal membatalkan request');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('error', 'Gagal membatalkan request');
            }
        }

        function startHeartbeat() {
            setInterval(async () => {
                try {
                    const response = await fetch('{{ route('iot.client.moisture_calibration.realtime.data') }}', {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();
                    if (data.success) {
                        let needsUpdate = false;
                        data.devices.forEach(device => {
                            const existing = devicesData[device.id];
                            if (existing) {
                                if (existing.is_online !== device.is_online ||
                                    existing.is_drying !== device.is_drying ||
                                    existing.current_offset !== device.current_offset) {
                                    existing.is_online = device.is_online;
                                    existing.is_drying = device.is_drying;
                                    existing.current_offset = device.current_offset;
                                    needsUpdate = true;
                                    updateDeviceCard(device.id, existing);
                                }
                            }
                        });
                    }
                } catch (error) {
                    console.error('Heartbeat error:', error);
                }
            }, 5000);
        }

        async function showHistory(iotPartnerId) {
            const modal = document.getElementById('historyModal');
            const content = document.getElementById('historyContent');

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            content.innerHTML = `
            <div class="text-center py-8">
                <i class="fas fa-spinner fa-spin text-primary text-2xl"></i>
                <p class="text-gray-500 mt-2">Memuat data...</p>
            </div>
        `;

            try {
                const response = await fetch(`/iot/client/moisture-calibration/history/${iotPartnerId}`);
                const data = await response.json();

                if (data.success && data.data.length > 0) {
                    let html = `
                    <div class="space-y-3">
                        <div class="grid grid-cols-3 gap-2 text-xs font-semibold text-gray-500 pb-2 border-b">
                            <div>Tanggal</div>
                            <div>Offset Baru</div>
                            <div>Offset Sebelumnya</div>
                        </div>
                `;
                    data.data.forEach(cal => {
                        html += `
                        <div class="grid grid-cols-3 gap-2 text-xs sm:text-sm">
                            <div class="text-gray-600 break-words">${cal.calibrated_at}</div>
                            <div class="font-medium ${cal.calibration_offset >= 0 ? 'text-green-600' : 'text-red-600'}">
                                ${cal.calibration_offset >= 0 ? '+' : ''}${cal.calibration_offset}%
                            </div>
                            <div class="text-gray-500">${cal.previous_offset >= 0 ? '+' : ''}${cal.previous_offset}%</div>
                        </div>
                    `;
                    });
                    html += `</div>`;
                    content.innerHTML = html;
                } else {
                    content.innerHTML = `
                    <div class="text-center py-8">
                        <i class="fas fa-chart-line text-gray-300 text-4xl mb-3"></i>
                        <p class="text-gray-500">Belum ada riwayat kalibrasi</p>
                    </div>
                `;
                }
            } catch (error) {
                content.innerHTML = `
                <div class="text-center py-8">
                    <i class="fas fa-exclamation-triangle text-red-400 text-4xl mb-3"></i>
                    <p class="text-gray-500">Gagal memuat riwayat kalibrasi</p>
                </div>
            `;
            }
        }

        function closeHistoryModal() {
            const modal = document.getElementById('historyModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function showToast(type, message) {
            if (window.toast) {
                if (type === 'success') window.toast.success(message);
                else if (type === 'error') window.toast.error(message);
                else if (type === 'warning') window.toast.warning(message);
                else window.toast.info(message);
            } else {
                console.log(`[${type}] ${message}`);
                if (type === 'error') alert(message);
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

        // Global functions
        window.checkRequestStatus = checkRequestStatusManual;
        window.cancelCalibrationRequest = cancelCalibrationRequest;
        window.showHistory = showHistory;
        window.closeHistoryModal = closeHistoryModal;
    </script>
    <style>
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.3s ease-in-out;
        }

        #ws-status {
            transition: all 0.3s ease;
        }
    </style>
@endpush
