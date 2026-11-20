@extends('iot.admin.layouts.app')

@section('title', 'Registrasi Perangkat')
@section('header', 'Registrasi Perangkat ke Klien')

@section('content')
    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Breadcrumb Navigation -->
        <nav class="flex items-center space-x-2 text-xs font-medium text-gray-500 dark:text-slate-400">
            <a href="{{ route('iot.admin.dashboard') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors flex items-center gap-1">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
            <a href="{{ route('iot.admin.device-claim.index') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors">
                Registrasi Perangkat IoT
            </a>
            <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
            <span class="text-gray-900 dark:text-slate-100 font-semibold">Proses Registrasi</span>
        </nav>

        <!-- Main Form Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
            <!-- Card Header -->
            <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-emerald-50 via-teal-50/30 to-white dark:from-emerald-950/40 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
                <div class="flex items-center space-x-3.5">
                    <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl flex items-center justify-center text-white shadow-md shadow-emerald-500/20">
                        <i class="fas fa-handshake text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">Registrasi Perangkat ke Klien</h2>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Pilih klien yang akan menerima perangkat ini</p>
                    </div>
                </div>
                {{-- <a href="{{ route('iot.admin.device-claim.index') }}" class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                    <i class="fas fa-arrow-left text-[11px]"></i>
                    <span>Kembali</span>
                </a> --}}
            </div>

            <div class="p-6 md:p-8 space-y-6">
                {{-- Informasi Device --}}
                <div class="p-5 bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-100 dark:border-slate-700/60 space-y-3">
                    <div class="flex items-center space-x-2 border-b border-gray-200/60 dark:border-slate-700/60 pb-2">
                        <i class="fas fa-microchip text-primary dark:text-secondary text-sm"></i>
                        <h3 class="font-bold text-gray-800 dark:text-slate-100 text-sm">Informasi Perangkat</h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Nama Perangkat</p>
                            <p class="font-bold text-gray-800 dark:text-slate-100 text-sm mt-0.5">{{ $device->device_name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Tipe Perangkat</p>
                            <p class="font-bold text-gray-800 dark:text-slate-100 text-sm mt-0.5">{{ $device->iotType->name ?? 'Unknown' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Status Perangkat</p>
                            @php
                                $isOnline = $device->isOnline();
                            @endphp
                            <div class="mt-0.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $isOnline ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300' : 'bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300' }}">
                                    <i class="fas fa-circle text-[6px] mr-1.5 {{ $isOnline ? 'text-emerald-500 animate-pulse' : 'text-rose-500' }}"></i>
                                    {{ $isOnline ? 'Online' : 'Offline' }}
                                </span>
                            </div>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Ping Terakhir</p>
                            <p class="font-bold text-gray-800 dark:text-slate-100 text-sm mt-0.5 font-mono">
                                {{ $device->last_ping_at ? $device->last_ping_at->diffForHumans() : '-' }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Form Pilih Client --}}
                <form id="claimForm" action="{{ route('iot.admin.device-claim.store') }}" method="POST" class="space-y-6">
                    @csrf
                    <input type="hidden" name="iot_device_id" value="{{ $device->id }}">

                    <div class="space-y-2">
                        <label for="client_id" class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                            <i class="fas fa-user text-primary dark:text-secondary mr-1.5"></i>
                            Pilih Klien <span class="text-rose-500">*</span>
                        </label>
                        <select name="client_id" id="client_id" required
                            class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all @error('client_id') border-rose-500 @enderror">
                            <option value="">-- Pilih Klien --</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}"
                                    {{ old('client_id') == $client->id ? 'selected' : '' }}>
                                    {{ $client->user->name }} - {{ $client->rmu_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('client_id')
                            <p class="mt-1 text-xs text-rose-500 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Informasi Tambahan --}}
                    <div class="p-4 bg-blue-50/60 dark:bg-blue-950/40 rounded-2xl border border-blue-100 dark:border-blue-900/50">
                        <div class="flex items-start space-x-3">
                            <i class="fas fa-info-circle text-blue-500 text-base mt-0.5"></i>
                            <div class="text-xs text-blue-700 dark:text-blue-300 space-y-1">
                                <p class="font-bold text-blue-900 dark:text-blue-200 uppercase tracking-wider mb-1">Informasi Registrasi:</p>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>Pastikan perangkat dalam kondisi <strong>Online</strong> sebelum melakukan Registrasi</li>
                                    <li>Proses Registrasi akan mengirimkan konfirmasi ke perangkat terlebih dahulu</li>
                                    <li>Perangkat akan memverifikasi nama perangkat sebelum menerima Registrasi</li>
                                    <li>Setelah perangkat mengonfirmasi, data akan disimpan ke basis data</li>
                                    <li>Proses ini membutuhkan waktu beberapa detik</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Submit --}}
                    <div class="flex flex-col sm:flex-row justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                        <a href="{{ route('iot.admin.device-claim.index') }}"
                            class="inline-flex items-center justify-center px-6 py-2.5 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-sm font-semibold">
                            Batal
                        </a>
                        <button type="submit" id="submitBtn" {{ !$isOnline ? 'disabled' : '' }}
                            class="inline-flex items-center justify-center px-6 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg transition-all duration-200 text-sm font-semibold transform hover:-translate-y-0.5 {{ !$isOnline ? 'opacity-50 cursor-not-allowed' : '' }}">
                            <i class="fas fa-handshake mr-2"></i>
                            Registrasi Perangkat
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
            <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
            <div
                class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-slate-800 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100 dark:border-slate-700">
                <div class="bg-white dark:bg-slate-800 px-6 pt-6 pb-4">
                    <div class="text-center">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-primary/10 dark:bg-primary/20 mb-4">
                            <svg class="animate-spin h-8 w-8 text-primary dark:text-secondary" xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                        </div>

                        <h3 class="text-lg font-bold leading-6 text-gray-900 dark:text-slate-100" id="modal-title">
                            Sedang Melakukan Registrasi Perangkat
                        </h3>

                        <div class="mt-2">
                            <p class="text-xs text-gray-500 dark:text-slate-400" id="loadingMessage">
                                Mengirim permintaan ke perangkat...
                            </p>
                        </div>

                        <div class="mt-6 space-y-3">
                            <div class="flex items-center text-xs text-gray-700 dark:text-slate-300" id="step1">
                                <div
                                    class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-200 dark:bg-slate-700 flex items-center justify-center mr-3">
                                    <span class="text-xs font-bold" id="step1Icon">1</span>
                                </div>
                                <span class="font-medium" id="step1Text">Mengirim permintaan Registrasi ke perangkat</span>
                            </div>
                            <div class="flex items-center text-xs text-gray-700 dark:text-slate-300" id="step2">
                                <div
                                    class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-200 dark:bg-slate-700 flex items-center justify-center mr-3">
                                    <span class="text-xs font-bold" id="step2Icon">2</span>
                                </div>
                                <span class="font-medium" id="step2Text">Perangkat memverifikasi nama perangkat</span>
                            </div>
                            <div class="flex items-center text-xs text-gray-700 dark:text-slate-300" id="step3">
                                <div
                                    class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-200 dark:bg-slate-700 flex items-center justify-center mr-3">
                                    <span class="text-xs font-bold" id="step3Icon">3</span>
                                </div>
                                <span class="font-medium" id="step3Text">Menyimpan data ke basis data</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50/80 dark:bg-slate-700/40 px-6 py-4 sm:flex sm:flex-row-reverse border-t border-gray-100 dark:border-slate-700/60">
                    <button type="button" id="cancelClaimBtn"
                        class="w-full sm:w-auto inline-flex justify-center rounded-xl bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 px-4 py-2 text-xs font-semibold text-gray-700 dark:text-slate-200 transition-colors">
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
            <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
            <div
                class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-slate-800 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100 dark:border-slate-700">
                <div class="bg-white dark:bg-slate-800 px-6 pt-6 pb-4">
                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100 dark:bg-emerald-950/60 mb-4">
                            <i class="fas fa-check-circle text-emerald-600 dark:text-emerald-400 text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-bold leading-6 text-gray-900 dark:text-slate-100">Registrasi Berhasil!</h3>
                        <div class="mt-2">
                            <p class="text-xs text-gray-500 dark:text-slate-400" id="successMessage">
                                Perangkat berhasil diklaim ke klien.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50/80 dark:bg-slate-700/40 px-6 py-4 sm:flex sm:flex-row-reverse border-t border-gray-100 dark:border-slate-700/60">
                    <button type="button" id="closeSuccessBtn"
                        class="w-full sm:w-auto inline-flex justify-center rounded-xl bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 px-4 py-2 text-xs font-semibold text-white shadow-sm transition-all">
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
            <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
            <div
                class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-slate-800 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100 dark:border-slate-700">
                <div class="bg-white dark:bg-slate-800 px-6 pt-6 pb-4">
                    <div class="text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-100 dark:bg-rose-950/60 mb-4">
                            <i class="fas fa-times-circle text-rose-600 dark:text-rose-400 text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-bold leading-6 text-gray-900 dark:text-slate-100">Registrasi Gagal!</h3>
                        <div class="mt-2">
                            <p class="text-xs text-gray-500 dark:text-slate-400" id="errorMessage">
                                Terjadi kesalahan saat melakukan Registrasi perangkat.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50/80 dark:bg-slate-700/40 px-6 py-4 sm:flex sm:flex-row-reverse border-t border-gray-100 dark:border-slate-700/60">
                    <button type="button" id="closeErrorBtn"
                        class="w-full sm:w-auto inline-flex justify-center rounded-xl bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 px-4 py-2 text-xs font-semibold text-white shadow-sm transition-all">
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
                        updateStep(1, 'success', 'Permintaan registrasi terkirim ke perangkat');
                        updateStep(2, 'loading', 'Perangkat sedang memverifikasi nama perangkat...');

                        // Timeout 35 detik jika perangkat tidak merespon sama sekali
                        if (claimTimeoutTimer) clearTimeout(claimTimeoutTimer);
                        claimTimeoutTimer = setTimeout(() => {
                            if (!isClaimHandled) {
                                stopListening();
                                updateStep(2, 'error', 'Waktu tunggu habis menunggu konfirmasi perangkat');
                                hideLoadingModal();
                                showErrorModal('Perangkat tidak merespons dalam waktu 35 detik. Silakan coba lagi.');
                            }
                        }, 35000);

                    } else {
                        stopListening();
                        hideLoadingModal();
                        showErrorModal(data.message || 'Gagal mengirim permintaan registrasi.');
                    }

                } catch (error) {
                    console.error('Error submitting form:', error);
                    stopListening();
                    hideLoadingModal();
                    showErrorModal('Terjadi kesalahan jaringan atau server. Silakan coba lagi.');
                }
            });

            function handleClaimStatusUpdate(status, errorMessage) {
                if (isClaimHandled) return;

                if (status === 'success') {
                    isClaimHandled = true;
                    stopListening();

                    updateStep(2, 'success', 'Perangkat berhasil terverifikasi');
                    updateStep(3, 'loading', 'Menyimpan data klaim ke database...');

                    setTimeout(() => {
                        updateStep(3, 'success', 'Registrasi Perangkat Berhasil!');
                        hideLoadingModal();
                        showSuccessModal();

                        setTimeout(() => {
                            window.location.href = '{{ route("iot.admin.device-claim.index") }}';
                        }, 2000);
                    }, 500);

                } else if (status === 'confirmed') {
                    isClaimHandled = true;
                    stopListening();
                    updateStep(2, 'success', 'Perangkat berhasil memverifikasi nama perangkat');
                    updateStep(3, 'loading', 'Menyimpan data ke basis data...');

                    setTimeout(() => {
                        updateStep(3, 'success', 'Data berhasil disimpan');
                        hideLoadingModal();
                        showSuccessModal();

                        setTimeout(() => {
                            window.location.href = '{{ route("iot.admin.device-claim.index") }}';
                        }, 2000);
                    }, 500);

                } else if (status === 'failed') {
                    isClaimHandled = true;
                    stopListening();
                    hideLoadingModal();
                    showErrorModal(errorMessage || 'Registrasi gagal. Perangkat menolak permintaan.');

                } else if (status === 'timeout') {
                    isClaimHandled = true;
                    stopListening();
                    hideLoadingModal();
                    showErrorModal(errorMessage || 'Waktu tunggu habis. Perangkat tidak merespons.');

                } else if (status === 'cancelled') {
                    isClaimHandled = true;
                    stopListening();
                    hideLoadingModal();
                    showErrorModal('Permintaan registrasi dibatalkan.');
                }
            }

            function startListening(requestId) {
                // Selalu jalankan polling HTTP sebagai penjamin / hybrid fallback!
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
                        console.error('Pusher setup error in device claim:', e);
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
                        const response = await fetch(`/iot/admin/device-claim/request/${requestId}/status`, {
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

            function setWaitingCancelBtn() {
                const cancelBtn = document.getElementById('cancelClaimBtn');
                if (cancelBtn) {
                    cancelBtn.disabled = true;
                    cancelBtn.className = "w-full sm:w-auto inline-flex justify-center items-center gap-2 rounded-xl bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 px-4 py-2 text-xs font-semibold cursor-not-allowed transition-colors";
                    cancelBtn.innerHTML = '<i class="fas fa-spinner animate-spin text-xs"></i> <span>Menunggu...</span>';
                }
            }

            function resetCancelBtn() {
                const cancelBtn = document.getElementById('cancelClaimBtn');
                if (cancelBtn) {
                    cancelBtn.disabled = false;
                    cancelBtn.className = "w-full sm:w-auto inline-flex justify-center items-center gap-2 rounded-xl bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 px-4 py-2 text-xs font-semibold text-gray-700 dark:text-slate-200 transition-colors";
                    cancelBtn.innerHTML = '<span>Batalkan</span>';
                }
            }

            function updateStep(step, status, message) {
                const stepElement = document.getElementById(`step${step}`);
                const iconElement = document.getElementById(`step${step}Icon`);
                const textElement = document.getElementById(`step${step}Text`);

                if (!stepElement || !iconElement || !textElement) return;

                textElement.textContent = message;

                if (step === 2 && status === 'loading') {
                    setWaitingCancelBtn();
                } else if (step === 2 && (status === 'success' || status === 'error')) {
                    resetCancelBtn();
                }

                if (status === 'loading') {
                    iconElement.innerHTML =
                        '<svg class="animate-spin h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';
                    iconElement.parentElement.classList.remove('bg-gray-200', 'dark:bg-slate-700', 'bg-emerald-500', 'bg-rose-500');
                    iconElement.parentElement.classList.add('bg-primary');
                    iconElement.classList.remove('text-gray-600', 'dark:text-slate-300', 'text-white');
                    iconElement.classList.add('text-white');
                } else if (status === 'success') {
                    iconElement.innerHTML = '<i class="fas fa-check text-xs"></i>';
                    iconElement.parentElement.classList.remove('bg-gray-200', 'dark:bg-slate-700', 'bg-primary', 'bg-rose-500');
                    iconElement.parentElement.classList.add('bg-emerald-500');
                    iconElement.classList.remove('text-gray-600', 'dark:text-slate-300', 'text-white');
                    iconElement.classList.add('text-white');
                } else if (status === 'error') {
                    iconElement.innerHTML = '<i class="fas fa-times text-xs"></i>';
                    iconElement.parentElement.classList.remove('bg-gray-200', 'dark:bg-slate-700', 'bg-primary', 'bg-emerald-500');
                    iconElement.parentElement.classList.add('bg-rose-500');
                    iconElement.classList.remove('text-gray-600', 'dark:text-slate-300', 'text-white');
                    iconElement.classList.add('text-white');
                }
            }

            function resetSteps() {
                resetCancelBtn();
                for (let i = 1; i <= 3; i++) {
                    const iconElement = document.getElementById(`step${i}Icon`);

                    if (iconElement) {
                        iconElement.innerHTML = i;
                        iconElement.parentElement.classList.remove('bg-primary', 'bg-emerald-500', 'bg-rose-500');
                        iconElement.parentElement.classList.add('bg-gray-200', 'dark:bg-slate-700');
                        iconElement.classList.remove('text-white');
                        iconElement.classList.add('text-gray-600', 'dark:text-slate-300');
                    }
                }

                const stepTexts = ['Mengirim permintaan registrasi ke perangkat', 'Perangkat memverifikasi nama perangkat',
                    'Menyimpan data ke basis data'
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
                toast.success('Perangkat berhasil diklaim!');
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
                window.location.href = '{{ route('iot.admin.device-claim.index') }}';
            });

            document.getElementById('closeErrorBtn')?.addEventListener('click', () => {
                const modal = document.getElementById('errorModal');
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            });

            document.getElementById('cancelClaimBtn')?.addEventListener('click', async () => {
                if (currentRequestId) {
                    try {
                        await fetch(`/iot/admin/device-claim/request/${currentRequestId}/cancel`, {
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
                toast.info('Registrasi perangkat dibatalkan.');
            });
        </script>
    @endpush
@endsection
