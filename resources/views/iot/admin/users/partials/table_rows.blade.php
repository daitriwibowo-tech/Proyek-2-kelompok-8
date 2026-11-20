@forelse($users as $user)
    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-700/40 transition-all duration-200 group border-b border-gray-100/80 dark:border-slate-700/60">
        <!-- User Info -->
        <td class="px-6 py-4 whitespace-nowrap">
            <div class="flex items-center space-x-3.5">
                <div class="relative flex-shrink-0">
                    @if ($user->profile_picture)
                        <img src="{{ Storage::url($user->profile_picture) }}" 
                             alt="{{ $user->name }}" 
                             class="w-10 h-10 rounded-xl object-cover ring-2 ring-gray-100 dark:ring-slate-700 shadow-sm">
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
                        <div class="w-10 h-10 rounded-xl {{ $roleBg }} flex items-center justify-center font-bold text-sm shadow-sm ring-2 ring-white dark:ring-slate-700">
                            {{ $initial }}
                        </div>
                    @endif
                    <span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 bg-emerald-500 border-2 border-white dark:border-slate-800 rounded-full"></span>
                </div>
                <div>
                    <a href="{{ route('iot.admin.users.show', $user) }}" 
                       class="font-semibold text-gray-900 dark:text-slate-100 group-hover:text-primary dark:group-hover:text-sky-400 transition-colors text-sm flex items-center gap-1.5">
                        <span>{{ $user->name }}</span>
                    </a>
                    <p class="text-xs text-gray-400 dark:text-slate-400 font-mono">ID: #{{ $user->id }}</p>
                </div>
            </div>
        </td>

        <!-- Username -->
        <td class="px-6 py-4 whitespace-nowrap">
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-gray-100/80 dark:bg-slate-700/80 text-gray-700 dark:text-slate-200 text-xs font-mono">
                <i class="fas fa-at text-gray-400 dark:text-slate-400"></i>
                {{ $user->username }}
            </span>
        </td>

        <!-- Email -->
        <td class="px-6 py-4 whitespace-nowrap">
            <div class="flex items-center space-x-1.5 text-xs text-gray-600 dark:text-slate-300">
                <i class="far fa-envelope text-gray-400 dark:text-slate-400"></i>
                <span class="truncate max-w-[180px]" title="{{ $user->email }}">{{ $user->email }}</span>
            </div>
        </td>

        <!-- Role Badge -->
        <td class="px-6 py-4 whitespace-nowrap">
            @php
                $rName = strtolower($user->role->role_name ?? '');
            @endphp
            @if ($rName === 'super admin')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 ring-1 ring-rose-600/20 dark:ring-rose-500/30">
                    <i class="fas fa-crown text-rose-600 dark:text-rose-400"></i>
                    Super Admin
                </span>
            @elseif ($rName === 'admin')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 ring-1 ring-purple-600/20 dark:ring-purple-500/30">
                    <i class="fas fa-user-shield text-purple-600 dark:text-purple-400"></i>
                    Admin
                </span>
            @elseif ($rName === 'technician')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-teal-50 dark:bg-teal-950/50 text-teal-700 dark:text-teal-300 ring-1 ring-teal-600/20 dark:ring-teal-500/30">
                    <i class="fas fa-tools text-teal-600 dark:text-teal-400"></i>
                    Teknisi
                </span>
            @elseif ($rName === 'client')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 ring-1 ring-blue-600/20 dark:ring-blue-500/30">
                    <i class="fas fa-building text-blue-600 dark:text-blue-400"></i>
                    Klien
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 ring-1 ring-amber-600/20 dark:ring-amber-500/30">
                    <i class="fas fa-user-cog text-amber-600 dark:text-amber-400"></i>
                    Operator
                </span>
            @endif
        </td>

        <!-- RMU / Instansi -->
        <td class="px-6 py-4 whitespace-nowrap">
            @if ($user->isClient() && $user->client && $user->client->rmu_name)
                <div class="flex items-center space-x-1.5">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-medium max-w-[160px] truncate" title="{{ $user->client->rmu_name }}">
                        <i class="fas fa-warehouse text-slate-400 text-[10px]"></i>
                        {{ Str::limit($user->client->rmu_name, 22) }}
                    </span>
                </div>
            @else
                <span class="text-xs text-gray-300 dark:text-slate-600 italic">-</span>
            @endif
        </td>

        <!-- Registered Date -->
        <td class="px-6 py-4 whitespace-nowrap">
            <div class="text-xs text-gray-500 dark:text-slate-400">
                <div class="flex items-center space-x-1">
                    <i class="far fa-calendar-alt text-gray-400 dark:text-slate-500"></i>
                    <span>{{ $user->created_at->translatedFormat('d M Y') }}</span>
                </div>
                <span class="text-[11px] text-gray-400 dark:text-slate-500 ml-4 font-mono">{{ $user->created_at->format('H:i') }} WIB</span>
            </div>
        </td>

        <!-- Actions -->
        <td class="px-6 py-4 whitespace-nowrap text-center">
            <div class="flex items-center justify-center space-x-1.5">
                <a href="{{ route('iot.admin.users.show', $user) }}"
                   class="p-2 text-slate-600 dark:text-slate-300 hover:text-primary dark:hover:text-sky-400 hover:bg-primary/10 dark:hover:bg-primary/20 rounded-lg transition-all duration-200"
                   title="Detail User">
                    <i class="fas fa-eye text-sm"></i>
                </a>
                <a href="{{ route('iot.admin.users.edit', $user) }}"
                   class="p-2 text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition-all duration-200"
                   title="Edit User">
                    <i class="fas fa-edit text-sm"></i>
                </a>
                @if ($user->id != auth()->id())
                    <form method="POST" action="{{ route('iot.admin.users.destroy', $user) }}" class="inline-block"
                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna {{ $user->name }}?')">
                        @csrf 
                        @method('DELETE')
                        <button type="submit"
                                class="p-2 text-slate-600 dark:text-slate-300 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/30 rounded-lg transition-all duration-200"
                                title="Hapus User">
                            <i class="fas fa-trash-alt text-sm"></i>
                        </button>
                    </form>
                @else
                    <span class="p-2 text-gray-300 dark:text-slate-600 cursor-not-allowed" title="Akun Anda (Tidak dapat dihapus)">
                        <i class="fas fa-ban text-sm"></i>
                    </span>
                @endif
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="px-6 py-12 text-center">
            <div class="flex flex-col items-center justify-center">
                <div class="w-16 h-16 bg-slate-100 dark:bg-slate-700/60 rounded-2xl flex items-center justify-center mb-3 shadow-inner">
                    <i class="fas fa-users-slash text-2xl text-slate-400 dark:text-slate-500"></i>
                </div>
                <p class="text-slate-700 dark:text-slate-200 font-semibold text-base">Tidak ada pengguna ditemukan</p>
                <p class="text-xs text-slate-400 dark:text-slate-400 mt-1 max-w-xs">Coba gunakan kata kunci lain atau ubah filter role yang dipilih.</p>
            </div>
        </td>
    </tr>
@endforelse
