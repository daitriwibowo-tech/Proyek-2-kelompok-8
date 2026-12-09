@extends('iot.client.layouts.app')

@section('title', 'Alamat Saya')
@section('header', 'Manajemen Alamat')

@section('content')
<div class="space-y-5 sm:space-y-6">
    <!-- Main Content Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 overflow-hidden">
        <!-- Card Header -->
        <div class="px-4 sm:px-6 py-4 sm:py-5 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 sm:gap-4">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-gray-800">Daftar Alamat Saya</h2>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Kelola alamat pengiriman, operasional, dan lokasi gudang</p>
            </div>
            
            <div class="w-full sm:w-auto">
                <a href="{{ route('iot.client.addresses.create') }}"
                   class="inline-flex items-center justify-center px-4 py-2.5 bg-gradient-to-r from-[#1C6B98] to-[#13384F] text-white rounded-xl hover:shadow-lg transition-all duration-200 transform hover:scale-[1.02] active:scale-95 font-semibold text-xs sm:text-sm w-full sm:w-auto shadow-sm gap-1.5">
                    <span class="material-symbols-outlined text-lg text-[#F6C430]">add_circle</span>
                    <span>Tambah Alamat Baru</span>
                </a>
            </div>
        </div>

        @if($addresses->isEmpty())
            <!-- Empty State -->
            <div class="p-8 sm:p-12 text-center">
                <div class="w-20 h-20 sm:w-24 sm:h-24 bg-primary/5 rounded-3xl flex items-center justify-center mx-auto mb-4 text-primary">
                    <span class="material-symbols-outlined text-4xl sm:text-5xl">wrong_location</span>
                </div>
                <h3 class="text-lg sm:text-xl font-bold text-gray-800 mb-1.5">Belum Ada Alamat Terdaftar</h3>
                <p class="text-gray-500 max-w-md mx-auto text-xs sm:text-sm">Anda belum menambahkan lokasi alamat. Tambahkan alamat untuk memudahkan penentuan lokasi gudang dan bed dryer.</p>
                <a href="{{ route('iot.client.addresses.create') }}" class="mt-5 inline-flex items-center px-4 sm:px-5 py-2.5 bg-primary text-white rounded-xl hover:bg-primary/90 transition shadow-md font-medium text-xs sm:text-sm gap-1.5">
                    <span class="material-symbols-outlined text-base">add</span>
                    <span>Tambah Alamat Sekarang</span>
                </a>
            </div>
        @else
            <!-- Search Control -->
            <div class="px-4 sm:px-6 py-3.5 sm:py-4 bg-gray-50/60 border-b border-gray-100">
                <div class="relative w-full sm:w-96">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                        <span class="material-symbols-outlined text-lg">search</span>
                    </span>
                    <input type="text" id="addressSearchInput" 
                           placeholder="Cari label, lokasi, kelurahan, kota..." 
                           class="w-full pl-9 pr-8 py-2 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition duration-150 shadow-2xs">
                    <button id="clearSearchBtn" onclick="clearAddressSearch()" class="hidden absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                        <span class="material-symbols-outlined text-sm">close</span>
                    </button>
                </div>
            </div>

            <!-- No Results Message -->
            <div id="noSearchResults" class="hidden p-8 sm:p-12 text-center">
                <div class="w-14 h-14 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-3 text-gray-400">
                    <span class="material-symbols-outlined text-2xl">search_off</span>
                </div>
                <h4 class="text-sm sm:text-base font-semibold text-gray-700">Tidak ada alamat ditemukan</h4>
                <p class="text-xs text-gray-500 mt-1">Coba kata kunci pencarian lain.</p>
                <button onclick="clearAddressSearch()" class="mt-3 text-xs font-semibold text-primary hover:underline">
                    Reset Pencarian
                </button>
            </div>

            <!-- Address Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5 p-4 sm:p-6" id="addressGrid">
                @foreach($addresses as $address)
                <div class="address-card bg-white rounded-2xl border-2 border-gray-200/80 hover:border-gray-300 hover:shadow-md transition-all duration-300 relative overflow-hidden flex flex-col justify-between group"
                     data-search-text="{{ strtolower($address->label . ' ' . $address->full_address . ' ' . $address->subdistrict_name . ' ' . $address->district_name . ' ' . $address->city_name . ' ' . $address->province_name . ' ' . $address->postal_code) }}">
                    
                    <div>
                        <!-- Address Card Header -->
                        <div class="p-3.5 sm:p-4 border-b border-gray-100 bg-gray-50/50">
                            <div class="flex items-center justify-between gap-2.5">
                                <div class="flex items-center space-x-2.5 sm:space-x-3 min-w-0">
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center shrink-0 shadow-2xs bg-blue-50 text-blue-600 border border-blue-100">
                                        <span class="material-symbols-outlined text-lg sm:text-xl">location_on</span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <h3 class="font-bold text-gray-900 truncate text-sm sm:text-base max-w-[160px] sm:max-w-[220px]">{{ $address->label ?: 'Alamat' }}</h3>
                                            @if($address->is_default)
                                                <span class="px-2.5 py-0.5 text-[10px] font-bold bg-[#FEF9E6] text-[#946E04] border border-[#F6C430]/50 rounded-full">Default</span>
                                            @endif
                                            @if($address->is_active)
                                                <span class="px-2.5 py-0.5 text-[10px] font-bold bg-[#EDF6EC] text-[#214019] border border-[#46863C]/25 rounded-full">Aktif</span>
                                            @else
                                                <span class="px-2.5 py-0.5 text-[10px] font-bold bg-[#FEF2E6] text-[#C86A0B] border border-[#F08519]/25 rounded-full">Nonaktif</span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-gray-400 mt-0.5">ID: #{{ $address->id }}</p>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex items-center space-x-1 shrink-0">
                                    <form method="POST" action="{{ route('iot.client.addresses.toggle-active', $address) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg transition-all duration-200 active:scale-95 {{ $address->is_active ? 'text-amber-600 bg-amber-50 hover:bg-amber-600 hover:text-white' : 'text-emerald-600 bg-emerald-50 hover:bg-emerald-600 hover:text-white' }}"
                                                title="{{ $address->is_active ? 'Nonaktifkan Alamat (Gudang & Bed Dryer di bawahnya akan ikut dinonaktifkan)' : 'Aktifkan Alamat' }}"
                                                onclick="return confirm('{{ $address->is_active ? 'Apakah Anda yakin ingin menonaktifkan alamat ini? Seluruh gudang dan bed dryer di bawahnya akan ikut dinonaktifkan.' : 'Aktifkan alamat ini?' }}')">
                                            <span class="material-symbols-outlined text-base">{{ $address->is_active ? 'toggle_on' : 'toggle_off' }}</span>
                                        </button>
                                    </form>
                                    <a href="{{ route('iot.client.addresses.edit', $address) }}"
                                       class="w-8 h-8 flex items-center justify-center text-blue-600 bg-blue-50 hover:bg-blue-600 hover:text-white rounded-lg transition-all duration-200 active:scale-95"
                                       title="Edit Alamat">
                                        <span class="material-symbols-outlined text-base">edit</span>
                                    </a>
                                    @php $hasWarehouse = $address->warehouses()->exists(); @endphp
                                    <form method="POST" action="{{ route('iot.client.addresses.destroy', $address) }}"
                                          class="inline"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus alamat {{ $address->label }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" 
                                                class="w-8 h-8 flex items-center justify-center text-rose-600 bg-rose-50 hover:bg-rose-600 hover:text-white rounded-lg transition-all duration-200 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed" 
                                                title="{{ $hasWarehouse ? 'Alamat tidak dapat dihapus karena masih terhubung dengan gudang' : 'Hapus Alamat' }}"
                                                @if($hasWarehouse) disabled @endif>
                                            <span class="material-symbols-outlined text-base">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Address Body -->
                        <div class="p-3.5 sm:p-4 space-y-2.5 sm:space-y-3">
                            <!-- Full Address -->
                            <div class="flex items-start space-x-2">
                                <span class="material-symbols-outlined text-primary text-base sm:text-lg mt-0.5 shrink-0">near_me</span>
                                <p class="text-xs sm:text-sm text-gray-700 leading-relaxed">{{ $address->full_address }}</p>
                            </div>

                            <!-- Location Tags / Badges -->
                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                @if($address->subdistrict_name)
                                <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-medium bg-gray-100 text-gray-600 border border-gray-200/60 gap-1">
                                    <span class="material-symbols-outlined text-gray-400 text-xs">park</span> {{ $address->subdistrict_name }}
                                </span>
                                @endif

                                @if($address->district_name)
                                <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-medium bg-gray-100 text-gray-600 border border-gray-200/60 gap-1">
                                    <span class="material-symbols-outlined text-gray-400 text-xs">location_city</span> Kec. {{ $address->district_name }}
                                </span>
                                @endif

                                @if($address->city_name)
                                <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-medium bg-gray-100 text-gray-600 border border-gray-200/60 gap-1">
                                    <span class="material-symbols-outlined text-gray-400 text-xs">apartment</span> {{ $address->city_name }}
                                </span>
                                @endif

                                @if($address->province_name)
                                <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-medium bg-gray-100 text-gray-600 border border-gray-200/60 gap-1">
                                    <span class="material-symbols-outlined text-gray-400 text-xs">map</span> Prov. {{ $address->province_name }}
                                </span>
                                @endif

                                @if($address->postal_code)
                                <span class="inline-flex items-center px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100 gap-1">
                                    <span class="material-symbols-outlined text-blue-400 text-xs">markunread_mailbox</span> {{ $address->postal_code }}
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Quick Info & Tips -->
    <div class="bg-gradient-to-r from-blue-50/80 via-white to-gray-50 rounded-2xl border border-blue-100 p-4 sm:p-5 shadow-2xs">
        <div class="flex items-start space-x-3 sm:space-x-3.5">
            <div class="w-8 h-8 sm:w-10 sm:h-10 bg-primary/10 rounded-xl flex items-center justify-center shrink-0 text-primary">
                <span class="material-symbols-outlined text-lg sm:text-xl">lightbulb</span>
            </div>
            <div>
                <h4 class="text-xs sm:text-sm font-bold text-gray-800">Panduan Manajemen Alamat</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-1 text-[11px] sm:text-xs text-gray-600 mt-1.5 sm:mt-2">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[10px] shrink-0">circle</span>
                        <span>Satu alamat dapat digunakan untuk lokasi operasional atau unit pengering gabah.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[10px] shrink-0">circle</span>
                        <span>Data lokasi terintegrasi dengan Kelurahan, Kecamatan, Kota & Provinsi.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[10px] shrink-0">circle</span>
                        <span>Alamat tidak dapat dihapus apabila masih terhubung dengan unit gudang aktif.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const searchInput = document.getElementById('addressSearchInput');
    const clearBtn = document.getElementById('clearSearchBtn');

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            if (this.value.trim().length > 0) {
                clearBtn.classList.remove('hidden');
            } else {
                clearBtn.classList.add('hidden');
            }
            applyFilters();
        });
    }

    function clearAddressSearch() {
        if (searchInput) {
            searchInput.value = '';
            clearBtn.classList.add('hidden');
            applyFilters();
        }
    }

    function applyFilters() {
        const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
        const cards = document.querySelectorAll('.address-card');
        const noResults = document.getElementById('noSearchResults');
        let visibleCount = 0;

        cards.forEach(card => {
            const searchText = card.getAttribute('data-search-text') || '';
            const matchesQuery = !query || searchText.includes(query);

            if (matchesQuery) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        if (noResults) {
            if (visibleCount === 0 && cards.length > 0) {
                noResults.classList.remove('hidden');
            } else {
                noResults.classList.add('hidden');
            }
        }
    }

    setTimeout(() => {
        const alerts = document.querySelectorAll('.session-alert-msg');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
</script>
@endpush

@endsection