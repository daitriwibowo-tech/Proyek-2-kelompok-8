@extends('iot.admin.layouts.app')

@section('title', 'Perangkat IoT')
@section('header', 'Manajemen Perangkat IoT')

@section('content')
<div class="space-y-6">
    <!-- Header Section with Stats (3 Cards: Total Alat IoT, SPR, SPHA) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Card 1: Total Perangkat IoT -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-blue-500/5 dark:bg-blue-500/10 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5">Total Perangkat IoT</p>
                    <h3 class="text-2xl font-bold text-blue-700 dark:text-blue-400" id="stat-total">{{ $stats['total'] }}</h3>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-microchip"></i>
                </div>
            </div>
            <div class="flex items-center gap-1 pt-2 border-t border-gray-100 dark:border-slate-700/60 text-xs text-gray-500 dark:text-slate-400 font-medium">
                <i class="fas fa-cubes text-[10px] text-blue-500"></i> Total perangkat terdaftar
            </div>
        </div>

        <!-- Card 2: SPR (Dengan Isian Online & Offline) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-purple-500/5 dark:bg-purple-500/10 rounded-full blur-xl group-hover:bg-purple-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5">Perangkat SPR</p>
                    <h3 class="text-2xl font-bold text-purple-700 dark:text-purple-400" id="stat-spr-total">{{ $stats['spr_total'] }}</h3>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-pen-fancy"></i>
                </div>
            </div>
            <div class="flex items-center gap-2 pt-2 border-t border-gray-100 dark:border-slate-700/60 text-xs">
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-medium">
                    <i class="fas fa-wifi text-[9px] mr-1"></i> <strong id="stat-spr-online" class="mr-1">{{ $stats['spr_online'] }}</strong> Online
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-700/60 text-slate-600 dark:text-slate-300 font-medium">
                    <i class="fas fa-power-off text-[9px] mr-1"></i> <strong id="stat-spr-offline" class="mr-1">{{ $stats['spr_offline'] }}</strong> Offline
                </span>
            </div>
        </div>

        <!-- Card 3: SPHA (Dengan Isian Online & Offline) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-orange-500/5 dark:bg-orange-500/10 rounded-full blur-xl group-hover:bg-orange-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2 mb-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5">Perangkat SPHA</p>
                    <h3 class="text-2xl font-bold text-orange-700 dark:text-orange-400" id="stat-spha-total">{{ $stats['spha_total'] }}</h3>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-orange-50 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-fire"></i>
                </div>
            </div>
            <div class="flex items-center gap-2 pt-2 border-t border-gray-100 dark:border-slate-700/60 text-xs">
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-medium">
                    <i class="fas fa-wifi text-[9px] mr-1"></i> <strong id="stat-spha-online" class="mr-1">{{ $stats['spha_online'] }}</strong> Online
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-700/60 text-slate-600 dark:text-slate-300 font-medium">
                    <i class="fas fa-power-off text-[9px] mr-1"></i> <strong id="stat-spha-offline" class="mr-1">{{ $stats['spha_offline'] }}</strong> Offline
                </span>
            </div>
        </div>
    </div>

    <!-- Main Content Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700/60 overflow-hidden">
        <!-- Card Header with Actions -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-gradient-to-r from-slate-50/50 via-white to-white dark:from-slate-800/80 dark:via-slate-800 dark:to-slate-800">
            <div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-slate-100">Daftar Perangkat IoT</h2>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Kelola semua perangkat IoT yang belum diklaim</p>
            </div>
            <a href="{{ route('iot.admin.iot_devices.create') }}"
               class="inline-flex items-center px-4 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg transition-all duration-200 transform hover:scale-105">
                <i class="fas fa-plus mr-2"></i>
                <span>Tambah Perangkat Baru</span>
            </a>
        </div>

        <!-- Search and Filter Bar -->
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 bg-slate-50/40 dark:bg-slate-800/50">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1 relative">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-slate-500 text-sm"></i>
                    <input type="text"
                           id="search-device"
                           placeholder="Cari nama perangkat..."
                           class="w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-gray-900 dark:text-slate-100 placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                </div>
                
                {{-- Filter Tipe IoT --}}
                <select id="filter-iot-type" class="px-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    <option value="">Semua Tipe</option>
                    @foreach($iotTypes as $type)
                        <option value="{{ $type->id }}">
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>

                {{-- Filter Status (Online / Offline) --}}
                <select id="filter-status" class="px-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    <option value="">Semua Status</option>
                    <option value="online">Online</option>
                    <option value="offline">Offline</option>
                </select>

                {{-- Reset Button --}}
                <button id="reset-btn" class="px-4 py-2 text-gray-500 dark:text-slate-400 hover:text-primary dark:hover:text-sky-400 transition-all duration-200" title="Reset Filter">
                    <i class="fas fa-undo-alt"></i>
                </button>
            </div>
        </div>

        <!-- Table for Desktop -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 dark:divide-slate-700/60">
                <thead class="bg-gray-50 dark:bg-slate-800/90 border-b border-gray-100 dark:border-slate-700/60">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">No</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Nama Perangkat</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Tipe IoT</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800" id="device-table-body">
                    @include('iot.admin.iot_devices.partials.table_rows', ['devices' => $devices])
                </tbody>
            </table>
        </div>

        <!-- Card View for Mobile -->
        <div class="md:hidden divide-y divide-gray-100 dark:divide-slate-700/60" id="mobile-cards-container">
            @include('iot.admin.iot_devices.partials.mobile_cards', ['devices' => $devices])
        </div>

        <!-- Pagination -->
        @if($devices->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/60 bg-slate-50/30 dark:bg-slate-800/50" id="pagination-container">
            {{ $devices->links() }}
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
let searchTimeout;
const searchInput = document.getElementById('search-device');
const filterStatus = document.getElementById('filter-status');
const filterIotType = document.getElementById('filter-iot-type');
const resetBtn = document.getElementById('reset-btn');
const tableBody = document.getElementById('device-table-body');
const mobileCardsContainer = document.getElementById('mobile-cards-container');
const paginationContainer = document.getElementById('pagination-container');

// Statistik elements
const statTotal = document.getElementById('stat-total');
const statSprTotal = document.getElementById('stat-spr-total');
const statSprOnline = document.getElementById('stat-spr-online');
const statSprOffline = document.getElementById('stat-spr-offline');
const statSphaTotal = document.getElementById('stat-spha-total');
const statSphaOnline = document.getElementById('stat-spha-online');
const statSphaOffline = document.getElementById('stat-spha-offline');

function performSearch() {
    const searchTerm = searchInput?.value || '';
    const status = filterStatus?.value || '';
    const iotType = filterIotType?.value || '';

    let url = `{{ route('iot.admin.iot_devices.index') }}?ajax=1`;
    if (searchTerm) url += `&search=${encodeURIComponent(searchTerm)}`;
    if (status) url += `&status=${status}`;
    if (iotType) url += `&iot_type_id=${iotType}`;

    fetch(url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (tableBody) tableBody.innerHTML = data.tableRows;
        if (mobileCardsContainer) mobileCardsContainer.innerHTML = data.mobileCards;
        if (paginationContainer) paginationContainer.innerHTML = data.pagination;
        
        // Update statistik
        if (statTotal) statTotal.textContent = data.stats.total;
        if (statSprTotal) statSprTotal.textContent = data.stats.spr_total;
        if (statSprOnline) statSprOnline.textContent = data.stats.spr_online;
        if (statSprOffline) statSprOffline.textContent = data.stats.spr_offline;
        if (statSphaTotal) statSphaTotal.textContent = data.stats.spha_total;
        if (statSphaOnline) statSphaOnline.textContent = data.stats.spha_online;
        if (statSphaOffline) statSphaOffline.textContent = data.stats.spha_offline;
        
        // Update URL
        const newUrl = new URL(window.location.href);
        if (searchTerm) {
            newUrl.searchParams.set('search', searchTerm);
        } else {
            newUrl.searchParams.delete('search');
        }
        if (status) {
            newUrl.searchParams.set('status', status);
        } else {
            newUrl.searchParams.delete('status');
        }
        if (iotType) {
            newUrl.searchParams.set('iot_type_id', iotType);
        } else {
            newUrl.searchParams.delete('iot_type_id');
        }
        window.history.pushState({}, '', newUrl);
    })
    .catch(error => console.error('Search error:', error));
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

if (searchInput) {
    searchInput.addEventListener('keyup', debounce(performSearch, 300));
}
if (filterStatus) {
    filterStatus.addEventListener('change', performSearch);
}
if (filterIotType) {
    filterIotType.addEventListener('change', performSearch);
}

if (resetBtn) {
    resetBtn.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        if (filterStatus) filterStatus.value = '';
        if (filterIotType) filterIotType.value = '';
        performSearch();
    });
}

function copyDeviceName(element, text) {
    if (!navigator.clipboard) {
        const textArea = document.createElement("textarea");
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand("copy");
        document.body.removeChild(textArea);
        showCopyToast(element, text);
        return;
    }
    navigator.clipboard.writeText(text).then(() => {
        showCopyToast(element, text);
    }).catch(err => {
        console.error('Failed to copy: ', err);
    });
}

function showCopyToast(element, text) {
    const icon = element.querySelector('i');
    const originalClass = icon ? icon.className : '';
    if (icon) {
        icon.className = 'fas fa-check text-xs text-emerald-500 opacity-100';
    }
    
    let toast = document.getElementById('copy-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'copy-toast';
        toast.className = 'fixed bottom-5 right-5 bg-slate-900/95 text-white text-xs px-4 py-2.5 rounded-xl shadow-lg z-50 transition-all duration-300 transform translate-y-10 opacity-0 flex items-center gap-2 border border-slate-700/60 backdrop-blur-sm';
        document.body.appendChild(toast);
    }
    toast.innerHTML = `<i class="fas fa-check-circle text-emerald-400"></i> Nama perangkat "<span class="font-semibold text-sky-300">${text}</span>" disalin ke clipboard!`;
    toast.classList.remove('translate-y-10', 'opacity-0');
    
    setTimeout(() => {
        toast.classList.add('translate-y-10', 'opacity-0');
        if (icon) {
            icon.className = originalClass;
        }
    }, 2000);
}
</script>
@endpush
@endsection