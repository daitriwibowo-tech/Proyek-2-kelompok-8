@extends('iot.client.layouts.app')

@section('title', 'Profil Saya')
@section('header', 'Pengaturan Profil')

@section('content')
    <div class="max-w-5xl mx-auto space-y-6">
        <!-- Alert Messages -->
        @if (session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg shadow-sm" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg shadow-sm">
                <div class="flex items-start">
                    <i class="fas fa-exclamation-circle mr-2 mt-0.5"></i>
                    <div>
                        <p class="font-medium">Terjadi kesalahan:</p>
                        <ul class="list-disc list-inside text-sm mt-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <!-- Profile Header -->
        <div class="bg-white rounded-3xl shadow-lg overflow-hidden border border-[#E5E9E2]">
            <div class="bg-gradient-to-r from-[#1C6B98] via-[#17577B] to-[#214019] pcb-pattern px-6 py-8 relative overflow-hidden">
                <div class="absolute -right-10 -bottom-10 w-56 h-56 bg-[#F6C430]/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex flex-col md:flex-row items-center gap-6">
                    <div class="relative group">
                        @if ($user->profile_picture)
                            <img src="{{ Storage::url($user->profile_picture) }}"
                                class="w-24 h-24 rounded-3xl object-cover border-4 border-white/30 shadow-lg">
                        @else
                            <div
                                class="w-24 h-24 rounded-3xl bg-white/15 backdrop-blur-md flex items-center justify-center text-[#F6C430] text-4xl font-extrabold border-4 border-white/25 shadow-lg">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                        @endif
                    </div>
                    <div class="text-center md:text-left">
                        <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-white/15 text-[#FEF9E6] border border-white/20 mb-2">
                            <i class="fas fa-building mr-1.5 text-[#F6C430] text-xs"></i> Akun Client RMU
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">{{ $user->name }}</h2>
                        <p class="text-white/85 text-sm font-medium">@ {{ $user->username }}</p>
                        <p class="text-white/75 text-xs sm:text-sm mt-1">{{ $user->email }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Informasi Akun -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-xl transition-shadow duration-300">
                <div class="border-b border-gray-200 px-6 py-4 bg-gradient-to-r from-gray-50 to-white">
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 bg-primary/10 rounded-lg flex items-center justify-center">
                            <i class="fas fa-user-circle text-primary text-lg"></i>
                        </div>
                        <h3 class="font-semibold text-gray-800 text-lg">Informasi Akun</h3>
                    </div>
                </div>
                <form method="POST" action="{{ route('iot.client.profile.update') }}" enctype="multipart/form-data"
                    class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-user text-gray-400 mr-1"></i> Nama Lengkap
                        </label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                        @error('name')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-at text-gray-400 mr-1"></i> Username
                        </label>
                        <input type="text" name="username" value="{{ old('username', $user->username) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                        @error('username')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-envelope text-gray-400 mr-1"></i> Email
                        </label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                        @error('email')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-camera text-gray-400 mr-1"></i> Foto Profil
                        </label>
                        <input type="file" name="profile_picture" accept="image/*"
                            class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-secondary/20 file:text-primary hover:file:bg-secondary/30 transition-all cursor-pointer">
                        <p class="text-xs text-gray-400 mt-1">
                            <i class="fas fa-info-circle mr-1"></i> Format: JPG, PNG, GIF. Max 2MB
                        </p>
                    </div>

                    <div class="bg-blue-50 rounded-lg p-3 border border-blue-200">
                        <p class="text-xs text-blue-700">
                            <i class="fas fa-info-circle mr-1"></i>
                            Role: <strong>{{ ucfirst($user->role->role_name) }}</strong> |
                            ID User: #{{ $user->id }}
                        </p>
                    </div>

                    <button type="submit"
                        class="w-full bg-gradient-to-r from-primary to-dark text-white py-2.5 rounded-lg hover:shadow-lg transition-all duration-200 font-medium transform hover:scale-[1.02]">
                        <i class="fas fa-save mr-2"></i> Simpan Perubahan
                    </button>
                </form>
            </div>

            <!-- Informasi RMU -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-xl transition-shadow duration-300">
                <div class="border-b border-gray-200 px-6 py-4 bg-gradient-to-r from-gray-50 to-white">
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-building text-blue-600 text-lg"></i>
                        </div>
                        <h3 class="font-semibold text-gray-800 text-lg">Informasi RMU</h3>
                    </div>
                </div>
                <form method="POST" action="{{ route('iot.client.profile.client') }}" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-building text-gray-400 mr-1"></i> Nama RMU
                        </label>
                        <input type="text" name="rmu_name" value="{{ old('rmu_name', $client->rmu_name) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                        @error('rmu_name')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-phone text-gray-400 mr-1"></i> No. Telepon
                        </label>
                        <input type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                        @error('phone_number')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-xs text-gray-500">ID Client</p>
                                <p class="text-sm font-mono font-semibold text-gray-800">#{{ $client->id }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">User ID</p>
                                <p class="text-sm font-mono font-semibold text-gray-800">#{{ $user->id }}</p>
                            </div>
                            <div class="col-span-2">
                                <p class="text-xs text-gray-500">Bergabung sejak</p>
                                <p class="text-sm text-gray-700">{{ $client->created_at->translatedFormat('d F Y') }}</p>
                            </div>
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full bg-gradient-to-r from-[#46863C] to-[#214019] text-white py-2.5 rounded-xl hover:shadow-lg transition-all duration-200 font-semibold transform hover:scale-[1.01]">
                        <i class="fas fa-save mr-2 text-[#F6C430]"></i> Simpan Perubahan RMU
                    </button>
                </form>
            </div>

            <!-- Ganti Password -->
            <div
                class="lg:col-span-2 bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-xl transition-shadow duration-300">
                <div class="border-b border-gray-200 px-6 py-4 bg-gradient-to-r from-gray-50 to-white">
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 bg-amber-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-lock text-amber-600 text-lg"></i>
                        </div>
                        <h3 class="font-semibold text-gray-800 text-lg">Ganti Password</h3>
                    </div>
                </div>
                <form method="POST" action="{{ route('iot.client.profile.password') }}" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-key text-gray-400 mr-1"></i> Password Saat Ini
                            </label>
                            <input type="password" name="current_password"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all"
                                required>
                            @error('current_password')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-lock text-gray-400 mr-1"></i> Password Baru
                            </label>
                            <input type="password" name="new_password"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all"
                                required>
                            @error('new_password')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-check-circle text-gray-400 mr-1"></i> Konfirmasi Password Baru
                            </label>
                            <input type="password" name="new_password_confirmation"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all"
                                required>
                        </div>
                    </div>

                    <div class="bg-amber-50 rounded-lg p-4 border border-amber-200">
                        <div class="flex items-start space-x-2">
                            <i class="fas fa-info-circle text-amber-600 mt-0.5"></i>
                            <div class="text-xs text-amber-700">
                                <p class="font-medium">Ketentuan Password:</p>
                                <ul class="list-disc list-inside mt-1 space-y-0.5">
                                    <li>Minimal 6 karakter</li>
                                    <li>Pastikan password baru berbeda dari password lama</li>
                                    <li>Gunakan kombinasi huruf, angka, dan simbol untuk keamanan lebih baik</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full md:w-auto bg-gradient-to-r from-amber-500 to-amber-600 text-white py-2.5 px-6 rounded-lg hover:shadow-lg transition-all duration-200 font-medium transform hover:scale-[1.02]">
                        <i class="fas fa-key mr-2"></i> Ganti Password
                    </button>
                </form>
            </div>
        </div>

        <!-- Statistics Cards -->
        {{-- <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl shadow-lg p-6 hover:shadow-xl transition-all duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Total Warehouse</p>
                    <p class="text-2xl font-bold text-primary">{{ $user->client->warehouses->count() ?? 0 }}</p>
                </div>
                <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center">
                    <i class="fas fa-warehouse text-primary text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-lg p-6 hover:shadow-xl transition-all duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Total Bed Dryer</p>
                    <p class="text-2xl font-bold text-secondary">{{ $user->client->warehouses->sum(function($w) { return $w->bedDryers->count(); }) ?? 0 }}</p>
                </div>
                <div class="w-12 h-12 bg-secondary/20 rounded-xl flex items-center justify-center">
                    <i class="fas fa-fire text-secondary text-xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-lg p-6 hover:shadow-xl transition-all duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Total Device</p>
                    <p class="text-2xl font-bold text-accent">{{ $user->client->iotPartners->count() ?? 0 }}</p>
                </div>
                <div class="w-12 h-12 bg-accent/10 rounded-xl flex items-center justify-center">
                    <i class="fas fa-microchip text-accent text-xl"></i>
                </div>
            </div>
        </div>
    </div> --}}
    </div>
@endsection
