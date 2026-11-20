@extends('iot.client.layouts.app')

@section('title', 'Kalibrasi Moisture')
@section('header', 'Kalibrasi Sensor Moisture')

@section('content')
    <div class="container mx-auto px-4 py-6">
        <div class="mb-6">
            <a href="{{ route('iot.client.moisture_calibration.index') }}"
                class="text-primary hover:text-secondary transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Kembali
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-6 border-b border-gray-100">
                <h2 class="text-xl font-semibold text-gray-800">Kalibrasi Sensor Moisture</h2>
                <p class="text-gray-600 mt-1">Atur nilai offset untuk kalibrasi sensor moisture</p>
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
                            <p class="font-medium">{{ $iotPartner->iotDevice->iotType->name ?? 'Spr' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Status Device</p>
                            @php
                                $isOnline = $iotPartner->isOnline(10);
                            @endphp
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $isOnline ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                <i class="fas fa-circle text-{{ $isOnline ? 'green' : 'red' }}-500 text-xs mr-1"></i>
                                {{ $isOnline ? 'Online' : 'Offline' }}
                            </span>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Status Instalasi</p>
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $isPaired ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                <i class="fas fa-{{ $isPaired ? 'check-circle' : 'clock' }} mr-1 text-xs"></i>
                                {{ $isPaired ? 'Berpasang' : 'Belum Terpair' }}
                            </span>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Offset Saat Ini</p>
                            <p class="font-semibold {{ $currentOffset >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $currentOffset >= 0 ? '+' : '' }}{{ $currentOffset }}%
                            </p>
                        </div>
                    </div>
                    @if ($isPaired && $iotPartner->devicePairing)
                        <div class="mt-3 pt-3 border-t border-gray-200">
                            <p class="text-sm text-gray-500">Lokasi Instalasi</p>
                            <p class="font-medium">{{ $iotPartner->devicePairing->bedDryer->warehouse->name ?? '-' }}
                            </p>
                        </div>
                    @endif
                </div>

                {{-- Form Kalibrasi --}}
                <form id="calibrationForm">
                    @csrf

                    <div class="mb-6">
                        <label for="calibration_offset" class="block text-sm font-medium text-gray-700 mb-2">
                            Nilai Offset Kalibrasi <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="number" name="calibration_offset" id="calibration_offset" step="0.1"
                                value="{{ old('calibration_offset', 0) }}"
                                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary transition-all"
                                placeholder="Contoh: 3 atau -2.5" required>
                            <div class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400">
                                %
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">
                            <i class="fas fa-info-circle mr-1"></i>
                            Nilai positif akan menambah pembacaan, nilai negatif akan mengurangi pembacaan.
                            Contoh: offset = 3 → sensor membaca 15% menjadi 18%.
                        </p>
                    </div>

                    {{-- Preview Kalibrasi --}}
                    <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <div class="flex items-start space-x-3">
                            <i class="fas fa-chart-line text-blue-500 mt-0.5"></i>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-blue-800 mb-2">Preview Kalibrasi:</p>
                                <div class="flex items-center justify-between">
                                    <div class="text-center">
                                        <p class="text-xs text-gray-500">Sebelum</p>
                                        <p class="text-2xl font-bold text-gray-400" id="previewBefore">15%</p>
                                    </div>
                                    <i class="fas fa-arrow-right text-gray-400 text-xl"></i>
                                    <div class="text-center">
                                        <p class="text-xs text-gray-500">Sesudah</p>
                                        <p class="text-2xl font-bold text-primary" id="previewAfter">18%</p>
                                    </div>
                                </div>
                                <p class="text-xs text-gray-500 text-center mt-2" id="previewFormula">
                                    (15 + 3) = 18%
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Informasi Tambahan --}}
                    <div class="mb-6 p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                        <div class="flex items-start space-x-3">
                            <i class="fas fa-info-circle text-yellow-500 mt-0.5"></i>
                            <div class="text-sm text-yellow-800">
                                <p class="font-medium mb-1">Informasi Kalibrasi:</p>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>Pastikan device dalam kondisi <strong>Online</strong> sebelum melakukan kalibrasi
                                    </li>
                                    <li>Kalibrasi dapat dilakukan baik device sudah berpasang maupun belum</li>
                                    <li>Kalibrasi <strong>TIDAK DAPAT</strong> dilakukan jika device sedang melakukan proses
                                        pengeringan</li>
                                    <li>Proses kalibrasi akan mengirimkan konfirmasi ke device terlebih dahulu</li>
                                    <li>Setelah device mengkonfirmasi, data akan disimpan di database</li>
                                    <li>Proses ini membutuhkan waktu beberapa detik</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Submit --}}
                    <div class="flex justify-end space-x-3">
                        <a href="{{ route('iot.client.moisture_calibration.index') }}"
                            class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                            Batal
                        </a>
                        <button type="submit" id="submitBtn" {{ !$isOnline ? 'disabled' : '' }}
                            class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors {{ !$isOnline ? 'opacity-50 cursor-not-allowed' : '' }}">
                            <i class="fas fa-sliders-h mr-2"></i>
                            Kirim Kalibrasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Loading / Proses Kalibrasi --}}
    <div id="loadingModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog"
        aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:items-center sm:p-0">
            <!-- Overlay -->
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>

            <!-- Modal Panel -->
            <div
                class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                    <div class="text-center">
                        <!-- Loading Spinner -->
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

                        <!-- Title -->
                        <h3 class="text-lg font-semibold leading-6 text-gray-900" id="modal-title">
                            Sedang Melakukan Kalibrasi
                        </h3>

                        <!-- Message -->
                        <div class="mt-2">
                            <p class="text-sm text-gray-500" id="loadingMessage">
                                Mengirim request kalibrasi ke device...
                            </p>
                        </div>

                        <!-- Progress Steps -->
                        <div class="mt-6 space-y-3">
                            <div class="flex items-center text-sm" id="step1">
                                <div
                                    class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                                    <span class="text-xs" id="step1Icon">1</span>
                                </div>
                                <span class="text-gray-600" id="step1Text">Mengirim request kalibrasi ke device</span>
                            </div>
                            <div class="flex items-center text-sm" id="step2">
                                <div
                                    class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                                    <span class="text-xs" id="step2Icon">2</span>
                                </div>
                                <span class="text-gray-600" id="step2Text">Menunggu konfirmasi dari device</span>
                            </div>
                            <div class="flex items-center text-sm" id="step3">
                                <div
                                    class="flex-shrink-0 w-5 h-5 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                                    <span class="text-xs" id="step3Icon">3</span>
                                </div>
                                <span class="text-gray-600" id="step3Text">Menyimpan data kalibrasi ke database</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                    <button type="button" id="cancelCalibrationBtn"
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
                        <h3 class="text-lg font-semibold leading-6 text-gray-900">Kalibrasi Berhasil!</h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-500" id="successMessage">
                                Kalibrasi sensor moisture berhasil dilakukan.
                            </p>
                            <p class="text-sm font-medium text-gray-700 mt-2" id="successOffsetInfo"></p>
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
                        <h3 class="text-lg font-semibold leading-6 text-gray-900">Kalibrasi Gagal!</h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-500" id="errorMessage">
                                Terjadi kesalahan saat melakukan kalibrasi.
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
        <script>
            // Preview kalibrasi
            const offsetInput = document.getElementById('calibration_offset');
            const previewBefore = document.getElementById('previewBefore');
            const previewAfter = document.getElementById('previewAfter');
            const previewFormula = document.getElementById('previewFormula');

            const DEFAULT_MOISTURE = 15;

            function updatePreview() {
                let offset = parseFloat(offsetInput.value) || 0;
                let beforeValue = DEFAULT_MOISTURE;
                let afterValue = beforeValue + offset;

                previewBefore.textContent = beforeValue + '%';
                previewAfter.textContent = afterValue.toFixed(1) + '%';
                previewFormula.textContent = `(${beforeValue} ${offset >= 0 ? '+' : ''}${offset}) = ${afterValue.toFixed(1)}%`;

                if (offset > 0) {
                    previewAfter.classList.add('text-green-600');
                    previewAfter.classList.remove('text-primary');
                } else if (offset < 0) {
                    previewAfter.classList.add('text-red-600');
                    previewAfter.classList.remove('text-primary');
                } else {
                    previewAfter.classList.add('text-primary');
                    previewAfter.classList.remove('text-green-600', 'text-red-600');
                }
            }

            offsetInput.addEventListener('input', updatePreview);
            updatePreview();

            // Variabel untuk polling status
            let pollingInterval = null;
            let currentRequestId = null;

            // Handle form submit dengan AJAX
            document.getElementById('calibrationForm').addEventListener('submit', async function(e) {
                e.preventDefault();

                // Validasi offset
                const offset = parseFloat(offsetInput.value);
                if (isNaN(offset)) {
                    toast.warning('Masukkan nilai offset yang valid');
                    return;
                }

                if (offset < -50 || offset > 50) {
                    toast.warning('Nilai offset harus antara -50 dan 50');
                    return;
                }

                // Tampilkan modal loading
                showLoadingModal();

                // Reset steps
                resetSteps();

                // Step 1: Mengirim request
                updateStep(1, 'loading', 'Mengirim request kalibrasi ke device...');

                // Submit form via AJAX
                const formData = new FormData(this);
                const actionUrl = '{{ route('iot.client.moisture_calibration.store', $iotPartner) }}';

                try {
                    const response = await fetch(actionUrl, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    const data = await response.json();

                    if (data.success) {
                        // Step 1 selesai
                        updateStep(1, 'success', 'Request kalibrasi terkirim ke device');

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
                        showErrorModal(data.message || 'Gagal mengirim request kalibrasi');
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
                        const response = await fetch(`/iot/client/moisture-calibration/status/${requestId}`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        const data = await response.json();

                        if (data.status === 'confirmed') {
                            // Step 2 selesai
                            updateStep(2, 'success', 'Device mengkonfirmasi kalibrasi');

                            // Step 3: Menyimpan data
                            updateStep(3, 'loading', 'Menyimpan data kalibrasi ke database...');

                            // Simulasi sedikit delay untuk step 3
                            setTimeout(() => {
                                updateStep(3, 'success', 'Data kalibrasi berhasil disimpan');
                                stopPolling();
                                hideLoadingModal();

                                // Tampilkan info offset di modal success
                                const offsetInfo = document.getElementById('successOffsetInfo');
                                if (offsetInfo && data.current_offset !== undefined) {
                                    offsetInfo.innerHTML =
                                        `Nilai offset baru: <strong class="${data.current_offset >= 0 ? 'text-green-600' : 'text-red-600'}">${data.current_offset >= 0 ? '+' : ''}${data.current_offset}%</strong>`;
                                }

                                showSuccessModal();

                                // Redirect setelah 2 detik
                                setTimeout(() => {
                                    window.location.href =
                                        '{{ route('iot.client.moisture_calibration.index') }}';
                                }, 2000);
                            }, 500);

                        } else if (data.status === 'failed') {
                            stopPolling();
                            hideLoadingModal();
                            showErrorModal(data.error_message || 'Kalibrasi gagal dikonfirmasi oleh device');

                        } else if (data.status === 'timeout') {
                            stopPolling();
                            hideLoadingModal();
                            showErrorModal('Request timeout. Device tidak merespon.');

                        } else if (data.status === 'cancelled') {
                            stopPolling();
                            hideLoadingModal();
                            showErrorModal('Request kalibrasi dibatalkan.');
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
                } else if (status === 'pending') {
                    iconElement.innerHTML = step.toString();
                    iconElement.parentElement.classList.remove('bg-primary', 'bg-green-500', 'bg-red-500');
                    iconElement.parentElement.classList.add('bg-gray-200');
                    iconElement.classList.remove('text-white');
                    iconElement.classList.add('text-gray-600');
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

                updateStep(1, 'loading', 'Mengirim request kalibrasi ke device...');
                updateStep(2, 'pending', 'Menunggu konfirmasi dari device');
                updateStep(3, 'pending', 'Menyimpan data kalibrasi ke database');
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

                toast.success('Kalibrasi berhasil!');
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
                window.location.href = '{{ route('iot.client.moisture_calibration.index') }}';
            });

            document.getElementById('closeErrorBtn')?.addEventListener('click', () => {
                const modal = document.getElementById('errorModal');
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            });

            document.getElementById('cancelCalibrationBtn')?.addEventListener('click', async () => {
                if (currentRequestId) {
                    try {
                        const response = await fetch(`/iot/client/moisture-calibration/cancel/${currentRequestId}`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        const data = await response.json();
                        if (data.success) {
                            toast.info('Kalibrasi dibatalkan.');
                        }
                    } catch (error) {
                        console.error('Cancel error:', error);
                    }
                }

                hideLoadingModal();
                toast.info('Kalibrasi dibatalkan.');
            });
        </script>
    @endpush
@endsection
