@forelse($devices as $device)
<div class="p-4 hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors device-card border-b border-gray-100 dark:border-slate-700/60"
     data-id="{{ $device->id }}"
     data-status="{{ $device->status }}"
     data-iot-type="{{ $device->iot_type_id }}"
     data-name="{{ strtolower($device->device_name) }}">
    
    <div class="flex items-start justify-between mb-3">
        <div class="flex items-center space-x-3">
            @php
                $iconClass = 'fa-microchip';
                $iconColor = 'text-primary dark:text-secondary';
                if($device->iot_type_id == 1) {
                    $iconClass = 'fa-pen-fancy';
                    $iconColor = 'text-purple-600 dark:text-purple-400';
                } elseif($device->iot_type_id == 2) {
                    $iconClass = 'fa-fire';
                    $iconColor = 'text-orange-600 dark:text-orange-400';
                }
            @endphp
            <div class="w-10 h-10 bg-gradient-to-br from-primary/10 to-secondary/10 dark:from-indigo-950/60 dark:to-sky-950/60 rounded-xl flex items-center justify-center">
                <i class="fas {{ $iconClass }} {{ $iconColor }}"></i>
            </div>
            <div>
                <button type="button" 
                        onclick="copyDeviceName(this, '{{ addslashes($device->device_name) }}')"
                        class="group inline-flex items-center space-x-1.5 font-bold text-gray-800 dark:text-slate-100 hover:text-primary dark:hover:text-sky-400 transition-colors text-sm text-left focus:outline-none cursor-pointer"
                        title="Klik untuk menyalin nama perangkat">
                    <span>{{ $device->device_name }}</span>
                    <i class="far fa-copy text-xs text-gray-400 opacity-60 group-hover:opacity-100 transition-opacity"></i>
                </button>
                <p class="text-xs text-gray-500 dark:text-slate-400 font-mono">ID: #{{ $device->id }}</p>
            </div>
        </div>
        @if($device->isOnline() || $device->status === 'online')
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-teal-100 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300">Online</span>
        @elseif($device->status === 'claimed')
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300">Diklaim</span>
        @else
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-700/60 text-slate-600 dark:text-slate-300">Offline</span>
        @endif
    </div>

    {{-- <div class="space-y-2 text-sm">
        <div class="flex justify-between">
            <span class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Tipe IoT:</span>
            <span class="text-sm font-medium text-gray-700 dark:text-slate-200">{{ $device->iotType->name }}</span>
        </div>
        <div class="flex justify-between">
            <span class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Kepemilikan:</span>
            @if($device->iotPartner)
                <span class="text-sm font-medium text-gray-700 dark:text-slate-200">{{ $device->iotPartner->client->user->name ?? '-' }}</span>
            @else
                <span class="text-xs text-gray-400 dark:text-slate-500 italic">Belum Dimiliki</span>
            @endif
        </div>
    </div> --}}

    <div class="flex space-x-2 mt-4 pt-3 border-t border-gray-100 dark:border-slate-700/60">
        <a href="{{ route('iot.admin.iot_devices.show', $device) }}"
           class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-primary/10 dark:bg-primary/20 text-primary dark:text-secondary rounded-xl hover:bg-primary/20 transition-colors text-xs font-semibold">
            <i class="fas fa-eye mr-1"></i> Detail
        </a>
        
        @if(!$device->isClaimed())
            <a href="{{ route('iot.admin.iot_devices.edit', $device) }}"
               class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded-xl hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors text-xs font-semibold">
                <i class="fas fa-edit mr-1"></i> Edit
            </a>
        @endif
        
        @if(!$device->isClaimed() && !$device->iotPartner)
            <form method="POST" action="{{ route('iot.admin.iot_devices.destroy', $device) }}" 
                  class="flex-1" 
                  onsubmit="return confirm('Yakin ingin menghapus perangkat {{ $device->device_name }}?')">
                @csrf 
                @method('DELETE')
                <button type="submit" 
                        class="w-full inline-flex items-center justify-center px-3 py-2 bg-red-50 dark:bg-rose-900/30 text-red-700 dark:text-rose-300 rounded-xl hover:bg-red-100 dark:hover:bg-rose-900/50 transition-colors text-xs font-semibold">
                    <i class="fas fa-trash mr-1"></i> Hapus
                </button>
            </form>
        @endif
    </div>
</div>
@empty
<div class="p-8 text-center">
    <div class="w-16 h-16 bg-gray-100 dark:bg-slate-700/60 rounded-full flex items-center justify-center mx-auto mb-3">
        <i class="fas fa-microchip text-2xl text-gray-400 dark:text-slate-500"></i>
    </div>
    <p class="text-gray-500 dark:text-slate-400 font-medium">Tidak ada perangkat ditemukan</p>
    <p class="text-sm text-gray-400 dark:text-slate-500 mt-1">Silakan coba kata kunci lain</p>
</div>
@endforelse