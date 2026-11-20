@extends('iot.admin.layouts.app')

@section('title', 'Manajemen Pengguna')
@section('header', 'Manajemen Pengguna')

@section('content')
<div class="space-y-6">
    <!-- Success & Error Alert -->
    @if(session('success'))
    <div class="p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-2xl flex items-center justify-between text-emerald-800 dark:text-emerald-300 animate-fade-in shadow-sm">
        <div class="flex items-center space-x-3">
            <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center font-bold text-sm">
                <i class="fas fa-check"></i>
            </div>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300 p-1">
            <i class="fas fa-times"></i>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 rounded-2xl flex items-center justify-between text-rose-800 dark:text-rose-300 animate-fade-in shadow-sm">
        <div class="flex items-center space-x-3">
            <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center font-bold text-sm">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <span class="text-sm font-medium">{{ session('error') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-300 p-1">
            <i class="fas fa-times"></i>
        </button>
    </div>
    @endif

    <!-- Metric Stat Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
        <!-- Total Users Card (Full width on mobile) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group col-span-2 sm:col-span-1 lg:col-span-1">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-primary/5 dark:bg-primary/10 rounded-full blur-xl group-hover:bg-primary/10 transition-all"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-1">Total User</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-slate-100" id="total-users">{{ $totalUsers ?? $users->total() }}</h3>
                    <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400 mt-1">
                        <i class="fas fa-check-circle text-[10px]"></i> Terdaftar
                    </span>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-primary/10 dark:bg-primary/20 text-primary dark:text-secondary flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>

        <!-- Admin Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-purple-500/5 dark:bg-purple-500/10 rounded-full blur-xl group-hover:bg-purple-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5 sm:mb-1">Admin</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-purple-700 dark:text-purple-400" id="admin-count">{{ $adminCount ?? 0 }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-purple-600 dark:text-purple-400 mt-0.5 sm:mt-1">
                        <i class="fas fa-shield-alt text-[9px] sm:text-[10px]"></i> Manager
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-user-shield"></i>
                </div>
            </div>
        </div>

        <!-- Teknisi Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-teal-500/5 dark:bg-teal-500/10 rounded-full blur-xl group-hover:bg-teal-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5 sm:mb-1">Teknisi</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-teal-700 dark:text-teal-400" id="technician-count">{{ $technicianCount ?? 0 }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-teal-600 dark:text-teal-400 mt-0.5 sm:mt-1">
                        <i class="fas fa-tools text-[9px] sm:text-[10px]"></i> Perawatan
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-teal-50 dark:bg-teal-900/30 text-teal-600 dark:text-teal-400 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-tools"></i>
                </div>
            </div>
        </div>

        <!-- Client Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-blue-500/5 dark:bg-blue-500/10 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5 sm:mb-1">Klien / RMU</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-blue-700 dark:text-blue-400" id="client-count">{{ $clientCount ?? 0 }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-blue-600 dark:text-blue-400 mt-0.5 sm:mt-1">
                        <i class="fas fa-building text-[9px] sm:text-[10px]"></i> Instansi
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-building"></i>
                </div>
            </div>
        </div>

        <!-- Operator Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-amber-500/5 dark:bg-amber-500/10 rounded-full blur-xl group-hover:bg-amber-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5 sm:mb-1">Operator</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-amber-700 dark:text-amber-400" id="operator-count">{{ $operatorCount ?? 0 }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-amber-600 dark:text-amber-400 mt-0.5 sm:mt-1">
                        <i class="fas fa-user-cog text-[9px] sm:text-[10px]"></i> Operasional
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-user-cog"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <!-- Card Header -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-gradient-to-r from-slate-50/50 via-white to-white dark:from-slate-800/80 dark:via-slate-800 dark:to-slate-800">
            <div>
                <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100 flex items-center gap-2">
                    <i class="fas fa-users-cog text-primary dark:text-secondary"></i>
                    <span>Daftar Seluruh Pengguna</span>
                </h2>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Kelola akun, role, dan hak akses pengguna dalam sistem</p>
            </div>
            <a href="{{ route('iot.admin.users.create') }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-primary via-dark to-slate-800 dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg hover:shadow-primary/20 transition-all duration-200 text-sm font-semibold transform hover:-translate-y-0.5">
                <i class="fas fa-plus text-xs"></i>
                <span>Tambah User Baru</span>
            </a>
        </div>

        <!-- Search & Filter Bar -->
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 bg-slate-50/40 dark:bg-slate-800/50">
            <div class="flex flex-col sm:flex-row gap-3 items-center justify-between">
                <!-- Search Input -->
                <div class="flex-1 relative w-full">
                    <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-500 text-sm"></i>
                    <input type="text" 
                           id="search-input" 
                           placeholder="Cari nama, email, atau username..." 
                           class="w-full pl-10 pr-10 py-2.5 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500">
                    <button id="clear-search-btn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300 p-1">
                        <i class="fas fa-times-circle"></i>
                    </button>
                </div>

                <!-- Role Filter & Reset -->
                <div class="flex items-center gap-2.5 w-full sm:w-auto">
                    <div class="relative flex-1 sm:flex-none">
                        <select id="role-filter" class="w-full sm:w-48 px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-700 dark:text-slate-200 font-medium focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                            <option value="all">Semua Role</option>
                            <option value="admin">Admin</option>
                            <option value="technician">Teknisi</option>
                            <option value="client">Klien</option>
                            <option value="operator">Operator</option>
                            <option value="super admin">Super Admin</option>
                        </select>
                    </div>

                    <button id="reset-btn" 
                            title="Reset Filter"
                            class="px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-600 dark:text-slate-300 hover:text-primary dark:hover:text-sky-400 hover:border-primary/40 rounded-xl transition-all duration-200 text-sm font-medium flex items-center gap-1.5 shadow-sm">
                        <i class="fas fa-undo-alt text-xs"></i>
                        <span class="hidden md:inline">Reset</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Table View for Desktop -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 dark:divide-slate-700/60">
                <thead class="bg-slate-50/70 dark:bg-slate-800/90 border-b border-gray-100 dark:border-slate-700/60">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Pengguna</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Username</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Email</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Role</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 dark:text-slate-300 uppercase tracking-wider">RMU / Instansi</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Terdaftar</th>
                        <th class="px-6 py-3.5 text-center text-xs font-bold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800" id="user-table-body">
                    @include('iot.admin.users.partials.table_rows', ['users' => $users])
                </tbody>
            </table>
        </div>

        <!-- Card View for Mobile -->
        <div class="lg:hidden divide-y divide-gray-100 dark:divide-slate-700/60" id="mobile-cards-container">
            @include('iot.admin.users.partials.mobile_cards', ['users' => $users])
        </div>

        <!-- Pagination Bar -->
        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/60 bg-slate-50/30 dark:bg-slate-800/50 flex items-center justify-between" id="pagination-container">
            {{ $users->links() }}
        </div>
    </div>
</div>

@push('scripts')
<script>
    const searchInput = document.getElementById('search-input');
    const clearSearchBtn = document.getElementById('clear-search-btn');
    const roleFilter = document.getElementById('role-filter');
    const resetBtn = document.getElementById('reset-btn');
    const tableBody = document.getElementById('user-table-body');
    const mobileCardsContainer = document.getElementById('mobile-cards-container');
    const paginationContainer = document.getElementById('pagination-container');
    const totalUsersSpan = document.getElementById('total-users');
    const adminCountSpan = document.getElementById('admin-count');
    const technicianCountSpan = document.getElementById('technician-count');
    const clientCountSpan = document.getElementById('client-count');
    const operatorCountSpan = document.getElementById('operator-count');

    function toggleClearBtn() {
        if (searchInput && clearSearchBtn) {
            if (searchInput.value.length > 0) {
                clearSearchBtn.classList.remove('hidden');
            } else {
                clearSearchBtn.classList.add('hidden');
            }
        }
    }

    function performSearch() {
        toggleClearBtn();
        const searchTerm = searchInput?.value || '';
        const role = roleFilter?.value || 'all';

        let url = `{{ route('iot.admin.users') }}?ajax=1`;
        if (searchTerm) url += `&search=${encodeURIComponent(searchTerm)}`;
        if (role && role !== 'all') url += `&role=${role}`;

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (tableBody) tableBody.innerHTML = data.tableRows;
            if (mobileCardsContainer) mobileCardsContainer.innerHTML = data.mobileCards;
            if (paginationContainer) paginationContainer.innerHTML = data.pagination;
            
            if (totalUsersSpan && data.total !== undefined) totalUsersSpan.textContent = data.total;
            if (adminCountSpan && data.adminCount !== undefined) adminCountSpan.textContent = data.adminCount;
            if (technicianCountSpan && data.technicianCount !== undefined) technicianCountSpan.textContent = data.technicianCount;
            if (clientCountSpan && data.clientCount !== undefined) clientCountSpan.textContent = data.clientCount;
            if (operatorCountSpan && data.operatorCount !== undefined) operatorCountSpan.textContent = data.operatorCount;
            
            const newUrl = new URL(window.location.href);
            if (searchTerm) {
                newUrl.searchParams.set('search', searchTerm);
            } else {
                newUrl.searchParams.delete('search');
            }
            if (role && role !== 'all') {
                newUrl.searchParams.set('role', role);
            } else {
                newUrl.searchParams.delete('role');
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

    function resetFilters() {
        if (searchInput) searchInput.value = '';
        if (roleFilter) roleFilter.value = 'all';
        toggleClearBtn();
        performSearch();
    }

    if (searchInput) {
        searchInput.addEventListener('input', toggleClearBtn);
        searchInput.addEventListener('keyup', debounce(performSearch, 300));
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                resetFilters();
            }
        });
    }

    if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            toggleClearBtn();
            performSearch();
        });
    }

    if (roleFilter) {
        roleFilter.addEventListener('change', performSearch);
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', resetFilters);
    }

    // Handle AJAX pagination click
    document.addEventListener('click', function(e) {
        const paginationLink = e.target.closest('.pagination a');
        if (paginationLink && paginationLink.href) {
            e.preventDefault();
            const url = new URL(paginationLink.href);
            const searchTerm = searchInput?.value || '';
            const role = roleFilter?.value || 'all';
            
            if (searchTerm) url.searchParams.set('search', searchTerm);
            if (role && role !== 'all') url.searchParams.set('role', role);
            url.searchParams.set('ajax', '1');
            
            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.json())
            .then(data => {
                if (tableBody) tableBody.innerHTML = data.tableRows;
                if (mobileCardsContainer) mobileCardsContainer.innerHTML = data.mobileCards;
                if (paginationContainer) paginationContainer.innerHTML = data.pagination;
                if (totalUsersSpan && data.total !== undefined) totalUsersSpan.textContent = data.total;
                if (adminCountSpan && data.adminCount !== undefined) adminCountSpan.textContent = data.adminCount;
                if (technicianCountSpan && data.technicianCount !== undefined) technicianCountSpan.textContent = data.technicianCount;
                if (clientCountSpan && data.clientCount !== undefined) clientCountSpan.textContent = data.clientCount;
                if (operatorCountSpan && data.operatorCount !== undefined) operatorCountSpan.textContent = data.operatorCount;
                
                document.querySelector('.bg-white.rounded-2xl')?.scrollIntoView({ behavior: 'smooth' });
            });
        }
    });
</script>
@endpush
@endsection