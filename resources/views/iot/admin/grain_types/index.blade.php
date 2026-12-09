@extends('iot.admin.layouts.app')

@section('title', 'Tipe Gabah')
@section('header', 'Manajemen Tipe Gabah')

@section('content')
<div class="space-y-6">
    <!-- Success & Error Alerts -->
    {{-- @if(session('success'))
    <div class="p-4 bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 rounded-2xl flex items-center justify-between text-emerald-800 dark:text-emerald-200 animate-fade-in shadow-sm">
        <div class="flex items-center space-x-3">
            <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center font-bold text-sm">
                <i class="fas fa-check"></i>
            </div>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 p-1">
            <i class="fas fa-times"></i>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 rounded-2xl flex items-center justify-between text-rose-800 dark:text-rose-200 animate-fade-in shadow-sm">
        <div class="flex items-center space-x-3">
            <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center font-bold text-sm">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <span class="text-sm font-medium">{{ session('error') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 p-1">
            <i class="fas fa-times"></i>
        </button>
    </div>
    @endif --}}

    <!-- Header Section with Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <!-- Total Grain Types Card -->
        {{-- <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-primary/5 dark:bg-primary/10 rounded-full blur-xl group-hover:bg-primary/10 transition-all"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-1">Total Tipe Gabah</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-slate-100" id="total-types">{{ $grainTypes->total() }}</h3>
                    <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400 mt-1">
                        <i class="fas fa-check-circle text-[10px]"></i> Varietas Padi Terdaftar
                    </span>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-primary/10 dark:bg-primary/20 text-primary dark:text-secondary flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform">
                    <i class="fas fa-seedling"></i>
                </div>
            </div>
        </div>

        <!-- Latest Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-blue-500/5 dark:bg-blue-500/10 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-1">Terbaru Ditambahkan</p>
                    <h3 class="text-base font-bold text-blue-700 dark:text-blue-400 truncate max-w-[200px]" id="latest-name">{{ $grainTypes->first()?->name ?? '-' }}</h3>
                    <span class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 dark:text-blue-400 mt-1">
                        <i class="fas fa-clock text-[10px]"></i> Update Terakhir
                    </span>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div> --}}
    </div>

    <!-- Main Content Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700/60 overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-gradient-to-r from-slate-50/50 via-white to-white dark:from-slate-800/80 dark:via-slate-800 dark:to-slate-800">
            <div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-slate-100">Daftar Tipe Gabah</h2>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Kelola jenis-jenis gabah yang tersedia</p>
            </div>
            <a href="{{ route('iot.admin.grain_types.create') }}" 
               class="inline-flex items-center px-4 py-2.5 bg-gradient-to-r from-[#1C6B98] to-[#13384F] text-white rounded-xl hover:shadow-lg transition-all duration-200 transform hover:scale-105 text-sm font-semibold">
                <i class="fas fa-plus mr-2 text-[#F6C430]"></i>
                <span>Tambah Tipe Gabah</span>
            </a>
        </div>

        <!-- Search Bar -->
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 bg-slate-50/40 dark:bg-slate-800/50">
            <div class="relative">
                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-slate-500 text-sm"></i>
                <input type="text" 
                       id="search-type" 
                       placeholder="Cari tipe gabah..." 
                       class="w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-gray-900 dark:text-slate-100 placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
        </div>

        <!-- Table for Desktop -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 dark:divide-slate-700/60">
                <thead class="bg-gray-50 dark:bg-slate-800/90 border-b border-gray-100 dark:border-slate-700/60">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Nama Tipe</th>
                        {{-- <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Dibuat</th> --}}
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800" id="grain-table-body">
                    @include('iot.admin.grain_types.partials.table_rows', ['grainTypes' => $grainTypes])
                </tbody>
            </table>
        </div>

        <!-- Card View for Mobile -->
        <div class="md:hidden divide-y divide-gray-100 dark:divide-slate-700/60" id="mobile-cards-container">
            @include('iot.admin.grain_types.partials.mobile_cards', ['grainTypes' => $grainTypes])
        </div>

        <!-- Pagination -->
        @if($grainTypes->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/60 bg-slate-50/30 dark:bg-slate-800/50" id="pagination-container">
            {{ $grainTypes->links() }}
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    let searchTimeout;
    const searchInput = document.getElementById('search-type');
    const tableBody = document.getElementById('grain-table-body');
    const mobileCardsContainer = document.getElementById('mobile-cards-container');
    const paginationContainer = document.getElementById('pagination-container');
    const totalTypesSpan = document.getElementById('total-types');
    const latestNameSpan = document.getElementById('latest-name');

    function performSearch() {
        const searchTerm = searchInput?.value || '';

        fetch(`{{ route('iot.admin.grain_types.index') }}?search=${encodeURIComponent(searchTerm)}&ajax=1`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (tableBody) tableBody.innerHTML = data.tableRows;
            if (mobileCardsContainer) mobileCardsContainer.innerHTML = data.mobileCards;
            if (paginationContainer) paginationContainer.innerHTML = data.pagination;
            if (totalTypesSpan) totalTypesSpan.textContent = data.total;
            if (latestNameSpan) latestNameSpan.textContent = data.latestName;
            
            // Update URL
            const newUrl = new URL(window.location.href);
            if (searchTerm) {
                newUrl.searchParams.set('search', searchTerm);
            } else {
                newUrl.searchParams.delete('search');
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
        
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                searchInput.value = '';
                performSearch();
            }
        });
    }

    // Handle pagination clicks via AJAX
    document.addEventListener('click', function(e) {
        const paginationLink = e.target.closest('.pagination a');
        if (paginationLink && paginationLink.href) {
            e.preventDefault();
            const url = new URL(paginationLink.href);
            const searchTerm = searchInput?.value || '';
            if (searchTerm) url.searchParams.set('search', searchTerm);
            url.searchParams.set('ajax', '1');
            
            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.json())
            .then(data => {
                if (tableBody) tableBody.innerHTML = data.tableRows;
                if (mobileCardsContainer) mobileCardsContainer.innerHTML = data.mobileCards;
                if (paginationContainer) paginationContainer.innerHTML = data.pagination;
                if (totalTypesSpan) totalTypesSpan.textContent = data.total;
                if (latestNameSpan) latestNameSpan.textContent = data.latestName;
                
                // Scroll to top
                document.querySelector('.bg-white.rounded-2xl')?.scrollIntoView({ behavior: 'smooth' });
            });
        }
    });
</script>
@endpush
@endsection