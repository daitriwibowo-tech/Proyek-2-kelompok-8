@extends('iot.client.layouts.app')

@section('title', 'Edit Gudang')
@section('header', 'Edit Gudang')

@section('content')
<div class="max-w-2xl mx-auto space-y-4 sm:space-y-5">
    <!-- Breadcrumb Navigation -->
    <div class="flex items-center space-x-2 text-xs sm:text-sm text-gray-500">
        <a href="{{ route('iot.client.warehouses.index') }}" class="hover:text-primary transition flex items-center gap-1 font-medium">
            <span class="material-symbols-outlined text-sm">warehouse</span> Gudang Saya
        </a>
        <span class="material-symbols-outlined text-xs text-gray-400">chevron_right</span>
        <span class="text-gray-900 font-semibold truncate max-w-[180px] sm:max-w-xs">Edit Gudang: {{ $warehouse->name }}</span>
    </div>

    <!-- Main Form Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100/80 overflow-hidden">
        <!-- Card Header Banner -->
        <div class="bg-gradient-to-r from-primary via-dark to-primary px-4 sm:px-6 py-4 sm:py-5 text-white relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-28 h-28 sm:w-32 sm:h-32 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center space-x-3 sm:space-x-4 relative z-10">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-white/15 backdrop-blur-md flex items-center justify-center text-white text-lg sm:text-xl shadow-inner shrink-0">
                    <span class="material-symbols-outlined text-2xl sm:text-3xl">edit</span>
                </div>
                <div>
                    <h2 class="text-lg sm:text-xl font-bold">Form Edit Gudang</h2>
                    <p class="text-white/80 text-xs mt-0.5">Perbarui nama gudang dan pilihan lokasi alamat</p>
                </div>
            </div>
        </div>

        <!-- Form Body -->
        <form method="POST" action="{{ route('iot.client.warehouses.update', $warehouse) }}" class="p-4 sm:p-6 space-y-5 sm:space-y-6">
            @csrf
            @method('PUT')

            <!-- Pilihan Alamat -->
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
                                <p class="text-xs text-amber-700 mt-0.5">Anda harus menambahkan alamat terlebih dahulu.</p>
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
                                       {{ old('address_id', $warehouse->address_id) == $address->id ? 'checked' : '' }}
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
                                                        @if($warehouse->address_id == $address->id)
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200 gap-0.5">
                                                                <span class="material-symbols-outlined text-xs">check</span> Lokasi Saat Ini
                                                            </span>
                                                        @endif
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
                           value="{{ old('name', $warehouse->name) }}"
                           required
                           class="w-full pl-9 pr-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-white transition duration-150 @error('name') border-rose-500 @enderror"
                           placeholder="Contoh: Gudang A, Gudang Barat, Pengeringan A">
                </div>
                @error('name')
                    <p class="text-xs text-rose-500 mt-1 font-medium">{{ $message }}</p>
                @enderror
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
                            <p class="font-bold text-gray-800 text-sm truncate" id="preview-name">{{ $warehouse->name }}</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-bold shrink-0">
                        Mode Edit
                    </span>
                </div>
            </div>

            <!-- Bed Dryer Summary Card -->
            <div class="bg-amber-50/80 rounded-2xl border border-amber-200/80 p-4">
                <div class="flex items-start space-x-3">
                    <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0 mt-0.5 text-xs">
                        <span class="material-symbols-outlined text-lg">local_fire_department</span>
                    </div>
                    <div class="flex-1 text-xs text-amber-900 space-y-1">
                        <div class="flex items-center justify-between">
                            <p class="font-bold text-amber-950 text-sm">Bed Dryer Terhubung</p>
                            <span class="px-2 py-0.5 bg-amber-200/80 text-amber-900 rounded-full font-bold">
                                {{ $warehouse->bedDryers->count() }} Unit
                            </span>
                        </div>
                        <p class="text-amber-800 pt-0.5">
                            Perubahan alamat gudang ini tidak akan menghapus atau memutus unit bed dryer yang sudah berada di dalamnya.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex flex-col-reverse sm:flex-row gap-2.5 sm:gap-3 pt-5 sm:pt-6 border-t border-gray-100">
                <a href="{{ route('iot.client.warehouses.index') }}" 
                   class="w-full sm:flex-1 inline-flex items-center justify-center px-4 sm:px-5 py-2.5 sm:py-3 bg-gray-100 text-gray-700 rounded-xl hover:bg-gray-200 font-semibold text-xs sm:text-sm transition gap-1.5">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Kembali
                </a>
                <button type="submit" 
                        class="w-full sm:flex-1 inline-flex items-center justify-center px-4 sm:px-5 py-2.5 sm:py-3 bg-gradient-to-r from-primary to-dark text-white rounded-xl hover:shadow-lg font-semibold text-xs sm:text-sm transition transform hover:scale-[1.01] active:scale-95 shadow-sm gap-1.5">
                    <span class="material-symbols-outlined text-sm">save</span> Update Gudang
                </button>
            </div>
        </form>
    </div>

    <!-- Danger Zone / Information -->
    @if($warehouse->bedDryers->count() == 0)
    <div class="bg-rose-50/90 rounded-2xl border border-rose-200 p-4">
        <div class="flex items-start justify-between flex-wrap gap-3">
            <div class="flex items-start space-x-3">
                <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 text-xs shadow-2xs mt-0.5">
                    <span class="material-symbols-outlined text-lg">warning</span>
                </div>
                <div>
                    <h4 class="text-xs sm:text-sm font-bold text-rose-900">Area Bahaya (Hapus Gudang)</h4>
                    <p class="text-xs text-rose-700 mt-0.5">Gudang ini tidak memiliki unit bed dryer dan dapat dihapus secara permanen.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('iot.client.warehouses.destroy', $warehouse) }}"
                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus gudang {{ $warehouse->name }}?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3.5 py-2 bg-rose-600 text-white hover:bg-rose-700 rounded-xl transition text-xs font-semibold shadow-2xs active:scale-95 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">delete</span> Hapus Gudang Ini
                </button>
            </form>
        </div>
    </div>
    @else
    <div class="bg-gray-50 rounded-2xl border border-gray-200 p-4">
        <div class="flex items-start space-x-3">
            <div class="w-8 h-8 rounded-xl bg-gray-200 text-gray-600 flex items-center justify-center shrink-0 text-xs mt-0.5">
                <span class="material-symbols-outlined text-lg">info</span>
            </div>
            <div>
                <h4 class="text-xs sm:text-sm font-bold text-gray-800">Catatan Penghapusan Gudang</h4>
                <p class="text-xs text-gray-600 mt-0.5">
                    Gudang ini saat ini memiliki {{ $warehouse->bedDryers->count() }} unit bed dryer terhubung. Hapus atau pindahkan semua unit bed dryer terlebih dahulu jika Anda ingin menghapus gudang ini.
                </p>
            </div>
        </div>
    </div>
    @endif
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