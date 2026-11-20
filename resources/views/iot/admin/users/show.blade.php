@extends('iot.admin.layouts.app')

@section('title', 'Detail Pengguna - ' . $user->name)
@section('header', 'Detail Pengguna')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center space-x-2 text-xs font-medium text-gray-500 dark:text-slate-400">
        <a href="{{ route('iot.admin.dashboard') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors flex items-center gap-1">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <a href="{{ route('iot.admin.users') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors">
            Manajemen User
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <span class="text-gray-900 dark:text-slate-100 font-semibold">Detail #{{ $user->id }}</span>
    </nav>

    <!-- Main Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <!-- Hero Header -->
        <div class="p-6 md:p-8 bg-gradient-to-r from-slate-900 via-dark to-slate-800 dark:from-slate-950 dark:via-indigo-950 dark:to-slate-900 text-white relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-primary/20 rounded-full blur-3xl"></div>
            
            <div class="relative flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <!-- User Avatar & Basic Info -->
                <div class="flex items-center space-x-5">
                    <div class="relative">
                        @if ($user->profile_picture)
                            <img src="{{ Storage::url($user->profile_picture) }}" 
                                 alt="{{ $user->name }}"
                                 class="w-20 h-20 md:w-24 md:h-24 rounded-2xl object-cover ring-4 ring-white/20 dark:ring-slate-700/60 shadow-xl">
                        @else
                            @php
                                $roleName = strtolower($user->role->role_name ?? '');
                                $roleBg = match($roleName) {
                                    'super admin' => 'bg-gradient-to-br from-rose-500 to-red-600',
                                    'admin' => 'bg-gradient-to-br from-purple-500 to-indigo-600',
                                    'technician' => 'bg-gradient-to-br from-teal-500 to-emerald-600',
                                    'client' => 'bg-gradient-to-br from-blue-500 to-cyan-600',
                                    default => 'bg-gradient-to-br from-amber-500 to-orange-600',
                                };
                                $initial = strtoupper(substr($user->name, 0, 1));
                            @endphp
                            <div class="w-20 h-20 md:w-24 md:h-24 rounded-2xl {{ $roleBg }} flex items-center justify-center font-bold text-3xl shadow-xl ring-4 ring-white/20 dark:ring-slate-700/60">
                                {{ $initial }}
                            </div>
                        @endif
                        <span class="absolute -bottom-1 -right-1 w-5 h-5 bg-emerald-500 border-4 border-slate-900 rounded-full" title="Akun Aktif"></span>
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <h2 class="text-2xl font-bold text-white">{{ $user->name }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-mono bg-white/10 text-gray-300 border border-white/10">
                                #{{ $user->id }}
                            </span>
                        </div>
                        
                        <div class="flex flex-wrap items-center gap-2 text-xs text-gray-300 pt-1">
                            <span class="inline-flex items-center gap-1 bg-white/10 px-2.5 py-1 rounded-lg">
                                <i class="fas fa-at text-secondary text-[11px]"></i>
                                <span class="font-mono">{{ $user->username }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1 bg-white/10 px-2.5 py-1 rounded-lg">
                                <i class="far fa-envelope text-secondary text-[11px]"></i>
                                <span>{{ $user->email }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons in Hero -->
                <div class="flex items-center gap-2.5 w-full md:w-auto justify-end">
                    <a href="{{ route('iot.admin.users.edit', $user) }}" 
                       class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl transition-all text-xs font-semibold flex items-center gap-2 shadow-lg shadow-blue-600/30">
                        <i class="fas fa-edit"></i>
                        <span>Edit User</span>
                    </a>
                    {{-- <a href="{{ route('iot.admin.users') }}" 
                       class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-xl transition-all text-xs font-semibold flex items-center gap-2 backdrop-blur-sm">
                        <i class="fas fa-arrow-left"></i>
                        <span>Kembali</span>
                    </a> --}}
                </div>
            </div>
        </div>

        <!-- Body Content -->
        <div class="p-6 md:p-8 space-y-8">
            <!-- Meta Stats Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Role Card -->
                <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400">Hak Akses Role</p>
                        <div class="mt-1">
                            @php
                                $rName = strtolower($user->role->role_name ?? '');
                            @endphp
                            @if ($rName === 'super admin')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300">
                                    <i class="fas fa-crown text-rose-600 dark:text-rose-400"></i> Super Admin
                                </span>
                            @elseif ($rName === 'admin')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-purple-100 dark:bg-purple-950/60 text-purple-800 dark:text-purple-300">
                                    <i class="fas fa-user-shield text-purple-600 dark:text-purple-400"></i> Admin
                                </span>
                            @elseif ($rName === 'technician')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-teal-100 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300">
                                    <i class="fas fa-tools text-teal-600 dark:text-teal-400"></i> Teknisi
                                </span>
                            @elseif ($rName === 'client')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300">
                                    <i class="fas fa-building text-blue-600 dark:text-blue-400"></i> Klien
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300">
                                    <i class="fas fa-user-cog text-amber-600 dark:text-amber-400"></i> Operator
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-800 text-gray-400 dark:text-slate-400 flex items-center justify-center shadow-sm">
                        <i class="fas fa-user-tag text-sm"></i>
                    </div>
                </div>

                <!-- Registration Card -->
                <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400">Tanggal Terdaftar</p>
                        <p class="text-sm font-bold text-gray-800 dark:text-slate-100 mt-1">{{ $user->created_at->translatedFormat('d F Y') }}</p>
                        <p class="text-[11px] text-gray-400 dark:text-slate-400 font-mono">{{ $user->created_at->format('H:i:s') }} WIB</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-800 text-gray-400 dark:text-slate-400 flex items-center justify-center shadow-sm">
                        <i class="far fa-calendar-alt text-sm"></i>
                    </div>
                </div>

                <!-- Last Update Card -->
                <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400">Terakhir Diperbarui</p>
                        <p class="text-sm font-bold text-gray-800 dark:text-slate-100 mt-1">{{ $user->updated_at->translatedFormat('d F Y') }}</p>
                        <p class="text-[11px] text-gray-400 dark:text-slate-400 font-mono">{{ $user->updated_at->format('H:i:s') }} WIB</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-800 text-gray-400 dark:text-slate-400 flex items-center justify-center shadow-sm">
                        <i class="fas fa-history text-sm"></i>
                    </div>
                </div>

                <!-- ID Card -->
                <div class="bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl p-4 border border-gray-100 dark:border-slate-700/60 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400">ID Pengguna</p>
                        <p class="text-xl font-bold font-mono text-gray-800 dark:text-slate-100 mt-1">#{{ $user->id }}</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-800 text-gray-400 dark:text-slate-400 flex items-center justify-center shadow-sm">
                        <i class="fas fa-hashtag text-sm"></i>
                    </div>
                </div>
            </div>

            <!-- Detailed Information Sections -->
            <div class="space-y-6">
                <!-- Account Info -->
                <div class="space-y-4">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-slate-100 uppercase tracking-wider flex items-center gap-2 border-b border-gray-100 dark:border-slate-700/60 pb-2">
                        <i class="fas fa-id-card text-primary dark:text-secondary text-base"></i>
                        <span>Rincian Informasi Pengguna</span>
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-xl p-4 border border-gray-100 dark:border-slate-700/60">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400">Nama Lengkap</span>
                            <p class="text-sm font-bold text-gray-800 dark:text-slate-100 mt-1 flex items-center gap-2">
                                <i class="fas fa-user text-gray-400 dark:text-slate-400 text-xs"></i>
                                {{ $user->name }}
                            </p>
                        </div>

                        <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-xl p-4 border border-gray-100 dark:border-slate-700/60">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400">Username</span>
                            <p class="text-sm font-bold text-gray-800 dark:text-slate-100 mt-1 font-mono flex items-center gap-2">
                                <i class="fas fa-at text-gray-400 dark:text-slate-400 text-xs"></i>
                                {{ $user->username }}
                            </p>
                        </div>

                        <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-xl p-4 border border-gray-100 dark:border-slate-700/60">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400">Alamat Email</span>
                            <p class="text-sm font-bold text-gray-800 dark:text-slate-100 mt-1 flex items-center gap-2">
                                <i class="fas fa-envelope text-gray-400 dark:text-slate-400 text-xs"></i>
                                {{ $user->email }}
                            </p>
                        </div>

                        <div class="bg-gray-50/60 dark:bg-slate-700/30 rounded-xl p-4 border border-gray-100 dark:border-slate-700/60">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400">Nomor Telepon</span>
                            <p class="text-sm font-bold text-gray-800 dark:text-slate-100 mt-1 flex items-center gap-2">
                                <i class="fas fa-phone text-gray-400 dark:text-slate-400 text-xs"></i>
                                {{ $user->phone_number ?? '-' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Client Info Section (If Client) -->
                @if ($user->isClient() && $user->client)
                <div class="space-y-4 bg-blue-50/50 dark:bg-blue-950/40 rounded-2xl p-5 border border-blue-100 dark:border-blue-900/50">
                    <h3 class="text-xs font-bold text-blue-900 dark:text-blue-200 uppercase tracking-wider flex items-center gap-2">
                        <i class="fas fa-building text-blue-600 dark:text-blue-400"></i>
                        <span>Informasi Instansi / Rice Milling Unit (RMU)</span>
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-white dark:bg-slate-800 rounded-xl p-4 border border-blue-100 dark:border-blue-900/50 shadow-sm">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400">Nama RMU / Instansi</span>
                            <p class="text-sm font-bold text-gray-900 dark:text-slate-100 mt-1 flex items-center gap-2">
                                <i class="fas fa-warehouse text-blue-500 text-xs"></i>
                                {{ $user->client->rmu_name }}
                            </p>
                        </div>

                        <div class="bg-white dark:bg-slate-800 rounded-xl p-4 border border-blue-100 dark:border-blue-900/50 shadow-sm">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400">Telepon RMU</span>
                            <p class="text-sm font-bold text-gray-900 dark:text-slate-100 mt-1 flex items-center gap-2">
                                <i class="fas fa-phone-alt text-blue-500 text-xs"></i>
                                {{ $user->phone_number ?? '-' }}
                            </p>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Footer Action Bar -->
            <div class="flex items-center justify-between pt-6 border-t border-gray-100 dark:border-slate-700/60">
                <a href="{{ route('iot.admin.users') }}" 
                   class="px-5 py-2.5 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-sm font-semibold flex items-center gap-2">
                    <i class="fas fa-arrow-left text-xs"></i>
                    <span>Kembali ke Daftar</span>
                </a>

                <div class="flex items-center gap-3">
                    <a href="{{ route('iot.admin.users.edit', $user) }}" 
                       class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl transition-all text-sm font-semibold flex items-center gap-2 shadow-sm">
                        <i class="fas fa-edit text-xs"></i>
                        <span>Edit Pengguna</span>
                    </a>
                    
                    @if ($user->id != auth()->id())
                        <form method="POST" action="{{ route('iot.admin.users.destroy', $user) }}" 
                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna {{ $user->name }}?')">
                            @csrf 
                            @method('DELETE')
                            <button type="submit" 
                                    class="px-5 py-2.5 bg-rose-50 dark:bg-rose-950/60 hover:bg-rose-100 dark:hover:bg-rose-900/80 text-rose-700 dark:text-rose-300 rounded-xl transition-colors text-sm font-semibold flex items-center gap-2">
                                <i class="fas fa-trash-alt text-xs"></i>
                                <span>Hapus Pengguna</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
