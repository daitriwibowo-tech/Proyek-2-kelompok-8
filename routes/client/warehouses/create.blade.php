@extends('iot.client.layouts.app')

@section('title', 'Tambah Gudang')
@section('header', 'Tambah Gudang Baru')

@section('content')
<div class="max-w-2xl mx-auto space-y-4 sm:space-y-5">
    <!-- Breadcrumb Navigation -->
    <div class="flex items-center space-x-2 text-xs sm:text-sm text-gray-500">
        <a href="{{ route('iot.client.warehouses.index') }}" class="hover:text-primary transition flex items-center gap-1 font-medium">
            <span class="material-symbols-outlined text-sm">warehouse</span> Gudang Saya
        </a>
        <span class="material-symbols-outlined text-xs text-gray-400">chevron_right</span>
        <span class="text-gray-900 font-semibold">Tambah Gudang Baru</span>
    </div>

    <!-- Main Form Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 overflow-hidden">
        <!-- Card Header Banner -->
        <div class="bg-gradient-to-r from-primary via-dark to-primary px-4 sm:px-6 py-4 sm:py-5 text-white relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-28 h-28 sm:w-32 sm:h-32 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center space-x-3 sm:space-x-4 relative z-10">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-white/15 backdrop-blur-md flex items-center justify-center text-white text-lg sm:text-xl shadow-inner shrink-0">
                    <span class="material-symbols-outlined text-2xl sm:text-3xl">warehouse</span>
                </div>
                <div>
                    <h2 class="text-lg sm:text-xl font-bold">Form Tambah Gudang Baru</h2>
                    <p class="text-white/80 text-xs mt-0.5">Buat unit gudang baru untuk mengelompokkan bed dryer</p>
                </div>
            </div>
        </div>

        <!-- Form Body -->
        <form method="POST" action="{{ route('iot.client.warehouses.store') }}" class="p-4 sm:p-6 space-y-5 sm:space-y-6">
            @csrf

            <!-- Pilihan Alamat (Wajib dipilih) -->
            <div class="space-y-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Pilih Lokasi Alamat <span class="text-rose-500">*</span>
                </label>

                @if($addresses->isEmpty())
                    <div class="bg-amber-50/90 rounded-2xl border border-amber-200 p-4">
                        <div class="flex items-start space-x-3">
                            <span class="material-symbols-outlined text-amber-600 text-lg shrink-0 mt-0.5">warning</span>
                            <div class="flex-1">
                                <p class="text-xs sm:text-sm font-bold text-amber-800">Belum Ada Alamat Terdaftar</p>
                                <p class="text-xs text-amber-700 mt-0.5">Anda harus menambahkan lokasi alamat terlebih dahulu sebelum dapat membuat unit gudang baru.</p>
                                <a href="{{ route('iot.client.addresses.create') }}" class="inline-flex items-center mt-3 text-xs font-semibold text-primary hover:underline gap-1">
                                    <span class="material-symbols-outlined text-xs">add</span> Tambah Alamat Sekarang
                                </a>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="grid gap-3 max-h-72 overflow-y-auto pr-1">
                        @foreach($addresses as $address)
                            <label class="relative flex cursor-pointer">
                                <input type="radio"
                                       name="address_id"
                                       value="{{ $address->id }}"
                                       {{ old('address_id', $address->is_default ? $address->id : '') == $address->id ? 'checked' : '' }}
                                       class="peer sr-only"
                                       required>
                                <div class="w-full p-3.5 sm:p-4 bg-white border-2 border-gray-200/80 rounded-2xl transition-all duration-200 peer-checked:border-primary peer-checked:bg-primary/5 hover:border-gray-300 cursor-pointer shadow-2xs">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-start space-x-3">
                                                <div class="w-9 h-9 sm:w-10 sm:h-10 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center shrink-0 border border-blue-100 mt-0.5">
                                                    <span class="material-symbols-outlined text-lg">location_on</span>
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <h3 class="font-bold text-gray-900 text-xs sm:text-sm truncate">{{ $address->label ?? 'Alamat' }}</h3>
                                                    </div>
                                                    <p class="text-xs text-gray-600 mt-1 leading-relaxed">{{ Str::limit($address->full_address, 75) }}</p>
                                                    
                                                    <!-- Detail Wilayah -->
                                                    <div class="flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-gray-500 mt-1.5">
                                                        @if($address->subdistrict_name)
                                                            <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">park</span> {{ $address->subdistrict_name }}</span>
                                                        @endif
                                                        @if($address->district_name)
                                                            <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">location_city</span> Kec. {{ $address->district_name }}</span>
                                                        @endif
                                                        @if($address->city_name)
                                                            <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">apartment</span> {{ $address->city_name }}</span>
                                                        @endif
                                                        @if($address->postal_code)
                                                            <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-gray-400 text-xs">markunread_mailbox</span> {{ $address->postal_code }}</span>
                                                        @endif
                                                    </div>

                                                    @if($address->warehouses->count() > 0)
                                                        <p class="text-[11px] font-medium text-primary mt-1 flex items-center gap-1">
                                                            <span class="material-symbols-outlined text-xs">warehouse</span> {{ $address->warehouses->count() }} gudang di lokasi ini
                                                        </p>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="shrink-0 pt-1">
                                            <div class="w-5 h-5 rounded-full border-2 border-gray-300 peer-checked:border-primary peer-checked:bg-primary transition-all flex items-center justify-center">
                                                <div class="w-2 h-2 rounded-full bg-white opacity-0 peer-checked:opacity-100"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <div class="mt-2 flex items-center justify-between">
                        <p class="text-[11px] text-gray-400">Pilih lokasi alamat tempat gudang ini berada.</p>
                        <a href="{{ route('iot.client.addresses.create') }}" class="text-xs font-semibold text-primary hover:underline inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs">add</span> Tambah Alamat Baru
                        </a>
                    </div>
                @endif

                @error('address_id')
                    <p class="text-xs text-rose-500 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Nama Gudang -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                    Nama Gudang <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 pointer-events-none">
                        <span class="material-symbols-outlined text-sm">label</span>
                    </span>
                    <input type="text"
                           name="name"
                           id="name"
                           value="{{ old('name') }}"
                           required
                           class="w-full pl-9 pr-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-white transition duration-150 @error('name') border-rose-500 @enderror"
                           placeholder="Contoh: Gudang A, Gudang Barat, Pengeringan A">
                </div>
                @error('name')
                    <p class="text-xs text-rose-500 mt-1 font-medium">{{ $message }}</p>
                @enderror
                <p class="text-[11px] text-gray-400">Gunakan nama yang mudah dikenali untuk lokasi gudang ini.</p>
            </div>

            <!-- Live Preview Card -->
            <div id="preview-card" class="bg-gradient-to-r from-gray-50 via-white to-blue-50/30 rounded-2xl border border-gray-200/80 p-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center space-x-3 min-w-0">
                        <div class="w-10 h-10 bg-primary/10 text-primary rounded-xl flex items-center justify-center text-base shrink-0">
                            <span class="material-symbols-outlined text-xl">warehouse</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Pra-tinjau Gudang</p>
                            <p class="font-bold text-gray-800 text-sm truncate" id="preview-name">(belum diisi)</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 rounded-full text-xs font-bold shrink-0">
                        Draft Gudang
                    </span>
                </div>
            </div>

            <!-- Informasi Client -->
            <div class="bg-blue-50/80 rounded-2xl border border-blue-200/80 p-4">
                <div class="flex items-start space-x-3">
                    <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0 mt-0.5 text-xs">
                        <span class="material-symbols-outlined text-lg">domain</span>
                    </div>
                    <div class="flex-1 text-xs text-blue-900 space-y-1">
                        <p class="font-bold text-blue-950 text-sm">Informasi Pemilik Client</p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-1 pt-1">
                            <p><strong>Nama:</strong> {{ Auth::user()->name }}</p>
                            <p><strong>RMU:</strong> {{ Auth::user()->client->rmu_name ?? '-' }}</p>
                            <p class="truncate"><strong>Email:</strong> {{ Auth::user()->email }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex flex-col-reverse sm:flex-row gap-2.5 sm:gap-3 pt-5 sm:pt-6 border-t border-gray-100">
                <a href="{{ route('iot.client.warehouses.index') }}" 
                   class="w-full sm:flex-1 inline-flex items-center justify-center px-4 sm:px-5 py-2.5 sm:py-3 bg-gray-100 text-gray-700 rounded-xl hover:bg-gray-200 font-semibold text-xs sm:text-sm transition gap-1.5">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Batal
                </a>
                <button type="submit" 
                        {{ $addresses->isEmpty() ? 'disabled' : '' }}
                        class="w-full sm:flex-1 inline-flex items-center justify-center px-4 sm:px-5 py-2.5 sm:py-3 bg-gradient-to-r from-primary to-dark text-white rounded-xl hover:shadow-lg font-semibold text-xs sm:text-sm transition transform hover:scale-[1.01] active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed shadow-sm gap-1.5">
                    <span class="material-symbols-outlined text-sm">save</span> Simpan Gudang Baru
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const nameInput = document.getElementById('name');
    const previewName = document.getElementById('preview-name');

    function updatePreview() {
        const name = nameInput.value.trim();
        previewName.textContent = name === '' ? '(belum diisi)' : name;
    }

    if (nameInput) {
        nameInput.addEventListener('input', updatePreview);
        updatePreview();
    }
</script>
@endpush

@endsection