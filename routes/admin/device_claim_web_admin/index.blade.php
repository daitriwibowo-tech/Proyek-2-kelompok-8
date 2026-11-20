@extends('iot.admin.layouts.app')

@section('title', 'Claim Device IoT (Web Admin)')
@section('header', 'Claim Device IoT (Web Admin)')

@section('content')
<div class="container mx-auto px-4 py-6">
    {{-- Stats Cards with Auto-refresh --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-gradient-to-r from-green-500 to-green-600 rounded-xl p-4 shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-green-100">Device Online (Ready to Claim)</p>
                    <p class="text-3xl font-bold text-white" id="availableCount">0</p>
                </div>
                <div class="w-14 h-14 bg-white/20 rounded-full flex items-center justify-center">
                    <i class="fas fa-wifi text-white text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl p-4 shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-blue-100">Device Terclaim</p>
                    <p class="text-3xl font-bold text-white" id="claimedCount">0</p>
                </div>
                <div class="w-14 h-14 bg-white/20 rounded-full flex items-center justify-center">
                    <i class="fas fa-check-circle text-white text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-gray-500 to-gray-600 rounded-xl p-4 shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-100">Last Updated</p>
                    <p class="text-xl font-bold text-white" id="lastUpdated">--:--:--</p>
                </div>
                <div class="w-14 h-14 bg-white/20 rounded-full flex items-center justify-center">
                    <i class="fas fa-sync-alt text-white text-xl" id="refreshIcon"></i>
                </div>
            </div>
        </div>
    </div>
    
    {{-- Available Devices Table (Auto-refresh) --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-green-50 to-white">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center">
                        <i class="fas fa-wifi text-white"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">Device Online - Siap Claim</h2>
                        <p class="text-sm text-gray-500">Data terupdate secara real-time setiap detik</p>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="text-xs text-gray-400" id="liveBadge">
                        <i class="fas fa-circle text-green-500 text-[8px] mr-1"></i> LIVE
                    </span>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full" id="availableDevicesTable">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Device Name</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">IoT Type</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Status</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Last Ping</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Action</th>
                        </tr>
                    </thead>
                    <tbody id="availableDevicesBody">
                        <tr>
                            <td colspan="5" class="text-center py-8">
                                <div class="flex justify-center">
                                    <svg class="animate-spin h-8 w-8 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                </div>
                                <p class="text-gray-500 mt-2">Memuat data...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    {{-- Active & Recent Claim Requests (Auto-refresh) --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-yellow-50 to-white">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-yellow-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-800">Status Request Claim Terbaru</h2>
                    <p class="text-sm text-gray-500">Memantau proses claim yang sedang dikirim atau gagal/timeout</p>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full" id="recentRequestsTable">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Request ID</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Device</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Client / RMU</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Status</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Keterangan</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Waktu</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Action</th>
                        </tr>
                    </thead>
                    <tbody id="recentRequestsBody">
                        <tr>
                            <td colspan="7" class="text-center py-8">
                                <p class="text-gray-500">Tidak ada request claim aktif atau baru</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    {{-- Claimed Devices Table (Auto-refresh) --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-blue-50 to-white">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-800">Device Terclaim</h2>
                    <p class="text-sm text-gray-500">Device yang sudah memiliki pemilik</p>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full" id="claimedDevicesTable">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Device Name</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">IoT Type</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Client</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Status</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Installed</th>
                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-600">Action</th>
                        </tr>
                    </thead>
                    <tbody id="claimedDevicesBody">
                        <tr>
                            <td colspan="6" class="text-center py-8">
                                <div class="flex justify-center">
                                    <svg class="animate-spin h-8 w-8 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                </div>
                                <p class="text-gray-500 mt-2">Memuat data...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Hapus Claim --}}
<div id="unclaimModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen p-4 text-center sm:items-center sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
        <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
            <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                <div class="text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-red-100 mb-4">
                        <i class="fas fa-exclamation-triangle text-red-600 text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold leading-6 text-gray-900">Hapus Claim Device?</h3>
                    <div class="mt-2">
                        <p class="text-sm text-gray-500" id="unclaimDeviceName"></p>
                        <p class="text-sm text-gray-500 mt-1">Device akan kembali ke status normal.</p>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                <form id="unclaimForm" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex w-full justify-center rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-500 sm:ml-3 sm:w-auto">
                        Ya, Hapus Claim
                    </button>
                </form>
                <button type="button" onclick="closeUnclaimModal()" class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto">
                    Batal
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://js.pusher.com/7.2/pusher.min.js"></script>
<script>
    let pollingInterval = null;
    let autoRefreshInterval = null;
    let currentRequestId = null;
    let pusherClient = null;
    
    // ==================== AUTO-REFRESH DATA SETIAP DETIK ====================
    
    function refreshDevicesData() {
        fetch('{{ route("iot.admin.device-claim-web-admin.data") }}', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStats(data.stats);
                updateAvailableDevicesTable(data.available_devices);
                updateClaimedDevicesTable(data.claimed_devices);
                updateRecentRequestsTable(data.recent_requests);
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
                console.error('Pusher setup error in device claim web admin index:', e);
            }
        }

        if (window.Echo) {
            window.Echo.channel('admin.device-claims')
                .listen('.device.claims.updated', function() {
                    refreshDevicesData();
                });
        }
    }
    
    function updateStats(stats) {
        const availableCountEl = document.getElementById('availableCount');
        const claimedCountEl = document.getElementById('claimedCount');
        const lastUpdatedEl = document.getElementById('lastUpdated');
        
        if (availableCountEl) {
            animateNumber(availableCountEl, stats.available_count);
        }
        if (claimedCountEl) {
            animateNumber(claimedCountEl, stats.claimed_count);
        }
        if (lastUpdatedEl) {
            lastUpdatedEl.textContent = stats.last_updated;
        }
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
        if (!tbody) return;
        
        if (!devices || devices.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center py-8">
                        <i class="fas fa-check-circle text-green-400 text-5xl mb-3"></i>
                        <p class="text-gray-500">Tidak ada device online yang tersedia</p>
                        <p class="text-sm text-gray-400 mt-1">Pastikan device menyala dan terhubung ke internet</p>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = devices.map(device => `
            <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                <td class="py-3 px-4">
                    <div class="flex items-center space-x-2">
                        <i class="fas fa-microchip text-primary"></i>
                        <span class="font-medium">${escapeHtml(device.device_name)}</span>
                    </div>
                </td>
                <td class="py-3 px-4">
                    <span class="px-2 py-1 bg-gray-100 rounded-full text-xs">${escapeHtml(device.iot_type)}</span>
                </td>
                <td class="py-3 px-4">
                    <span class="px-2 py-1 ${device.status_badge} rounded-full text-xs">
                        <i class="fas fa-circle text-[6px] mr-1"></i> ${device.status_text}
                    </span>
                </td>
                <td class="py-3 px-4 text-sm text-gray-500">
                    ${escapeHtml(device.last_ping_at)}
                </td>
                <td class="py-3 px-4">
                    ${device.is_pending ? 
                        `<div class="flex items-center space-x-2">
                            <span class="text-xs text-yellow-600 font-medium">To: ${escapeHtml(device.client_name)}</span>
                            <button onclick="cancelPendingRequest('${device.request_id}')" 
                                    class="inline-flex items-center px-3 py-1 bg-red-500 hover:bg-red-600 text-white text-xs rounded transition-colors">
                                <i class="fas fa-times-circle mr-1"></i> Batal
                            </button>
                         </div>` :
                        `<a href="{{ route('iot.admin.device-claim-web-admin.create') }}?device_id=${device.id}" 
                           class="inline-flex items-center px-4 py-2 bg-primary text-white rounded-lg hover:bg-dark transition-colors text-sm">
                            <i class="fas fa-handshake mr-2"></i> Claim Device
                        </a>`
                    }
                </td>
            </tr>
        `).join('');
    }
    
    function updateClaimedDevicesTable(devices) {
        const tbody = document.getElementById('claimedDevicesBody');
        if (!tbody) return;
        
        if (!devices || devices.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center py-8">
                        <i class="fas fa-info-circle text-blue-400 text-5xl mb-3"></i>
                        <p class="text-gray-500">Belum ada device yang di claim</p>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = devices.map(device => `
            <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                <td class="py-3 px-4">
                    <div class="flex items-center space-x-2">
                        <i class="fas fa-microchip text-primary"></i>
                        <span class="font-medium">${escapeHtml(device.device_name)}</span>
                    </div>
                </td>
                <td class="py-3 px-4">
                    <span class="px-2 py-1 bg-gray-100 rounded-full text-xs">${escapeHtml(device.iot_type)}</span>
                </td>
                <td class="py-3 px-4">
                    <div>
                        <p class="font-medium">${escapeHtml(device.client_name)}</p>
                        <p class="text-xs text-gray-500">${escapeHtml(device.rmu_name)}</p>
                    </div>
                </td>
                <td class="py-3 px-4">
                    <span class="px-2 py-1 ${device.status_badge} rounded-full text-xs">
                        ${device.status_text}
                    </span>
                </td>
                <td class="py-3 px-4">
                    ${device.has_pairing ? 
                        '<span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs"><i class="fas fa-check-circle text-xs mr-1"></i> Installed</span>' : 
                        '<span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded-full text-xs"><i class="fas fa-clock text-xs mr-1"></i> Not Installed</span>'
                    }
                </td>
                <td class="py-3 px-4">
                    <button onclick="confirmUnclaim(${device.id}, '${escapeHtml(device.device_name)}')"
                            class="px-3 py-1.5 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors text-sm">
                        <i class="fas fa-trash mr-1"></i> Hapus Claim
                    </button>
                </td>
            </tr>
        `).join('');
    }
    
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // ==================== UNCLAIM MODAL ====================
    
    let unclaimDeviceId = null;
    let unclaimDeviceName = null;
    
    function updateRecentRequestsTable(requests) {
        const tbody = document.getElementById('recentRequestsBody');
        if (!tbody) return;
        
        if (!requests || requests.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-6 text-gray-500">
                        Tidak ada request claim aktif atau baru
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = requests.map(req => {
            let actionBtn = '';
            if (req.status === 'pending' || req.status === 'sent') {
                actionBtn = `
                    <button onclick="cancelPendingRequest('${req.request_id}')" 
                            class="px-2 py-1 bg-red-500 hover:bg-red-600 text-white rounded text-xs transition-colors">
                        <i class="fas fa-times mr-1"></i> Batal
                    </button>
                `;
            } else if (req.status === 'failed' || req.status === 'timeout') {
                actionBtn = `
                    <button onclick="retryClaimRequest('${req.request_id}')" 
                            class="px-2 py-1 bg-blue-500 hover:bg-blue-600 text-white rounded text-xs transition-colors">
                        <i class="fas fa-redo mr-1"></i> Ulangi
                    </button>
                `;
            }
            
            return `
                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors text-sm">
                    <td class="py-3 px-4 font-mono text-xs text-gray-500">${escapeHtml(req.request_id)}</td>
                    <td class="py-3 px-4 font-medium">${escapeHtml(req.device_name)} <span class="text-xs text-gray-400 font-normal">(${escapeHtml(req.iot_type)})</span></td>
                    <td class="py-3 px-4">
                        <p class="font-medium text-gray-700">${escapeHtml(req.client_name)}</p>
                        <p class="text-xs text-gray-400">${escapeHtml(req.rmu_name)}</p>
                    </td>
                    <td class="py-3 px-4">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold ${req.status_badge}">
                            ${escapeHtml(req.status_text)}
                        </span>
                    </td>
                    <td class="py-3 px-4 text-xs text-gray-500 max-w-xs truncate" title="${escapeHtml(req.error_message)}">
                        ${escapeHtml(req.error_message)}
                    </td>
                    <td class="py-3 px-4 text-gray-400 text-xs">${escapeHtml(req.created_at)}</td>
                    <td class="py-3 px-4">${actionBtn}</td>
                </tr>
            `;
        }).join('');
    }

    function cancelPendingRequest(requestId) {
        if (!confirm('Apakah Anda yakin ingin membatalkan request claim ini?')) return;
        
        fetch(`/iot/admin/device-claim-web-admin/request/${requestId}/cancel`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toast.success(data.message);
                refreshDevicesData();
            } else {
                toast.error(data.message);
            }
        })
        .catch(error => {
            console.error('Error cancelling request:', error);
            toast.error('Gagal membatalkan request');
        });
    }
    
    function retryClaimRequest(requestId) {
        fetch(`/iot/admin/device-claim-web-admin/request/${requestId}/retry`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                toast.success(data.message);
                refreshDevicesData();
            } else {
                toast.error(data.message);
            }
        })
        .catch(error => {
            console.error('Error retrying request:', error);
            toast.error('Gagal mengirim ulang request');
        });
    }

    function confirmUnclaim(deviceId, deviceName) {
        unclaimDeviceId = deviceId;
        unclaimDeviceName = deviceName;
        
        document.getElementById('unclaimDeviceName').innerHTML = `Apakah yakin ingin menghapus claim device <strong>${escapeHtml(deviceName)}</strong>?`;
        document.getElementById('unclaimForm').action = `/iot/admin/device-claim-web-admin/${deviceId}/destroy`;
        
        const modal = document.getElementById('unclaimModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }
    
    function closeUnclaimModal() {
        const modal = document.getElementById('unclaimModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }
    
    document.getElementById('unclaimModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeUnclaimModal();
        }
    });
    
    // ==================== INITIALIZATION ====================
    
    // Initial load & listeners
    window.addEventListener('DOMContentLoaded', function() {
        refreshDevicesData();
        setupPusherListener();

        // Hybrid auto-polling fallback every 5s
        autoRefreshInterval = setInterval(() => {
            refreshDevicesData();
        }, 5000);
    });
    
    // Optional: Show connection status indicator
    let consecutiveErrors = 0;
    const originalFetch = window.fetch;
    window.fetch = function(...args) {
        return originalFetch.apply(this, args)
            .then(response => {
                consecutiveErrors = 0;
                document.getElementById('liveBadge')?.classList.remove('text-red-500');
                document.getElementById('liveBadge')?.classList.add('text-green-500');
                return response;
            })
            .catch(error => {
                consecutiveErrors++;
                if (consecutiveErrors > 3) {
                    document.getElementById('liveBadge')?.classList.remove('text-green-500');
                    document.getElementById('liveBadge')?.classList.add('text-red-500');
                }
                throw error;
            });
    };
</script>
@endpush
@endsection