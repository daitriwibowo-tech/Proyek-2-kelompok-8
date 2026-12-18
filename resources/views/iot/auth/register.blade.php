@extends('iot.auth.layouts.app')

@section('title', 'Register Client')
@section('container_width', 'max-w-[540px]')

@section('content')
<div class="bg-white/95 backdrop-blur-md p-5 sm:p-6 rounded-2xl shadow-2xl shadow-black/25 border border-white/60 space-y-4">
    
    <!-- Card Header -->
    <div class="flex items-center justify-center gap-3 text-left">
        <div class="inline-flex p-2.5 rounded-xl bg-[#EDF6EC] text-[#46863C] border border-[#46863C]/20 shrink-0">
            <i class="fa-solid fa-user-plus text-base"></i>
        </div>
        <div>
            <h2 class="text-lg sm:text-xl font-extrabold text-[#1A2421] tracking-tight leading-tight">Pendaftaran Akun Client</h2>
            <p class="text-[11px] text-[#60706B]">
                Daftarkan usaha penggilingan padi (RMU) Anda ke SRI PINTAR
            </p>
        </div>
    </div>

    <!-- Register Form -->
    <form class="space-y-3" method="POST" action="{{ Route::has('iot.register') ? route('iot.register') : route('register') }}" enctype="multipart/form-data" 
          x-data="{ showPass: false, showConfirmPass: false, photoPreview: null }">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
            
            <!-- Nama Lengkap -->
            <div>
                <label for="name" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1">
                    Nama Lengkap <span class="text-red-500">*</span>
                </label>
                <div class="relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-solid fa-user text-[11px]"></i>
                    </div>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required
                        class="block w-full pl-8 pr-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-gray-900 text-xs sm:text-sm placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-all duration-200"
                        placeholder="Nama Pemilik / Pengelola">
                </div>
            </div>

            <!-- Username -->
            <div>
                <label for="username" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1">
                    Username <span class="text-red-500">*</span>
                </label>
                <div class="relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-solid fa-at text-[11px]"></i>
                    </div>
                    <input type="text" name="username" id="username" value="{{ old('username') }}" required
                        class="block w-full pl-8 pr-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-gray-900 text-xs sm:text-sm placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-all duration-200"
                        placeholder="username_rmu">
                </div>
            </div>

            <!-- Email (Full Width on 2 columns) -->
            <div class="sm:col-span-2">
                <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1">
                    Alamat Email <span class="text-red-500">*</span>
                </label>
                <div class="relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-solid fa-envelope text-[11px]"></i>
                    </div>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required
                        class="block w-full pl-8 pr-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-gray-900 text-xs sm:text-sm placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-all duration-200"
                        placeholder="nama@domain.com">
                </div>
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1">
                    Kata Sandi <span class="text-red-500">*</span>
                </label>
                <div class="relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-solid fa-lock text-[11px]"></i>
                    </div>
                    <input :type="showPass ? 'text' : 'password'" name="password" id="password" required
                        class="block w-full pl-8 pr-9 py-2 bg-gray-50 border border-gray-200 rounded-xl text-gray-900 text-xs sm:text-sm placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-all duration-200"
                        placeholder="Min. 6 karakter">
                    <button type="button" @click="showPass = !showPass" 
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none text-xs transition">
                        <i class="fa-solid" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                    </button>
                </div>
            </div>

            <!-- Konfirmasi Password -->
            <div>
                <label for="password_confirmation" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1">
                    Konfirmasi Sandi <span class="text-red-500">*</span>
                </label>
                <div class="relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-solid fa-shield-check text-[11px]"></i>
                    </div>
                    <input :type="showConfirmPass ? 'text' : 'password'" name="password_confirmation" id="password_confirmation" required
                        class="block w-full pl-8 pr-9 py-2 bg-gray-50 border border-gray-200 rounded-xl text-gray-900 text-xs sm:text-sm placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-all duration-200"
                        placeholder="Ulangi sandi">
                    <button type="button" @click="showConfirmPass = !showConfirmPass" 
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none text-xs transition">
                        <i class="fa-solid" :class="showConfirmPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                    </button>
                </div>
            </div>

            <!-- Nama Instansi / RMU -->
            <div>
                <label for="name_instasi" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1">
                    Nama Instansi / Usaha <span class="text-red-500">*</span>
                </label>
                <div class="relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-solid fa-industry text-[11px]"></i>
                    </div>
                    <input type="text" name="rmu_name" id="name_instasi" value="{{ old('rmu_name') }}" required
                        class="block w-full pl-8 pr-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-gray-900 text-xs sm:text-sm placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-all duration-200"
                        placeholder="Contoh: RMU Sumber Makmur">
                </div>
            </div>

            <!-- No Telepon -->
            <div>
                <label for="phone" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1">
                    No. Telepon / WhatsApp <span class="text-red-500">*</span>
                </label>
                <div class="relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-solid fa-phone text-[11px]"></i>
                    </div>
                    <input type="text" name="phone_number" id="phone" value="{{ old('phone_number') }}" required
                        class="block w-full pl-8 pr-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-gray-900 text-xs sm:text-sm placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-all duration-200"
                        placeholder="081234567890">
                </div>
            </div>

            <!-- Foto Profil (Opsional) -->
            <div class="sm:col-span-2">
                <label for="profile_picture" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1">
                    Foto Profil <span class="text-gray-400 font-normal lowercase">(opsional, JPG/PNG max 2MB)</span>
                </label>
                <div class="flex items-center gap-3 bg-gray-50 border border-gray-200 p-2 rounded-xl">
                    <div class="w-9 h-9 rounded-lg bg-gray-200 flex items-center justify-center text-gray-400 overflow-hidden shrink-0 border border-gray-300">
                        <template x-if="photoPreview">
                            <img :src="photoPreview" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!photoPreview">
                            <i class="fa-solid fa-camera text-sm"></i>
                        </template>
                    </div>
                    <div class="flex-1 min-w-0">
                        <input type="file" name="profile_picture" id="profile_picture" accept="image/*"
                            @change="const file = $event.target.files[0]; if (file) { photoPreview = URL.createObjectURL(file); }"
                            class="block w-full text-xs text-gray-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary hover:file:bg-primary hover:file:text-white transition cursor-pointer">
                    </div>
                </div>
            </div>

        </div>

        <!-- Submit Button -->
        <div class="pt-1">
            <button type="submit" 
                class="w-full flex items-center justify-center gap-2 py-2.5 px-5 rounded-xl text-white bg-primary hover:bg-primary-600 active:scale-[0.99] font-semibold text-sm shadow-lg shadow-primary/25 hover:shadow-primary/40 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-all duration-200">
                <i class="fa-solid fa-paper-plane text-xs"></i>
                <span>Daftar Akun Client</span>
            </button>
        </div>
    </form>

    <!-- Footer link to Login -->
    <div class="border-t border-gray-100 pt-3 text-center">
        <p class="text-xs text-gray-600">
            Sudah memiliki akun? 
            <a href="{{ Route::has('iot.login') ? route('iot.login') : route('login') }}" class="font-bold text-primary hover:text-primary-700 hover:underline transition ml-1">
                Masuk di sini
            </a>
        </p>
    </div>

</div>
@endsection
