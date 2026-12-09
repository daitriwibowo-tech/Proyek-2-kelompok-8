@extends('iot.client.layouts.app')

@section('title', 'Bed Dryer')
@section('header', 'Manajemen Bed Dryer')

@section('content')
<div class="space-y-5 sm:space-y-6">
    <!-- Header Stats (2 columns on mobile, 4 columns on desktop) -->
    {{-- <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total Bed Dryer Card -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-amber-500/5 rounded-full blur-xl group-hover:bg-amber-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1 truncate">Total Bed Dryer</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-gray-900">
                        {{ $warehouses->sum(function ($w) { return $w->bedDryers->count(); }) }}
                    </h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-xs font-medium text-emerald-600 mt-0.5 sm:mt-1 truncate">
                        <span class="material-symbols-outlined text-xs">check_circle</span> Unit Pengering
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <span class="material-symbols-outlined text-xl sm:text-2xl">local_fire_department</span>
                </div>
            </div>
        </div>

        <!-- Total Gudang Card -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-purple-500/5 rounded-full blur-xl group-hover:bg-purple-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1 truncate">Total Gudang</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-purple-700">{{ $warehouses->count() }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-purple-600 mt-0.5 sm:mt-1 truncate">
                        <span class="material-symbols-outlined text-xs">warehouse</span> Unit Gudang
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <span class="material-symbols-outlined text-xl sm:text-2xl">warehouse</span>
                </div>
            </div>
        </div>

        <!-- Total Alamat Card -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-blue-500/5 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1 truncate">Lokasi Alamat</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-blue-700">{{ $warehouses->groupBy('address_id')->count() }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-blue-600 mt-0.5 sm:mt-1 truncate">
                        <span class="material-symbols-outlined text-xs">location_on</span> Lokasi Terdaftar
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <span class="material-symbols-outlined text-xl sm:text-2xl">location_on</span>
                </div>
            </div>
        </div>

        <!-- Rata-rata per Gudang Card -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-emerald-500/5 rounded-full blur-xl group-hover:bg-emerald-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1 truncate">Rata-rata/Gudang</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-emerald-700">
                        {{ $warehouses->count() > 0 ? round($warehouses->sum(function ($w) { return $w->bedDryers->count(); }) / $warehouses->count(), 1) : 0 }}
                    </h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-emerald-600 mt-0.5 sm:mt-1 truncate">
                        <span class="material-symbols-outlined text-xs">trending_up</span> Unit per Gudang
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <span class="material-symbols-outlined text-xl sm:text-2xl">trending_up</span>
                </div>
            </div>
        </div>
    </div> --}}

    <!-- Main Content Header & Search Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 overflow-hidden">
        <!-- Card Header -->
        <div class="px-4 sm:px-6 py-4 sm:py-5 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 sm:gap-4">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-gray-800">Bed Dryer per Gudang</h2>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Kelola dan pantau unit bed dryer di setiap lokasi gudang Anda</p>
            </div>
            
            <div class="w-full sm:w-auto">
                <a href="{{ route('iot.client.bed_dryers.create') }}"
                   class="inline-flex items-center justify-center px-4 py-2.5 bg-gradient-to-r from-[#1C6B98] to-[#13384F] text-white rounded-xl hover:shadow-lg transition-all duration-200 transform hover:scale-[1.02] active:scale-95 font-semibold text-xs sm:text-sm w-full sm:w-auto shadow-sm gap-1.5">
                    <span class="material-symbols-outlined text-lg text-[#F6C430]">add_circle</span>
                    <span>Tambah Bed Dryer Baru</span>
                </a>
            </div>
        </div>

        @if($warehouses->isEmpty())
            <!-- Empty State -->
            <div class="p-8 sm:p-12 text-center">
                <div class="w-20 h-20 sm:w-24 sm:h-24 bg-primary/5 rounded-3xl flex items-center justify-center mx-auto mb-4 text-primary">
                    <span class="material-symbols-outlined text-4xl sm:text-5xl">warehouse</span>
                </div>
                <h3 class="text-lg sm:text-xl font-bold text-gray-800 mb-1.5">Belum Ada Gudang Terdaftar</h3>
                <p class="text-gray-500 max-w-md mx-auto text-xs sm:text-sm">Anda harus memiliki setidaknya satu unit gudang terdaftar untuk dapat menambahkan bed dryer.</p>
                <a href="{{ route('iot.client.warehouses.index') }}" class="mt-5 inline-flex items-center px-4 sm:px-5 py-2.5 bg-primary text-white rounded-xl hover:bg-primary/90 transition shadow-md font-medium text-xs sm:text-sm gap-1.5">
                    <span class="material-symbols-outlined text-base">add</span> Kelola Gudang Sekarang
                </a>
            </div>
        @else
            <!-- Search Control -->
            <div class="px-4 sm:px-6 py-3.5 sm:py-4 bg-gray-50/60 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
                <!-- Search Input -->
                <div class="relative w-full sm:w-96">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                        <span class="material-symbols-outlined text-lg">search</span>
                    </span>
                    <input type="text" id="bedDryerSearchInput" 
                           placeholder="Cari nama bed dryer, gudang..." 
                           class="w-full pl-9 pr-8 py-2 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition duration-150 shadow-2xs">
                    <button id="clearSearchBtn" onclick="clearBedDryerSearch()" class="hidden absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                        <span class="material-symbols-outlined text-sm">close</span>
                    </button>
                </div>
            </div>

            <!-- No Results Message -->
            <div id="noSearchResults" class="hidden p-8 sm:p-12 text-center border-t border-gray-100">
                <div class="w-14 h-14 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-3 text-gray-400">
                    <span class="material-symbols-outlined text-2xl">search_off</span>
                </div>
                <h4 class="text-sm sm:text-base font-semibold text-gray-700">Tidak ada bed dryer ditemukan</h4>
                <p class="text-xs text-gray-500 mt-1">Coba kata kunci pencarian lain.</p>
                <button onclick="clearBedDryerSearch()" class="mt-3 text-xs font-semibold text-primary hover:underline">
                    Reset Pencarian
                </button>
            </div>
        @endif
    </div>

    @if(!$warehouses->isEmpty())
        <!-- Group Bed Dryers By Address & Warehouse (Separate Card for Each Address) -->
        <div id="bedDryerContainer" class="space-y-4 sm:space-y-6">
            @foreach ($warehouses->groupBy('address_id') as $addressId => $addressWarehouses)
                @php $address = $addressWarehouses->first()->address; @endphp
                <div class="address-group bg-white rounded-2xl shadow-sm border border-gray-100/80 overflow-hidden transition-all duration-300">
                    <!-- Address Group Header -->
                    <div class="px-4 sm:px-6 py-3.5 bg-gradient-to-r from-blue-50/70 via-white to-gray-50/50 border-b border-gray-100">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div class="flex items-center space-x-2 min-w-0">
                                <span class="material-symbols-outlined text-blue-600 text-base shrink-0">location_on</span>
                                <span class="font-bold text-gray-800 text-xs sm:text-sm truncate">{{ $address->label ?? 'Alamat' }}</span>
                                <div class="hidden sm:flex flex-wrap gap-x-2 text-xs text-gray-500 border-l border-gray-200 pl-2">
                                    @if ($address->subdistrict_name) <span>{{ $address->subdistrict_name }}</span> @endif
                                    @if ($address->district_name) <span>› Kec. {{ $address->district_name }}</span> @endif
                                    @if ($address->city_name) <span>› {{ $address->city_name }}</span> @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Warehouse Sections inside Address -->
                    @foreach ($addressWarehouses as $warehouse)
                        <div class="warehouse-section p-4 sm:p-6 border-b border-gray-100 last:border-b-0">
                            <!-- Warehouse Header Info -->
                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2.5 mb-4">
                                <div class="flex items-center space-x-3 min-w-0">
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 bg-primary/10 text-primary rounded-xl flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-lg sm:text-xl">warehouse</span>
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="font-bold text-gray-900 text-sm sm:text-base truncate">{{ $warehouse->name }}</h3>
                                        <p class="text-[11px] text-gray-400">ID Gudang: #{{ $warehouse->id }}</p>
                                    </div>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 shrink-0 gap-1">
                                    <span class="material-symbols-outlined text-amber-500 text-sm">local_fire_department</span> {{ $warehouse->bedDryers->count() }} Unit Bed Dryer
                                </span>
                            </div>

                            <!-- Bed Dryer Cards Grid -->
                            @if ($warehouse->bedDryers->count() > 0)
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-4">
                                    @foreach ($warehouse->bedDryers->sortBy('created_at') as $bd)
                                        @php
                                            $activeDryer = $bd->activeDryer;
                                            $isDrying = $activeDryer && $activeDryer->status === 'on going';
                                            
                                            $activePairings = $bd->activeDevicePairings()->with(['iotPartner.iotDevice.iotType'])->get();
                                            $hasActiveDevice = $activePairings->count() > 0;
                                            $hasDryerHistory = $bd->dryers()->exists();
                                            $type1Count = 0;
                                            $type2Count = 0;

                                            foreach ($activePairings as $pairing) {
                                                if ($pairing->iotPartner && $pairing->iotPartner->iotDevice) {
                                                    $iotTypeId = $pairing->iotPartner->iotDevice->iot_type_id;
                                                    if ($iotTypeId == 1) {
                                                        $type1Count++;
                                                    } elseif ($iotTypeId == 2) {
                                                        $type2Count++;
                                                    }
                                                }
                                            }
                                            
                                            $historyCount = $bd->devicePairings()
                                                ->where('pairing_status', \App\Models\DevicePairing::STATUS_UNPAIRED)
                                                ->where('is_success', true)
                                                ->count();
                                        @endphp
                                        <div onclick="window.location.href='{{ route('iot.client.bed_dryers.show', $bd) }}'"
                                             class="bed-dryer-card bg-white rounded-2xl border transition-all duration-300 p-3.5 relative flex flex-col justify-between cursor-pointer group shadow-2xs hover:shadow-md {{ $isDrying ? 'border-amber-400 bg-amber-50/20' : 'border-gray-200/90 hover:border-primary/40' }}"
                                             data-bed-dryer-id="{{ $bd->id }}"
                                             data-search-text="{{ strtolower($bd->name . ' ' . $warehouse->name) }}"
                                             data-is-drying="{{ $isDrying ? '1' : '0' }}"
                                             data-has-device="{{ $hasActiveDevice ? '1' : '0' }}">
                                            
                                            <div>
                                                <!-- Top Card Line -->
                                                <div class="flex items-center justify-between gap-2">
                                                    <div class="flex items-center space-x-2.5 min-w-0">
                                                        <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 {{ $isDrying ? 'bg-amber-500 text-white animate-pulse' : 'bg-amber-50 text-amber-600' }}">
                                                            <span class="material-symbols-outlined text-base">local_fire_department</span>
                                                        </div>
                                                        <div class="min-w-0">
                                                            <div class="flex items-center gap-1.5">
                                                                <h4 class="font-bold text-gray-900 text-xs sm:text-sm truncate">{{ $bd->name }}</h4>
                                                                @if ($isDrying)
                                                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-amber-500 text-white animate-pulse shrink-0">
                                                                        MENGERING
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <p class="text-[11px] text-gray-400 flex items-center gap-1 mt-0.5">
                                                                <span class="material-symbols-outlined text-xs">calendar_today</span> {{ $bd->created_at->translatedFormat('d M Y') }}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Dimensions Info -->
                                                @if($bd->length || $bd->width || $bd->height)
                                                    <div class="mt-2.5 pt-2 border-t border-gray-100 flex items-center justify-between text-xs text-gray-600">
                                                        <span class="font-medium flex items-center gap-1">
                                                            <span class="material-symbols-outlined text-primary text-sm">straighten</span> Dimensi:
                                                        </span>
                                                        <span class="font-mono text-gray-800 font-semibold bg-gray-50 px-2 py-0.5 rounded border border-gray-100">
                                                            {{ $bd->length ?? '-' }}m &times; {{ $bd->width ?? '-' }}m &times; {{ $bd->height ?? '-' }}m
                                                        </span>
                                                    </div>
                                                @endif

                                                <!-- Device & Status Badges -->
                                                <div class="flex flex-wrap gap-1.5 mt-2.5">
                                                    @if ($hasActiveDevice)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-800 gap-1">
                                                            <span class="material-symbols-outlined text-xs">memory</span> IoT Terpasang
                                                        </span>
                                                    @endif
                                                    @if ($hasDryerHistory)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-amber-100 text-amber-800 gap-1" title="Memiliki riwayat pengeringan">
                                                            <span class="material-symbols-outlined text-xs">history</span> Riwayat Pengeringan
                                                        </span>
                                                    @endif
                                                    @if ($historyCount > 0)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-gray-100 text-gray-600 gap-1">
                                                            <span class="material-symbols-outlined text-xs">schedule</span> {{ $historyCount }} Riwayat Pairing
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            <!-- Device Connection Bar -->
                                            <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between text-xs">
                                                @if ($hasActiveDevice)
                                                    <div class="flex items-center space-x-2 text-[11px]">
                                                        @if ($type1Count > 0)
                                                            <span class="inline-flex items-center text-blue-700 bg-blue-50 px-2 py-0.5 rounded font-semibold gap-1">
                                                                <span class="material-symbols-outlined text-xs">edit_note</span> Sensor Tipe 1: {{ $type1Count }}
                                                            </span>
                                                        @endif
                                                        @if ($type2Count > 0)
                                                            <span class="inline-flex items-center text-amber-700 bg-amber-50 px-2 py-0.5 rounded font-semibold gap-1">
                                                                <span class="material-symbols-outlined text-xs">local_fire_department</span> Sensor Tipe 2: {{ $type2Count }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    @if ($isDrying)
                                                        <span class="text-[11px] font-bold text-amber-600 flex items-center gap-1">
                                                            <span class="material-symbols-outlined text-xs animate-spin">progress_activity</span> Proses Pengeringan
                                                        </span>
                                                    @else
                                                        <span class="text-[11px] font-bold text-emerald-600 flex items-center gap-1">
                                                            <span class="material-symbols-outlined text-xs">check_circle</span> Perangkat Siap
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="text-[11px] text-gray-400 font-medium">Belum ada perangkat IoT terpasang</span>
                                                    {{-- <span class="text-[11px] font-semibold text-primary group-hover:underline flex items-center gap-0.5">
                                                        Detail <span class="material-symbols-outlined text-xs">chevron_right</span>
                                                    </span> --}}
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="bg-amber-50/80 rounded-2xl p-4 border border-amber-200/80 flex items-center justify-between flex-wrap gap-3">
                                    <div class="flex items-center space-x-2.5 text-xs text-amber-900">
                                        <span class="material-symbols-outlined text-amber-600 text-base">info</span>
                                        <span>Gudang ini belum memiliki unit Bed Dryer terdaftar.</span>
                                    </div>
                                    <a href="{{ route('iot.client.bed_dryers.create', ['warehouse_id' => $warehouse->id]) }}" 
                                       class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-semibold transition shadow-2xs inline-flex items-center gap-1 active:scale-95">
                                        <span class="material-symbols-outlined text-xs">add</span> Tambah Bed Dryer
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif

    <!-- Quick Info & Tips -->
    <div class="bg-gradient-to-r from-blue-50/80 via-white to-gray-50 rounded-2xl border border-blue-100 p-4 sm:p-5 shadow-2xs">
        <div class="flex items-start space-x-3 sm:space-x-3.5">
            <div class="w-8 h-8 sm:w-10 sm:h-10 bg-primary/10 rounded-xl flex items-center justify-center shrink-0 text-primary">
                <span class="material-symbols-outlined text-sm sm:text-lg">lightbulb</span>
            </div>
            <div>
                <h4 class="text-xs sm:text-sm font-bold text-gray-800">Panduan Operasional Bed Dryer</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-1 text-[11px] sm:text-xs text-gray-600 mt-1.5 sm:mt-2">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-circle text-[4px] text-primary shrink-0"></i>
                        <span>Klik pada kartu Bed Dryer untuk melihat detail perangkat IoT yang terpasang.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-circle text-[4px] text-primary shrink-0"></i>
                        <span>Setiap unit bed dryer memiliki nama unik dalam satu lokasi gudang.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-circle text-[4px] text-primary shrink-0"></i>
                        <span>Bed dryer yang sedang melakukan proses pengeringan tidak dapat di-unpair.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-circle text-[4px] text-primary shrink-0"></i>
                        <span>Bed dryer dengan perangkat aktif / riwayat pengeringan tidak dapat dihapus.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let activeTab = 'all';

    const searchInput = document.getElementById('bedDryerSearchInput');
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

    function clearBedDryerSearch() {
        if (searchInput) {
            searchInput.value = '';
            clearBtn.classList.add('hidden');
            applyFilters();
        }
    }

    function filterBedDryerTab(tab) {
        activeTab = tab;
        
        document.querySelectorAll('.beddryer-tab-btn').forEach(btn => {
            btn.classList.remove('bg-white', 'text-gray-800', 'shadow-2xs');
            btn.classList.add('text-gray-600');
        });

        const selectedBtn = document.getElementById('tab-' + tab);
        if (selectedBtn) {
            selectedBtn.classList.add('bg-white', 'text-gray-800', 'shadow-2xs');
            selectedBtn.classList.remove('text-gray-600');
        }

        applyFilters();
    }

    function applyFilters() {
        const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
        const cards = document.querySelectorAll('.bed-dryer-card');
        const sections = document.querySelectorAll('.warehouse-section');
        const groups = document.querySelectorAll('.address-group');
        const noResults = document.getElementById('noSearchResults');
        let visibleCardCount = 0;

        cards.forEach(card => {
            const searchText = card.getAttribute('data-search-text') || '';
            const isDrying = card.getAttribute('data-is-drying') === '1';
            const hasDevice = card.getAttribute('data-has-device') === '1';

            const matchesQuery = !query || searchText.includes(query);
            let matchesTab = true;

            if (activeTab === 'drying') {
                matchesTab = isDrying;
            } else if (activeTab === 'active-device') {
                matchesTab = hasDevice;
            }

            if (matchesQuery && matchesTab) {
                card.classList.remove('hidden');
                visibleCardCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        sections.forEach(sec => {
            const visibleChildCards = sec.querySelectorAll('.bed-dryer-card:not(.hidden)');
            if (visibleChildCards.length === 0 && cards.length > 0) {
                sec.classList.add('hidden');
            } else {
                sec.classList.remove('hidden');
            }
        });

        groups.forEach(group => {
            const visibleChildSections = group.querySelectorAll('.warehouse-section:not(.hidden)');
            if (visibleChildSections.length === 0 && cards.length > 0) {
                group.classList.add('hidden');
            } else {
                group.classList.remove('hidden');
            }
        });

        if (noResults) {
            if (visibleCardCount === 0 && cards.length > 0) {
                noResults.classList.remove('hidden');
            } else {
                noResults.classList.add('hidden');
            }
        }
    }

    const bedDryerApiUrl = "{{ url('client/bed_dryers') }}";

    document.querySelectorAll('.bed-dryer-card').forEach(card => {
        card.addEventListener('click', function(e) {
            if (e.target.closest('form') || e.target.closest('a') || e.target.closest('button')) return;

            const bedDryerId = this.dataset.bedDryerId;
            window.location.href = `${bedDryerApiUrl}/${bedDryerId}`;
        });
    });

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