@extends('iot.admin.layouts.app')

@section('title', 'Saldo Token')
@section('header', 'Manajemen Token Klien')

@section('content')
    <div class="space-y-6">
        <!-- Header Stats -->
        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            <!-- Total Klien Card (Full width on mobile) -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group col-span-2 sm:col-span-1 lg:col-span-1">
                <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-primary/5 dark:bg-primary/10 rounded-full blur-xl group-hover:bg-primary/10 transition-all"></div>
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-1">Total Klien</p>
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-slate-100">{{ $clients->total() }}</h3>
                        <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400 mt-1">
                            <i class="fas fa-check-circle text-[10px]"></i> Instansi RMU
                        </span>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-primary/10 dark:bg-primary/20 text-primary dark:text-secondary flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>

            <!-- Total Token Tersedia Card -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
                <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-emerald-500/5 dark:bg-emerald-500/10 rounded-full blur-xl group-hover:bg-emerald-500/10 transition-all"></div>
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5 sm:mb-1">Token Tersedia</p>
                        <h3 class="text-xl sm:text-2xl font-bold text-emerald-700 dark:text-emerald-400">
                            {{ number_format($clients->sum(function ($c) {return $c->tokenBalance->balance ?? 0;})) }}
                        </h3>
                        <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-emerald-600 dark:text-emerald-400 mt-0.5 sm:mt-1">
                            <i class="fas fa-coins text-[9px] sm:text-[10px]"></i> Total Saldo
                        </span>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
            </div>

            <!-- Rata-rata Token per Klien Card -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-3.5 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
                <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-blue-500/5 dark:bg-blue-500/10 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-0.5 sm:mb-1">Rata-rata Token</p>
                        <h3 class="text-xl sm:text-2xl font-bold text-blue-700 dark:text-blue-400">
                            {{ number_format($clients->avg(function ($c) {return $c->tokenBalance->balance ?? 0;}),0) }}
                        </h3>
                        <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium text-blue-600 dark:text-blue-400 mt-0.5 sm:mt-1">
                            <i class="fas fa-chart-line text-[9px] sm:text-[10px]"></i> Per Klien
                        </span>
                    </div>
                    <div class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center text-base sm:text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700/60 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-gradient-to-r from-slate-50/50 via-white to-white dark:from-slate-800/80 dark:via-slate-800 dark:to-slate-800">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-slate-100">Daftar Klien</h2>
                    <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Kelola saldo token untuk setiap klien</p>
                </div>
                <button onclick="openBulkModal()"
                    class="inline-flex items-center px-4 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg transition-all duration-200">
                    <i class="fas fa-layer-group mr-2"></i>
                    <span>Tambahkan Token Secara Massal</span>
                </button>
            </div>

            @if (session('success'))
                <div class="mx-6 mt-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-800 dark:text-emerald-300 p-4 rounded-xl flex items-start space-x-3">
                    <i class="fas fa-check-circle mt-0.5 text-emerald-500"></i>
                    <div class="flex-1 text-sm font-medium">{{ session('success') }}</div>
                </div>
            @endif

            @if (session('error'))
                <div class="mx-6 mt-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-800 dark:text-rose-300 p-4 rounded-xl flex items-start space-x-3">
                    <i class="fas fa-exclamation-circle mt-0.5 text-rose-500"></i>
                    <div class="flex-1 text-sm font-medium">{{ session('error') }}</div>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-slate-700/60">
                    <thead class="bg-gray-50 dark:bg-slate-800/90 border-b border-gray-100 dark:border-slate-700/60">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-slate-300 uppercase">
                                <input type="checkbox" id="select-all"
                                    class="rounded border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-primary focus:ring-primary">
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-slate-300 uppercase">Klien</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-slate-300 uppercase">RMU</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-slate-300 uppercase">Saldo Token</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-slate-300 uppercase">Jumlah Perangkat</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-slate-300 uppercase">Terakhir Diperbarui</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-slate-300 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-slate-700/60 bg-white dark:bg-slate-800">
                        @forelse($clients as $client)
                            <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors border-b border-gray-100 dark:border-slate-700/60">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <input type="checkbox"
                                        class="client-checkbox rounded border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-primary focus:ring-primary"
                                        value="{{ $client->id }}">
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-3">
                                        <div class="flex-shrink-0">
                                            @if ($client->user->profile_picture)
                                                <img src="{{ Storage::url($client->user->profile_picture) }}"
                                                    class="w-8 h-8 rounded-full object-cover">
                                            @else
                                                <div
                                                    class="w-8 h-8 rounded-full bg-primary/10 dark:bg-primary/20 flex items-center justify-center">
                                                    <i class="fas fa-user text-primary dark:text-secondary text-sm"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-800 dark:text-slate-100 text-sm">{{ $client->user->name }}</p>
                                            <p class="text-xs text-gray-500 dark:text-slate-400">{{ $client->user->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <p class="text-sm text-gray-800 dark:text-slate-200 font-medium">{{ $client->rmu_name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-slate-400">{{ $client->user->phone_number ?? '-' }}</p>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-2">
                                        <span
                                            class="text-xl font-bold {{ ($client->tokenBalance->balance ?? 0) > 0 ? 'text-green-600 dark:text-emerald-400' : 'text-gray-400 dark:text-slate-500' }}">
                                            {{ number_format($client->tokenBalance->balance ?? 0) }}
                                        </span>
                                        <span class="text-xs text-gray-500 dark:text-slate-400">token</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-secondary/20 dark:bg-indigo-950/60 text-primary dark:text-sky-300 border border-primary/20 dark:border-sky-500/30">
                                        {{ $client->iot_partners_count }} Perangkat
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-slate-400">
                                    {{ $client->tokenBalance ? $client->tokenBalance->last_updated->format('d M Y H:i') : '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <a href="{{ route('iot.admin.token-balances.show', $client) }}"
                                        class="inline-flex items-center px-3 py-1.5 bg-primary/10 dark:bg-primary/20 text-primary dark:text-secondary rounded-lg hover:bg-primary/20 dark:hover:bg-primary/30 transition-colors text-sm font-semibold">
                                        <i class="fas fa-coins mr-1"></i> Kelola Token
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-12 text-gray-500 dark:text-slate-400">
                                    <i class="fas fa-users text-4xl mb-2 text-gray-300 dark:text-slate-600"></i>
                                    <p class="font-medium">Belum ada client terdaftar</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/60 bg-slate-50/30 dark:bg-slate-800/50">
                {{ $clients->links() }}
            </div>
        </div>
    </div>

    <!-- Bulk Add Modal -->
    <div id="bulkModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeBulkModal()"></div>

            <div class="relative bg-white dark:bg-slate-800 rounded-2xl shadow-xl max-w-md w-full border border-gray-100 dark:border-slate-700 overflow-hidden">
                <div class="bg-gradient-to-r from-primary to-secondary dark:from-indigo-600 dark:to-indigo-800 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white">Bulk Add Token</h3>
                        <button onclick="closeBulkModal()" class="text-white/80 hover:text-white">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                </div>

                <form method="POST" action="{{ route('iot.admin.token-balances.bulk-add') }}" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="client_ids" id="selected-clients-input">

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-200 mb-1.5">Jumlah Token</label>
                        <input type="number" name="amount" required min="1"
                            class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-slate-100 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                        <p class="text-xs text-gray-400 dark:text-slate-400 mt-1">Token akan ditambahkan ke semua klien yang dipilih</p>
                    </div>

                    <div class="bg-gray-50 dark:bg-slate-700/40 rounded-xl p-3 border border-gray-100 dark:border-slate-700/60">
                        <p class="text-xs text-gray-600 dark:text-slate-300 font-semibold"><span id="selected-count" class="text-primary dark:text-secondary text-sm">0</span> Klien terpilih</p>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="submit"
                            class="flex-1 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white px-4 py-2.5 rounded-xl hover:shadow-lg transition text-sm font-semibold">
                            Tambahkan Token
                        </button>
                        <button type="button" onclick="closeBulkModal()"
                            class="flex-1 bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 px-4 py-2.5 rounded-xl hover:bg-gray-200 dark:hover:bg-slate-600 transition text-sm font-semibold">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // Select All functionality
            const selectAllCheckbox = document.getElementById('select-all');
            const clientCheckboxes = document.querySelectorAll('.client-checkbox');

            selectAllCheckbox?.addEventListener('change', function() {
                clientCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
            });

            let selectedClients = [];

            function openBulkModal() {
                selectedClients = [];
                clientCheckboxes.forEach(checkbox => {
                    if (checkbox.checked) {
                        selectedClients.push(checkbox.value);
                    }
                });

                if (selectedClients.length === 0) {
                    alert('Pilih minimal satu client terlebih dahulu');
                    return;
                }

                document.getElementById('selected-clients-input').value = JSON.stringify(selectedClients);
                document.getElementById('selected-count').textContent = selectedClients.length;
                document.getElementById('bulkModal').classList.remove('hidden');
            }

            function closeBulkModal() {
                document.getElementById('bulkModal').classList.add('hidden');
            }
        </script>
    @endpush
@endsection
