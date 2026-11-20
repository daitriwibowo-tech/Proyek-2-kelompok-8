@forelse($models as $model)
<tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors model-row border-b border-gray-100 dark:border-slate-700/60"
    data-id="{{ $model->id }}"
    data-name="{{ strtolower($model->name) }}">
    <td class="px-6 py-4 whitespace-nowrap">
        <div class="flex items-center space-x-2">
            <div class="w-6 h-6 bg-primary/10 dark:bg-primary/20 rounded-lg flex items-center justify-center">
                <span class="text-xs font-bold text-primary dark:text-secondary">#</span>
            </div>
            <span class="text-sm font-mono text-gray-600 dark:text-slate-300">{{ $model->id }}</span>
        </div>
    </td>
    <td class="px-6 py-4 whitespace-nowrap">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-gradient-to-br from-primary/10 to-secondary/10 dark:from-indigo-950/60 dark:to-sky-950/60 rounded-xl flex items-center justify-center">
                <i class="fas fa-brain text-primary dark:text-secondary text-sm"></i>
            </div>
            <div class="flex items-center gap-2">
                <span class="font-bold text-gray-800 dark:text-slate-100 text-sm">{{ $model->name }}</span>
                @if($model->is_default)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
                        <i class="fas fa-star mr-1 text-[10px]"></i> Default
                    </span>
                @endif
            </div>
        </div>
    </td>
    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-slate-400">
        <div class="flex flex-col">
            <span class="font-medium text-gray-800 dark:text-slate-200">{{ $model->created_at->format('d M Y') }}</span>
            <span class="text-xs text-gray-400 dark:text-slate-500 font-mono">{{ $model->created_at->format('H:i') }}</span>
        </div>
    </td>
    <td class="px-6 py-4 whitespace-nowrap text-center">
        <div class="flex items-center justify-center space-x-2">
            @if(!$model->is_default)
                <form method="POST" action="{{ route('iot.admin.ml-models.set-default', $model) }}"
                      class="inline-block set-default-form"
                      onsubmit="return confirm('Set {{ $model->name }} sebagai default model untuk semua client?')">
                    @csrf
                    @method('PUT')
                    <button type="submit"
                            class="p-2 text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40 rounded-lg transition-colors group"
                            title="Set sebagai Default untuk Semua Client">
                        <i class="fas fa-star text-sm group-hover:scale-110 transition-transform"></i>
                    </button>
                </form>
            @else
                <button class="p-2 text-amber-400 dark:text-amber-500/40 cursor-default opacity-50" disabled title="Default Model Aktif">
                    <i class="fas fa-star text-sm"></i>
                </button>
            @endif
           
            <a href="{{ route('iot.admin.ml-models.edit', $model) }}"
               class="p-2 text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition-colors group"
               title="Edit Model">
                <i class="fas fa-edit text-sm group-hover:scale-110 transition-transform"></i>
            </a>
           
            <form method="POST" action="{{ route('iot.admin.ml-models.destroy', $model) }}"
                  class="inline-block"
                  onsubmit="return confirm('Yakin ingin menghapus model {{ $model->name }}?')">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="p-2 text-red-600 dark:text-rose-400 hover:bg-red-50 dark:hover:bg-rose-900/30 rounded-lg transition-colors group"
                        title="Hapus Model">
                    <i class="fas fa-trash-alt text-sm group-hover:scale-110 transition-transform"></i>
                </button>
            </form>
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="4" class="px-6 py-12 text-center">
        <div class="flex flex-col items-center justify-center">
            <div class="w-16 h-16 bg-gray-100 dark:bg-slate-700/60 rounded-full flex items-center justify-center mb-3">
                <i class="fas fa-brain text-2xl text-gray-400 dark:text-slate-500"></i>
            </div>
            <p class="text-gray-500 dark:text-slate-400 font-medium">Tidak ada model ditemukan</p>
            <p class="text-sm text-gray-400 dark:text-slate-500 mt-1">Silakan coba kata kunci lain</p>
        </div>
    </td>
</tr>
@endforelse