@extends('iot.admin.layouts.app')

@section('title', 'Operasi & Threshold')
@section('header', 'Manajemen Operasi & Threshold')

@section('content')
<div class="space-y-6">
    <!-- Flash Messages -->
    @if(session('success'))
        <div class="p-4 bg-emerald-50 dark:bg-emerald-950/40 border-l-4 border-emerald-500 rounded-r-xl flex items-center justify-between text-emerald-800 dark:text-emerald-300 shadow-sm animate-fade-in">
            <div class="flex items-center space-x-3">
                <i class="fas fa-check-circle text-lg text-emerald-500"></i>
                <span class="font-medium text-sm">{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 bg-rose-50 dark:bg-rose-950/40 border-l-4 border-rose-500 rounded-r-xl flex items-center justify-between text-rose-800 dark:text-rose-300 shadow-sm animate-fade-in">
            <div class="flex items-center space-x-3">
                <i class="fas fa-exclamation-circle text-lg text-rose-500"></i>
                <span class="font-medium text-sm">{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-300">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 bg-rose-50 dark:bg-rose-950/40 border-l-4 border-rose-500 rounded-r-xl text-rose-800 dark:text-rose-300 shadow-sm space-y-1">
            <div class="flex items-center space-x-2 font-semibold">
                <i class="fas fa-exclamation-triangle text-rose-500"></i>
                <span>Terdapat kesalahan pengisian:</span>
            </div>
            <ul class="list-disc list-inside text-sm pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header Stats (2 Cards: Agitator & Blower) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <!-- Threshold Agitator Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-blue-500/5 dark:bg-blue-500/10 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-1">Threshold Agitator</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-blue-700 dark:text-blue-400">
                        @if($agitatorThreshold)
                            {{ $agitatorThreshold->operationType->symbol ?? '' }} {{ $agitatorThreshold->threshold_value }}
                        @else
                            <span class="text-sm text-gray-400 dark:text-slate-500 font-normal">Belum Diatur</span>
                        @endif
                    </h3>
                    <span class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 dark:text-blue-400 mt-1">
                        <i class="fas fa-fan text-[10px]"></i> Pengaduk
                    </span>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-fan"></i>
                </div>
            </div>
        </div>

        <!-- Threshold Blower Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100/80 dark:border-slate-700/60 shadow-sm hover:shadow-md transition-all duration-300 relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 w-20 h-20 sm:w-24 sm:h-24 bg-amber-500/5 dark:bg-amber-500/10 rounded-full blur-xl group-hover:bg-amber-500/10 transition-all"></div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 mb-1">Threshold Blower</p>
                    <h3 class="text-xl sm:text-2xl font-bold text-amber-700 dark:text-amber-400">
                        @if($blowerThreshold)
                            {{ $blowerThreshold->operationType->symbol ?? '' }} {{ $blowerThreshold->threshold_value }}
                        @else
                            <span class="text-sm text-gray-400 dark:text-slate-500 font-normal">Belum Diatur</span>
                        @endif
                    </h3>
                    <span class="inline-flex items-center gap-1 text-xs font-medium text-amber-600 dark:text-amber-400 mt-1">
                        <i class="fas fa-wind text-[10px]"></i> Kipas Udara
                    </span>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xl shadow-sm group-hover:scale-110 transition-transform shrink-0">
                    <i class="fas fa-wind"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Threshold Configurations Section (Agitator Left, Blower Right) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Left: Card Agitator Threshold -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 p-6 space-y-4">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-700/60">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-xl flex items-center justify-center">
                        <i class="fas fa-fan text-lg"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800 dark:text-slate-100 text-sm">Agitator Threshold</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Konfigurasi tunggal untuk pengaduk</p>
                    </div>
                </div>
                {{-- <span class="px-2.5 py-1 text-[10px] font-semibold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 rounded-full border border-blue-200 dark:border-blue-800/60">Single Data</span> --}}
            </div>

            <form action="{{ route('iot.admin.agitator_thresholds.update') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-200 uppercase tracking-wider mb-2">Tipe Operasi (ID 1 - 4)</label>
                    <select name="operation_type_id" required 
                            class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all font-medium">
                        <option value="" disabled {{ !$agitatorThreshold ? 'selected' : '' }}>-- Pilih Operasi --</option>
                        @foreach($thresholdOperationTypes as $op)
                            <option value="{{ $op->id }}" {{ ($agitatorThreshold && $agitatorThreshold->operation_type_id == $op->id) ? 'selected' : '' }}>
                                #{{ $op->id }} - {{ $op->name }} ({{ $op->symbol }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-blue-600 dark:text-blue-400 mt-1.5 flex items-center gap-1">
                        <i class="fas fa-info-circle"></i> Khusus operasi pembanding threshold (ID 1-4: <strong>&gt;, &lt;, &gt;=, &lt;=</strong>).
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-200 uppercase tracking-wider mb-2">Nilai Threshold (Value)</label>
                    <input type="number" step="any" name="threshold_value" required 
                           value="{{ $agitatorThreshold ? $agitatorThreshold->threshold_value : '' }}"
                           placeholder="Contoh: 50.5" 
                           class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                </div>

                <button type="submit" 
                        class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-semibold text-xs shadow-md transition-all duration-200 flex items-center justify-center space-x-2">
                    <i class="fas fa-save"></i>
                    <span>Simpan Threshold Agitator</span>
                </button>
            </form>
        </div>

        <!-- Right: Card Blower Threshold -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 p-6 space-y-4">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-700/60">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 rounded-xl flex items-center justify-center">
                        <i class="fas fa-wind text-lg"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800 dark:text-slate-100 text-sm">Blower Threshold</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Konfigurasi tunggal untuk kipas blower</p>
                    </div>
                </div>
                {{-- <span class="px-2.5 py-1 text-[10px] font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 rounded-full border border-amber-200 dark:border-amber-800/60">Single Data</span> --}}
            </div>

            <form action="{{ route('iot.admin.blower_thresholds.update') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-200 uppercase tracking-wider mb-2">Tipe Operasi (ID 1 - 4)</label>
                    <select name="operation_type_id" required 
                            class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all font-medium">
                        <option value="" disabled {{ !$blowerThreshold ? 'selected' : '' }}>-- Pilih Operasi --</option>
                        @foreach($thresholdOperationTypes as $op)
                            <option value="{{ $op->id }}" {{ ($blowerThreshold && $blowerThreshold->operation_type_id == $op->id) ? 'selected' : '' }}>
                                #{{ $op->id }} - {{ $op->name }} ({{ $op->symbol }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-1.5 flex items-center gap-1">
                        <i class="fas fa-info-circle"></i> Khusus operasi pembanding threshold (ID 1-4: <strong>&gt;, &lt;, &gt;=, &lt;=</strong>).
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-200 uppercase tracking-wider mb-2">Nilai Threshold (Value)</label>
                    <input type="number" step="any" name="threshold_value" required 
                           value="{{ $blowerThreshold ? $blowerThreshold->threshold_value : '' }}"
                           placeholder="Contoh: 60.0" 
                           class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                </div>

                <button type="submit" 
                        class="w-full py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-semibold text-xs shadow-md transition-all duration-200 flex items-center justify-center space-x-2">
                    <i class="fas fa-save"></i>
                    <span>Simpan Threshold Blower</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Bottom: Operasi Perhitungan Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700/60 overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-gradient-to-r from-slate-50/50 via-white to-white dark:from-slate-800/80 dark:via-slate-800 dark:to-slate-800">
            <div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-slate-100">Daftar Operasi Perhitungan</h2>
                <p class="text-sm text-gray-500 dark:text-slate-400 mt-0.5">Kelola tipe operasi matematika / logika</p>
            </div>
            {{-- <button onclick="openCreateOperationModal()" 
                    class="inline-flex items-center px-4 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg transition-all duration-200 transform hover:scale-105 text-xs font-semibold">
                <i class="fas fa-plus mr-2"></i>
                <span>Tambah Operasi</span>
            </button> --}}
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 dark:divide-slate-700/60">
                <thead class="bg-gray-50 dark:bg-slate-800/90 border-b border-gray-100 dark:border-slate-700/60">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Nama Operasi</th>
                        <th class="px-6 py-3.5 text-center text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Simbol</th>
                        <th class="px-6 py-3.5 text-center text-xs font-semibold text-gray-600 dark:text-slate-300 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800">
                    @forelse($operationTypes as $op)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors border-b border-gray-100 dark:border-slate-700/60">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-mono font-medium text-gray-600 dark:text-slate-300">#{{ $op->id }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-800 dark:text-slate-100 font-bold">
                                <span>{{ $op->name }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center justify-center px-3 py-1 bg-primary/10 dark:bg-primary/20 text-primary dark:text-secondary font-mono font-bold text-sm rounded-xl border border-primary/20 dark:border-sky-500/30">
                                    {{ $op->symbol }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                <div class="flex items-center justify-center space-x-2">
                                    <button onclick="openEditOperationModal({{ json_encode($op) }})" 
                                            class="p-2 text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition-colors"
                                            title="Edit Operasi">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="{{ route('iot.admin.operation_types.destroy', $op->id) }}" 
                                          method="POST" 
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus operasi ini?')"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="p-2 text-red-600 dark:text-rose-400 hover:bg-red-50 dark:hover:bg-rose-900/30 rounded-lg transition-colors"
                                                title="Hapus Operasi">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-gray-400 dark:text-slate-500">
                                <i class="fas fa-calculator text-4xl mb-3 block opacity-30"></i>
                                <span class="font-medium">Belum ada data operasi perhitungan</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Operation Type Modal -->
<div id="createOperationModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeCreateOperationModal()"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl shadow-xl overflow-hidden transform transition-all border border-gray-100 dark:border-slate-700">
            <div class="px-6 py-4 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white flex items-center justify-between">
                <h3 class="font-bold text-base flex items-center space-x-2">
                    <i class="fas fa-plus-circle"></i>
                    <span>Tambah Tipe Operasi</span>
                </h3>
                <button onclick="closeCreateOperationModal()" class="text-white/70 hover:text-white transition-colors">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            
            <form action="{{ route('iot.admin.operation_types.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-200 uppercase tracking-wider mb-2">Nama Operasi</label>
                    <input type="text" name="name" required placeholder="Contoh: Lebih Dari" 
                           class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-200 uppercase tracking-wider mb-2">Simbol Operasi</label>
                    <input type="text" name="symbol" required placeholder="Contoh: >" 
                           class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all font-mono">
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                    <button type="button" onclick="closeCreateOperationModal()" 
                            class="px-4 py-2.5 text-gray-700 dark:text-slate-200 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 rounded-xl font-semibold text-xs transition-colors">
                        Batal
                    </button>
                    <button type="submit" 
                            class="px-5 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl font-semibold text-xs shadow-md transition-colors">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Operation Type Modal -->
<div id="editOperationModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeEditOperationModal()"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl shadow-xl overflow-hidden transform transition-all border border-gray-100 dark:border-slate-700">
            <div class="px-6 py-4 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white flex items-center justify-between">
                <h3 class="font-bold text-base flex items-center space-x-2">
                    <i class="fas fa-edit"></i>
                    <span>Edit Tipe Operasi</span>
                </h3>
                <button onclick="closeEditOperationModal()" class="text-white/70 hover:text-white transition-colors">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            
            <form id="editOperationForm" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-200 uppercase tracking-wider mb-2">Nama Operasi</label>
                    <input type="text" id="edit_name" name="name" required 
                           class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-200 uppercase tracking-wider mb-2">Simbol Operasi</label>
                    <input type="text" id="edit_symbol" name="symbol" required 
                           class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all font-mono">
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                    <button type="button" onclick="closeEditOperationModal()" 
                            class="px-4 py-2.5 text-gray-700 dark:text-slate-200 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 rounded-xl font-semibold text-xs transition-colors">
                        Batal
                    </button>
                    <button type="submit" 
                            class="px-5 py-2.5 bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl font-semibold text-xs shadow-md transition-colors">
                        Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openCreateOperationModal() {
        document.getElementById('createOperationModal').classList.remove('hidden');
    }

    function closeCreateOperationModal() {
        document.getElementById('createOperationModal').classList.add('hidden');
    }

    function openEditOperationModal(operation) {
        const form = document.getElementById('editOperationForm');
        form.action = `/admin/operation-types/${operation.id}`;
        document.getElementById('edit_name').value = operation.name;
        document.getElementById('edit_symbol').value = operation.symbol;
        document.getElementById('editOperationModal').classList.remove('hidden');
    }

    function closeEditOperationModal() {
        document.getElementById('editOperationModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
