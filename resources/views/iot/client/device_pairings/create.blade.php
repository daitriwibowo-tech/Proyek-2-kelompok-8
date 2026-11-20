@extends('iot.client.layouts.app')
@section('title', 'Pair Device')
@section('header', 'Pair Device ke Bed Dryer')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="mb-6">
        <a href="{{ route('iot.client.device_pairings.index') }}" class="text-primary hover:text-secondary transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Kembali
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="p-6 border-b border-gray-100">
            <h2 class="text-xl font-semibold text-gray-800">Pair Device</h2>
            <p class="text-gray-600 mt-1">Pilih Bed Dryer untuk pemasangan device</p>
        </div>

        <div class="p-6">
            {{-- Informasi Device --}}
            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                <h3 class="font-semibold text-gray-700 mb-3">Informasi Device</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <p class="text-sm text-gray-500">Nama Device</p>
                        <p class="font-medium">{{ $iotPartner->iotDevice->device_name ?? 'Unknown' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Tipe Device</p>
                        <p class="font-medium">{{ $iotPartner->iotDevice->iotType->name ?? 'Unknown' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Status Device</p>
                        @php
                            $isOnline = false;
                            if (isset($pairingMqttService) && $pairingMqttService) {
                                $isOnline = $pairingMqttService->isDeviceOnline($iotPartner);
                            } else {
                                $isOnline = $iotPartner->isOnline(10);
                            }
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $isOnline ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            <i class="fas fa-circle text-{{ $isOnline ? 'green' : 'red' }}-500 text-xs mr-1"></i>
                            {{ $isOnline ? 'Online' : 'Offline' }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Form Pilih Bed Dryer --}}
            <form id="pairForm" action="{{ route('iot.client.device_pairings.store') }}" method="POST">
                @csrf
                <input type="hidden" name="iot_partner_id" value="{{ $iotPartner->id }}">

                <div class="mb-6">
                    <label for="bed_dryer_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Pilih Bed Dryer <span class="text-red-500">*</span>
                    </label>
                    <select name="bed_dryer_id" id="bed_dryer_id" required 
                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary @error('bed_dryer_id') border-red-500 @enderror">
                        <option value="">-- Pilih Bed Dryer --</option>
                        @foreach($bedDryers as $bedDryer)
                            <option value="{{ $bedDryer->id }}" {{ old('bed_dryer_id') == $bedDryer->id ? 'selected' : '' }}>
                                {{ $bedDryer->warehouse->name }} - Bed Dryer #{{ $bedDryer->id }}
                                ({{ $bedDryer->warehouse->address->city ?? 'Unknown' }})
                            </option>
                        @endforeach
                    </select>
                    @error('bed_dryer_id')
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
                                <li>Pastikan device dalam kondisi <strong>Online</strong> sebelum melakukan instalasi</li>
                                <li>Proses instalasi akan mengirimkan konfirmasi ke device terlebih dahulu</li>
                                <li>Setelah device mengkonfirmasi, data akan disimpan di database</li>
                                <li>Proses ini membutuhkan waktu beberapa detik</li>
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- Tombol Submit --}}
                <div class="flex justify-end space-x-3">
                    <a href="{{ route('iot.client.device_pairings.index') }}" 
                       class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        Batal
                    </a>
                    <button type="submit" 
                            id="submitBtn"
                            {{ !$isOnline ? 'disabled' : '' }}
                            class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors {{ !$isOnline ? 'opacity-50 cursor-not-allowed' : '' }}">
                        <i class="fas fa-plug mr-2"></i>
                        Pair Device
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Loading --}}
<div id="loadingModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen p-4 text-center sm:items-center sm:p-0">
        <!-- Overlay -->
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>

        <!-- Modal Panel -->
        <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
            <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                <div class="text-center">
                    <!-- Loading Spinner -->
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-primary/10 mb-4">
                        <svg class="animate-spin h-8 w-8 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                    
                    <!-- Title -->
                    <h3 class="text-lg font-semibold leading-6 text-gray-900" id="modal-title">
                        Sedang Memasang Device
                    </h3>
                    
                    <!-- Message -->
                    <div class="mt-2">
                        <p class="text-sm text-gray-500" id="loadingMessage">
                            Mengirim request ke device...
                        </p>
                    </div>
                    
                    <!-- Progress Steps -->
                    <div class="mt-6 space-y-3">
                        <div class="flex items-center text-sm" id="step1">
                            <div class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                                <span class="text-xs" id="step1Icon">1</span>
                            </div>
                            <span class="text-gray-600" id="step1Text">Mengirim request ke device</span>
                        </div>
                        <div class="flex items-center text-sm" id="step2">
                            <div class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                                <span class="text-xs" id="step2Icon">2</span>
                            </div>
                            <span class="text-gray-600" id="step2Text">Menunggu konfirmasi dari device</span>
                        </div>
                        <div class="flex items-center text-sm" id="step3">
                            <div class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                                <span class="text-xs" id="step3Icon">3</span>
                            </div>
                            <span class="text-gray-600" id="step3Text">Menyimpan data ke database</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                <button type="button" id="cancelInstallBtn" class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto">
                    Batalkan
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Success --}}
<div id="successModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen p-4 text-center sm:items-center sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
        <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
            <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                <div class="text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100 mb-4">
                        <i class="fas fa-check-circle text-green-600 text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold leading-6 text-gray-900">Instalasi Berhasil!</h3>
                    <div class="mt-2">
                        <p class="text-sm text-gray-500" id="successMessage">
                            Device berhasil dipasang ke bed dryer.
                        </p>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                <button type="button" id="closeSuccessBtn" class="inline-flex w-full justify-center rounded-md bg-primary px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90 sm:ml-3 sm:w-auto">
                    OK
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Error --}}
<div id="errorModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen p-4 text-center sm:items-center sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
        <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
            <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                <div class="text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-red-100 mb-4">
                        <i class="fas fa-times-circle text-red-600 text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold leading-6 text-gray-900">Instalasi Gagal!</h3>
                    <div class="mt-2">
                        <p class="text-sm text-gray-500" id="errorMessage">
                            Terjadi kesalahan saat memasang device.
                        </p>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                <button type="button" id="closeErrorBtn" class="inline-flex w-full justify-center rounded-md bg-primary px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90 sm:ml-3 sm:w-auto">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Variabel untuk polling status
    let pollingInterval = null;
    let currentRequestId = null;
    
    // Handle form submit dengan AJAX
    document.getElementById('pairForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Validasi form
        const bedDryerId = document.getElementById('bed_dryer_id').value;
        if (!bedDryerId) {
            toast.warning('Silakan pilih Bed Dryer terlebih dahulu');
            return;
        }
        
        // Tampilkan modal loading
        showLoadingModal();
        
        // Reset steps
        resetSteps();
        
        // Step 1: Mengirim request
        updateStep(1, 'loading', 'Mengirim request ke device...');
        
        // Submit form via AJAX
        const formData = new FormData(this);
        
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
                // Step 1 selesai
                updateStep(1, 'success', 'Request terkirim ke device');
                
                // Simpan request_id untuk polling
                currentRequestId = data.request_id;
                
                // Step 2: Menunggu konfirmasi
                updateStep(2, 'loading', 'Menunggu konfirmasi dari device...');
                
                // Mulai polling status
                startPolling(currentRequestId);
                
                // Set timeout 30 detik
                setTimeout(() => {
                    if (pollingInterval) {
                        stopPolling();
                        updateStep(2, 'error', 'Timeout menunggu konfirmasi device');
                        showErrorModal('Waktu tunggu habis. Device tidak merespon dalam 30 detik.');
                    }
                }, 30000);
                
            } else {
                hideLoadingModal();
                showErrorModal(data.message || 'Gagal mengirim request pair');
            }
            
        } catch (error) {
            hideLoadingModal();
            console.error('Error:', error);
            showErrorModal('Terjadi kesalahan jaringan. Silakan coba lagi.');
        }
    });
    
    // Fungsi untuk polling status request
    function startPolling(requestId) {
        pollingInterval = setInterval(async () => {
            try {
                const response = await fetch(`/iot/client/device-pairings/request/${requestId}/status`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const data = await response.json();
                
                if (data.status === 'confirmed') {
                    // Step 2 selesai
                    updateStep(2, 'success', 'Device mengkonfirmasi');
                    
                    // Step 3: Menyimpan data
                    updateStep(3, 'loading', 'Menyimpan data ke database...');
                    
                    // Simulasi sedikit delay untuk step 3
                    setTimeout(() => {
                        updateStep(3, 'success', 'Data berhasil disimpan');
                        stopPolling();
                        hideLoadingModal();
                        showSuccessModal();
                        
                        // Redirect setelah 2 detik
                        setTimeout(() => {
                            window.location.href = '{{ route("iot.client.device_pairings.index") }}';
                        }, 2000);
                    }, 500);
                    
                } else if (data.status === 'failed') {
                    stopPolling();
                    hideLoadingModal();
                    showErrorModal(data.error_message || 'Instalasi gagal dikonfirmasi oleh device');
                    
                } else if (data.status === 'timeout') {
                    stopPolling();
                    hideLoadingModal();
                    showErrorModal('Request timeout. Device tidak merespon.');
                    
                } else if (data.status === 'cancelled') {
                    stopPolling();
                    hideLoadingModal();
                    showErrorModal('Request instalasi dibatalkan.');
                }
                
            } catch (error) {
                console.error('Polling error:', error);
            }
        }, 2000); // Polling setiap 2 detik
    }
    
    function stopPolling() {
        if (pollingInterval) {
            clearInterval(pollingInterval);
            pollingInterval = null;
        }
    }
    
    // Fungsi untuk update step
    function updateStep(step, status, message) {
        const stepElement = document.getElementById(`step${step}`);
        const iconElement = document.getElementById(`step${step}Icon`);
        const textElement = document.getElementById(`step${step}Text`);
        
        if (!stepElement || !iconElement || !textElement) return;
        
        textElement.textContent = message;
        
        // Update icon berdasarkan status
        if (status === 'loading') {
            iconElement.innerHTML = '<svg class="animate-spin h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';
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
        
        updateStep(1, 'loading', 'Mengirim request ke device...');
        updateStep(2, 'pending', 'Menunggu konfirmasi dari device');
        updateStep(3, 'pending', 'Menyimpan data ke database');
    }
    
    // Modal functions
    function showLoadingModal() {
        const modal = document.getElementById('loadingModal');
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
    
    function hideLoadingModal() {
        const modal = document.getElementById('loadingModal');
        modal.classList.add('hidden');
        document.body.style.overflow = '';
        stopPolling();
    }
    
    function showSuccessModal() {
        const modal = document.getElementById('successModal');
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        
        // Tambahkan sukses notifikasi
        toast.success('Device berhasil dipasang!');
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
    
    // Close modals
    document.getElementById('closeSuccessBtn')?.addEventListener('click', () => {
        const modal = document.getElementById('successModal');
        modal.classList.add('hidden');
        document.body.style.overflow = '';
        window.location.href = '{{ route("iot.client.device_pairings.index") }}';
    });
    
    document.getElementById('closeErrorBtn')?.addEventListener('click', () => {
        const modal = document.getElementById('errorModal');
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    });
    
    document.getElementById('cancelInstallBtn')?.addEventListener('click', async () => {
        if (currentRequestId) {
            try {
                await fetch(`/iot/client/device-pairings/request/${currentRequestId}/cancel`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
            } catch (error) {
                console.error('Cancel error:', error);
            }
        }
        
        hideLoadingModal();
        toast.info('Instalasi dibatalkan.');
    });
</script>
@endpush
@endsection