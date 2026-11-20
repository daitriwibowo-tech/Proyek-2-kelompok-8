@forelse($users as $user)
    <div class="p-4 hover:bg-slate-50/80 dark:hover:bg-slate-700/40 transition-colors user-card border-b border-gray-100 dark:border-slate-700/60 last:border-0">
        <!-- Top Row: Avatar, Name, Role Badge -->
        <div class="flex items-start justify-between gap-3 mb-3">
            <div class="flex items-center space-x-3">
                @if ($user->profile_picture)
                    <img src="{{ Storage::url($user->profile_picture) }}" 
                         alt="{{ $user->name }}" 
                         class="w-11 h-11 rounded-xl object-cover ring-2 ring-gray-100 dark:ring-slate-700">
                @else
                    @php
                        $roleName = strtolower($user->role->role_name ?? '');
                        $roleBg = match($roleName) {
                            'super admin' => 'bg-gradient-to-br from-rose-500 to-red-600 text-white',
                            'admin' => 'bg-gradient-to-br from-purple-500 to-indigo-600 text-white',
                            'technician' => 'bg-gradient-to-br from-teal-500 to-emerald-600 text-white',
                            'client' => 'bg-gradient-to-br from-blue-500 to-cyan-600 text-white',
                            default => 'bg-gradient-to-br from-amber-500 to-orange-600 text-white',
                        };
                        $initial = strtoupper(substr($user->name, 0, 1));
                    @endphp
                    <div class="w-11 h-11 rounded-xl {{ $roleBg }} flex items-center justify-center font-bold text-sm shadow-sm ring-2 ring-white dark:ring-slate-700">
                        {{ $initial }}
                    </div>
                @endif
                <div>
                    <a href="{{ route('iot.admin.users.show', $user) }}"
                       class="font-semibold text-gray-900 dark:text-slate-100 hover:text-primary dark:hover:text-sky-400 transition-colors text-sm block">
                        {{ $user->name }}
                    </a>
                    <span class="text-xs text-gray-400 dark:text-slate-400 font-mono">ID: #{{ $user->id }}</span>
                </div>
            </div>

            @php
                $rName = strtolower($user->role->role_name ?? '');
            @endphp
            @if ($rName === 'super admin')
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 ring-1 ring-rose-600/20 dark:ring-rose-500/30">
                    Super Admin
                </span>
            @elseif ($rName === 'admin')
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 ring-1 ring-purple-600/20 dark:ring-purple-500/30">
                    Admin
                </span>
            @elseif ($rName === 'technician')
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-teal-50 dark:bg-teal-950/50 text-teal-700 dark:text-teal-300 ring-1 ring-teal-600/20 dark:ring-teal-500/30">
                    Teknisi
                </span>
            @elseif ($rName === 'client')
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 ring-1 ring-blue-600/20 dark:ring-blue-500/30">
                    Klien
                </span>
            @else
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 ring-1 ring-amber-600/20 dark:ring-amber-500/30">
                    Operator
                </span>
            @endif
        </div>

        <!-- Info Details -->
        <div class="space-y-1.5 text-xs text-gray-600 dark:text-slate-300 bg-gray-50/70 dark:bg-slate-700/50 p-3 rounded-xl mb-3">
            <div class="flex items-center justify-between">
                <span class="text-gray-400 dark:text-slate-400">Username</span>
                <span class="font-mono text-gray-800 dark:text-slate-200">@ {{ $user->username }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-gray-400 dark:text-slate-400">Email</span>
                <span class="text-gray-800 dark:text-slate-200 font-medium truncate max-w-[200px]">{{ $user->email }}</span>
            </div>
            @if ($user->isClient() && $user->client && $user->client->rmu_name)
                <div class="flex items-center justify-between">
                    <span class="text-gray-400 dark:text-slate-400">RMU</span>
                    <span class="text-slate-800 dark:text-slate-200 font-medium truncate max-w-[180px]">{{ $user->client->rmu_name }}</span>
                </div>
            @endif
            <div class="flex items-center justify-between">
                <span class="text-gray-400 dark:text-slate-400">Terdaftar</span>
                <span class="text-gray-700 dark:text-slate-300">{{ $user->created_at->translatedFormat('d M Y') }}</span>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-2">
            <a href="{{ route('iot.admin.users.show', $user) }}"
               class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold">
                <i class="fas fa-eye text-xs"></i> Detail
            </a>
            <a href="{{ route('iot.admin.users.edit', $user) }}"
               class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-blue-50 dark:bg-blue-900/40 hover:bg-blue-100 dark:hover:bg-blue-800/50 text-blue-700 dark:text-blue-300 rounded-xl transition-colors text-xs font-semibold">
                <i class="fas fa-edit text-xs"></i> Edit
            </a>
            @if ($user->id != auth()->id())
                <form method="POST" action="{{ route('iot.admin.users.destroy', $user) }}" class="flex-1"
                      onsubmit="return confirm('Yakin menghapus pengguna {{ $user->name }}?')">
                    @csrf 
                    @method('DELETE')
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-rose-50 dark:bg-rose-900/40 hover:bg-rose-100 dark:hover:bg-rose-800/50 text-rose-700 dark:text-rose-300 rounded-xl transition-colors text-xs font-semibold">
                        <i class="fas fa-trash-alt text-xs"></i> Hapus
                    </button>
                </form>
            @endif
        </div>
    </div>
@empty
    <div class="p-8 text-center">
        <div class="w-16 h-16 bg-slate-100 dark:bg-slate-700/60 rounded-2xl flex items-center justify-center mx-auto mb-3">
            <i class="fas fa-users-slash text-2xl text-slate-400 dark:text-slate-500"></i>
        </div>
        <p class="text-slate-700 dark:text-slate-200 font-semibold">Tidak ada pengguna ditemukan</p>
        <p class="text-xs text-slate-400 dark:text-slate-400 mt-1">Silakan coba kata kunci lain.</p>
    </div>
@endforelse
