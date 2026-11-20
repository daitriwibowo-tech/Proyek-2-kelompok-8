@extends('iot.admin.layouts.app')

@section('title', 'ML Models')
@section('header', 'Manajemen Model Machine Learning')

@section('content')
<div class="space-y-6">
    <!-- Header Section with Stats -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Total Models Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 sm:p-6 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-primary/5 dark:bg-primary/10 rounded-full blur-xl group-hover:bg-primary/10 transition-all"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-1">Total Model</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-slate-100" id="total-models">{{ $models->total() }}</h3>
                    <span class="inline-flex items-center gap-1 text-xs font-medium text-primary dark:text-secondary mt-1">
                        <i class="fas fa-brain text-[10px]"></i> Model ML Tersedia
                    </span>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-primary/10 dark:bg-primary/20 text-primary dark:text-secondary flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform">
                    <i class="fas fa-brain"></i>
                </div>
            </div>
        </div>

        <!-- Default Model Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 sm:p-6 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-amber-500/5 dark:bg-amber-500/10 rounded-full blur-xl group-hover:bg-amber-500/10 transition-all"></div>
            <div class="flex items-center justify-between">
                <div class="min-w-0 pr-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-1">Default Model</p>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-slate-100 truncate" id="default-model-name">
                        {{ $defaultModel?->name ?? '-' }}
                    </h3>
                    <span class="inline-flex items-center gap-1 text-xs font-medium text-amber-600 dark:text-amber-400 mt-1">
                        <i class="fas fa-star text-[10px]"></i> Model Utama Client
                    </span>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-star"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700/60 overflow-hidden">
        <!-- Card Header with Actions -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-gradient-to-r from-slate-50/50 via-white to-white dark:from-slate-800/80 dark:via-slate-800 dark:to-slate-800">
            <div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-slate-100">Daftar Model ML</h2>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Kelola model machine learning yang tersedia</p>
            </div>
            <a href="{{ route('iot.admin.ml-models.create') }}" 
               class="inline-flex items-center px-4 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg transition-all duration-200 transform hover:scale-105">
                <i class="fas fa-plus mr-2"></i>
                <span>Tambah Model Baru</span>
            </a>
        </div>

        <!-- Search Bar -->
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 bg-slate-50/40 dark:bg-slate-800/50">
            <div class="relative">
                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-slate-500 text-sm"></i>
                <input type="text" 
                       id="search-model" 
                       placeholder="Cari model ML berdasarkan nama..." 
                       class="w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-gray-900 dark:text-slate-100 placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                <div class="absolute right-3 top-1/2 transform -translate-y-1/2 text-xs text-gray-400 dark:text-slate-500" id="search-count"></div>
            </div>
        </div>

        <!-- Table for Desktop -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 dark:divide-slate-700/60">
                <thead class="bg-gray-50 dark:bg-slate-800/90 border-b border-gray-100 dark:border-slate-700/60">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Nama Model</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Dibuat</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800" id="model-table-body">
                    @include('iot.admin.ml_models.partials.table_rows', ['models' => $models])
                </tbody>
            </table>
        </div>

        <!-- Card View for Mobile -->
        <div class="md:hidden divide-y divide-gray-100 dark:divide-slate-700/60" id="mobile-cards-container">
            @include('iot.admin.ml_models.partials.mobile_cards', ['models' => $models])
        </div>

        <!-- Pagination -->
        @if($models->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/60 bg-slate-50/30 dark:bg-slate-800/50" id="pagination-container">
            {{ $models->links() }}
        </div>
        @endif
    </div>

    <!-- Quick Tips -->
    <div class="bg-blue-50/60 dark:bg-blue-950/40 rounded-2xl border border-blue-100 dark:border-blue-900/50 p-4">
        <div class="flex items-start space-x-3">
            <div class="flex-shrink-0">
                <div class="w-8 h-8 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                    <i class="fas fa-lightbulb text-primary dark:text-secondary"></i>
                </div>
            </div>
            <div>
                <p class="text-sm font-bold text-blue-900 dark:text-blue-200">Informasi Model</p>
                <ul class="text-xs text-blue-700 dark:text-blue-300 mt-1 space-y-1">
                    <li>• <strong>Default Model</strong> - Model dengan badge bintang akan otomatis terpilih untuk semua client</li>
                    <li>• Data ditampilkan dari <strong>yang terlama</strong> hingga terbaru</li>
                    <li>• Gunakan fitur pencarian untuk mencari model berdasarkan nama</li>
                </ul>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let searchTimeout;
    const searchInput = document.getElementById('search-model');
    const tableBody = document.getElementById('model-table-body');
    const mobileCardsContainer = document.getElementById('mobile-cards-container');
    const paginationContainer = document.getElementById('pagination-container');
    const totalModelsSpan = document.getElementById('total-models');
    const defaultModelNameSpan = document.getElementById('default-model-name');

    function performSearch() {
        const searchTerm = searchInput?.value || '';

        fetch(`{{ route('iot.admin.ml-models.index') }}?search=${encodeURIComponent(searchTerm)}&ajax=1`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (tableBody) tableBody.innerHTML = data.tableRows;
            if (mobileCardsContainer) mobileCardsContainer.innerHTML = data.mobileCards;
            if (paginationContainer) paginationContainer.innerHTML = data.pagination;
            if (totalModelsSpan) totalModelsSpan.textContent = data.total;
            if (defaultModelNameSpan) defaultModelNameSpan.textContent = data.defaultModelName;
            
            attachFormHandlers();
            
            const newUrl = new URL(window.location.href);
            if (searchTerm) {
                newUrl.searchParams.set('search', searchTerm);
            } else {
                newUrl.searchParams.delete('search');
            }
            window.history.pushState({}, '', newUrl);
        })
        .catch(error => {
            console.error('Search error:', error);
        });
    }
    
    function attachFormHandlers() {
        document.querySelectorAll('.set-default-form').forEach(form => {
            form.onsubmit = function(e) {
                return confirm('Set sebagai default untuk semua client?');
            };
        });
        
        document.querySelectorAll('form:has(button[onclick*="confirm"])').forEach(form => {
            if (!form.hasAttribute('data-handled')) {
                form.setAttribute('data-handled', 'true');
                form.onsubmit = function() {
                    return confirm('Yakin ingin menghapus model ini?');
                };
            }
        });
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
                if (totalModelsSpan) totalModelsSpan.textContent = data.total;
                if (defaultModelNameSpan) defaultModelNameSpan.textContent = data.defaultModelName;
                attachFormHandlers();
            });
        }
    });
</script>
@endpush
@endsection