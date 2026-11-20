@extends('iot.admin.layouts.app')
@section('title', 'Tipe IoT')
@section('header', 'Kelola Tipe IoT')

@section('content')
<div class="space-y-6">
    <!-- Header Section with Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
        <!-- Total Types Card (Full width on mobile) -->
        {{-- <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group col-span-2 sm:col-span-1 lg:col-span-1">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-primary/5 dark:bg-primary/10 rounded-full blur-xl group-hover:bg-primary/10 transition-all"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-1">Total Tipe IoT</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-slate-100">{{ $iotTypes->count() }}</h3>
                    <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400 mt-1">
                        <i class="fas fa-check-circle text-[10px]"></i> Jenis Hardware
                    </span>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-primary/10 dark:bg-primary/20 text-primary dark:text-secondary flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform">
                    <i class="fas fa-tags"></i>
                </div>
            </div>
        </div>

        <!-- Active Types Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-emerald-500/5 dark:bg-emerald-500/10 rounded-full blur-xl group-hover:bg-emerald-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5 sm:mb-1">Digunakan Perangkat</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-emerald-700 dark:text-emerald-400">{{ $iotTypes->filter(function($type) { return $type->devices->count() > 0; })->count() }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-emerald-600 dark:text-emerald-400 mt-0.5 sm:mt-1">
                        <i class="fas fa-microchip text-[9px] sm:text-[10px]"></i> Aktif
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-microchip"></i>
                </div>
            </div>
        </div>

        <!-- Latest Type Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-blue-500/5 dark:bg-blue-500/10 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5 sm:mb-1">Terbaru Ditambahkan</p>
                    <h3 class="text-sm sm:text-base font-bold text-blue-700 dark:text-blue-400 truncate max-w-[120px] sm:max-w-[160px]">{{ $iotTypes->last()?->name ?? '-' }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-blue-600 dark:text-blue-400 mt-0.5 sm:mt-1">
                        <i class="fas fa-clock text-[9px] sm:text-[10px]"></i> Update
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div> --}}
    </div>

    <!-- Main Content Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700/60 overflow-hidden">
        <!-- Card Header with Actions -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-gradient-to-r from-slate-50/50 via-white to-white dark:from-slate-800/80 dark:via-slate-800 dark:to-slate-800">
            <div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-slate-100">Daftar Tipe IoT</h2>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Kelola tipe-tipe perangkat IoT yang tersedia</p>
            </div>
            {{-- <a href="{{ route('iot.admin.iot_types.create') }}" 
               class="inline-flex items-center px-4 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg transition-all duration-200 transform hover:scale-105">
                <i class="fas fa-plus mr-2"></i>
                <span>Tambah Tipe IoT Baru</span>
            </a> --}}
        </div>

        <!-- Search Bar -->
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 bg-slate-50/40 dark:bg-slate-800/50">
            <div class="relative">
                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-slate-500 text-sm"></i>
                <input type="text" 
                       id="search-type" 
                       placeholder="Cari tipe IoT..." 
                       class="w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-gray-900 dark:text-slate-100 placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
        </div>

        <!-- Table for Desktop -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 dark:divide-slate-700/60">
                <thead class="bg-gray-50 dark:bg-slate-800/90 border-b border-gray-100 dark:border-slate-700/60">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Nama Tipe IoT</th>
                        {{-- <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Kategori Komponen</th> --}}
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Jumlah Perangkat</th>
                        {{-- <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Dibuat</th> --}}
                        {{-- <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Aksi</th> --}}
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800" id="type-table-body">
                    @forelse($iotTypes as $type)
                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors type-row border-b border-gray-100 dark:border-slate-700/60" data-name="{{ strtolower($type->name) }}">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center space-x-2">
                                <div class="w-6 h-6 bg-primary/10 dark:bg-primary/20 rounded-lg flex items-center justify-center">
                                    <span class="text-xs font-bold text-primary dark:text-secondary">#</span>
                                </div>
                                <span class="text-sm font-mono text-gray-600 dark:text-slate-300">{{ $type->id }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-gradient-to-br from-primary/10 to-secondary/10 dark:from-primary/20 dark:to-secondary/20 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-microchip text-primary dark:text-secondary text-sm"></i>
                                </div>
                                <span class="font-medium text-gray-800 dark:text-slate-100">{{ $type->name }}</span>
                            </div>
                        </td>
                        {{-- <td class="px-6 py-4 whitespace-nowrap">
                            @if($type->componentCategory?->name === 'main')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-purple-100 dark:bg-purple-950/60 text-purple-800 dark:text-purple-300">
                                    <i class="fas fa-cog mr-1 text-xs"></i>
                                    Main
                                </span>
                            @elseif($type->componentCategory?->name === 'support')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 dark:bg-slate-700 text-gray-800 dark:text-slate-200">
                                    <i class="fas fa-tools mr-1 text-xs"></i>
                                    Support
                                </span>
                            @else
                                <span class="text-sm text-gray-500 dark:text-slate-400">-</span>
                            @endif
                        </td> --}}
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300">
                                <i class="fas fa-microchip mr-1 text-xs"></i>
                                {{ $type->devices->count() }} Perangkat
                            </span>
                        </td>
                        {{-- <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-slate-400">
                            {{ $type->created_at->translatedFormat('d M Y') }}
                        </td> --}}
                        {{-- <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center space-x-2">
                                @if($type->devices->count() == 0)
                                <a href="{{ route('iot.admin.iot_types.edit', $type) }}" 
                                   class="inline-flex items-center px-3 py-1.5 bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors text-sm">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </a>
                                @else
                                <button type="button" 
                                        class="inline-flex items-center px-3 py-1.5 bg-gray-100 dark:bg-slate-700/50 text-gray-400 dark:text-slate-500 rounded-lg cursor-not-allowed text-sm"
                                        disabled
                                        title="Tidak dapat diubah karena sedang digunakan oleh perangkat.">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </button>
                                @endif
                                @if($type->devices->count() == 0)
                                <form method="POST" action="{{ route('iot.admin.iot_types.destroy', $type) }}" 
                                      class="inline" 
                                      onsubmit="return confirm('Yakin ingin menghapus tipe {{ $type->name }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-red-50 dark:bg-rose-900/30 text-red-700 dark:text-rose-300 rounded-lg hover:bg-red-100 dark:hover:bg-rose-900/50 transition-colors text-sm">
                                        <i class="fas fa-trash mr-1"></i> Hapus
                                    </button>
                                </form>
                                @else
                                <button type="button" 
                                        class="inline-flex items-center px-3 py-1.5 bg-gray-100 dark:bg-slate-700/50 text-gray-400 dark:text-slate-500 rounded-lg cursor-not-allowed text-sm"
                                        title="Tidak dapat dihapus karena memiliki {{ $type->devices->count() }} device terdaftar">
                                    <i class="fas fa-trash mr-1"></i> Hapus
                                </button>
                                @endif
                            </div>
                        </td> --}}
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-slate-700/60 rounded-full flex items-center justify-center mb-3">
                                    <i class="fas fa-tags text-2xl text-gray-400 dark:text-slate-500"></i>
                                </div>
                                <p class="text-gray-500 dark:text-slate-400 font-medium">Belum ada tipe IoT</p>
                                <p class="text-sm text-gray-400 dark:text-slate-500 mt-1">Silakan tambahkan tipe IoT baru</p>
                                <a href="{{ route('iot.admin.iot_types.create') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-primary text-white rounded-lg hover:bg-opacity-90">
                                    <i class="fas fa-plus mr-2"></i> Tambah Tipe IoT
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Card View for Mobile -->
        <div class="md:hidden divide-y divide-gray-100 dark:divide-slate-700/60">
            @forelse($iotTypes as $type)
            <div class="p-4 hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors type-card border-b border-gray-100 dark:border-slate-700/60" data-name="{{ strtolower($type->name) }}">
                <div class="flex items-start justify-between mb-3">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-primary/10 to-secondary/10 dark:from-primary/20 dark:to-secondary/20 rounded-xl flex items-center justify-center">
                            <i class="fas fa-microchip text-primary dark:text-secondary"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-800 dark:text-slate-100">{{ $type->name }}</h3>
                            <div class="flex items-center space-x-2 mt-1">
                                <span class="text-xs text-gray-500 dark:text-slate-400">ID: #{{ $type->id }}</span>
                                <span class="text-xs text-gray-300 dark:text-slate-600">|</span>
                                @if($type->componentCategory?->name === 'main')
                                    <span class="text-xs font-semibold text-purple-600 dark:text-purple-400">Main</span>
                                @elseif($type->componentCategory?->name === 'support')
                                    <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Support</span>
                                @else
                                    <span class="text-xs text-gray-400 dark:text-slate-500">-</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <span class="px-2 py-1 rounded-full text-xs font-medium bg-blue-100 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300">
                        {{ $type->devices->count() }} Perangkat
                    </span>
                </div>
                
                <div class="text-xs text-gray-500 dark:text-slate-400 mb-3">
                    <i class="far fa-calendar-alt mr-1"></i> Dibuat: {{ $type->created_at->translatedFormat('d M Y') }}
                </div>
                
                <div class="flex space-x-2 pt-2">
                    @if($type->devices->count() == 0)
                    <a href="{{ route('iot.admin.iot_types.edit', $type) }}" 
                       class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 transition-colors text-sm">
                        <i class="fas fa-edit mr-1"></i> Edit
                    </a>
                    @else
                    <button type="button" 
                            class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-gray-100 text-gray-400 rounded-lg cursor-not-allowed text-sm"
                            disabled
                            title="Tidak dapat diubah karena sedang digunakan oleh perangkat.">
                        <i class="fas fa-edit mr-1"></i> Edit
                    </button>
                    @endif
                    @if($type->devices->count() == 0)
                    <form method="POST" action="{{ route('iot.admin.iot_types.destroy', $type) }}" class="flex-1">
                        @csrf @method('DELETE')
                        <button type="submit" class="w-full inline-flex items-center justify-center px-3 py-2 bg-red-50 text-red-700 rounded-lg hover:bg-red-100 transition-colors text-sm" onclick="return confirm('Yakin ingin menghapus tipe {{ $type->name }}?')">
                            <i class="fas fa-trash mr-1"></i> Hapus
                        </button>
                    </form>
                    @else
                    <button type="button" 
                            class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-gray-100 text-gray-400 rounded-lg cursor-not-allowed text-sm"
                            title="Tidak dapat dihapus karena memiliki {{ $type->devices->count() }} device">
                        <i class="fas fa-trash mr-1"></i> Hapus
                    </button>
                    @endif
                </div>
            </div>
            @empty
            <div class="p-8 text-center">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-tags text-2xl text-gray-400"></i>
                </div>
                <p class="text-gray-500 font-medium">Belum ada tipe IoT</p>
                <p class="text-sm text-gray-400 mt-1">Silakan tambahkan tipe IoT baru</p>
                <a href="{{ route('iot.admin.iot_types.create') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-primary text-white rounded-lg hover:bg-opacity-90">
                    <i class="fas fa-plus mr-2"></i> Tambah Tipe IoT
                </a>
            </div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Search functionality
    const searchInput = document.getElementById('search-type');
    const typeRows = document.querySelectorAll('.type-row');
    const typeCards = document.querySelectorAll('.type-card');

    function filterTypes() {
        const searchTerm = searchInput?.value.toLowerCase() || '';
        
        // Filter table rows (desktop)
        typeRows.forEach(row => {
            const typeName = row.getAttribute('data-name');
            if (typeName.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
        
        // Filter cards (mobile)
        typeCards.forEach(card => {
            const typeName = card.getAttribute('data-name');
            if (typeName.includes(searchTerm)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }

    if (searchInput) searchInput.addEventListener('keyup', filterTypes);
</script>
@endpush
@endsection