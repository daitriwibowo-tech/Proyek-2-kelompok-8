@forelse($models as $model)
<div class="p-4 hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors model-card border-b border-gray-100 dark:border-slate-700/60"
     data-id="{{ $model->id }}"
     data-name="{{ strtolower($model->name) }}">
    
    <div class="flex items-start justify-between mb-3">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-gradient-to-br from-primary/10 to-secondary/10 dark:from-indigo-950/60 dark:to-sky-950/60 rounded-xl flex items-center justify-center">
                <i class="fas fa-brain text-primary dark:text-secondary"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="font-bold text-gray-800 dark:text-slate-100 text-sm">{{ $model->name }}</h3>
                    @if($model->is_default)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300">
                            <i class="fas fa-star mr-1 text-[9px]"></i> Default
                        </span>
                    @endif
                </div>
                <p class="text-xs text-gray-500 dark:text-slate-400 font-mono">ID: #{{ $model->id }}</p>
            </div>
        </div>
    </div>
   
    <div class="grid grid-cols-2 gap-3 mb-3 text-sm">
        <div>
            <p class="text-xs text-gray-400 dark:text-slate-400 font-semibold uppercase">Dibuat</p>
            <p class="text-sm font-semibold text-gray-700 dark:text-slate-200 mt-0.5">{{ $model->created_at->format('d M Y') }}</p>
        </div>
    </div>
   
    <div class="flex space-x-2 pt-2">
        @if(!$model->is_default)
            <form method="POST" action="{{ route('iot.admin.ml-models.set-default', $model) }}"
                  class="flex-1 set-default-form"
                  onsubmit="return confirm('Set {{ $model->name }} sebagai default model untuk semua client?')">
                @csrf
                @method('PUT')
                <button type="submit"
                        class="w-full inline-flex items-center justify-center px-3 py-2 bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 rounded-xl hover:bg-amber-100 dark:hover:bg-amber-900/50 transition-colors text-xs font-semibold">
                    <i class="fas fa-star mr-1"></i> Set Default
                </button>
            </form>
        @else
            <button class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-emerald-100/70 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 rounded-xl cursor-default text-xs font-semibold opacity-80">
                <i class="fas fa-star mr-1"></i> Default Aktif
            </button>
        @endif
       
        <a href="{{ route('iot.admin.ml-models.edit', $model) }}"
           class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded-xl hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors text-xs font-semibold">
            <i class="fas fa-edit mr-1"></i> Edit
        </a>
       
        <form method="POST" action="{{ route('iot.admin.ml-models.destroy', $model) }}" class="flex-1">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="w-full inline-flex items-center justify-center px-3 py-2 bg-red-50 dark:bg-rose-900/30 text-red-700 dark:text-rose-300 rounded-xl hover:bg-red-100 dark:hover:bg-rose-900/50 transition-colors text-xs font-semibold"
                    onclick="return confirm('Yakin ingin menghapus model {{ $model->name }}?')">
                <i class="fas fa-trash mr-1"></i> Hapus
            </button>
        </form>
    </div>
</div>
@empty
<div class="p-8 text-center">
    <div class="w-16 h-16 bg-gray-100 dark:bg-slate-700/60 rounded-full flex items-center justify-center mx-auto mb-3">
        <i class="fas fa-brain text-2xl text-gray-400 dark:text-slate-500"></i>
    </div>
    <p class="text-gray-500 dark:text-slate-400 font-medium">Tidak ada model ditemukan</p>
    <p class="text-sm text-gray-400 dark:text-slate-500 mt-1">Silakan coba kata kunci lain</p>
</div>
@endforelse