@forelse($devices as $index => $device)
<tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors device-row border-b border-gray-100 dark:border-slate-700/60"
    data-id="{{ $device->id }}"
    data-status="{{ $device->status }}"
    data-iot-type="{{ $device->iot_type_id }}"
    data-name="{{ strtolower($device->device_name) }}">
    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-600 dark:text-slate-300">
        {{ $devices->firstItem() + $index }}
    </td>
    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-slate-300">
        <div class="flex items-center space-x-2">
            <div class="w-6 h-6 bg-primary/10 dark:bg-primary/20 rounded-lg flex items-center justify-center">
                <span class="text-xs font-bold text-primary dark:text-secondary">#</span>
            </div>
            <span class="text-sm font-mono text-gray-600 dark:text-slate-300">{{ $device->id }}</span>
        </div>
    </td>
    <td class="px-6 py-4 whitespace-nowrap">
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
                <i class="fas {{ $iconClass }} {{ $iconColor }} text-sm"></i>
            </div>
            <div>
                <button type="button" 
                        onclick="copyDeviceName(this, '{{ addslashes($device->device_name) }}')"
                        class="group inline-flex items-center space-x-1.5 font-bold text-gray-800 dark:text-slate-100 hover:text-primary dark:hover:text-sky-400 transition-colors text-sm text-left focus:outline-none cursor-pointer"
                        title="Klik untuk menyalin nama perangkat">
                    <span>{{ $device->device_name }}</span>
                    <i class="far fa-copy text-xs text-gray-400 opacity-60 group-hover:opacity-100 transition-opacity"></i>
                </button>
            </div>
        </div>
    </td>
    <td class="px-6 py-4 whitespace-nowrap">
        <span class="text-sm font-medium text-gray-700 dark:text-slate-200">{{ $device->iotType->name }}</span>
    </td>
    <td class="px-6 py-4 whitespace-nowrap">
        @if($device->isOnline() || $device->status === 'online')
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-teal-100 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300">
                <i class="fas fa-circle text-[6px] mr-1 text-teal-400 animate-pulse"></i> Online
            </span>
        @elseif($device->status === 'claimed')
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300">
                <i class="fas fa-user-check mr-1 text-blue-500"></i> Diklaim
            </span>
        @else
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-700/60 text-slate-600 dark:text-slate-300">
                <i class="fas fa-power-off text-[9px] mr-1 text-slate-400"></i> Offline
            </span>
        @endif
    </td>
    {{-- <td class="px-6 py-4 whitespace-nowrap">
        @if($device->iotPartner)
            <div class="flex items-center space-x-2">
                <i class="fas fa-user-circle text-gray-400 dark:text-slate-500 text-sm"></i>
                <span class="text-sm text-gray-700 dark:text-slate-200 font-medium">{{ $device->iotPartner->client->user->name ?? '-' }}</span>
            </div>
        @else
            <span class="text-sm text-gray-400 dark:text-slate-500 italic">
                <i class="fas fa-clock mr-1"></i> Belum Dimiliki
            </span>
        @endif
    </td> --}}
    <td class="px-6 py-4 whitespace-nowrap text-center">
        <div class="flex items-center justify-center space-x-2">
            <a href="{{ route('iot.admin.iot_devices.show', $device) }}"
               class="p-2 text-primary dark:text-secondary hover:bg-primary/10 dark:hover:bg-primary/20 rounded-lg transition-colors group"
               title="Detail Perangkat">
                <i class="fas fa-eye text-sm group-hover:scale-110 transition-transform"></i>
            </a>

            @if(!$device->isClaimed())
                <a href="{{ route('iot.admin.iot_devices.edit', $device) }}"
                   class="p-2 text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition-colors group"
                   title="Edit Perangkat">
                    <i class="fas fa-edit text-sm group-hover:scale-110 transition-transform"></i>
                </a>
            @endif

            @if(!$device->isClaimed() && !$device->iotPartner)
                <form method="POST" action="{{ route('iot.admin.iot_devices.destroy', $device) }}" 
                      class="inline-block" 
                      onsubmit="return confirm('Yakin ingin menghapus perangkat {{ $device->device_name }}?')">
                    @csrf 
                    @method('DELETE')
                    <button type="submit" 
                            class="p-2 text-red-600 dark:text-rose-400 hover:bg-red-50 dark:hover:bg-rose-900/30 rounded-lg transition-colors group"
                            title="Hapus Perangkat">
                        <i class="fas fa-trash-alt text-sm group-hover:scale-110 transition-transform"></i>
                    </button>
                </form>
            @endif
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="6" class="px-6 py-12 text-center">
        <div class="flex flex-col items-center justify-center">
            <div class="w-16 h-16 bg-gray-100 dark:bg-slate-700/60 rounded-full flex items-center justify-center mb-3">
                <i class="fas fa-microchip text-2xl text-gray-400 dark:text-slate-500"></i>
            </div>
            <p class="text-gray-500 dark:text-slate-400 font-medium">Tidak ada perangkat ditemukan</p>
            <p class="text-sm text-gray-400 dark:text-slate-500 mt-1">Silakan coba kata kunci lain</p>
        </div>
    </td>
</tr>
@endforelse