@forelse($grainTypes as $type)
<div class="p-4 hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors type-card border-b border-gray-100 dark:border-slate-700/60" 
     data-id="{{ $type->id }}"
     data-name="{{ strtolower($type->name) }}">
    
    <div class="flex items-start justify-between mb-3">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-gradient-to-br from-green-100 to-emerald-100 dark:from-emerald-950/60 dark:to-teal-950/60 rounded-xl flex items-center justify-center">
                <i class="fas fa-seedling text-green-600 dark:text-emerald-400"></i>
            </div>
            <div>
                <span class="font-semibold text-gray-800 dark:text-slate-100">
                    {{ $type->name }}
                </span>
                <p class="text-xs text-gray-500 dark:text-slate-400">
                    ID: #{{ $type->id }} · Densitas: {{ $type->bulk_density !== null ? rtrim(rtrim(number_format($type->bulk_density, 2, '.', ''), '0'), '.') : '524' }} kg/m³
                </p>
            </div>
        </div>
        {{-- <div class="text-xs text-gray-500 dark:text-slate-400">
            <i class="far fa-calendar-alt mr-1"></i>
            {{ $type->created_at->translatedFormat('d M Y') }}
        </div> --}}
    </div>
    
    <div class="flex space-x-2 pt-2">
        <a href="{{ route('iot.admin.grain_types.edit', $type) }}" 
           class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors text-sm font-medium">
            <i class="fas fa-edit mr-1"></i> Edit
        </a>
        @if(!$type->isUsed())
        <form method="POST" action="{{ route('iot.admin.grain_types.destroy', $type) }}" class="flex-1">
            @csrf @method('DELETE')
            <button type="submit" class="w-full inline-flex items-center justify-center px-3 py-2 bg-red-50 dark:bg-rose-900/30 text-red-700 dark:text-rose-300 rounded-lg hover:bg-red-100 dark:hover:bg-rose-900/50 transition-colors text-sm font-medium" onclick="return confirm('Yakin ingin menghapus tipe gabah {{ $type->name }}?')">
                <i class="fas fa-trash mr-1"></i> Hapus
            </button>
        </form>
        @endif
    </div>
</div>
@empty
<div class="p-8 text-center">
    <div class="w-16 h-16 bg-gray-100 dark:bg-slate-700/60 rounded-full flex items-center justify-center mx-auto mb-3">
        <i class="fas fa-seedling text-2xl text-gray-400 dark:text-slate-500"></i>
    </div>
    <p class="text-gray-500 dark:text-slate-400 font-medium">Tidak ada tipe gabah ditemukan</p>
    <p class="text-sm text-gray-400 dark:text-slate-500 mt-1">Silakan coba kata kunci lain</p>
</div>
@endforelse