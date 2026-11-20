@php
    $logoPath = 'images/LogoSriPintar.png';
    $hasLogoImage = file_exists(public_path($logoPath));
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Client - @yield('title')</title>

    <!-- Favicon / Tab Logo -->
    @if($hasLogoImage)
        <link rel="icon" type="image/png" href="{{ asset($logoPath) }}">
        <link rel="apple-touch-icon" href="{{ asset($logoPath) }}">
    @else
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Alpine.js untuk interaksi click dropdown -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    {{-- @vite(['resources/js/app.js']) --}}
    @stack('styles')
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            display: inline-block;
            vertical-align: middle;
            line-height: 1;
        }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#355872',
                        secondary: '#9CD5FF',
                        background: '#F7F8F0',
                        accent: '#FFB347',
                        dark: '#2C3E50',
                    },
                    fontFamily: {
                        'sans': ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.3s ease-in-out',
                        'slide-in': 'slideIn 0.3s ease-out',
                        'toast-in': 'toastIn 0.3s ease-out',
                        'toast-out': 'toastOut 0.3s ease-in forwards',
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': {
                                opacity: '0'
                            },
                            '100%': {
                                opacity: '1'
                            },
                        },
                        slideIn: {
                            '0%': {
                                transform: 'translateX(-100%)'
                            },
                            '100%': {
                                transform: 'translateX(0)'
                            },
                        },
                        toastIn: {
                            '0%': {
                                transform: 'translateX(100%)',
                                opacity: '0'
                            },
                            '100%': {
                                transform: 'translateX(0)',
                                opacity: '1'
                            },
                        },
                        toastOut: {
                            '0%': {
                                transform: 'translateX(0)',
                                opacity: '1'
                            },
                            '100%': {
                                transform: 'translateX(100%)',
                                opacity: '0'
                            },
                        },
                    },
                }
            }
        }
    </script>
    <style>
        * {
            -webkit-tap-highlight-color: transparent;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: #355872;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #2c4a62;
        }

        /* Smooth transitions */
        .sidebar-transition {
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .dropdown-menu {
            transition: all 0.2s ease;
        }

        /* Card hover effects */
        .card-hover {
            transition: all 0.3s ease;
        }

        .card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }

        /* Toast container */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 12px;
            pointer-events: none;
        }

        .toast {
            pointer-events: auto;
            min-width: 320px;
            max-width: 420px;
            animation: toastIn 0.3s ease-out;
        }

        .toast-exit {
            animation: toastOut 0.3s ease-in forwards;
        }

        @media (max-width: 640px) {
            .toast-container {
                top: 10px;
                right: 10px;
                left: 10px;
            }

            .toast {
                min-width: auto;
                max-width: none;
                width: 100%;
            }
        }

        /* Sidebar overlay */
        .sidebar-overlay {
            transition: opacity 0.3s ease;
        }

        /* Navbar item hover */
        .nav-item {
            position: relative;
            overflow: hidden;
        }

        .nav-item::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: #355872;
            transition: width 0.3s ease;
        }

        .nav-item:hover::after {
            width: 100%;
        }

        .nav-item-active::after {
            width: 100%;
        }
    </style>
</head>

<body class="bg-background font-sans antialiased">

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container"></div>

    <!-- Mobile menu overlay -->
    <div id="sidebar-overlay"
        class="sidebar-overlay fixed inset-0 bg-black/50 z-30 opacity-0 pointer-events-none transition-opacity lg:hidden">
    </div>

    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside id="sidebar"
            class="sidebar-transition fixed inset-y-0 left-0 z-40 w-72 bg-white shadow-2xl transform -translate-x-full lg:relative lg:translate-x-0">
            <div class="flex flex-col h-full">
                <!-- Logo Area -->
                <div class="flex items-center justify-between px-6 py-5 border-b border-gray-100">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-white border border-gray-200 rounded-xl flex items-center justify-center p-1.5 shadow-md overflow-hidden flex-shrink-0">
                            @if($hasLogoImage)
                                <img src="{{ asset($logoPath) }}" alt="Logo Sri Pintar" class="w-full h-full object-contain">
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-primary to-secondary rounded-lg flex items-center justify-center">
                                    <span class="material-symbols-outlined text-white text-xl">account_circle</span>
                                </div>
                            @endif
                        </div>
                        <div>
                            <span class="font-bold text-xl text-primary tracking-tight">Client Area</span>
                            <p class="text-xs text-gray-500 mt-0.5">Portal Client</p>
                        </div>
                    </div>
                    <button id="sidebar-close" class="lg:hidden text-gray-400 hover:text-gray-600 transition-colors">
                        <span class="material-symbols-outlined text-xl">close</span>
                    </button>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 px-4 py-6 overflow-y-auto">
                    <div class="space-y-1">
                        <a href="{{ route('iot.client.dashboard') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-gray-700 hover:bg-secondary/20 hover:text-primary transition-all duration-200 group @if (request()->routeIs('iot.client.dashboard')) bg-secondary/30 text-primary font-semibold @endif">
                            <span class="material-symbols-outlined text-primary group-hover:scale-110 transition-transform">dashboard</span>
                            <span class="ml-3 text-sm">Dashboard</span>
                            @if (request()->routeIs('iot.client.dashboard'))
                                <div class="ml-auto w-1 h-6 bg-primary rounded-full"></div>
                            @endif
                        </a>

                        <a href="{{ route('iot.client.addresses.index') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-gray-700 hover:bg-secondary/20 hover:text-primary transition-all duration-200 group @if (request()->routeIs('iot.client.addresses.*')) bg-secondary/30 text-primary font-semibold @endif">
                            <span class="material-symbols-outlined text-primary group-hover:scale-110 transition-transform">location_on</span>
                            <span class="ml-3 text-sm">Alamat</span>
                            @if (request()->routeIs('iot.client.addresses.*'))
                                <div class="ml-auto w-1 h-6 bg-primary rounded-full"></div>
                            @endif
                        </a>

                        <a href="{{ route('iot.client.warehouses.index') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-gray-700 hover:bg-secondary/20 hover:text-primary transition-all duration-200 group @if (request()->routeIs('iot.client.warehouses.*')) bg-secondary/30 text-primary font-semibold @endif">
                            <span class="material-symbols-outlined text-primary group-hover:scale-110 transition-transform">warehouse</span>
                            <span class="ml-3 text-sm">Gudang</span>
                            @if (request()->routeIs('iot.client.warehouses.*'))
                                <div class="ml-auto w-1 h-6 bg-primary rounded-full"></div>
                            @endif
                        </a>

                        <a href="{{ route('iot.client.bed_dryers.index') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-gray-700 hover:bg-secondary/20 hover:text-primary transition-all duration-200 group @if (request()->routeIs('iot.client.bed_dryers.*')) bg-secondary/30 text-primary font-semibold @endif">
                            <span class="material-symbols-outlined text-2xl sm:text-3xl">local_fire_department</span>
                            <span class="ml-3 text-sm">Bed Dryer</span>
                            @if (request()->routeIs('iot.client.bed_dryers.*'))
                                <div class="ml-auto w-1 h-6 bg-primary rounded-full"></div>
                            @endif
                        </a>

                        <a href="{{ route('iot.client.devices.index') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-gray-700 hover:bg-secondary/20 hover:text-primary transition-all duration-200 group @if (request()->routeIs('iot.client.devices.*')) bg-secondary/30 text-primary font-semibold @endif">
                            <span class="material-symbols-outlined text-primary group-hover:scale-110 transition-transform">memory</span>
                            <span class="ml-3 text-sm">Device saya</span>
                            @if (request()->routeIs('iot.client.devices.*'))
                                <div class="ml-auto w-1 h-6 bg-primary rounded-full"></div>
                            @endif
                        </a>

                        <a href="{{ route('iot.client.dryers.index') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-gray-700 hover:bg-secondary/20 hover:text-primary transition-all duration-200 group @if (request()->routeIs('iot.client.dryers.*')) bg-secondary/30 text-primary font-semibold @endif">
                            <span class="material-symbols-outlined text-primary group-hover:scale-110 transition-transform">thermostat</span>
                            <span class="ml-3 text-sm">Pengeringan</span>
                            @if (request()->routeIs('iot.client.dryers.*'))
                                <div class="ml-auto w-1 h-6 bg-primary rounded-full"></div>
                            @endif
                        </a>
                    </div>
                </nav>

                <!-- User Info & Logout -->
                <div class="p-4 border-t border-gray-100">
                    <div class="mb-4 p-3 bg-gray-50 rounded-xl lg:hidden">
                        <div class="flex items-center space-x-3">
                            <div
                                class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary/10 to-secondary/10 flex items-center justify-center">
                                @if (Auth::user()->profile_picture)
                                    <img src="{{ Storage::url(Auth::user()->profile_picture) }}"
                                        class="w-8 h-8 rounded-full object-cover border-2 border-primary shadow-sm">
                                @else
                                    <span class="material-symbols-outlined text-primary text-xl">account_circle</span>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-gray-800 truncate">{{ Auth::user()->name }}</p>
                                <p class="text-xs text-gray-500 truncate">
                                    {{ Auth::user()->email ?? 'client@example.com' }}</p>
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('iot.logout') }}">
                        @csrf
                        <button type="submit"
                            class="flex items-center w-full px-4 py-2.5 rounded-xl hover:bg-red-50 transition-all duration-200 group text-gray-700 hover:text-red-600">
                            <span class="material-symbols-outlined text-gray-500 group-hover:text-red-600 transition-transform group-hover:translate-x-1 duration-200">logout</span>
                            <span class="ml-3 text-sm font-medium">Logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Modern Header Navbar -->
            <header class="bg-white/90 backdrop-blur-md border-b border-gray-200 sticky top-0 z-30 transition-colors duration-200">
                <div class="flex justify-between items-center px-4 py-4 lg:px-8">
                    <!-- Page Title -->
                    <div class="flex items-center space-x-3">
                        <div class="lg:hidden">
                            <button id="menu-toggle"
                                class="w-10 h-10 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 rounded-xl flex items-center justify-center shadow-sm active:scale-95 transition-all focus:outline-none shrink-0" aria-label="Toggle Menu">
                                <span class="material-symbols-outlined text-xl">menu</span>
                            </button>
                        </div>
                        <div>
                            <h1 class="text-xl lg:text-2xl font-bold text-primary">
                                @yield('header', 'Dashboard Client')
                            </h1>
                            <p class="text-xs text-gray-500 mt-0.5 hidden sm:block">
                                Selamat datang kembali, {{ Auth::user()->name }}
                            </p>
                        </div>
                    </div>

                    <!-- Right Side Header Actions -->
                    <div class="flex items-center space-x-4">
                        <!-- Notification Bell -->
                        <button class="relative text-gray-600 hover:text-primary transition-colors flex items-center justify-center" id="notification-bell">
                            <span class="material-symbols-outlined text-xl">notifications</span>
                            <span class="absolute -top-1 -right-1 w-3 h-3 bg-accent rounded-full border-2 border-white"></span>
                        </button>
                        
                        <!-- User Menu Dropdown -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" type="button" class="flex items-center space-x-3 focus:outline-none">
                                @if (Auth::user()->profile_picture)
                                    <img src="{{ Storage::url(Auth::user()->profile_picture) }}"
                                        class="w-9 h-9 rounded-xl object-cover border-2 border-primary shadow-sm shrink-0">
                                @else
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-secondary to-primary flex items-center justify-center text-white font-bold shadow-md shrink-0">
                                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                    </div>
                                @endif
                                <div class="hidden md:block text-left">
                                    <p class="text-sm font-semibold text-gray-800">{{ Auth::user()->name }}</p>
                                    <p class="text-xs text-gray-500">Client</p>
                                </div>
                                <span class="material-symbols-outlined hidden md:block text-gray-500 text-lg transition-transform duration-200" :class="{ 'rotate-180': open }">expand_more</span>
                            </button>

                            <!-- Dropdown Menu -->
                            <div x-show="open" 
                                 @click.outside="open = false"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="transform opacity-100 scale-100"
                                 x-transition:leave-end="transform opacity-0 scale-95"
                                 class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-xl border border-gray-100 z-50 overflow-hidden"
                                 style="display: none;">
                                <a href="{{ route('iot.client.profile') }}"
                                    class="flex items-center px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 rounded-t-xl transition-colors">
                                    <span class="material-symbols-outlined text-primary text-lg mr-3">account_circle</span> Profile Saya
                                </a>
                                <a href="{{ route('iot.client.dashboard') }}"
                                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                                    <span class="material-symbols-outlined text-primary text-lg mr-3">dashboard</span> Dashboard
                                </a>
                                <div class="border-t border-gray-100 my-1"></div>
                                <form method="POST" action="{{ route('iot.logout') }}" class="block">
                                    @csrf
                                    <button type="submit"
                                        class="flex items-center w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50 rounded-b-xl">
                                        <span class="material-symbols-outlined text-red-600 text-lg mr-3">logout</span> Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            <!-- Sub Navigation (Optional - for additional tabs) -->
            @hasSection('sub-nav')
                <div class="px-4 lg:px-8 border-t border-gray-100 bg-gray-50/50">
                    @yield('sub-nav')
                </div>
            @endif

            <main class="flex-1 overflow-y-auto p-4 lg:p-8">
                <div class="animate-fade-in">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Toast JavaScript -->
    <script>
        // Toast Notification System (sama seperti admin)
        class ToastManager {
            constructor() {
                this.container = document.getElementById('toast-container');
                this.toasts = [];
                this.defaultDuration = 5000;
            }

            show(message, type = 'info', duration = this.defaultDuration) {
                const toast = this.createToastElement(message, type);
                this.container.appendChild(toast);

                const toastId = Date.now();
                this.toasts.push({
                    id: toastId,
                    element: toast,
                    timeout: null
                });

                const timeout = setTimeout(() => {
                    this.remove(toastId);
                }, duration);

                const index = this.toasts.findIndex(t => t.id === toastId);
                if (index !== -1) {
                    this.toasts[index].timeout = timeout;
                }

                const closeBtn = toast.querySelector('.toast-close');
                if (closeBtn) {
                    closeBtn.addEventListener('click', () => this.remove(toastId));
                }

                return toastId;
            }

            success(message, duration = 4000) {
                return this.show(message, 'success', duration);
            }

            error(message, duration = 6000) {
                return this.show(message, 'error', duration);
            }

            warning(message, duration = 5000) {
                return this.show(message, 'warning', duration);
            }

            info(message, duration = 4000) {
                return this.show(message, 'info', duration);
            }

            createToastElement(message, type) {
                const config = this.getToastConfig(type);
                const toast = document.createElement('div');
                toast.className =
                `toast bg-white rounded-xl shadow-lg border-l-4 ${config.borderColor} overflow-hidden`;

                toast.innerHTML = `
                    <div class="flex items-center p-4">
                        <div class="flex-shrink-0 mr-3">
                            <i class="${config.icon} ${config.iconColor} text-xl"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-800">${config.title}</p>
                            <p class="text-xs text-gray-600 mt-0.5">${message}</p>
                        </div>
                        <button type="button" class="toast-close flex-shrink-0 ml-3 text-gray-400 hover:text-gray-600 transition-colors">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="progress-bar ${config.progressColor}" style="width: 100%; height: 3px;"></div>
                `;

                const progressBar = toast.querySelector('.progress-bar');
                if (progressBar) {
                    progressBar.style.animation = `shrink ${this.defaultDuration}ms linear forwards`;
                }

                return toast;
            }

            getToastConfig(type) {
                const configs = {
                    success: {
                        icon: 'fas fa-check-circle',
                        iconColor: 'text-green-500',
                        borderColor: 'border-green-500',
                        progressColor: 'bg-green-500',
                        title: 'Berhasil!'
                    },
                    error: {
                        icon: 'fas fa-times-circle',
                        iconColor: 'text-red-500',
                        borderColor: 'border-red-500',
                        progressColor: 'bg-red-500',
                        title: 'Gagal!'
                    },
                    warning: {
                        icon: 'fas fa-exclamation-triangle',
                        iconColor: 'text-yellow-500',
                        borderColor: 'border-yellow-500',
                        progressColor: 'bg-yellow-500',
                        title: 'Peringatan'
                    },
                    info: {
                        icon: 'fas fa-info-circle',
                        iconColor: 'text-blue-500',
                        borderColor: 'border-blue-500',
                        progressColor: 'bg-blue-500',
                        title: 'Informasi'
                    }
                };

                return configs[type] || configs.info;
            }

            remove(toastId) {
                const index = this.toasts.findIndex(t => t.id === toastId);
                if (index !== -1) {
                    const toast = this.toasts[index];
                    if (toast.timeout) {
                        clearTimeout(toast.timeout);
                    }

                    toast.element.classList.add('toast-exit');
                    setTimeout(() => {
                        if (toast.element && toast.element.parentNode) {
                            toast.element.remove();
                        }
                    }, 300);

                    this.toasts.splice(index, 1);
                }
            }

            removeAll() {
                this.toasts.forEach(toast => {
                    if (toast.timeout) {
                        clearTimeout(toast.timeout);
                    }
                    toast.element.classList.add('toast-exit');
                    setTimeout(() => {
                        if (toast.element && toast.element.parentNode) {
                            toast.element.remove();
                        }
                    }, 300);
                });
                this.toasts = [];
            }
        }

        // Initialize toast manager
        const toast = new ToastManager();

        // Add progress bar animation style
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shrink {
                from { width: 100%; }
                to { width: 0%; }
            }
        `;
        document.head.appendChild(style);

        // Auto-show session flash messages
        document.addEventListener('DOMContentLoaded', function() {
            @if (session('success'))
                toast.success('{{ session('success') }}');
            @endif

            @if (session('error'))
                toast.error('{{ session('error') }}');
            @endif

            @if (session('warning'))
                toast.warning('{{ session('warning') }}');
            @endif

            @if (session('info'))
                toast.info('{{ session('info') }}');
            @endif
        });

        window.toast = toast;
    </script>

    <script>
        // Mobile sidebar toggle
        const menuToggle = document.getElementById('menu-toggle');
        const mobileHeaderMenuToggle = document.getElementById('mobile-header-menu-toggle');
        const sidebarClose = document.getElementById('sidebar-close');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            if (overlay) {
                overlay.classList.remove('opacity-0', 'pointer-events-none');
                overlay.classList.add('opacity-100', 'pointer-events-auto');
            }
            document.body.style.overflow = 'hidden';
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            if (overlay) {
                overlay.classList.add('opacity-0', 'pointer-events-none');
                overlay.classList.remove('opacity-100', 'pointer-events-auto');
            }
            document.body.style.overflow = '';
        }

        if (menuToggle) {
            menuToggle.addEventListener('click', openSidebar);
        }

        if (mobileHeaderMenuToggle) {
            mobileHeaderMenuToggle.addEventListener('click', openSidebar);
        }

        if (sidebarClose) {
            sidebarClose.addEventListener('click', closeSidebar);
        }

        if (overlay) {
            overlay.addEventListener('click', closeSidebar);
        }

        // Profile dropdown toggle
        const profileBtn = document.getElementById('profileDropdownBtn');
        const profileDropdown = document.getElementById('profileDropdown');
        const dropdownArrow = document.getElementById('dropdownArrow');

        if (profileBtn) {
            profileBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                profileDropdown.classList.toggle('hidden');
                if (dropdownArrow) {
                    dropdownArrow.style.transform = profileDropdown.classList.contains('hidden') ? 'rotate(0deg)' :
                        'rotate(180deg)';
                }
            });
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            if (profileDropdown && !profileDropdown.classList.contains('hidden')) {
                if (!profileBtn?.contains(event.target) && !profileDropdown.contains(event.target)) {
                    profileDropdown.classList.add('hidden');
                    if (dropdownArrow) {
                        dropdownArrow.style.transform = 'rotate(0deg)';
                    }
                }
            }
        });

        // Close sidebar on outside click (mobile)
        document.addEventListener('click', function(event) {
            const isClickInside = sidebar?.contains(event.target) || menuToggle?.contains(event.target);
            if (!isClickInside && window.innerWidth < 1024 && sidebar && !sidebar.classList.contains(
                    '-translate-x-full')) {
                closeSidebar();
            }
        });

        // Close sidebar on window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 1024) {
                closeSidebar();
                document.body.style.overflow = '';
            }
        });

        // Prevent body scroll when sidebar is open on mobile
        document.addEventListener('touchmove', function(e) {
            if (!sidebar?.classList.contains('-translate-x-full') && window.innerWidth < 1024) {
                e.preventDefault();
            }
        }, {
            passive: false
        });
    </script>

    @stack('scripts')

</body>

</html>
