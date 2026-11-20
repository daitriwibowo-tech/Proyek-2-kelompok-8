@extends('iot.admin.layouts.app')
@section('title', 'IoT Partner Assignments')
@section('header', 'Kepemilikan Device')

@section('content')
<div class="space-y-6">
    <!-- Header Section with Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total Assignments Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group col-span-2 sm:col-span-1 lg:col-span-1">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-primary/5 dark:bg-primary/10 rounded-full blur-xl group-hover:bg-primary/10 transition-all"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-1">Total Assignments</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-slate-100">{{ $assignments->total() }}</h3>
                    <span class="inline-flex items-center gap-1 text-xs font-medium text-primary dark:text-secondary mt-1">
                        <i class="fas fa-handshake text-[10px]"></i> Penugasan Perangkat
                    </span>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-primary/10 dark:bg-primary/20 text-primary dark:text-secondary flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform">
                    <i class="fas fa-handshake"></i>
                </div>
            </div>
        </div>

        <!-- Active Devices Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-emerald-500/5 dark:bg-emerald-500/10 rounded-full blur-xl group-hover:bg-emerald-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5 sm:mb-1">Device ONLINE</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-emerald-700 dark:text-emerald-400">{{ $assignments->where('status', 'online')->count() }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-emerald-600 dark:text-emerald-400 mt-0.5 sm:mt-1">
                        <i class="fas fa-power-off text-[9px] sm:text-[10px]"></i> Aktif
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-power-off"></i>
                </div>
            </div>
        </div>

        <!-- Inactive Devices Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-slate-500/5 dark:bg-slate-500/10 rounded-full blur-xl group-hover:bg-slate-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5 sm:mb-1">Device OFFLINE</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-gray-700 dark:text-slate-300">{{ $assignments->where('status', 'offline')->count() }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-gray-500 dark:text-slate-400 mt-0.5 sm:mt-1">
                        <i class="fas fa-power-off text-[9px] sm:text-[10px]"></i> Nonaktif
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-gray-100 dark:bg-slate-700 text-gray-500 dark:text-slate-400 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-power-off"></i>
                </div>
            </div>
        </div>

        <!-- Installed Devices Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-blue-500/5 dark:bg-blue-500/10 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5 sm:mb-1">Terpair</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-blue-700 dark:text-blue-400">{{ $assignments->filter(function($item) { return $item->devicePairing; })->count() }}</h3>
                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-blue-600 dark:text-blue-400 mt-0.5 sm:mt-1">
                        <i class="fas fa-microchip text-[9px] sm:text-[10px]"></i> Dipasang
                    </span>
                </div>
                <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-microchip"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700/60 overflow-hidden">
        <!-- Card Header with Actions -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-gradient-to-r from-slate-50/50 via-white to-white dark:from-slate-800/80 dark:via-slate-800 dark:to-slate-800">
            <div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-slate-100">Daftar Kepemilikan Device</h2>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Kelola assignment device ke client</p>
            </div>
            <a href="{{ route('iot.admin.iot_partners.create') }}" 
               class="inline-flex items-center px-4 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg transition-all duration-200 transform hover:scale-105">
                <i class="fas fa-handshake mr-2"></i>
                <span>Assign Device ke Client</span>
            </a>
        </div>

        <!-- Alert Messages -->
        @if(session('success'))
        <div class="mx-6 mt-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-800 dark:text-emerald-300 p-4 rounded-xl flex items-start space-x-3">
            <i class="fas fa-check-circle mt-0.5 text-emerald-500"></i>
            <div class="flex-1 text-sm font-medium">{{ session('success') }}</div>
            <button onclick="this.parentElement.remove()" class="text-emerald-700 dark:text-emerald-300">
                <i class="fas fa-times"></i>
            </button>
        </div>
        @endif

        @if(session('error'))
        <div class="mx-6 mt-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-800 dark:text-rose-300 p-4 rounded-xl flex items-start space-x-3">
            <i class="fas fa-exclamation-circle mt-0.5 text-rose-500"></i>
            <div class="flex-1 text-sm font-medium">{{ session('error') }}</div>
            <button onclick="this.parentElement.remove()" class="text-rose-700 dark:text-rose-300">
                <i class="fas fa-times"></i>
            </button>
        </div>
        @endif

        <!-- Search and Filter Bar -->
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 bg-slate-50/40 dark:bg-slate-800/50">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1 relative">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-slate-500 text-sm"></i>
                    <input type="text" 
                           id="search-assignment" 
                           placeholder="Cari client atau device..." 
                           class="w-full pl-9 pr-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-gray-900 dark:text-slate-100 placeholder:text-gray-400 dark:placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                </div>
                <select id="filter-status" class="px-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    <option value="">Semua Status</option>
                    <option value="on">ON (Aktif)</option>
                    <option value="off">OFF (Nonaktif)</option>
                </select>
                <select id="filter-pairing" class="px-4 py-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    <option value="">Semua Instalasi</option>
                    <option value="paired">Sudah Terpair</option>
                    <option value="not-paired">Belum Terpair</option>
                </select>
            </div>
        </div>

        <!-- Table for Desktop -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 dark:divide-slate-700/60">
                <thead class="bg-gray-50 dark:bg-slate-800/90 border-b border-gray-100 dark:border-slate-700/60">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Client</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Device</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Tipe</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Lokasi Instalasi</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800" id="assignment-table-body">
                    @forelse($assignments as $assignment)
                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors assignment-row border-b border-gray-100 dark:border-slate-700/60" 
                        data-client="{{ strtolower($assignment->client->user->name) }}"
                        data-device="{{ strtolower($assignment->iotDevice->device_name) }}"
                        data-status="{{ $assignment->status }}"
                        data-has-pairing="{{ $assignment->devicePairing ? 'paired' : 'not-paired' }}">
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-primary/10 to-secondary/10 dark:from-indigo-950/60 dark:to-sky-950/60 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-user text-primary dark:text-secondary text-sm"></i>
                                </div>
                                <div>
                                    <p class="font-bold text-gray-800 dark:text-slate-100 text-sm">{{ $assignment->client->user->name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-slate-400">{{ $assignment->client->rmu_name }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-microchip text-gray-400 dark:text-slate-500 text-sm"></i>
                                <span class="text-sm font-semibold text-gray-800 dark:text-slate-200">{{ $assignment->iotDevice->device_name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-sm text-gray-600 dark:text-slate-300 font-medium">{{ $assignment->iotDevice->iotType->name }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @if($assignment->status == 'online')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300">
                                        <i class="fas fa-circle text-[6px] mr-1 text-emerald-500"></i> ONLINE
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-slate-300">
                                        <i class="fas fa-circle text-[6px] mr-1 text-gray-400 dark:text-slate-500"></i> OFFLINE
                                    </span>
                                @endif

                                @if($assignment->is_active)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300">Aktif</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300">Nonaktif</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @if($assignment->devicePairing)
                                <div class="flex items-center space-x-2">
                                    <i class="fas fa-map-marker-alt text-blue-500 text-sm"></i>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-800 dark:text-slate-200">{{ $assignment->devicePairing->bedDryer->warehouse->name ?? '-' }}</p>
                                        <p class="text-xs text-gray-500 dark:text-slate-400 font-mono">Bed Dryer #{{ $assignment->devicePairing->bed_dryer_id ?? '-' }}</p>
                                    </div>
                                </div>
                            @else
                                <span class="text-xs text-gray-400 dark:text-slate-500 italic">
                                    <i class="fas fa-clock mr-1"></i> Belum dipair
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <form method="POST" action="{{ route('iot.admin.iot_partners.destroy', $assignment) }}" 
                                  class="inline" 
                                  onsubmit="return confirm('Yakin ingin menghapus kepemilikan device {{ $assignment->iotDevice->device_name }} dari {{ $assignment->client->user->name }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 rounded-xl hover:bg-rose-100 dark:hover:bg-rose-900/80 transition-colors text-xs font-semibold">
                                    <i class="fas fa-trash-alt mr-1.5 text-[11px]"></i> Hapus Kepemilikan
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-slate-700/60 rounded-full flex items-center justify-center mb-3">
                                    <i class="fas fa-handshake text-2xl text-gray-400 dark:text-slate-500"></i>
                                </div>
                                <p class="text-gray-500 dark:text-slate-400 font-medium">Belum ada kepemilikan device</p>
                                <p class="text-sm text-gray-400 dark:text-slate-500 mt-1">Silakan assign device ke client terlebih dahulu</p>
                                <a href="{{ route('iot.admin.iot_partners.create') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-primary text-white rounded-xl hover:bg-opacity-90 text-sm font-semibold">
                                    <i class="fas fa-plus mr-2"></i> Assign Device
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Card View for Mobile & Tablet -->
        <div class="lg:hidden divide-y divide-gray-100 dark:divide-slate-700/60">
            @forelse($assignments as $assignment)
            <div class="p-4 hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors assignment-card border-b border-gray-100 dark:border-slate-700/60" 
                 data-client="{{ strtolower($assignment->client->user->name) }}"
                 data-device="{{ strtolower($assignment->iotDevice->device_name) }}"
                 data-status="{{ $assignment->status }}"
                 data-has-pairing="{{ $assignment->devicePairing ? 'paired' : 'not-paired' }}">
                
                <!-- Header -->
                <div class="flex items-start justify-between mb-3">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-primary/10 to-secondary/10 dark:from-indigo-950/60 dark:to-sky-950/60 rounded-xl flex items-center justify-center">
                            <i class="fas fa-user text-primary dark:text-secondary"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-800 dark:text-slate-100 text-sm">{{ $assignment->client->user->name }}</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">{{ $assignment->client->rmu_name }}</p>
                        </div>
                    </div>
                    @if($assignment->status == 'online')
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300">ONLINE</span>
                    @else
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-slate-300">OFFLINE</span>
                    @endif
                </div>
                
                <!-- Device Info -->
                <div class="space-y-2 text-sm mb-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Device:</span>
                        <span class="text-sm font-bold text-gray-800 dark:text-slate-100">{{ $assignment->iotDevice->device_name }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Tipe:</span>
                        <span class="text-sm font-medium text-gray-700 dark:text-slate-300">{{ $assignment->iotDevice->iotType->name }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Instalasi:</span>
                        @if($assignment->devicePairing)
                            <span class="text-sm font-medium text-gray-800 dark:text-slate-200 text-right">
                                {{ $assignment->devicePairing->bedDryer->warehouse->name ?? '-' }}<br>
                                <span class="text-xs text-gray-400 dark:text-slate-400 font-mono">Bed Dryer #{{ $assignment->devicePairing->bed_dryer_id ?? '-' }}</span>
                            </span>
                        @else
                            <span class="text-xs text-gray-400 dark:text-slate-500 italic">Belum dipair</span>
                        @endif
                    </div>
                </div>
                
                <!-- Action Button -->
                <div class="pt-3 border-t border-gray-100 dark:border-slate-700/60">
                    <form method="POST" action="{{ route('iot.admin.iot_partners.destroy', $assignment) }}" 
                          onsubmit="return confirm('Yakin ingin menghapus kepemilikan device {{ $assignment->iotDevice->device_name }} dari {{ $assignment->client->user->name }}?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="w-full inline-flex items-center justify-center px-3 py-2 bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 rounded-xl hover:bg-rose-100 dark:hover:bg-rose-900/80 transition-colors text-xs font-semibold">
                            <i class="fas fa-trash-alt mr-1.5"></i> Hapus Kepemilikan
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="p-8 text-center">
                <div class="w-16 h-16 bg-gray-100 dark:bg-slate-700/60 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-handshake text-2xl text-gray-400 dark:text-slate-500"></i>
                </div>
                <p class="text-gray-500 dark:text-slate-400 font-medium">Belum ada kepemilikan device</p>
                <p class="text-sm text-gray-400 dark:text-slate-500 mt-1">Silakan assign device ke client terlebih dahulu</p>
                <a href="{{ route('iot.admin.iot_partners.create') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-primary text-white rounded-xl text-sm font-semibold">
                    <i class="fas fa-plus mr-2"></i> Assign Device
                </a>
            </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($assignments->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/60 bg-slate-50/30 dark:bg-slate-800/50">
            {{ $assignments->links() }}
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    // Search and Filter functionality
    const searchInput = document.getElementById('search-assignment');
    const filterStatus = document.getElementById('filter-status');
    const filterInstallation = document.getElementById('filter-pairing');
    const assignmentRows = document.querySelectorAll('.assignment-row');
    const assignmentCards = document.querySelectorAll('.assignment-card');

    function filterAssignments() {
        const searchTerm = searchInput?.value.toLowerCase() || '';
        const statusFilter = filterStatus?.value || '';
        const pairingFilter = filterInstallation?.value || '';
        
        assignmentRows.forEach(row => {
            const clientName = row.getAttribute('data-client');
            const deviceName = row.getAttribute('data-device');
            const assignmentStatus = row.getAttribute('data-status');
            const hasInstallation = row.getAttribute('data-has-pairing');
            
            const matchesSearch = clientName.includes(searchTerm) || deviceName.includes(searchTerm);
            const matchesStatus = !statusFilter || assignmentStatus === statusFilter;
            const matchesInstallation = !pairingFilter || hasInstallation === pairingFilter;
            
            if (matchesSearch && matchesStatus && matchesInstallation) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
        
        assignmentCards.forEach(card => {
            const clientName = card.getAttribute('data-client');
            const deviceName = card.getAttribute('data-device');
            const assignmentStatus = card.getAttribute('data-status');
            const hasInstallation = card.getAttribute('data-has-pairing');
            
            const matchesSearch = clientName.includes(searchTerm) || deviceName.includes(searchTerm);
            const matchesStatus = !statusFilter || assignmentStatus === statusFilter;
            const matchesInstallation = !pairingFilter || hasInstallation === pairingFilter;
            
            if (matchesSearch && matchesStatus && matchesInstallation) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }

    if (searchInput) searchInput.addEventListener('keyup', filterAssignments);
    if (filterStatus) filterStatus.addEventListener('change', filterAssignments);
    if (filterInstallation) filterInstallation.addEventListener('change', filterAssignments);
</script>
@endpush
@endsection