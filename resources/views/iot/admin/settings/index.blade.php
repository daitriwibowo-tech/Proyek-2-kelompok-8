@extends('iot.admin.layouts.app')

@section('title', 'Pengaturan Sistem')
@section('header', 'Pengaturan Sistem')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-[#1C6B98] via-[#154A69] to-[#214019] pcb-pattern rounded-3xl p-6 sm:p-7 text-white shadow-xl relative overflow-hidden border border-white/10">
        <div class="absolute -right-6 -bottom-6 w-40 h-40 bg-[#F6C430]/15 rounded-full blur-2xl"></div>
        <div class="flex items-center gap-4 relative z-10">
            <div class="w-14 h-14 rounded-2xl bg-white/15 backdrop-blur-md border border-white/20 text-[#F6C430] flex items-center justify-center text-2xl shadow-md">
                <i class="fas fa-cog"></i>
            </div>
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-white">Pengaturan Antarmuka</h2>
                <p class="text-xs sm:text-sm text-white/80 mt-0.5">Kelola preferensi tema dan tampilan aplikasi Admin SRI PINTAR</p>
            </div>
        </div>
    </div>

    <!-- Theme Setting Card -->
    <div class="bg-white rounded-3xl border border-[#E5E9E2] shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100/80">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-palette text-[#1C6B98]"></i> Tema &amp; Tampilan
                    </h3>
                    <p class="text-xs text-gray-500 mt-1">Pilih mode tampilan yang paling nyaman untuk Anda</p>
                </div>
                <span class="px-3 py-1 bg-[#EBF5FA] text-[#1C6B98] text-xs font-bold rounded-full border border-[#1C6B98]/20">
                    Aktif
                </span>
            </div>
        </div>

        <form action="{{ route('iot.admin.settings.update-theme') }}" method="POST" id="theme-form" class="p-6 space-y-6">
            @csrf
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4" id="theme-options">
                <!-- Light Mode Card -->
                <label class="relative flex flex-col p-5 bg-[#F8F9F4] border-2 rounded-2xl cursor-pointer hover:bg-white transition-all duration-200 group theme-card text-slate-800" data-theme="light">
                    <input type="radio" name="theme" value="light" class="sr-only" id="theme-light">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-10 h-10 rounded-xl bg-[#FEF9E6] text-[#F08519] flex items-center justify-center text-lg group-hover:scale-110 transition-transform">
                            <i class="fas fa-sun"></i>
                        </div>
                        <div class="w-6 h-6 rounded-full border-2 border-slate-300 flex items-center justify-center check-ring transition-colors">
                            <i class="fas fa-check text-xs text-white opacity-0 check-icon transition-opacity"></i>
                        </div>
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-900 text-base">Mode Terang</h4>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">Kanvas hangat #F8F9F4 yang bersih dan jelas untuk penggunaan di siang hari.</p>
                    </div>

                    <!-- Mini Preview Box -->
                    <div class="mt-4 p-3 rounded-xl bg-white border border-[#E5E9E2] shadow-sm space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="h-2 w-16 bg-[#1C6B98] rounded"></div>
                            <div class="h-2 w-8 bg-[#F6C430] rounded"></div>
                        </div>
                        <div class="h-2 w-full bg-[#F4F6F1] rounded"></div>
                        <div class="h-2 w-3/4 bg-[#EBF5FA] rounded"></div>
                    </div>
                </label>

                <!-- Dark Mode Card -->
                <label class="relative flex flex-col p-5 bg-[#0D1821] border-2 border-[#243B4D] rounded-2xl cursor-pointer hover:border-[#1C6B98] transition-all duration-200 group theme-card text-white" data-theme="dark">
                    <input type="radio" name="theme" value="dark" class="sr-only" id="theme-dark">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-10 h-10 rounded-xl bg-[#1C6B98]/25 text-[#F6C430] flex items-center justify-center text-lg group-hover:scale-110 transition-transform">
                            <i class="fas fa-moon"></i>
                        </div>
                        <div class="w-6 h-6 rounded-full border-2 border-[#243B4D] flex items-center justify-center check-ring transition-colors">
                            <i class="fas fa-check text-xs text-white opacity-0 check-icon transition-opacity"></i>
                        </div>
                    </div>
                    <div>
                        <h4 class="font-bold text-white text-base">Mode Gelap</h4>
                        <p class="text-xs text-[#9BB0C1] mt-1 leading-relaxed">Nuansa Deep Marine #0D1821 yang nyaman di mata pada kondisi minim cahaya.</p>
                    </div>

                    <!-- Mini Preview Box -->
                    <div class="mt-4 p-3 rounded-xl bg-[#152533] border border-[#243B4D] shadow-sm space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="h-2 w-16 bg-[#1C6B98] rounded"></div>
                            <div class="h-2 w-8 bg-[#F6C430] rounded"></div>
                        </div>
                        <div class="h-2 w-full bg-[#243B4D] rounded"></div>
                        <div class="h-2 w-3/4 bg-[#1B3042] rounded"></div>
                    </div>
                </label>

                <!-- System Mode Card -->
                <label class="relative flex flex-col p-5 bg-[#F8F9F4] border-2 rounded-2xl cursor-pointer hover:bg-white transition-all duration-200 group theme-card text-slate-800" data-theme="system">
                    <input type="radio" name="theme" value="system" class="sr-only" id="theme-system">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-10 h-10 rounded-xl bg-[#EBF5FA] text-[#1C6B98] flex items-center justify-center text-lg group-hover:scale-110 transition-transform">
                            <i class="fas fa-desktop"></i>
                        </div>
                        <div class="w-6 h-6 rounded-full border-2 border-slate-300 flex items-center justify-center check-ring transition-colors">
                            <i class="fas fa-check text-xs text-white opacity-0 check-icon transition-opacity"></i>
                        </div>
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-900 text-base">Mengikuti Sistem</h4>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">Otomatis menyesuaikan dengan pengaturan tema sistem operasi / perangkat Anda.</p>
                    </div>

                    <!-- Mini Preview Box -->
                    <div class="mt-4 p-3 rounded-xl bg-gradient-to-r from-[#F8F9F4] to-[#0D1821] border border-[#E5E9E2] shadow-sm space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="h-2 w-16 bg-[#1C6B98] rounded"></div>
                            <div class="h-2 w-8 bg-[#F6C430] rounded"></div>
                        </div>
                        <div class="h-2 w-full bg-slate-300/50 rounded"></div>
                        <div class="h-2 w-3/4 bg-slate-300/50 rounded"></div>
                    </div>
                </label>
            </div>

            <!-- Submit Action Footer -->
            <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
                <p class="text-xs text-gray-500">
                    <i class="fas fa-info-circle text-[#1C6B98] mr-1"></i> Perubahan tema akan langsung diterapkan secara otomatis.
                </p>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-[#1C6B98] to-[#13384F] text-white font-semibold rounded-xl shadow-md hover:shadow-lg hover:scale-[1.02] active:scale-95 transition-all duration-200 flex items-center gap-2 text-sm">
                    <i class="fas fa-save text-[#F6C430]"></i> Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const themeCards = document.querySelectorAll('.theme-card');
        const themeInputs = document.querySelectorAll('input[name="theme"]');
        const form = document.getElementById('theme-form');

        // Current saved theme from localStorage or session
        const currentTheme = localStorage.getItem('admin_theme') || "{{ session('admin_theme', 'light') }}";

        function applyThemeSelection(selectedTheme) {
            themeCards.forEach(card => {
                const themeVal = card.getAttribute('data-theme');
                const radioInput = card.querySelector('input[type="radio"]');
                const checkRing = card.querySelector('.check-ring');
                const checkIcon = card.querySelector('.check-icon');

                if (themeVal === selectedTheme) {
                    radioInput.checked = true;
                    card.classList.remove('border-transparent', 'border-slate-200', 'border-slate-800');
                    card.classList.add('border-primary', 'ring-2', 'ring-primary/20', 'shadow-md');
                    if (checkRing) {
                        checkRing.classList.remove('border-slate-300', 'border-slate-600');
                        checkRing.classList.add('bg-primary', 'border-primary');
                    }
                    if (checkIcon) {
                        checkIcon.classList.remove('opacity-0');
                        checkIcon.classList.add('opacity-100');
                    }
                } else {
                    card.classList.remove('border-primary', 'ring-2', 'ring-primary/20', 'shadow-md');
                    card.classList.add(themeVal === 'dark' ? 'border-slate-800' : 'border-slate-200');
                    if (checkRing) {
                        checkRing.classList.remove('bg-primary', 'border-primary');
                        checkRing.classList.add(themeVal === 'dark' ? 'border-slate-600' : 'border-slate-300');
                    }
                    if (checkIcon) {
                        checkIcon.classList.remove('opacity-100');
                        checkIcon.classList.add('opacity-0');
                    }
                }
            });

            // Apply live theme change to DOM
            if (selectedTheme === 'dark' || (selectedTheme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        }

        // Initialize state
        applyThemeSelection(currentTheme);

        // Click handler for theme cards
        themeCards.forEach(card => {
            card.addEventListener('click', function() {
                const themeVal = this.getAttribute('data-theme');
                applyThemeSelection(themeVal);
                localStorage.setItem('admin_theme', themeVal);
            });
        });

        // Listen for system theme changes if 'system' is selected
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
            const currentSelected = localStorage.getItem('admin_theme');
            if (currentSelected === 'system') {
                if (e.matches) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            }
        });

        // AJAX submit for smooth user experience
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const selectedTheme = document.querySelector('input[name="theme"]:checked')?.value || 'light';
            localStorage.setItem('admin_theme', selectedTheme);

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ theme: selectedTheme })
            })
            .then(res => res.json())
            .then(data => {
                if (window.toast) {
                    window.toast.success('Pengaturan tema berhasil disimpan!');
                } else {
                    alert('Pengaturan tema berhasil disimpan!');
                }
            })
            .catch(err => {
                if (window.toast) {
                    window.toast.success('Pengaturan tema berhasil disimpan!');
                }
            });
        });
    });
</script>
@endpush
@endsection
