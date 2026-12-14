@forelse($grainTypes as $type)
<tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors type-row border-b border-gray-100 dark:border-slate-700/60" 
    data-id="{{ $type->id }}"
    data-name="{{ strtolower($type->name) }}">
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
            <div class="w-10 h-10 bg-gradient-to-br from-green-100 to-emerald-100 dark:from-emerald-950/60 dark:to-teal-950/60 rounded-xl flex items-center justify-center">
                <i class="fas fa-seedling text-green-600 dark:text-emerald-400 text-sm"></i>
            </div>
            <div>
                <span class="font-semibold text-gray-800 dark:text-slate-100">
                    {{ $type->name }}
                </span>
            </div>
        </div>
    </td>
    <td class="px-6 py-4 whitespace-nowrap">
        <div class="flex flex-col">
            <span class="text-sm font-semibold text-gray-800 dark:text-slate-100">
                {{ $type->bulk_density !== null ? rtrim(rtrim(number_format($type->bulk_density, 2, '.', ''), '0'), '.') : '524' }} kg/m³
            </span>
            <span class="text-xs text-gray-400 dark:text-slate-400">
                {{ number_format($type->bulk_density_g_cm3, 3) }} g/cm³
            </span>
        </div>
    </td>
    {{-- <td class="px-6 py-4 whitespace-nowrap">
        <div class="flex flex-col">
            <div class="flex items-center space-x-1">
                <i class="far fa-calendar-alt text-gray-400 dark:text-slate-500 text-sm"></i>
                <span class="text-sm text-gray-500 dark:text-slate-400">{{ $type->created_at->translatedFormat('d M Y') }}</span>
            </div>
            <span class="text-xs text-gray-400 dark:text-slate-500">{{ $type->created_at->format('H:i') }}</span>
        </div>
    </td> --}}
    <td class="px-6 py-4 whitespace-nowrap text-center">
        <div class="flex items-center justify-center space-x-2">
            <a href="{{ route('iot.admin.grain_types.edit', $type) }}" 
               class="p-2 text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition-colors group"
               title="Edit Tipe Gabah">
                <i class="fas fa-edit text-sm group-hover:scale-110 transition-transform"></i>
            </a>
            @if(!$type->isUsed())
            <form method="POST" action="{{ route('iot.admin.grain_types.destroy', $type) }}" 
                  class="inline-block" 
                  onsubmit="return confirm('Yakin ingin menghapus tipe gabah {{ $type->name }}?')">
                @csrf @method('DELETE')
                <button type="submit" 
                        class="p-2 text-red-600 dark:text-rose-400 hover:bg-red-50 dark:hover:bg-rose-900/30 rounded-lg transition-colors group"
                        title="Hapus Tipe Gabah">
                    <i class="fas fa-trash-alt text-sm group-hover:scale-110 transition-transform"></i>
                </button>
            </form>
            @endif
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="4" class="px-6 py-12 text-center">
        <div class="flex flex-col items-center justify-center">
            <div class="w-16 h-16 bg-gray-100 dark:bg-slate-700/60 rounded-full flex items-center justify-center mb-3">
                <i class="fas fa-seedling text-2xl text-gray-400 dark:text-slate-500"></i>
            </div>
            <p class="text-gray-500 dark:text-slate-400 font-medium">Belum ada tipe gabah</p>
            <p class="text-sm text-gray-400 dark:text-slate-500 mt-1">Silakan tambahkan tipe gabah baru</p>
            <a href="{{ route('iot.admin.grain_types.create') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-primary text-white rounded-lg hover:bg-opacity-90">
                <i class="fas fa-plus mr-2"></i> Tambah Tipe Gabah
            </a>
        </div>
    </td>
</tr>
@endforelse