@extends('iot.client.layouts.app')

@section('title', 'Edit Alamat')
@section('header', 'Edit Alamat')

@section('content')
<div class="max-w-3xl mx-auto space-y-4 sm:space-y-5">
    <!-- Breadcrumb -->
    <div class="flex items-center space-x-2 text-xs sm:text-sm text-gray-500">
        <a href="{{ route('iot.client.addresses.index') }}" class="hover:text-primary transition flex items-center gap-1 font-medium">
            <span class="material-symbols-outlined text-sm">location_on</span> Alamat Saya
        </a>
        <span class="material-symbols-outlined text-xs text-gray-400">chevron_right</span>
        <span class="text-gray-900 font-semibold truncate max-w-[180px] sm:max-w-xs">Edit Alamat: {{ $address->label ?: 'Alamat #' . $address->id }}</span>
    </div>

    <!-- Main Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 overflow-hidden">
        <!-- Header Banner -->
        <div class="bg-gradient-to-r from-primary via-dark to-primary px-4 sm:px-6 py-4 sm:py-5 text-white relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-28 h-28 sm:w-32 sm:h-32 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center space-x-3 sm:space-x-4 relative z-10">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-white/15 backdrop-blur-md flex items-center justify-center text-white text-lg sm:text-xl shadow-inner shrink-0">
                    <span class="material-symbols-outlined text-2xl sm:text-3xl">edit_location_alt</span>
                </div>
                <div>
                    <h2 class="text-lg sm:text-xl font-bold">Form Edit Alamat</h2>
                    <p class="text-white/80 text-xs mt-0.5">Perbarui rincian alamat dan informasi wilayah Anda</p>
                </div>
            </div>
        </div>

        <!-- Form Body -->
        <form method="POST" action="{{ route('iot.client.addresses.update', $address) }}" class="p-4 sm:p-6 space-y-5 sm:space-y-6" id="addressForm">
            @csrf
            @method('PUT')

            <!-- Form Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                <!-- Label Alamat -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">Label Alamat</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 pointer-events-none">
                            <span class="material-symbols-outlined text-sm">label</span>
                        </span>
                        <input type="text" name="label" value="{{ old('label', $address->label) }}" 
                               placeholder="Contoh: Rumah, Kantor, Gudang A"
                               class="w-full pl-9 pr-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-white transition duration-150">
                    </div>
                </div>

                <!-- Search Location to Change -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Cari & Ganti Wilayah <span class="text-gray-400 font-normal">(Isi jika ingin mengubah kelurahan/kota)</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 pointer-events-none">
                            <span class="material-symbols-outlined text-sm">search</span>
                        </span>
                        <input type="text" id="locationSearch" 
                               placeholder="Ketik nama kelurahan baru untuk mengganti..."
                               class="w-full pl-9 pr-10 py-2.5 sm:py-3 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-white transition duration-150"
                               autocomplete="off">
                        <div id="searchSpinner" class="hidden absolute inset-y-0 right-0 pr-3.5 flex items-center text-primary">
                            <span class="material-symbols-outlined text-lg animate-spin">progress_activity</span>
                        </div>
                        <div id="searchResults" class="absolute z-20 w-full mt-1.5 bg-white border border-gray-200 rounded-2xl shadow-xl hidden max-h-64 overflow-y-auto divide-y divide-gray-100"></div>
                    </div>
                </div>

                <!-- Current Location Display Card -->
                <div class="md:col-span-2 bg-blue-50/80 border border-blue-200 rounded-2xl p-3.5 sm:p-4 transition-all" id="currentLocationCard">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-start space-x-2.5 sm:space-x-3">
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center text-xs sm:text-sm shrink-0 shadow-2xs">
                                <span class="material-symbols-outlined text-lg">location_on</span>
                            </div>
                            <div>
                                <span class="text-[10px] sm:text-xs font-bold text-blue-800 uppercase tracking-wider">Wilayah Saat Ini</span>
                                <p class="text-xs sm:text-sm font-semibold text-blue-950 mt-0.5" id="currentLocationDisplay">
                                    {{ $address->subdistrict_name ? $address->subdistrict_name . ', ' : '' }}
                                    {{ $address->district_name ? 'Kec. ' . $address->district_name . ', ' : '' }}
                                    {{ $address->city_name ? $address->city_name . ', ' : '' }}
                                    {{ $address->province_name }}
                                </p>
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    @if($address->postal_code)
                                    <span class="px-2 py-0.5 bg-white border border-blue-200 text-blue-800 rounded-md text-[10px] sm:text-[11px] font-semibold">
                                        Kode Pos: {{ $address->postal_code }}
                                    </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- New Selected Location Card (hidden initially) -->
                <div class="md:col-span-2 bg-emerald-50/90 border border-emerald-200 rounded-2xl p-3.5 sm:p-4 hidden transition-all" id="selectedLocationCard">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-start space-x-2.5 sm:space-x-3">
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-xs sm:text-sm shrink-0 shadow-2xs">
                                <span class="material-symbols-outlined text-lg">check</span>
                            </div>
                            <div>
                                <span class="text-[10px] sm:text-xs font-bold text-emerald-800 uppercase tracking-wider">Wilayah Baru Terpilih</span>
                                <p class="text-xs sm:text-sm font-semibold text-emerald-900 mt-0.5" id="selectedLocationDisplay"></p>
                                <div class="flex flex-wrap gap-1.5 mt-2" id="selectedLocationBadges"></div>
                            </div>
                        </div>
                        <button type="button" onclick="clearSelectedLocation()" class="px-2.5 py-1 text-xs font-semibold text-rose-600 bg-white border border-rose-200 hover:bg-rose-50 rounded-lg transition shrink-0 active:scale-95 flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs">undo</span> Batal Ganti
                        </button>
                    </div>
                </div>

                <!-- Hidden inputs for location data -->
                <input type="hidden" name="subdistrict_id" id="subdistrict_id" value="{{ $address->subdistrict_id }}">
                <input type="hidden" name="subdistrict_name" id="subdistrict_name" value="{{ $address->subdistrict_name }}">
                <input type="hidden" name="district_id" id="district_id" value="{{ $address->district_id }}">
                <input type="hidden" name="district_name" id="district_name" value="{{ $address->district_name }}">
                <input type="hidden" name="city_id" id="city_id" value="{{ $address->city_id }}">
                <input type="hidden" name="city_name" id="city_name" value="{{ $address->city_name }}">
                <input type="hidden" name="province_id" id="province_id" value="{{ $address->province_id }}">
                <input type="hidden" name="province_name" id="province_name" value="{{ $address->province_name }}">

                <!-- Alamat Lengkap -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Alamat Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="full_address" rows="3" required 
                              placeholder="Nama jalan, nomor rumah/gedung, RT/RW, patokan lokasi..."
                              class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-white transition duration-150">{{ old('full_address', $address->full_address) }}</textarea>
                </div>

                <!-- Kode Pos -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">Kode Pos</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 pointer-events-none">
                            <span class="material-symbols-outlined text-sm">markunread_mailbox</span>
                        </span>
                        <input type="text" name="postal_code" id="postal_code" 
                               value="{{ old('postal_code', $address->postal_code) }}" 
                               placeholder="Kode Pos"
                               class="w-full pl-9 pr-4 py-2.5 bg-gray-100/80 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 font-semibold cursor-not-allowed"
                               readonly>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex flex-col-reverse sm:flex-row gap-2.5 sm:gap-3 pt-5 sm:pt-6 border-t border-gray-100">
                <a href="{{ route('iot.client.addresses.index') }}" 
                   class="w-full sm:flex-1 inline-flex items-center justify-center px-4 sm:px-5 py-2.5 sm:py-3 bg-gray-100 text-gray-700 rounded-xl hover:bg-gray-200 font-semibold text-xs sm:text-sm transition gap-1.5">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Kembali
                </a>
                <button type="submit" 
                        class="w-full sm:flex-1 inline-flex items-center justify-center px-4 sm:px-5 py-2.5 sm:py-3 bg-gradient-to-r from-primary to-dark text-white rounded-xl hover:shadow-lg font-semibold text-xs sm:text-sm transition transform hover:scale-[1.01] active:scale-95 shadow-sm gap-1.5">
                    <span class="material-symbols-outlined text-sm">save</span> Update Alamat
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    let searchTimeout;
    const searchInput = document.getElementById('locationSearch');
    const searchResults = document.getElementById('searchResults');
    const searchSpinner = document.getElementById('searchSpinner');
    const selectedLocationCard = document.getElementById('selectedLocationCard');
    const currentLocationCard = document.getElementById('currentLocationCard');
    const selectedLocationDisplay = document.getElementById('selectedLocationDisplay');
    const selectedLocationBadges = document.getElementById('selectedLocationBadges');
    const postalCodeInput = document.getElementById('postal_code');

    const origSubdistrictId = "{{ $address->subdistrict_id }}";
    const origSubdistrictName = "{{ $address->subdistrict_name }}";
    const origDistrictId = "{{ $address->district_id }}";
    const origDistrictName = "{{ $address->district_name }}";
    const origCityId = "{{ $address->city_id }}";
    const origCityName = "{{ $address->city_name }}";
    const origProvinceId = "{{ $address->province_id }}";
    const origProvinceName = "{{ $address->province_name }}";
    const origPostalCode = "{{ $address->postal_code }}";

    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        
        if (query.length < 2) {
            searchResults.classList.add('hidden');
            searchSpinner.classList.add('hidden');
            return;
        }

        searchSpinner.classList.remove('hidden');
        searchTimeout = setTimeout(() => {
            performSearch(query);
        }, 400);
    });

    function performSearch(query) {
        fetch(`{{ route('iot.client.addresses.search') }}?search=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                searchSpinner.classList.add('hidden');
                if (data.success && data.data.length > 0) {
                    displayResults(data.data);
                } else {
                    searchResults.innerHTML = '<div class="p-3.5 text-xs text-gray-500 text-center font-medium flex items-center justify-center gap-1"><span class="material-symbols-outlined text-base">info</span> Tidak ada lokasi ditemukan</div>';
                    searchResults.classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Error searching location:', error);
                searchSpinner.classList.add('hidden');
                searchResults.innerHTML = '<div class="p-3.5 text-xs text-rose-500 text-center font-medium flex items-center justify-center gap-1"><span class="material-symbols-outlined text-base">warning</span> Terjadi kesalahan saat mencari lokasi</div>';
                searchResults.classList.remove('hidden');
            });
    }

    function displayResults(results) {
        searchResults.innerHTML = results.map(result => `
            <div class="p-3 sm:p-3.5 hover:bg-gray-50/90 cursor-pointer transition flex items-center justify-between gap-2" onclick='selectLocation(${JSON.stringify(result).replace(/'/g, "\\'")})'>
                <div class="min-w-0">
                    <div class="font-bold text-gray-800 text-xs sm:text-sm flex items-center gap-1.5 truncate">
                        <span class="material-symbols-outlined text-primary text-sm shrink-0">location_on</span>
                        <span class="truncate">${escapeHtml(result.label)}</span>
                    </div>
                    <div class="text-[11px] text-gray-500 mt-0.5 flex flex-wrap gap-x-1.5">
                        ${result.district_name ? '<span>Kec. ' + escapeHtml(result.district_name) + '</span>' : ''}
                        ${result.city_name ? '<span>• ' + escapeHtml(result.city_name) + '</span>' : ''}
                        ${result.province_name ? '<span>• ' + escapeHtml(result.province_name) + '</span>' : ''}
                    </div>
                </div>
                ${result.zip_code ? `<span class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded text-[11px] font-semibold shrink-0">${escapeHtml(result.zip_code)}</span>` : ''}
            </div>
        `).join('');
        searchResults.classList.remove('hidden');
    }

    function selectLocation(location) {
        document.getElementById('subdistrict_id').value = location.subdistrict_id || '';
        document.getElementById('subdistrict_name').value = location.subdistrict_name || '';
        document.getElementById('district_id').value = location.district_id || '';
        document.getElementById('district_name').value = location.district_name || '';
        document.getElementById('city_id').value = location.city_id || '';
        document.getElementById('city_name').value = location.city_name || '';
        document.getElementById('province_id').value = location.province_id || '';
        document.getElementById('province_name').value = location.province_name || '';
        
        postalCodeInput.value = location.zip_code || '';
        
        const mainText = `${location.subdistrict_name || ''}, Kec. ${location.district_name || ''}`;
        selectedLocationDisplay.textContent = mainText;

        selectedLocationBadges.innerHTML = `
            ${location.city_name ? `<span class="px-2 py-0.5 bg-white/80 border border-emerald-200 rounded-md text-[10px] sm:text-[11px] font-semibold text-emerald-800">${escapeHtml(location.city_name)}</span>` : ''}
            ${location.province_name ? `<span class="px-2 py-0.5 bg-white/80 border border-emerald-200 rounded-md text-[10px] sm:text-[11px] font-semibold text-emerald-800">${escapeHtml(location.province_name)}</span>` : ''}
            ${location.zip_code ? `<span class="px-2 py-0.5 bg-emerald-200 text-emerald-900 rounded-md text-[10px] sm:text-[11px] font-semibold">${escapeHtml(location.zip_code)}</span>` : ''}
        `;
        
        selectedLocationCard.classList.remove('hidden');
        currentLocationCard.classList.add('hidden');
        searchInput.value = location.label;
        searchResults.classList.add('hidden');
    }

    function clearSelectedLocation() {
        document.getElementById('subdistrict_id').value = origSubdistrictId;
        document.getElementById('subdistrict_name').value = origSubdistrictName;
        document.getElementById('district_id').value = origDistrictId;
        document.getElementById('district_name').value = origDistrictName;
        document.getElementById('city_id').value = origCityId;
        document.getElementById('city_name').value = origCityName;
        document.getElementById('province_id').value = origProvinceId;
        document.getElementById('province_name').value = origProvinceName;
        
        postalCodeInput.value = origPostalCode;
        selectedLocationCard.classList.add('hidden');
        currentLocationCard.classList.remove('hidden');
        searchInput.value = '';
        searchResults.classList.add('hidden');
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    document.addEventListener('click', function(event) {
        if (!searchInput.contains(event.target) && !searchResults.contains(event.target)) {
            searchResults.classList.add('hidden');
        }
    });
</script>
@endpush

@endsection