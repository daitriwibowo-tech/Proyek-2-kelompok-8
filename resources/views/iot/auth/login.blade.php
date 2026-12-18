@extends('iot.auth.layouts.app')

@section('title', 'Login')

@section('content')
<div class="bg-white/95 backdrop-blur-md p-6 sm:p-7 rounded-2xl shadow-2xl shadow-black/25 border border-white/60 space-y-5">
    
    <!-- Card Header -->
    <div class="text-center space-y-1">
        <div class="inline-flex p-2.5 rounded-xl bg-[#EBF5FA] text-[#1C6B98] border border-[#1C6B98]/15 mb-1">
            <i class="fa-solid fa-right-to-bracket text-lg"></i>
        </div>
        <h2 class="text-xl sm:text-2xl font-extrabold text-[#1A2421] tracking-tight">Selamat Datang Kembali</h2>
        <p class="text-xs text-[#60706B]">
            Masuk ke sistem monitoring Pengeringan SRI PINTAR
        </p>
    </div>

    <!-- Login Form -->
    <form class="space-y-3.5" method="POST" action="{{ Route::has('iot.login') ? route('iot.login') : route('login') }}" x-data="{ showPassword: false }">
        @csrf

        <!-- Email Field -->
        <div>
            <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1">
                Alamat Email <span class="text-red-500">*</span>
            </label>
            <div class="relative rounded-xl shadow-sm">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <i class="fa-solid fa-envelope text-xs"></i>
                </div>
                <input id="email" name="email" type="email" autocomplete="email" required value="{{ old('email') }}"
                    class="block w-full pl-10 pr-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-gray-900 text-sm placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-all duration-200"
                    placeholder="nama@email.com">
            </div>
        </div>

        <!-- Password Field -->
        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700">
                    Kata Sandi <span class="text-red-500">*</span>
                </label>
            </div>
            <div class="relative rounded-xl shadow-sm">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <i class="fa-solid fa-lock text-xs"></i>
                </div>
                <input id="password" name="password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" required
                    class="block w-full pl-10 pr-10 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-gray-900 text-sm placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary transition-all duration-200"
                    placeholder="••••••••">
                <button type="button" @click="showPassword = !showPassword" 
                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none text-xs transition">
                    <i class="fa-solid" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                </button>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="pt-1">
            <button type="submit" 
                class="w-full flex items-center justify-center gap-2 py-2.5 px-5 rounded-xl text-white bg-primary hover:bg-primary-600 active:scale-[0.99] font-semibold text-sm shadow-lg shadow-primary/25 hover:shadow-primary/40 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-all duration-200">
                <span>Masuk Sekarang</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </button>
        </div>
    </form>

    <!-- Footer link to Register -->
    <div class="border-t border-gray-100 pt-4 text-center">
        <p class="text-xs text-gray-600">
            Belum memiliki akun client? 
            <a href="{{ Route::has('iot.register') ? route('iot.register') : route('register') }}" class="font-bold text-primary hover:text-primary-700 hover:underline transition ml-1">
                Daftar Client Sekarang
            </a>
        </p>
    </div>

</div>
@endsection