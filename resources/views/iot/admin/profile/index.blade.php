@extends('iot.admin.layouts.app')

@section('title', 'Profil Admin')
@section('header', 'Pengaturan Profil Admin')

@section('content')
<div class="max-w-5xl mx-auto space-y-6 md:space-y-8">
    <!-- Alert Messages (Fallback if session flash is passed) -->
    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl shadow-sm flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-emerald-500 text-white rounded-xl flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check text-sm"></i>
                </div>
                <span class="text-xs sm:text-sm font-semibold">{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl shadow-sm">
            <div class="flex items-start space-x-3">
                <div class="w-8 h-8 bg-rose-500 text-white rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5">
                    <i class="fas fa-exclamation-triangle text-sm"></i>
                </div>
                <div>
                    <p class="text-xs sm:text-sm font-bold">Terjadi Kesalahan Input:</p>
                    <ul class="list-disc list-inside text-xs mt-1 space-y-0.5 text-rose-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <!-- Profile Header Hero Banner -->
    <div class="relative overflow-hidden bg-gradient-to-r from-[#1C6B98] via-[#154A69] to-[#214019] pcb-pattern rounded-3xl shadow-xl p-6 sm:p-8 text-white border border-white/10">
        <!-- Background decorative elements -->
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-[#F6C430]/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute right-1/3 top-0 w-32 h-32 bg-[#46863C]/25 rounded-full blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row items-center gap-6">
            <div class="relative group">
                @if ($user->profile_picture)
                    <img src="{{ Storage::url($user->profile_picture) }}"
                         alt="{{ $user->name }}"
                         class="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl object-cover border-4 border-white/20 shadow-2xl transition-transform duration-300 group-hover:scale-105">
                @else
                    <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-gradient-to-br from-secondary/30 to-white/10 backdrop-blur-md flex items-center justify-center text-white text-3xl sm:text-4xl font-extrabold border-4 border-white/20 shadow-2xl">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
                <div class="absolute bottom-1 right-1 w-5 h-5 bg-emerald-400 border-2 border-white rounded-full"></div>
            </div>

            <div class="text-center md:text-left space-y-1">
                <div class="inline-flex items-center space-x-2 bg-white/10 backdrop-blur-md px-3 py-1 rounded-full text-xs font-semibold text-secondary mb-1">
                    <i class="fas fa-shield-alt text-xs"></i>
                    <span>System Administrator</span>
                </div>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $user->name }}</h2>
                <p class="text-white/80 text-xs sm:text-sm font-medium">@ {{ $user->username }}</p>
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 pt-1 text-xs text-white/70">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="far fa-envelope text-secondary"></i> {{ $user->email }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fas fa-phone text-secondary"></i> {{ $user->phone_number ?? 'Belum diatur' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="far fa-calendar-alt text-secondary"></i> Member sejak {{ $user->created_at ? $user->created_at->translatedFormat('F Y') : '-' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Form Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <!-- 1. Informasi Akun Admin Form -->
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50/80 to-white flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 bg-primary/10 rounded-xl flex items-center justify-center text-primary">
                        <i class="fas fa-user-cog text-base"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 text-sm sm:text-base">Detail Informasi Admin</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Perbarui nama, username, email & kontak</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('iot.admin.profile.update') }}" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf
                @method('PUT')

                <!-- Nama Lengkap -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-user text-sm"></i>
                        </div>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:bg-white focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                    </div>
                    @error('name')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Username -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Username <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-at text-sm"></i>
                        </div>
                        <input type="text" name="username" value="{{ old('username', $user->username) }}" required
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:bg-white focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                    </div>
                    @error('username')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Email Address <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="far fa-envelope text-sm"></i>
                        </div>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:bg-white focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                    </div>
                    @error('email')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Phone Number -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Nomor Telepon / WhatsApp
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-phone text-sm"></i>
                        </div>
                        <input type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" placeholder="08xxxxxxxxxx"
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:bg-white focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                    </div>
                    @error('phone_number')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Photo Upload -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Ganti Foto Profil
                    </label>
                    <input type="file" name="profile_picture" accept="image/*"
                           class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 transition-all cursor-pointer">
                    <p class="text-[11px] text-gray-400 mt-1">
                        <i class="fas fa-info-circle mr-1"></i> Format: JPG, PNG, WEBP. Maksimal 2MB
                    </p>
                </div>

                <div class="pt-3 border-t border-gray-100">
                    <button type="submit"
                            class="w-full py-3 bg-gradient-to-r from-primary to-dark text-white rounded-xl font-bold text-xs sm:text-sm shadow-md hover:shadow-lg transition-all duration-300 transform active:scale-95 flex items-center justify-center gap-2">
                        <i class="fas fa-save text-sm"></i>
                        <span>Simpan Perubahan Profil</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- 2. Keamanan & Ganti Password Form -->
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50/80 to-white flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 bg-amber-100 rounded-xl flex items-center justify-center text-amber-600">
                        <i class="fas fa-lock text-base"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 text-sm sm:text-base">Keamanan Akun & Password</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Ubah password akun admin Anda secara berkala</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('iot.admin.profile.password') }}" class="p-6 space-y-4">
                @csrf
                @method('PUT')

                <!-- Current Password -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Password Saat Ini <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-key text-sm"></i>
                        </div>
                        <input type="password" name="current_password" required placeholder="Masukkan password saat ini"
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:bg-white focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all">
                    </div>
                    @error('current_password')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- New Password -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Password Baru <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-lock text-sm"></i>
                        </div>
                        <input type="password" name="new_password" required placeholder="Minimal 6 karakter"
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:bg-white focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all">
                    </div>
                    @error('new_password')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Confirm New Password -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Konfirmasi Password Baru <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-check-circle text-sm"></i>
                        </div>
                        <input type="password" name="new_password_confirmation" required placeholder="Ulangi password baru"
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50/50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:bg-white focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all">
                    </div>
                </div>

                <!-- Ketentuan Box -->
                <div class="p-3.5 bg-amber-50/80 rounded-2xl border border-amber-200/80">
                    <div class="flex items-start space-x-2">
                        <i class="fas fa-shield-alt text-amber-600 mt-0.5 text-xs"></i>
                        <div class="text-xs text-amber-800">
                            <p class="font-bold">Ketentuan Keamanan Password:</p>
                            <ul class="list-disc list-inside mt-1 space-y-0.5 text-[11px] text-amber-700">
                                <li>Panjang password minimal 6 karakter.</li>
                                <li>Gunakan kombinasi angka dan huruf untuk meningkatkan kekuatan password.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-100">
                    <button type="submit"
                            class="w-full py-3 bg-gradient-to-r from-amber-500 to-amber-600 text-white rounded-xl font-bold text-xs sm:text-sm shadow-md hover:shadow-lg transition-all duration-300 transform active:scale-95 flex items-center justify-center gap-2">
                        <i class="fas fa-key text-sm"></i>
                        <span>Perbarui Password Admin</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
