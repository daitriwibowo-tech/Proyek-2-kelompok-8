@extends('iot.admin.layouts.app')

@section('title', 'Tambah User')
@section('header', 'Tambah User Baru')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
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
        <span class="text-gray-900 dark:text-slate-100 font-semibold">Tambah User</span>
    </nav>

    <!-- Main Form Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <!-- Card Header -->
        <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/60 bg-gradient-to-r from-blue-50/80 via-indigo-50/30 to-white dark:from-indigo-950/60 dark:via-slate-900 dark:to-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-br from-blue-600 to-indigo-600 rounded-2xl flex items-center justify-center text-white shadow-md shadow-blue-500/20">
                    <i class="fas fa-user-plus text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-slate-100">Tambah Pengguna Baru</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Buat akun pengguna baru dan tentukan hak akses peran (role)</p>
                </div>
            </div>
            {{-- <a href="{{ route('iot.admin.users') }}" class="px-3.5 py-2 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-xs font-semibold flex items-center gap-1.5">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>Kembali</span>
            </a> --}}
        </div>

        <!-- Form Body -->
        <form method="POST" action="{{ route('iot.admin.users.store') }}" enctype="multipart/form-data" class="p-6 md:p-8 space-y-8">
            @csrf

            <!-- Section 1: Credentials & Basic Info -->
            <div class="space-y-4">
                <h3 class="text-sm font-bold text-gray-900 dark:text-slate-100 uppercase tracking-wider flex items-center gap-2 border-b border-gray-100 dark:border-slate-700/60 pb-2">
                    <i class="fas fa-id-card text-primary dark:text-secondary text-base"></i>
                    <span>Informasi Akun Dasar</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Nama Lengkap -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-500 text-xs"></i>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                   class="w-full pl-9 pr-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500 @error('name') border-rose-500 @enderror"
                                   placeholder="Contoh: Ahmad Fauzi">
                        </div>
                        @error('name')
                            <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Username -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                            Username <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <i class="fas fa-at absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-500 text-xs"></i>
                            <input type="text" name="username" value="{{ old('username') }}" required
                                   class="w-full pl-9 pr-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm font-mono text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500 @error('username') border-rose-500 @enderror"
                                   placeholder="ahmad_fauzi">
                        </div>
                        @error('username')
                            <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                            Alamat Email <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <i class="fas fa-envelope absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-500 text-xs"></i>
                            <input type="email" name="email" value="{{ old('email') }}" required
                                   class="w-full pl-9 pr-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500 @error('email') border-rose-500 @enderror"
                                   placeholder="ahmad@example.com">
                        </div>
                        @error('email')
                            <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Telepon -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                            Nomor Telepon / WhatsApp <span class="text-gray-400 dark:text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <div class="relative">
                            <i class="fas fa-phone absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-500 text-xs"></i>
                            <input type="text" name="phone_number" value="{{ old('phone_number') }}"
                                   class="w-full pl-9 pr-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500"
                                   placeholder="081234567890">
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                            Password <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-500 text-xs"></i>
                            <input type="password" id="password_input" name="password" required
                                   class="w-full pl-9 pr-10 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500 @error('password') border-rose-500 @enderror"
                                   placeholder="Minimal 6 karakter">
                            <button type="button" onclick="togglePasswordVisibility('password_input', 'pass_eye')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-400 hover:text-gray-600 dark:hover:text-slate-200 p-1">
                                <i class="fas fa-eye text-xs" id="pass_eye"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Konfirmasi Password -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-200">
                            Konfirmasi Password <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <i class="fas fa-key absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-500 text-xs"></i>
                            <input type="password" id="password_confirm_input" name="password_confirmation" required
                                   class="w-full pl-9 pr-10 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500"
                                   placeholder="Ulangi password">
                            <button type="button" onclick="togglePasswordVisibility('password_confirm_input', 'pass_confirm_eye')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-slate-400 hover:text-gray-600 dark:hover:text-slate-200 p-1">
                                <i class="fas fa-eye text-xs" id="pass_confirm_eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 2: Role Selection Cards -->
            <div class="space-y-4">
                <h3 class="text-sm font-bold text-gray-900 dark:text-slate-100 uppercase tracking-wider flex items-center gap-2 border-b border-gray-100 dark:border-slate-700/60 pb-2">
                    <i class="fas fa-user-shield text-purple-600 dark:text-purple-400 text-base"></i>
                    <span>Pilih Peran & Hak Akses (Role)</span>
                    <span class="text-rose-500 text-xs">*</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" id="role-cards-container">
                    @foreach ($roles as $role)
                        @php
                            $roleName = strtolower($role->role_name);
                            $isSelected = old('role_id') == $role->id;
                            $cardColors = match($roleName) {
                                'super admin' => [
                                    'icon_bg' => 'bg-rose-100 dark:bg-rose-900/40 text-rose-700 dark:text-rose-300',
                                    'icon' => 'fas fa-crown',
                                    'title' => 'Super Admin',
                                    'desc' => 'Akses penuh tanpa batas sistem'
                                ],
                                'admin' => [
                                    'icon_bg' => 'bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300',
                                    'icon' => 'fas fa-shield-alt',
                                    'title' => 'Admin',
                                    'desc' => 'Kelola pengguna & perangkat'
                                ],
                                'technician' => [
                                    'icon_bg' => 'bg-teal-100 dark:bg-teal-900/40 text-teal-700 dark:text-teal-300',
                                    'icon' => 'fas fa-tools',
                                    'title' => 'Teknisi',
                                    'desc' => 'Perawatan & konfigurasi alat IoT'
                                ],
                                'client' => [
                                    'icon_bg' => 'bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300',
                                    'icon' => 'fas fa-building',
                                    'title' => 'Klien / RMU',
                                    'desc' => 'Akses data RMU & alat terhubung'
                                ],
                                default => [
                                    'icon_bg' => 'bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300',
                                    'icon' => 'fas fa-user-cog',
                                    'title' => 'Operator',
                                    'desc' => 'Monitoring & input data pengeringan'
                                ],
                            };
                        @endphp
                        <label class="role-card cursor-pointer border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800/80 rounded-2xl p-4 flex flex-col justify-between hover:border-gray-300 dark:hover:border-slate-600 transition-all relative overflow-hidden group">
                            <input type="radio" name="role_id" value="{{ $role->id }}" 
                                   class="hidden role-radio" 
                                   data-role-name="{{ $roleName }}"
                                   data-role-title="{{ $cardColors['title'] }}"
                                   {{ $isSelected ? 'checked' : '' }} required>
                            
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <div class="w-10 h-10 rounded-xl {{ $cardColors['icon_bg'] }} flex items-center justify-center font-bold text-lg">
                                        <i class="{{ $cardColors['icon'] }}"></i>
                                    </div>
                                    <div class="radio-check w-5 h-5 rounded-full border-2 border-gray-300 dark:border-slate-600 flex items-center justify-center transition-colors">
                                        <i class="fas fa-check text-[10px] text-white hidden"></i>
                                    </div>
                                </div>
                                <h4 class="font-bold text-gray-900 dark:text-slate-100 text-sm capitalize">{{ $cardColors['title'] }}</h4>
                                <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">{{ $cardColors['desc'] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
                @error('role_id')
                    <p class="text-xs text-rose-500 mt-1 flex items-center gap-1"><i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}</p>
                @enderror
            </div>

            <!-- Section 3: Client Specific Fields (RMU) -->
            <div id="client-fields" class="space-y-4 hidden bg-blue-50/50 dark:bg-blue-950/40 border border-blue-100 dark:border-blue-900/50 rounded-2xl p-5 animate-fade-in">
                <h3 class="text-xs font-bold text-blue-900 dark:text-blue-200 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-building text-blue-600 dark:text-blue-400"></i>
                    <span>Informasi Klien / Rice Milling Unit (RMU)</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-blue-900 dark:text-blue-200">
                            Nama RMU / Instansi
                        </label>
                        <div class="relative">
                            <i class="fas fa-warehouse absolute left-3.5 top-1/2 -translate-y-1/2 text-blue-400 text-xs"></i>
                            <input type="text" name="rmu_name" id="rmu_name" value="{{ old('rmu_name') }}"
                                   class="w-full pl-9 pr-4 py-2.5 bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-800 text-gray-900 dark:text-slate-100 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all placeholder:text-gray-400 dark:placeholder:text-slate-500"
                                   placeholder="PT. Agritech Rice Mill">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 4: Profile Picture Upload -->
            <div class="space-y-4">
                <h3 class="text-sm font-bold text-gray-900 dark:text-slate-100 uppercase tracking-wider flex items-center gap-2 border-b border-gray-100 dark:border-slate-700/60 pb-2">
                    <i class="fas fa-camera text-slate-600 dark:text-slate-400 text-base"></i>
                    <span>Foto Profil</span>
                </h3>

                <div class="flex flex-col sm:flex-row items-center gap-5 bg-gray-50/60 dark:bg-slate-700/40 p-4 rounded-2xl border border-gray-100 dark:border-slate-700/60">
                    <div id="photo-preview" class="w-20 h-20 rounded-2xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 flex items-center justify-center overflow-hidden shadow-sm flex-shrink-0">
                        <i class="fas fa-user text-gray-300 dark:text-slate-600 text-3xl"></i>
                    </div>
                    <div class="space-y-2 text-center sm:text-left flex-1">
                        <input type="file" name="profile_picture" id="profile_picture" accept="image/jpeg,image/png,image/jpg" class="hidden">
                        <button type="button" onclick="document.getElementById('profile_picture').click()"
                                class="px-4 py-2 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 hover:border-primary text-gray-700 dark:text-slate-200 hover:text-primary rounded-xl transition-all text-xs font-semibold shadow-sm inline-flex items-center gap-2">
                            <i class="fas fa-upload"></i>
                            <span>Pilih File Gambar</span>
                        </button>
                        <p class="text-[11px] text-gray-400 dark:text-slate-400">Format yang didukung: JPG, PNG (Maksimal 2 MB)</p>
                    </div>
                </div>
            </div>

            <!-- Section 5: Realtime User Preview Card -->
            <div class="bg-gradient-to-r from-slate-900 via-dark to-slate-800 dark:from-slate-950 dark:via-indigo-950 dark:to-slate-900 rounded-2xl p-4 text-white shadow-md border border-white/10 dark:border-slate-700/60">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3.5">
                        <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white backdrop-blur-md">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div>
                            <p class="text-[11px] text-gray-400 font-medium">Ringkasan Pengguna Baru</p>
                            <h4 class="font-bold text-sm text-white" id="preview-name">(Belum Diisi)</h4>
                            <p class="text-xs text-secondary font-mono" id="preview-role">(Belum Dipilih)</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 rounded-full text-xs font-semibold">
                        Draft Baru
                    </span>
                </div>
            </div>

            <!-- Form Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-700/60">
                <a href="{{ route('iot.admin.users') }}" 
                   class="px-5 py-2.5 bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 rounded-xl transition-colors text-sm font-semibold">
                    Batal
                </a>
                <button type="submit" 
                        class="px-6 py-2.5 bg-gradient-to-r from-primary via-dark to-slate-800 dark:from-indigo-600 dark:to-indigo-800 text-white rounded-xl hover:shadow-lg hover:shadow-primary/20 transition-all duration-200 text-sm font-semibold flex items-center gap-2 transform hover:-translate-y-0.5">
                    <i class="fas fa-save"></i>
                    <span>Simpan Pengguna</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function togglePasswordVisibility(inputId, eyeId) {
        const input = document.getElementById(inputId);
        const eye = document.getElementById(eyeId);
        if (input && eye) {
            if (input.type === 'password') {
                input.type = 'text';
                eye.classList.remove('fa-eye');
                eye.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                eye.classList.remove('fa-eye-slash');
                eye.classList.add('fa-eye');
            }
        }
    }

    // Role Selection & Live Preview
    const nameInput = document.querySelector('input[name="name"]');
    const previewName = document.getElementById('preview-name');
    const previewRole = document.getElementById('preview-role');
    const clientFields = document.getElementById('client-fields');
    const roleRadios = document.querySelectorAll('.role-radio');

    function updateRoleUI() {
        let selectedRoleName = '';
        let selectedRoleTitle = '';

        roleRadios.forEach(radio => {
            const card = radio.closest('.role-card');
            const radioCheck = card.querySelector('.radio-check');
            const checkIcon = card.querySelector('.radio-check i');
            const roleName = radio.getAttribute('data-role-name');
            const roleTitle = radio.getAttribute('data-role-title');

            if (radio.checked) {
                selectedRoleName = roleName;
                selectedRoleTitle = roleTitle;
                
                card.classList.add('border-primary', 'bg-primary/5', 'dark:bg-primary/20', 'ring-2', 'ring-primary/20');
                radioCheck.classList.add('bg-primary', 'border-primary');
                radioCheck.classList.remove('border-gray-300', 'dark:border-slate-600');
                checkIcon.classList.remove('hidden');
            } else {
                card.classList.remove('border-primary', 'bg-primary/5', 'dark:bg-primary/20', 'ring-2', 'ring-primary/20');
                radioCheck.classList.remove('bg-primary', 'border-primary');
                radioCheck.classList.add('border-gray-300', 'dark:border-slate-600');
                checkIcon.classList.add('hidden');
            }
        });

        if (previewRole) {
            previewRole.textContent = selectedRoleTitle ? `Role: ${selectedRoleTitle}` : '(Role Belum Dipilih)';
        }

        if (clientFields) {
            if (selectedRoleName === 'client') {
                clientFields.classList.remove('hidden');
            } else {
                clientFields.classList.add('hidden');
            }
        }
    }

    roleRadios.forEach(radio => {
        radio.addEventListener('change', updateRoleUI);
    });

    if (nameInput) {
        nameInput.addEventListener('input', () => {
            const val = nameInput.value.trim();
            if (previewName) {
                previewName.textContent = val !== '' ? val : '(Belum Diisi)';
            }
        });
    }

    updateRoleUI();

    // Photo Preview
    const photoInput = document.getElementById('profile_picture');
    const photoPreview = document.getElementById('photo-preview');

    if (photoInput) {
        photoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    photoPreview.innerHTML = `<img src="${event.target.result}" class="w-full h-full object-cover rounded-2xl">`;
                };
                reader.readAsDataURL(file);
            }
        });
    }
</script>
@endpush
@endsection
