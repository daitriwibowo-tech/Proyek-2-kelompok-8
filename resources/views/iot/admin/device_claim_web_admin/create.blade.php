@extends('iot.admin.layouts.app')

@section('title', 'Claim Device')
@section('header', 'Claim Device ke Client')

@section('content')
    <div class="container mx-auto px-4 py-6">
        <div class="mb-6">
            <a href="{{ route('iot.admin.device-claim-web-admin.index') }}" class="text-primary hover:text-secondary transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Kembali
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-6 border-b border-gray-100">
                <h2 class="text-xl font-semibold text-gray-800">Claim Device</h2>
                <p class="text-gray-600 mt-1">Pilih client yang akan menerima device ini</p>
            </div>

            <div class="p-6">
                {{-- Informasi Device --}}
                <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-semibold text-gray-700 mb-3">Informasi Device</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-500">Nama Device</p>
                            <p class="font-medium">{{ $device->device_name }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Tipe Device</p>
                            <p class="font-medium">{{ $device->iotType->name ?? 'Unknown' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Status Device</p>
                            @php
                                $isOnline = $device->isOnline();
                            @endphp
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $isOnline ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                <i class="fas fa-circle text-{{ $isOnline ? 'green' : 'red' }}-500 text-xs mr-1"></i>
                                {{ $isOnline ? 'Online' : 'Offline' }}
                            </span>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Last Ping</p>
                            <p class="font-medium">
                                {{ $device->last_ping_at ? $device->last_ping_at->diffForHumans() : '-' }}</p>
                        </div>
                    </div>
                </div>

                {{-- Form Pilih Client --}}
                <form id="claimForm" action="{{ route('iot.admin.device-claim-web-admin.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="iot_device_id" value="{{ $device->id }}">

                    <div class="mb-6">
                        <label for="client_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Pilih Client <span class="text-red-500">*</span>
                        </label>
                        <select name="client_id" id="client_id" required
                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary @error('client_id') border-red-500 @enderror">
                            <option value="">-- Pilih Client --</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}"
                                    {{ old('client_id') == $client->id ? 'selected' : '' }}>
                                    {{ $client->user->name }} - {{ $client->rmu_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('client_id')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Informasi Tambahan --}}
                    <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <div class="flex items-start space-x-3">
                            <i class="fas fa-info-circle text-blue-500 mt-0.5"></i>
                            <div class="text-sm text-blue-800">
                                <p class="font-medium mb-1">Informasi:</p>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>Pastikan device dalam kondisi <strong>Online</strong> sebelum melakukan claim</li>
                                    <li>Proses claim akan mengirimkan konfirmasi ke device terlebih dahulu</li>
                                    <li>Device akan memverifikasi nama device sebelum menerima claim</li>
                                    <li>Setelah device mengkonfirmasi, data akan disimpan ke database</li>
                                    <li>Proses ini membutuhkan waktu beberapa detik</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Submit --}}
                    <div class="flex justify-end space-x-3">
                        <a href="{{ route('iot.admin.device-claim-web-admin.index') }}"
                            class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                            Batal
                        </a>
                        <button type="submit" id="submitBtn" {{ !$isOnline ? 'disabled' : '' }}
                            class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors {{ !$isOnline ? 'opacity-50 cursor-not-allowed' : '' }}">
                            <i class="fas fa-handshake mr-2"></i>
                            Claim Device
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Loading --}}
    <div id="loadingModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog"
        aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:items-center sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
            <div
                class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                    <div class="text-center">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-primary/10 mb-4">
                            <svg class="animate-spin h-8 w-8 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                        </div>

                        <h3 class="text-lg font-semibold leading-6 text-gray-900" id="modal-title">
                            Sedang Melakukan Claim Device
                        </h3>

                        <div class="mt-2">
                            <p class="text-sm text-gray-500" id="loadingMessage">
                                Mengirim request ke device...
                            </p>
                        </div>

                        <div class="mt-6 space-y-3">
                            <div class="flex items-center text-sm" id="step1">
                                <div
                                    class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                                    <span class="text-xs" id="step1Icon">1</span>
                                </div>
                                <span class="text-gray-600" id="step1Text">Mengirim request claim ke device</span>
                            </div>
                            <div class="flex items-center text-sm" id="step2">
                                <div
                                    class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                                    <span class="text-xs" id="step2Icon">2</span>
                                </div>
                                <span class="text-gray-600" id="step2Text">Device verifikasi nama device</span>
                            </div>
                            <div class="flex items-center text-sm" id="step3">
                                <div
                                    class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                                    <span class="text-xs" id="step3Icon">3</span>
                                </div>
                                <span class="text-gray-600" id="step3Text">Menyimpan data ke database</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                    <button type="button" id="cancelClaimBtn"
                        class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto">
                        Batalkan
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Success --}}
    <div id="successModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title"
        role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:items-center sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
            <div
                class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                    <div class="text-center">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100 mb-4">
                            <i class="fas fa-check-circle text-green-600 text-3xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold leading-6 text-gray-900">Claim Berhasil!</h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-500" id="successMessage">
                                Device berhasil di-claim dan ditugaskan ke client.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                    <button type="button" id="closeSuccessBtn"
                        class="inline-flex w-full justify-center rounded-md bg-primary px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90 sm:ml-3 sm:w-auto">
                        OK
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Error --}}
    <div id="errorModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog"
        aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:items-center sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
            <div
                class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                    <div class="text-center">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-red-100 mb-4">
                            <i class="fas fa-times-circle text-red-600 text-3xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold leading-6 text-gray-900">Claim Gagal!</h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-500" id="errorMessage">
                                Terjadi kesalahan saat melakukan claim device.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                    <button type="button" id="closeErrorBtn"
                        class="inline-flex w-full justify-center rounded-md bg-primary px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90 sm:ml-3 sm:w-auto">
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
            let echoChannel = null;
            let pusherClient = null;
            let pusherChannel = null;
            let claimTimeoutTimer = null;
            let isClaimHandled = false;

            function generateRequestId() {
                const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                let randomStr = '';
                for (let i = 0; i < 16; i++) {
                    randomStr += chars.charAt(Math.floor(Math.random() * chars.length));
                }
                return 'CLAIM_' + randomStr + '_' + Math.floor(Date.now() / 1000);
            }

            // Handle form submit dengan AJAX
            document.getElementById('claimForm').addEventListener('submit', async function(e) {
                e.preventDefault();

                const clientId = document.getElementById('client_id').value;
                if (!clientId) {
                    toast.warning('Silakan pilih Klien terlebih dahulu');
                    return;
                }

                isClaimHandled = false;
                showLoadingModal();
                resetSteps();
                updateStep(1, 'loading', 'Mengirim permintaan registrasi ke perangkat...');

                currentRequestId = generateRequestId();
                const formData = new FormData(this);
                formData.append('request_id', currentRequestId);

                startListening(currentRequestId);

                try {
                    const response = await fetch(this.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    const data = await response.json();

                    if (data.success) {
                        updateStep(1, 'success', 'Request claim terkirim ke device');
                        updateStep(2, 'loading', 'Device sedang verifikasi nama device...');

                        if (claimTimeoutTimer) clearTimeout(claimTimeoutTimer);
                        claimTimeoutTimer = setTimeout(() => {
                            if (!isClaimHandled) {
                                stopListening();
                                updateStep(2, 'error', 'Timeout menunggu konfirmasi device');
                                hideLoadingModal();
                                showErrorModal('Waktu tunggu habis. Device tidak merespon.');
                            }
                        }, 35000);

                    } else {
                        stopListening();
                        hideLoadingModal();
                        showErrorModal(data.message || 'Gagal mengirim request claim');
                    }

                } catch (error) {
                    stopListening();
                    hideLoadingModal();
                    console.error('Error:', error);
                    showErrorModal('Terjadi kesalahan jaringan. Silakan coba lagi.');
                }
            });

            function handleClaimStatusUpdate(status, errorMessage) {
                if (isClaimHandled) return;

                if (status === 'success' || status === 'confirmed') {
                    isClaimHandled = true;
                    stopListening();
                    updateStep(2, 'success', 'Device berhasil verifikasi nama device');
                    updateStep(3, 'loading', 'Menyimpan data ke database...');

                    setTimeout(() => {
                        updateStep(3, 'success', 'Data berhasil disimpan');
                        hideLoadingModal();
                        showSuccessModal();

                        setTimeout(() => {
                            window.location.href = '{{ route("iot.admin.device-claim-web-admin.index") }}';
                        }, 2000);
                    }, 500);

                } else if (status === 'failed') {
                    isClaimHandled = true;
                    stopListening();
                    hideLoadingModal();
                    showErrorModal(errorMessage || 'Claim gagal. Device menolak request.');

                } else if (status === 'timeout') {
                    isClaimHandled = true;
                    stopListening();
                    hideLoadingModal();
                    showErrorModal(errorMessage || 'Request timeout. Device tidak merespon.');

                } else if (status === 'cancelled') {
                    isClaimHandled = true;
                    stopListening();
                    hideLoadingModal();
                    showErrorModal('Request claim dibatalkan.');
                }
            }

            function startListening(requestId) {
                startPollingFallback(requestId);

                const pusherKey = '{{ env('PUSHER_APP_KEY') }}';
                if (typeof Pusher !== 'undefined' && pusherKey && pusherKey !== 'your-app-key' && pusherKey !== 'your-reverb-key-here') {
                    try {
                        if (pusherClient) {
                            try { pusherClient.disconnect(); } catch(e) {}
                        }
                        pusherClient = new Pusher(pusherKey, {
                            cluster: '{{ env('PUSHER_APP_CLUSTER', 'mt1') }}',
                            wsHost: '{{ env('REVERB_HOST', '127.0.0.1') }}',
                            wsPort: {{ env('REVERB_PORT', 8080) }},
                            wssPort: {{ env('REVERB_PORT', 8080) }},
                            forceTLS: false,
                            enabledTransports: ['ws', 'wss'],
                            disabledTransports: []
                        });

                        const channelName = `admin.claim-request.${requestId}`;
                        pusherChannel = pusherClient.subscribe(channelName);
                        const handleEvent = (event) => {
                            let data = event;
                            if (typeof data === 'string') {
                                try { data = JSON.parse(data); } catch(e) {}
                            }
                            handleClaimStatusUpdate(data.status, data.errorMessage || data.error_message);
                        };

                        pusherChannel.bind('claim.request.status.updated', handleEvent);
                        pusherChannel.bind('.claim.request.status.updated', handleEvent);
                        pusherChannel.bind('App\\Events\\DeviceClaimRequestStatusUpdated', handleEvent);
                        return;
                    } catch (e) {
                        console.error('Pusher setup error in device claim web admin:', e);
                    }
                }

                if (window.Echo) {
                    echoChannel = window.Echo.channel(`admin.claim-request.${requestId}`);
                    echoChannel.listen('.claim.request.status.updated', (event) => {
                        handleClaimStatusUpdate(event.status, event.errorMessage);
                    });
                }
            }

            function stopListening() {
                if (claimTimeoutTimer) {
                    clearTimeout(claimTimeoutTimer);
                    claimTimeoutTimer = null;
                }
                if (pusherClient) {
                    try { pusherClient.disconnect(); } catch(e) {}
                    pusherClient = null;
                }
                if (echoChannel) {
                    if (window.Echo && currentRequestId) {
                        window.Echo.leaveChannel(`admin.claim-request.${currentRequestId}`);
                    }
                    echoChannel = null;
                }
                stopPollingFallback();
            }

            function startPollingFallback(requestId) {
                if (pollingInterval) clearInterval(pollingInterval);
                pollingInterval = setInterval(async () => {
                    try {
                        const response = await fetch(`/iot/admin/device-claim-web-admin/request/${requestId}/status`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        if (!response.ok) return;
                        const data = await response.json();

                        if (data && data.status) {
                            handleClaimStatusUpdate(data.status, data.error_message);
                        }
                    } catch (error) {
                        console.error('Polling error:', error);
                    }
                }, 2000);
            }

            function stopPollingFallback() {
                if (pollingInterval) {
                    clearInterval(pollingInterval);
                    pollingInterval = null;
                }
            }

            function updateStep(step, status, message) {
                const stepElement = document.getElementById(`step${step}`);
                const iconElement = document.getElementById(`step${step}Icon`);
                const textElement = document.getElementById(`step${step}Text`);

                if (!stepElement || !iconElement || !textElement) return;

                textElement.textContent = message;

                if (status === 'loading') {
                    iconElement.innerHTML =
                        '<svg class="animate-spin h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';
                    iconElement.parentElement.classList.remove('bg-gray-200', 'bg-green-500', 'bg-red-500');
                    iconElement.parentElement.classList.add('bg-primary');
                    iconElement.classList.remove('text-gray-600', 'text-white');
                    iconElement.classList.add('text-white');
                } else if (status === 'success') {
                    iconElement.innerHTML = '<i class="fas fa-check text-xs"></i>';
                    iconElement.parentElement.classList.remove('bg-gray-200', 'bg-primary', 'bg-red-500');
                    iconElement.parentElement.classList.add('bg-green-500');
                    iconElement.classList.remove('text-gray-600', 'text-white');
                    iconElement.classList.add('text-white');
                } else if (status === 'error') {
                    iconElement.innerHTML = '<i class="fas fa-times text-xs"></i>';
                    iconElement.parentElement.classList.remove('bg-gray-200', 'bg-primary', 'bg-green-500');
                    iconElement.parentElement.classList.add('bg-red-500');
                    iconElement.classList.remove('text-gray-600', 'text-white');
                    iconElement.classList.add('text-white');
                }
            }

            function resetSteps() {
                for (let i = 1; i <= 3; i++) {
                    const iconElement = document.getElementById(`step${i}Icon`);
                    const textElement = document.getElementById(`step${i}Text`);

                    if (iconElement) {
                        iconElement.innerHTML = i;
                        iconElement.parentElement.classList.remove('bg-primary', 'bg-green-500', 'bg-red-500');
                        iconElement.parentElement.classList.add('bg-gray-200');
                        iconElement.classList.remove('text-white');
                        iconElement.classList.add('text-gray-600');
                    }
                }

                const stepTexts = ['Mengirim request claim ke device', 'Device verifikasi nama device',
                    'Menyimpan data ke database'
                ];
                for (let i = 1; i <= 3; i++) {
                    const textElement = document.getElementById(`step${i}Text`);
                    if (textElement) textElement.textContent = stepTexts[i - 1];
                }
            }

            function showLoadingModal() {
                const modal = document.getElementById('loadingModal');
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }

            function hideLoadingModal() {
                const modal = document.getElementById('loadingModal');
                modal.classList.add('hidden');
                document.body.style.overflow = '';
                stopListening();
            }

            function showSuccessModal() {
                const modal = document.getElementById('successModal');
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                toast.success('Device berhasil di-claim!');
            }

            function showErrorModal(message) {
                const errorMessageEl = document.getElementById('errorMessage');
                if (errorMessageEl) {
                    errorMessageEl.textContent = message;
                }

                const modal = document.getElementById('errorModal');
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                toast.error(message);
            }

            document.getElementById('closeSuccessBtn')?.addEventListener('click', () => {
                const modal = document.getElementById('successModal');
                modal.classList.add('hidden');
                document.body.style.overflow = '';
                window.location.href = '{{ route('iot.admin.device-claim-web-admin.index') }}';
            });

            document.getElementById('closeErrorBtn')?.addEventListener('click', () => {
                const modal = document.getElementById('errorModal');
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            });

            document.getElementById('cancelClaimBtn')?.addEventListener('click', async () => {
                if (currentRequestId) {
                    try {
                        await fetch(`/iot/admin/device-claim-web-admin/request/${currentRequestId}/cancel`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                    .getAttribute('content'),
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                    } catch (error) {
                        console.error('Cancel error:', error);
                    }
                }

                hideLoadingModal();
                toast.info('Claim device dibatalkan.');
            });
        </script>
    @endpush
@endsection
