@extends('iot.client.layouts.app')

@section('title', 'My Devices')
@section('header', 'Manajemen Device Saya')

@section('content')
    <div class="space-y-6">
        <!-- Header Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 mb-1">Total Devices</p>
                        <p class="text-2xl font-bold text-gray-800" id="totalDevices">0</p>
                    </div>
                    <div class="w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-microchip text-primary text-lg"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 mb-1">Device Online</p>
                        <p class="text-2xl font-bold text-green-600" id="onlineDevices">0</p>
                    </div>
                    <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-wifi text-green-600 text-lg"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 mb-1">Device Offline</p>
                        <p class="text-2xl font-bold text-gray-500" id="offlineDevices">0</p>
                    </div>
                    <div class="w-10 h-10 bg-gray-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-wifi-slash text-gray-500 text-lg"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 mb-1">Terpair</p>
                        <p class="text-2xl font-bold text-blue-600" id="pairedDevices">0</p>
                    </div>
                    <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-check-circle text-blue-600 text-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Devices Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6" id="devicesGrid">
            <div class="col-span-full text-center py-12">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
                <p class="mt-2 text-gray-500">Memuat data device...</p>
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
        let progressIntervals = {};
        let pusher = null;
        let channel = null;

        // Initialize
        document.addEventListener('DOMContentLoaded', async () => {
            await loadInitialData();
            setupWebSocket();
            startHeartbeat();
        });

        async function loadInitialData() {
            try {
                const response = await fetch('{{ route('iot.client.device_pairings.initial_data') }}', {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }

                const data = await response.json();

                if (data.success) {
                    devicesData = {};
                    data.devices.forEach(device => {
                        devicesData[device.id] = device;
                    });

                    renderDevices(data.devices);
                    updateStats(data.stats);
                    startPollingForPendingRequests();
                } else {
                    console.error('Failed to load data:', data.message);
                }
            } catch (error) {
                console.error('Error loading initial data:', error);
                const grid = document.getElementById('devicesGrid');
                if (grid) {
                    grid.innerHTML = `
                    <div class="col-span-full bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                        <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-exclamation-triangle text-3xl text-red-500"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-700 mb-2">Gagal Memuat Data</h3>
                        <p class="text-gray-500">Terjadi kesalahan saat memuat data device.</p>
                        <button onclick="location.reload()" class="mt-4 inline-flex items-center px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/80">
                            <i class="fas fa-sync-alt mr-2"></i> Muat Ulang
                        </button>
                    </div>
                `;
                }
            }
        }

        function setupWebSocket() {
            const pusherKey = '{{ env('PUSHER_APP_KEY') }}';

            // If no pusher key or it's the default, skip WebSocket setup (use polling only)
            if (!pusherKey || pusherKey === 'your-app-key' || pusherKey === 'your-reverb-key-here') {
                console.warn('Pusher not configured. Using polling mode only.');
                updateWsStatus(false);
                return;
            }

            try {
                // Disconnect existing if any
                if (pusher) {
                    try {
                        pusher.disconnect();
                    } catch (e) {}
                }

                // Initialize Pusher with Reverb-compatible config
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

                // Subscribe to private channel
                channel = pusher.subscribe(channelName);

                // Bind to events
                channel.bind('DevicePairingEvent', (event) => {
                    console.log('📡 WebSocket event received:', event);
                    handleWebSocketEvent(event);
                    // Quick refresh
                    setTimeout(() => loadInitialData(), 300);
                });

                channel.bind('device.pairing', (event) => {
                    console.log('📡 WebSocket event (device.pairing):', event);
                    handleWebSocketEvent(event);
                    setTimeout(() => loadInitialData(), 300);
                });

                // Connection events
                pusher.connection.bind('state_change', (states) => {
                    const isConnected = states.current === 'connected';
                    console.log('WebSocket connection state:', states.current);
                    updateWsStatus(isConnected);

                    if (isConnected) {
                        console.log('✅ WebSocket connected successfully');
                    }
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

            if (isConnected) {
                // wsStatus.innerHTML = '<span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span> Live';
                wsStatus.classList.remove('bg-gray-100', 'text-gray-600');
                wsStatus.classList.add('bg-green-100', 'text-green-600');
            } else {
                // wsStatus.innerHTML = '<span class="w-2 h-2 bg-gray-500 rounded-full"></span> Reconnecting...';
                wsStatus.classList.remove('bg-green-100', 'text-green-600');
                wsStatus.classList.add('bg-gray-100', 'text-gray-600');
            }
        }

        function handleWebSocketEvent(event) {
            console.log('Processing WebSocket event:', event);

            // Handle different event formats
            const type = event.type || (event.event ? event.event.type : null);
            const data = event.data || event;

            if (!type && !event.action) {
                // If no type, just refresh
                loadInitialData();
                return;
            }

            const eventType = type || event.action;

            switch (eventType) {
                case 'request_created':
                case 'request_status_update':
                    if (data.device_id && devicesData[data.device_id]) {
                        handleRequestStatusUpdate(data);
                    }
                    break;
                case 'pair_completed':
                    if (data.device_id && devicesData[data.device_id]) {
                        handleInstallCompleted(data);
                    }
                    break;
                case 'unpair_completed':
                    if (data.device_id && devicesData[data.device_id]) {
                        handleUnpairCompleted(data);
                    }
                    break;
                case 'pair_failed':
                    if (data.device_id && devicesData[data.device_id]) {
                        handleInstallFailed(data);
                    }
                    break;
                default:
                    // Unknown event, do full refresh
                    loadInitialData();
            }
        }

        function handleRequestStatusUpdate(data) {
            const deviceId = data.device_id;
            const device = devicesData[deviceId];

            if (device) {
                if (data.status === 'pending' || data.status === 'sent') {
                    if (!device.pending_request) {
                        device.pending_request = {
                            request_id: data.request_id,
                            action: data.action,
                            status: data.status
                        };
                        device.has_pending_request = true;
                    } else {
                        device.pending_request.status = data.status;
                    }
                    updateDeviceCard(deviceId, device);

                    if (!pollingIntervals[deviceId]) {
                        startPolling(deviceId, data.request_id);
                    }
                    if (!progressIntervals[deviceId]) {
                        startProgressAnimation(deviceId);
                    }

                    showToast('info', `${data.action === 'pair' ? 'Instalasi' : 'Unpair'} sedang diproses...`);

                } else if (data.status === 'confirmed') {
                    stopPolling(deviceId);
                    stopProgressAnimation(deviceId);
                }
            }
        }

        function handleInstallCompleted(data) {
            const deviceId = data.device_id;
            const device = devicesData[deviceId];

            if (device) {
                device.is_paired = true;
                device.has_pending_request = false;
                device.pending_request = null;
                device.pairing = {
                    id: data.pairing_id,
                    bed_dryer_id: data.bed_dryer_id,
                    warehouse_name: data.warehouse_name,
                    paired_at: new Date().toISOString()
                };

                updateDeviceCard(deviceId, device);
                updateStatsFromDevices();
                showToast('success', data.message || '✅ Device berhasil dipair!');

                stopPolling(deviceId);
                stopProgressAnimation(deviceId);
            }
        }

        function handleUnpairCompleted(data) {
            const deviceId = data.device_id;
            const device = devicesData[deviceId];

            if (device) {
                device.is_paired = false;
                device.has_pending_request = false;
                device.pending_request = null;
                device.pairing = null;

                updateDeviceCard(deviceId, device);
                updateStatsFromDevices();
                showToast('success', data.message || '✅ Device berhasil diunpair!');

                stopPolling(deviceId);
                stopProgressAnimation(deviceId);
            }
        }

        function handleInstallFailed(data) {
            const deviceId = data.device_id;
            const device = devicesData[deviceId];

            if (device) {
                device.has_pending_request = false;
                device.pending_request = null;

                updateDeviceCard(deviceId, device);
                updateStatsFromDevices();
                showToast('error',
                    `❌ ${data.action === 'pair' ? 'Instalasi' : 'Unpair'} gagal: ${data.error || 'Unknown error'}`
                    );

                stopPolling(deviceId);
                stopProgressAnimation(deviceId);
            }
        }

        function renderDevices(devices) {
            const grid = document.getElementById('devicesGrid');
            if (!grid) return;

            if (devices.length === 0) {
                grid.innerHTML = `
                <div class="col-span-full bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-microchip text-3xl text-gray-400"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-700 mb-2">Belum Ada Device</h3>
                    <p class="text-gray-500">Anda belum memiliki device apapun.</p>
                    <p class="text-sm text-gray-400 mt-1">Silakan hubungi admin untuk mendapatkan device IoT.</p>
                    <div class="mt-6 inline-flex items-center px-4 py-2 bg-gray-100 text-gray-600 rounded-xl">
                        <i class="fas fa-headset mr-2"></i> Hubungi Admin
                    </div>
                </div>
            `;
                return;
            }

            grid.innerHTML = devices.map(device => renderDeviceCard(device)).join('');
        }

        function renderDeviceCard(device) {
            const hasPending = device.has_pending_request;
            const pendingRequest = device.pending_request;
            const isOnline = device.is_online;
            const isPaired = device.is_paired;

            let statusBadge = '';
            let statusMessage = '';

            if (hasPending && pendingRequest) {
                statusBadge = `<span class="status-badge inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-500 text-white shadow-sm">
                <i class="fas fa-spinner fa-pulse mr-1.5 text-xs"></i>
                ${pendingRequest.action === 'pair' ? 'INSTALLING...' : 'UNINSTALLING...'}
            </span>`;
                statusMessage = `<p class="text-yellow-600 font-medium text-sm">
                <i class="fas fa-spinner fa-pulse mr-1.5"></i>
                <span>${pendingRequest.action === 'pair' ? 'Proses Instalasi...' : 'Proses Unpair...'}</span>
            </p>`;
            } else if (isOnline) {
                statusBadge = `<span class="status-badge inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-500 text-white shadow-sm">
                <span class="w-1.5 h-1.5 bg-white rounded-full animate-pulse mr-1.5"></span>
                ONLINE
            </span>`;
                statusMessage = `<p class="text-green-600 font-medium text-sm">
                <span class="inline-block w-2 h-2 bg-green-500 rounded-full animate-pulse mr-1.5"></span>
                Device siap digunakan
            </p>`;
            } else {
                statusBadge = `<span class="status-badge inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-500 text-white shadow-sm">
                <span class="w-1.5 h-1.5 bg-white rounded-full mr-1.5"></span>
                OFFLINE
            </span>`;
                statusMessage = `<p class="text-gray-500 font-medium text-sm">
                <span class="inline-block w-2 h-2 bg-gray-400 rounded-full mr-1.5"></span>
                Device offline / tidak tersedia
            </p>`;
            }

            let pairingSection = '';
            if (isPaired && !hasPending && device.pairing) {
                pairingSection = `
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-3">
                    <div class="flex items-start justify-between">
                        <div class="flex items-start space-x-2 flex-1 min-w-0">
                            <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-map-marker-alt text-blue-600 text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs text-gray-500 uppercase tracking-wider">Lokasi Terpair</p>
                                <p class="text-sm font-medium text-gray-800 truncate mt-1">${escapeHtml(device.pairing.warehouse_name || 'Unknown Warehouse')}</p>
                                <p class="text-xs text-gray-500 mt-0.5">Bed Dryer #${device.pairing.bed_dryer_id}</p>
                            </div>
                        </div>
                        ${isOnline ? `
                                <button onclick="unpairDevice(${device.id}, '${escapeHtml(device.device_name)}')" 
                                        class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition-colors unpair-btn" 
                                        title="Unpair">
                                    <i class="fas fa-trash-alt text-sm"></i>
                                </button>
                            ` : `
                                <div class="ml-2 p-2 text-gray-400 cursor-not-allowed" title="Device offline, tidak dapat unpair">
                                    <i class="fas fa-trash-alt text-sm"></i>
                                </div>
                            `}
                    </div>
                </div>
            `;
            } else if (!isPaired && !hasPending) {
                const pairUrl = `/iot/client/device-pairings/${device.id}/create`;
                pairingSection = `
                <div class="bg-gradient-to-r from-gray-50 to-gray-100 rounded-xl p-3">
                    <div class="flex items-start justify-between">
                        <div class="flex items-start space-x-2 flex-1">
                            <div class="w-8 h-8 bg-gray-200 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-exclamation-triangle text-gray-500 text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-xs text-gray-500 uppercase tracking-wider">Belum Terpair</p>
                                <p class="text-sm text-gray-700 mt-1">Device belum dipasang ke bed dryer</p>
                                ${!isOnline ? `<p class="text-xs text-red-500 mt-1"><i class="fas fa-wifi-slash mr-1"></i>Device offline - tidak dapat melakukan instalasi</p>` : ''}
                            </div>
                        </div>
                        ${isOnline ? `
                                <a href="${pairUrl}" 
                                   class="pair-link shrink-0 inline-flex items-center px-3 py-1.5 bg-primary text-white rounded-lg hover:bg-primary/80 transition-colors text-xs font-medium ml-2">
                                    <i class="fas fa-plus mr-1 text-xs"></i> Install
                                </a>
                            ` : `
                                <div class="shrink-0 inline-flex items-center px-3 py-1.5 bg-gray-300 text-gray-500 rounded-lg cursor-not-allowed text-xs font-medium ml-2">
                                    <i class="fas fa-plus mr-1 text-xs"></i> Install
                                </div>
                            `}
                    </div>
                </div>
            `;
            }

            let pendingSection = '';
            if (hasPending && pendingRequest) {
                pendingSection = `
                <div class="pending-request-box bg-yellow-50 rounded-xl p-3 mb-3 border border-yellow-200" data-device-id="${device.id}">
                    <div class="flex items-start justify-between">
                        <div class="flex items-start space-x-2 flex-1">
                            <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-hourglass-half text-yellow-600 text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-xs font-semibold text-yellow-700 uppercase tracking-wider">
                                    ${pendingRequest.action === 'pair' ? 'INSTALASI SEDANG DIPROSES' : 'UNINSTALL SEDANG DIPROSES'}
                                </p>
                                <p class="text-xs text-yellow-600 mt-1 pending-message">Menunggu konfirmasi dari device fisik...</p>
                                <div class="mt-2">
                                    <div class="w-full bg-yellow-200 rounded-full h-1.5">
                                        <div class="progress-bar bg-yellow-600 h-1.5 rounded-full transition-all duration-500" style="width: 0%"></div>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between mt-2">
                                    <p class="text-xs text-yellow-500">
                                        <i class="fas fa-clock mr-1"></i>
                                        Request #${pendingRequest.request_id ? pendingRequest.request_id.slice(-8) : 'unknown'}
                                    </p>
                                    <div class="flex space-x-2">
                                        <button onclick="cancelRequest('${pendingRequest.request_id}', ${device.id})" 
                                                class="text-xs text-red-600 hover:text-red-700 transition-colors">
                                            <i class="fas fa-times"></i> Batal
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            }

            return `
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden card-hover flex flex-col h-full device-card fade-in"
                 data-device-id="${device.id}"
                 data-iot-partner-id="${device.id}"
                 data-device-online="${isOnline}"
                 data-has-pending="${hasPending}"
                 data-pending-request-id="${hasPending && pendingRequest ? pendingRequest.request_id : ''}">
                
                <div class="bg-gradient-to-r from-primary to-secondary px-5 py-4">
                    <div class="flex justify-between items-start">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center backdrop-blur-sm">
                                <i class="fas fa-microchip text-white text-lg"></i>
                            </div>
                            <div>
                                <h3 class="text-white font-semibold text-base truncate max-w-[180px]">${escapeHtml(device.device_name)}</h3>
                                <span class="bg-white/20 px-2 py-0.5 rounded-lg text-xs text-white inline-block mt-1">
                                    ${escapeHtml(device.device_type)}
                                </span>
                            </div>
                        </div>
                        ${statusBadge}
                    </div>
                </div>
                
                <div class="p-5 flex-1">
                    <div class="mb-4 pb-3 border-b border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Status Operasional</p>
                                <div class="status-message">${statusMessage}</div>
                            </div>
                            ${isOnline && !hasPending && device.last_seen_at ? `
                                    <div class="text-right">
                                        <p class="text-xs text-gray-400 last-seen">
                                            <i class="fas fa-clock mr-1"></i>
                                            ${new Date(device.last_seen_at).toLocaleTimeString()}
                                        </p>
                                    </div>
                                ` : ''}
                        </div>
                    </div>
                    
                    ${pendingSection}
                    <div class="pairing-info">${pairingSection}</div>
                </div>
            </div>
        `;
        }

        function updateDeviceCard(deviceId, device) {
            const card = document.querySelector(`.device-card[data-device-id="${deviceId}"]`);
            if (card) {
                const newCardHtml = renderDeviceCard(device);
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = newCardHtml;
                const newCard = tempDiv.firstElementChild;
                card.replaceWith(newCard);

                if (device.has_pending_request && device.pending_request) {
                    startProgressAnimation(deviceId);
                }
            }
        }

        function updateStats(stats) {
            const totalEl = document.getElementById('totalDevices');
            const onlineEl = document.getElementById('onlineDevices');
            const offlineEl = document.getElementById('offlineDevices');
            const pairedEl = document.getElementById('pairedDevices');

            if (totalEl) totalEl.textContent = stats.total || 0;
            if (onlineEl) onlineEl.textContent = stats.online || 0;
            if (offlineEl) offlineEl.textContent = stats.offline || 0;
            if (pairedEl) pairedEl.textContent = stats.paired || 0;
        }

        function updateStatsFromDevices() {
            const devices = Object.values(devicesData);
            const stats = {
                total: devices.length,
                online: devices.filter(d => d.is_online).length,
                offline: devices.filter(d => !d.is_online).length,
                paired: devices.filter(d => d.is_paired).length
            };
            updateStats(stats);
        }

        function startPollingForPendingRequests() {
            Object.values(devicesData).forEach(device => {
                if (device.has_pending_request && device.pending_request) {
                    startPolling(device.id, device.pending_request.request_id);
                    startProgressAnimation(device.id);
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

        function startProgressAnimation(deviceId) {
            stopProgressAnimation(deviceId);

            const card = document.querySelector(`.device-card[data-device-id="${deviceId}"]`);
            if (card) {
                const progressBar = card.querySelector('.progress-bar');
                if (progressBar) {
                    let progress = 0;
                    progressIntervals[deviceId] = setInterval(() => {
                        if (progress < 90) {
                            progress += 5;
                            progressBar.style.width = progress + '%';
                        }
                    }, 500);
                }
            }
        }

        function stopProgressAnimation(deviceId) {
            if (progressIntervals[deviceId]) {
                clearInterval(progressIntervals[deviceId]);
                delete progressIntervals[deviceId];
            }
        }

        async function checkRequestStatus(requestId, deviceId) {
            try {
                const response = await fetch(`/iot/client/device-pairings/request/${requestId}/status`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }

                const data = await response.json();

                if (data.status === 'confirmed') {
                    stopPolling(deviceId);
                    stopProgressAnimation(deviceId);
                    await loadInitialData();
                    showToast('success', data.action === 'pair' ? '✅ Device berhasil dipair!' :
                        '✅ Device berhasil diunpair!');

                } else if (data.status === 'failed') {
                    stopPolling(deviceId);
                    stopProgressAnimation(deviceId);
                    await loadInitialData();
                    showToast('error', `❌ Request ${data.action} gagal: ${data.error_message || 'Unknown error'}`);

                } else if (data.status === 'timeout') {
                    stopPolling(deviceId);
                    stopProgressAnimation(deviceId);
                    await loadInitialData();
                    showToast('error', `⏰ Request ${data.action} timeout. Device tidak merespon.`);

                } else if (data.status === 'cancelled') {
                    stopPolling(deviceId);
                    stopProgressAnimation(deviceId);
                    await loadInitialData();
                    showToast('info', `🔄 Request ${data.action} dibatalkan.`);
                }
            } catch (error) {
                console.error('Error checking status:', error);
            }
        }

        async function cancelRequest(requestId, deviceId) {
            if (!confirm('Batalkan request ini?')) return;

            try {
                const response = await fetch(`/iot/client/device-pairings/request/${requestId}/cancel`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    showToast('success', 'Request berhasil dibatalkan');
                    stopPolling(deviceId);
                    stopProgressAnimation(deviceId);
                    await loadInitialData();
                } else {
                    showToast('error', data.message || 'Gagal membatalkan request');
                }
            } catch (error) {
                console.error('Error cancelling request:', error);
                showToast('error', 'Terjadi kesalahan saat membatalkan request');
            }
        }

        async function unpairDevice(deviceId, deviceName) {
            if (!confirm(
                    `⚠️ Yakin ingin meng-unpair device "${deviceName}" dari bed dryer?\n\nDevice akan dikonfirmasi terlebih dahulu sebelum diunpair.\n\nProses ini membutuhkan waktu beberapa detik.`
                    )) {
                return;
            }

            const device = devicesData[deviceId];
            if (!device || !device.pairing) {
                showToast('error', 'Data device tidak ditemukan');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/iot/client/device-pairings/${device.pairing.id}`;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = document.querySelector('meta[name="csrf-token"]').content;
            form.appendChild(csrfInput);

            const methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = 'DELETE';
            form.appendChild(methodInput);

            document.body.appendChild(form);

            // Show loading state on button if available
            const btn = event?.target?.closest('button');
            const originalHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.innerHTML = '<i class="fas fa-spinner fa-pulse mr-1"></i> Processing...';
                btn.disabled = true;
            }

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    showToast('info', '📡 Request unpair telah dikirim ke device. Menunggu konfirmasi...');
                    await loadInitialData();
                } else {
                    showToast('error', data.message || 'Gagal mengirim request unpair');
                    if (btn) {
                        btn.innerHTML = originalHtml;
                        btn.disabled = false;
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('error', 'Terjadi kesalahan saat mengirim request');
                if (btn) {
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                }
            } finally {
                document.body.removeChild(form);
            }
        }

        function startHeartbeat() {
            // Heartbeat setiap 5 detik untuk update online/offline status
            setInterval(async () => {
                try {
                    const response = await fetch('{{ route('iot.client.device_pairings.initial_data') }}', {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    if (!response.ok) return;

                    const data = await response.json();
                    if (data.success) {
                        let needsUpdate = false;
                        data.devices.forEach(device => {
                            const existing = devicesData[device.id];
                            if (existing) {
                                // Check if online status changed
                                if (existing.is_online !== device.is_online) {
                                    existing.is_online = device.is_online;
                                    existing.last_seen_at = device.last_seen_at;
                                    needsUpdate = true;
                                    updateDeviceCard(device.id, existing);
                                }
                                // Check if paired status changed (but not from pending)
                                if (!existing.has_pending_request && existing.is_paired !== device
                                    .is_paired) {
                                    existing.is_paired = device.is_paired;
                                    existing.pairing = device.pairing;
                                    needsUpdate = true;
                                    updateDeviceCard(device.id, existing);
                                }
                            }
                        });
                        if (needsUpdate) {
                            updateStatsFromDevices();
                        }
                    }
                } catch (error) {
                    console.error('Heartbeat error:', error);
                }
            }, 5000);
        }

        function showToast(type, message) {
            if (window.toast) {
                if (type === 'success') window.toast.success(message);
                else if (type === 'error') window.toast.error(message);
                else if (type === 'warning') window.toast.warning(message);
                else window.toast.info(message);
            } else {
                console.log(`[${type}] ${message}`);
                // Fallback alert only for errors
                if (type === 'error') {
                    alert(message);
                }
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

        // Expose functions to global scope
        window.unpairDevice = unpairDevice;
        window.cancelRequest = cancelRequest;
    </script>

    <style>
        @keyframes pulse-ring {
            0% {
                box-shadow: 0 0 0 0 rgba(234, 179, 8, 0.4);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(234, 179, 8, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(234, 179, 8, 0);
            }
        }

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

        .bg-yellow-50 {
            position: relative;
            animation: pulse-ring 1.5s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        .progress-bar {
            transition: width 0.5s ease-out;
        }

        .card-hover {
            transition: all 0.3s ease;
        }

        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
        }

        .status-badge {
            transition: all 0.2s ease;
        }

        button:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        #ws-status {
            transition: all 0.3s ease;
        }

        .pair-link,
        .unpair-btn {
            transition: all 0.2s ease;
        }

        .pair-link:hover {
            transform: translateY(-1px);
        }

        .unpair-btn:hover {
            transform: scale(1.05);
        }
    </style>
@endpush
