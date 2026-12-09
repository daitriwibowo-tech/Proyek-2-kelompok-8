@extends('iot.client.layouts.app')

@section('title', 'Gudang')
@section('header', 'Manajemen Gudang')

@section('content')
<div class="space-y-5 sm:space-y-6">
    <!-- Header Stats -->
    {{-- <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total Gudang Card -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-primary/5 rounded-full blur-xl group-hover:bg-primary/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1 truncate">Total Gudang</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-gray-900">{{ $warehouses->count() }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-xs font-medium text-emerald-600 mt-0.5 sm:mt-1 truncate">
                        <span class="material-symbols-outlined text-xs">check_circle</span> Unit Terdaftar
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-primary/10 text-primary flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <span class="material-symbols-outlined text-xl sm:text-2xl">warehouse</span>
                </div>
            </div>
        </div>

        <!-- Total Bed Dryer Card -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-amber-500/5 rounded-full blur-xl group-hover:bg-amber-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1 truncate">Total Bed Dryer</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-amber-700">
                        {{ $warehouses->sum(function($w) { return $w->bedDryers->count(); }) }}
                    </h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-amber-600 mt-0.5 sm:mt-1 truncate">
                        <span class="material-symbols-outlined text-xs">local_fire_department</span> Unit Pengering
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <span class="material-symbols-outlined text-xl sm:text-2xl">local_fire_department</span>
                </div>
            </div>
        </div>

        <!-- Total Lokasi Alamat Card -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-blue-500/5 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1 truncate">Lokasi Alamat</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-blue-700">
                        {{ $addressesCount ?? $warehouses->groupBy('address_id')->count() }}
                    </h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-blue-600 mt-0.5 sm:mt-1 truncate">
                        <span class="material-symbols-outlined text-xs">location_on</span> Alamat Terhubung
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <span class="material-symbols-outlined text-xl sm:text-2xl">location_on</span>
                </div>
            </div>
        </div>

        <!-- Gudang Terbaru Card -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-emerald-500/5 rounded-full blur-xl group-hover:bg-emerald-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5 sm:mb-1 truncate">Terbaru Ditambahkan</p>
                    <h3 class="text-sm sm:text-base font-bold text-emerald-700 truncate max-w-[100px] sm:max-w-[160px]">
                        {{ $warehouses->last()?->name ?? '-' }}
                    </h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-emerald-600 mt-0.5 sm:mt-1 truncate">
                        <span class="material-symbols-outlined text-xs">schedule</span> Update Terakhir
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <span class="material-symbols-outlined text-xl sm:text-2xl">schedule</span>
                </div>
            </div>
        </div>
    </div> --}}

    <!-- Main Content Header & Search Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 overflow-hidden">
        <!-- Card Header -->
        <div class="px-4 sm:px-6 py-4 sm:py-5 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 sm:gap-4">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-gray-800">Daftar Gudang Saya</h2>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Kelola unit gudang dan bed dryer berdasarkan lokasi alamat</p>
            </div>
            
            <div class="w-full sm:w-auto">
                <a href="{{ route('iot.client.warehouses.create') }}"
                   class="inline-flex items-center justify-center px-4 py-2.5 bg-gradient-to-r from-[#1C6B98] to-[#13384F] text-white rounded-xl hover:shadow-lg transition-all duration-200 transform hover:scale-[1.02] active:scale-95 font-semibold text-xs sm:text-sm w-full sm:w-auto shadow-sm gap-1.5">
                    <span class="material-symbols-outlined text-lg text-[#F6C430]">add_circle</span>
                    <span>Tambah Gudang Baru</span>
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
                <p class="text-gray-500 max-w-md mx-auto text-xs sm:text-sm">Anda belum membuat unit gudang. Buat gudang baru untuk mulai menghubungkan bed dryer dan perangkat IoT.</p>

                @if(!$hasAddress)
                    <p class="text-xs sm:text-sm text-amber-700 font-medium mt-3 bg-amber-50 py-2 px-4 rounded-xl inline-block border border-amber-200">
                        <span class="material-symbols-outlined text-base align-middle mr-1">warning</span> Silakan tambah alamat terlebih dahulu sebelum membuat gudang.
                    </p>
                    <div class="flex justify-center gap-3 mt-4">
                        <a href="{{ route('iot.client.addresses.create') }}"
                           class="inline-flex items-center px-4 sm:px-5 py-2.5 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition shadow-md font-medium text-xs sm:text-sm gap-1.5">
                            <span class="material-symbols-outlined text-base">location_on</span> Tambah Alamat Sekarang
                        </a>
                    </div>
                @else
                    <div class="flex justify-center gap-3 mt-5">
                        <a href="{{ route('iot.client.warehouses.create') }}"
                           class="inline-flex items-center px-4 sm:px-5 py-2.5 bg-gradient-to-r from-primary to-dark text-white rounded-xl hover:shadow-lg transition shadow-md font-medium text-xs sm:text-sm gap-1.5">
                            <span class="material-symbols-outlined text-base">add</span> Tambah Gudang Baru
                        </a>
                    </div>
                @endif
            </div>
        @else
            <!-- Search Control -->
            <div class="px-4 sm:px-6 py-3.5 sm:py-4 bg-gray-50/60 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
                <!-- Search Input -->
                <div class="relative w-full sm:w-96">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                        <span class="material-symbols-outlined text-lg">search</span>
                    </span>
                    <input type="text" id="warehouseSearchInput" 
                           placeholder="Cari nama gudang, label alamat, lokasi..." 
                           class="w-full pl-9 pr-8 py-2 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition duration-150 shadow-2xs">
                    <button id="clearSearchBtn" onclick="clearWarehouseSearch()" class="hidden absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                        <span class="material-symbols-outlined text-sm">close</span>
                    </button>
                </div>
            </div>

            <!-- No Results Message -->
            <div id="noSearchResults" class="hidden p-8 sm:p-12 text-center border-t border-gray-100">
                <div class="w-14 h-14 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-3 text-gray-400">
                    <span class="material-symbols-outlined text-2xl">search_off</span>
                </div>
                <h4 class="text-sm sm:text-base font-semibold text-gray-700">Tidak ada gudang ditemukan</h4>
                <p class="text-xs text-gray-500 mt-1">Coba kata kunci pencarian lain.</p>
                <button onclick="clearWarehouseSearch()" class="mt-3 text-xs font-semibold text-primary hover:underline">
                    Reset Pencarian
                </button>
            </div>
        @endif
    </div>

    @if(!$warehouses->isEmpty())
        <!-- Group Warehouses By Address (Separate Card for Each Address) -->
        <div id="warehouseContainer" class="space-y-4 sm:space-y-6">
            @foreach($warehouses->groupBy('address_id') as $addressId => $addressWarehouses)
                @php $address = $addressWarehouses->first()->address; @endphp
                <div class="address-group bg-white rounded-2xl shadow-sm border border-gray-100/80 overflow-hidden transition-all duration-300">
                    <!-- Address Group Header -->
                    <div class="px-4 sm:px-6 py-3.5 sm:py-4 bg-gradient-to-r from-blue-50/70 via-white to-gray-50/50 border-b border-gray-100">
                        <div class="flex items-start justify-between flex-wrap gap-2.5">
                            <div class="flex items-start space-x-3 min-w-0">
                                <div class="w-9 h-9 sm:w-10 sm:h-10 bg-blue-100 rounded-xl flex items-center justify-center text-blue-600 shrink-0 shadow-2xs mt-0.5">
                                    <span class="material-symbols-outlined text-lg sm:text-xl">location_on</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="font-bold text-gray-900 text-sm sm:text-base">{{ $address->label ?? 'Alamat' }}</h3>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] sm:text-[11px] font-medium bg-blue-50 text-blue-700 border border-blue-100">
                                            {{ $addressWarehouses->count() }} Gudang
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-gray-500 mt-1">
                                        @if($address->subdistrict_name)
                                            <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">park</span> {{ $address->subdistrict_name }}</span>
                                        @endif
                                        @if($address->district_name)
                                            <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">location_city</span> Kec. {{ $address->district_name }}</span>
                                        @endif
                                        @if($address->city_name)
                                            <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">apartment</span> {{ $address->city_name }}</span>
                                        @endif
                                        @if($address->province_name)
                                            <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">map</span> Prov. {{ $address->province_name }}</span>
                                        @endif
                                        @if($address->postal_code)
                                            <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">markunread_mailbox</span> {{ $address->postal_code }}</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-600 mt-1 leading-normal max-w-2xl">{{ Str::limit($address->full_address, 100) }}</p>
                                </div>
                            </div>
                            {{-- 
                            <a href="{{ route('iot.client.addresses.edit', $address) }}" 
                               class="text-xs font-semibold text-blue-600 hover:text-blue-800 inline-flex items-center gap-1 shrink-0 bg-white border border-blue-200 px-3 py-1.5 rounded-lg hover:bg-blue-50 transition shadow-2xs">
                                <span class="material-symbols-outlined text-xs">edit</span> Edit Alamat
                            </a>
                            --}}
                        </div>
                    </div>

                    <!-- Warehouse Cards Grid for this Address -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5 p-4 sm:p-6">
                        @foreach($addressWarehouses as $warehouse)
                        @php $dryerCount = $warehouse->bedDryers->count(); @endphp
                        <div class="warehouse-card bg-white rounded-2xl border border-gray-200/90 shadow-2xs hover:shadow-md hover:border-primary/40 transition-all duration-300 flex flex-col justify-between overflow-hidden group"
                             data-search-text="{{ strtolower($warehouse->name . ' ' . $address->label . ' ' . $address->subdistrict_name . ' ' . $address->district_name . ' ' . $address->city_name) }}"
                             data-has-dryer="{{ $dryerCount > 0 ? '1' : '0' }}">
                            
                            <div>
                                <!-- Warehouse Card Header -->
                                <div class="p-3.5 sm:p-4 bg-gradient-to-r from-primary/5 via-blue-50/30 to-transparent border-b border-gray-100">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center space-x-2.5 sm:space-x-3 min-w-0">
                                            <div class="w-9 h-9 sm:w-10 sm:h-10 bg-primary text-white rounded-xl flex items-center justify-center shrink-0 shadow-2xs">
                                                <span class="material-symbols-outlined text-lg sm:text-xl">warehouse</span>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <h3 class="font-bold text-gray-900 truncate text-sm sm:text-base">{{ $warehouse->name }}</h3>
                                                    @if($warehouse->is_active)
                                                        <span class="px-2 py-0.5 text-[10px] font-semibold bg-emerald-100 text-emerald-700 rounded-full">Aktif</span>
                                                    @else
                                                        <span class="px-2 py-0.5 text-[10px] font-semibold bg-amber-100 text-amber-700 rounded-full">Nonaktif</span>
                                                    @endif
                                                </div>
                                                {{-- <p class="text-[11px] text-gray-400">ID Gudang: #{{ $warehouse->id }}</p> --}}
                                            </div>
                                        </div>

                                        <!-- Touch-Friendly Action Buttons -->
                                        <div class="flex items-center space-x-1 shrink-0">
                                            <form method="POST" action="{{ route('iot.client.warehouses.toggle-active', $warehouse) }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg transition-all duration-200 active:scale-95 {{ $warehouse->is_active ? 'text-amber-600 bg-amber-50 hover:bg-amber-600 hover:text-white' : 'text-emerald-600 bg-emerald-50 hover:bg-emerald-600 hover:text-white' }}"
                                                        title="{{ $warehouse->is_active ? 'Nonaktifkan Gudang (Bed Dryer di bawahnya akan ikut dinonaktifkan)' : 'Aktifkan Gudang' }}"
                                                        onclick="return confirm('{{ $warehouse->is_active ? 'Apakah Anda yakin ingin menonaktifkan gudang ini? Seluruh bed dryer di bawahnya akan ikut dinonaktifkan.' : 'Aktifkan gudang ini?' }}')">
                                                    <span class="material-symbols-outlined text-base">{{ $warehouse->is_active ? 'toggle_on' : 'toggle_off' }}</span>
                                                </button>
                                            </form>
                                            <a href="{{ route('iot.client.warehouses.edit', $warehouse) }}"
                                               class="w-8 h-8 flex items-center justify-center text-blue-600 bg-blue-50 hover:bg-blue-600 hover:text-white rounded-lg transition-all duration-200 active:scale-95"
                                               title="Edit Gudang">
                                                <span class="material-symbols-outlined text-base">edit</span>
                                            </a>
                                            <form method="POST" action="{{ route('iot.client.warehouses.destroy', $warehouse) }}"
                                                  class="inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus gudang {{ $warehouse->name }}?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" 
                                                        class="w-8 h-8 flex items-center justify-center text-rose-600 bg-rose-50 hover:bg-rose-600 hover:text-white rounded-lg transition-all duration-200 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed" 
                                                        title="{{ $dryerCount > 0 ? 'Gudang tidak dapat dihapus karena masih memiliki unit Bed Dryer' : 'Hapus Gudang' }}"
                                                        @if($dryerCount > 0) disabled @endif>
                                                    <span class="material-symbols-outlined text-base">delete</span>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bed Dryer List Inside Warehouse (Di-comment) -->
                                {{-- 
                                <div class="p-3.5 sm:p-4 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold uppercase tracking-wider text-gray-500 flex items-center gap-1.5">
                                            <span class="material-symbols-outlined text-amber-500 text-sm">local_fire_department</span> Bed Dryer
                                        </span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $dryerCount > 0 ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-500' }}">
                                            {{ $dryerCount }} Unit
                                        </span>
                                    </div>

                                    @if($dryerCount > 0)
                                        <div class="space-y-1.5 max-h-48 overflow-y-auto pr-0.5">
                                            @foreach($warehouse->bedDryers->take(3) as $bd)
                                            <div class="flex items-center justify-between p-2 bg-gray-50 rounded-xl border border-gray-100 text-xs">
                                                <div class="flex items-center space-x-2 min-w-0">
                                                    <span class="material-symbols-outlined text-amber-500 text-sm shrink-0">local_fire_department</span>
                                                    <span class="font-semibold text-gray-800 truncate">{{ $bd->display_name }}</span>
                                                </div>
                                                @php $hasDevice = $bd->activeDevicePairings()->exists(); @endphp
                                                @if($hasDevice)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-800 shrink-0 gap-1">
                                                        <span class="material-symbols-outlined text-xs">memory</span> IoT Device
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-gray-200/70 text-gray-600 shrink-0">
                                                        Belum Pair
                                                    </span>
                                                @endif
                                            </div>
                                            @endforeach

                                            @if($dryerCount > 3)
                                                <p class="text-[11px] text-center text-gray-400 pt-1 font-medium">
                                                    +{{ $dryerCount - 3 }} unit bed dryer lainnya
                                                </p>
                                            @endif
                                        </div>
                                    @else
                                        <div class="text-center py-5 px-3 bg-gray-50/80 rounded-xl border border-dashed border-gray-200">
                                            <span class="material-symbols-outlined text-2xl text-gray-300 mb-1">local_fire_department</span>
                                            <p class="text-xs text-gray-500 font-medium">Belum ada unit bed dryer</p>
                                            <a href="{{ route('iot.client.bed_dryers.create') }}" class="text-xs font-semibold text-primary hover:underline mt-1 inline-flex items-center gap-1">
                                                <span class="material-symbols-outlined text-xs">add</span> Tambah Bed Dryer
                                            </a>
                                        </div>
                                    @endif
                                </div>
                                --}}
                            </div>

                            <!-- Card Footer Info -->
                            <div class="px-3.5 sm:px-4 py-2.5 bg-gray-50/80 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-400">
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-xs">calendar_today</span>
                                    {{ $warehouse->created_at ? $warehouse->created_at->translatedFormat('d M Y') : '-' }}
                                </span>
                                {{-- <span class="text-gray-400">Lokasi Terhubung</span> --}}
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Quick Info & Tips -->
    <div class="bg-gradient-to-r from-blue-50/80 via-white to-gray-50 rounded-2xl border border-blue-100 p-4 sm:p-5 shadow-2xs">
        <div class="flex items-start space-x-3 sm:space-x-3.5">
            <div class="w-8 h-8 sm:w-10 sm:h-10 bg-primary/10 rounded-xl flex items-center justify-center shrink-0 text-primary">
                <span class="material-symbols-outlined text-lg sm:text-xl">lightbulb</span>
            </div>
            <div>
                <h4 class="text-xs sm:text-sm font-bold text-gray-800">Panduan Operasional Gudang</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-1 text-[11px] sm:text-xs text-gray-600 mt-1.5 sm:mt-2">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[10px] shrink-0">circle</span>
                        <span>Gudang berfungsi sebagai lokasi penampungan unit pengering gabah (Bed Dryer).</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[10px] shrink-0">circle</span>
                        <span>Setiap gudang wajib terhubung dengan salah satu alamat terdaftar Anda.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[10px] shrink-0">circle</span>
                        <span>Satu lokasi alamat dapat digunakan untuk mengelompokkan beberapa gudang.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[10px] shrink-0">circle</span>
                        <span>Menghapus gudang mensyaratkan gudang sudah tidak memiliki unit bed dryer aktif.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let activeTab = 'all';

    const searchInput = document.getElementById('warehouseSearchInput');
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

    function clearWarehouseSearch() {
        if (searchInput) {
            searchInput.value = '';
            clearBtn.classList.add('hidden');
            applyFilters();
        }
    }

    function filterWarehouseTab(tab) {
        activeTab = tab;
        
        document.querySelectorAll('.warehouse-tab-btn').forEach(btn => {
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
        const cards = document.querySelectorAll('.warehouse-card');
        const groups = document.querySelectorAll('.address-group');
        const noResults = document.getElementById('noSearchResults');
        let visibleCardCount = 0;

        cards.forEach(card => {
            const searchText = card.getAttribute('data-search-text') || '';
            const hasDryer = card.getAttribute('data-has-dryer') === '1';

            const matchesQuery = !query || searchText.includes(query);
            let matchesTab = true;

            if (activeTab === 'has-dryer') {
                matchesTab = hasDryer;
            } else if (activeTab === 'empty') {
                matchesTab = !hasDryer;
            }

            if (matchesQuery && matchesTab) {
                card.classList.remove('hidden');
                visibleCardCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        // Hide address groups if all cards inside are hidden
        groups.forEach(group => {
            const visibleChildCards = group.querySelectorAll('.warehouse-card:not(.hidden)');
            if (visibleChildCards.length === 0) {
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