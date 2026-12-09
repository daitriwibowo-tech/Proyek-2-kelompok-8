@php
    $logoPath = 'images/LogoSriPintar.png';
    $hasLogoImage = file_exists(public_path($logoPath));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Admin - @yield('title')</title>

    <!-- Favicon / Tab Logo -->
    @if($hasLogoImage)
        <link rel="icon" type="image/png" href="{{ asset($logoPath) }}">
        <link rel="apple-touch-icon" href="{{ asset($logoPath) }}">
    @else
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    @endif
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Alpine.js untuk interaksi click dropdown -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @vite(['resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#1C6B98',
                        secondary: '#F6C430',
                        paddy: '#46863C',
                        forest: '#214019',
                        gold: '#F6C430',
                        amberBrand: '#F08519',
                        background: '#F8F9F4',
                        accent: '#F08519',
                        dark: '#13384F',
                    },
                    fontFamily: {
                        'sans': ['"Plus Jakarta Sans"', 'Inter', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.3s ease-in-out',
                        'slide-in': 'slideIn 0.3s ease-out',
                        'toast-in': 'toastIn 0.3s ease-out',
                        'toast-out': 'toastOut 0.3s ease-in forwards',
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' },
                        },
                        slideIn: {
                            '0%': { transform: 'translateX(-100%)' },
                            '100%': { transform: 'translateX(0)' },
                        },
                        toastIn: {
                            '0%': { transform: 'translateX(100%)', opacity: '0' },
                            '100%': { transform: 'translateX(0)', opacity: '1' },
                        },
                        toastOut: {
                            '0%': { transform: 'translateX(0)', opacity: '1' },
                            '100%': { transform: 'translateX(100%)', opacity: '0' },
                        },
                    },
                }
            }
        }
    </script>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('admin_theme') || "{{ session('admin_theme', 'light') }}";
            if (savedTheme === 'dark' || (savedTheme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>
    <style>
        * {
            -webkit-tap-highlight-color: transparent;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }

        /* Subtle PCB Circuit-Node Pattern inspired by SRI PINTAR Logo */
        .pcb-pattern {
            position: relative;
        }
        .pcb-pattern::before {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image:
                radial-gradient(circle at 18px 18px, rgba(246, 196, 48, 0.22) 2px, transparent 2.5px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.06) 1px, transparent 1px),
                linear-gradient(rgba(255, 255, 255, 0.06) 1px, transparent 1px);
            background-size: 36px 36px, 36px 36px, 36px 36px;
            border-radius: inherit;
            z-index: 0;
        }

        /* Dark Mode CSS Rules (SRI PINTAR Deep Marine Palette) */
        html.dark body {
            background-color: #0D1821 !important;
            color: #F3F7F5 !important;
        }

        html.dark .bg-white {
            background-color: #152533 !important;
            color: #F3F7F5 !important;
            border-color: #243B4D !important;
        }

        html.dark header {
            background-color: rgba(13, 24, 33, 0.92) !important;
            border-color: #243B4D !important;
        }

        html.dark .text-gray-900,
        html.dark .text-gray-800,
        html.dark .text-gray-700 {
            color: #F3F7F5;
        }

        html.dark .text-gray-600,
        html.dark .text-gray-500,
        html.dark .text-gray-400 {
            color: #9BB0C1;
        }

        html.dark .bg-gray-50,
        html.dark .bg-slate-50,
        html.dark .bg-gray-100 {
            background-color: #1B3042;
            color: #F3F7F5;
        }

        html.dark .border-gray-100,
        html.dark .border-gray-200 {
            border-color: #243B4D;
        }

        html.dark input,
        html.dark select,
        html.dark textarea {
            background-color: #0D1821 !important;
            color: #F3F7F5 !important;
            border-color: #243B4D !important;
        }

        html.dark .divide-gray-100 > * + * {
            border-color: #243B4D;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #1C6B98;
            border-radius: 999px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #155275;
        }
        
        /* Smooth transitions */
        .sidebar-transition {
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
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
            top: 100px;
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
        
        /* Focus styles */
        .focus-ring:focus {
            outline: none;
            ring: 2px solid #9CD5FF;
            ring-offset: 2px;
        }
    </style>
</head>
<body class="bg-background font-sans antialiased">

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container"></div>

    <!-- Mobile menu overlay -->
    <div id="sidebar-overlay" class="sidebar-overlay fixed inset-0 bg-black/50 z-30 opacity-0 pointer-events-none transition-opacity lg:hidden"></div>

    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside id="sidebar" class="sidebar-transition fixed inset-y-0 left-0 z-40 w-72 bg-gradient-to-b from-[#13384F] via-[#122D40] to-[#132615] text-white transform -translate-x-full lg:relative lg:translate-x-0 shadow-2xl border-r border-white/10">
            <div class="flex flex-col h-full">
                <!-- Logo Area -->
                <div class="flex items-center justify-between px-6 py-5 border-b border-white/10">
                    <div class="flex items-center space-x-3">
                        <div class="w-11 h-11 bg-white/95 border border-white/40 rounded-xl flex items-center justify-center p-1.5 shadow-md overflow-hidden flex-shrink-0">
                            @if($hasLogoImage)
                                <img src="{{ asset($logoPath) }}" alt="Logo SRI PINTAR" class="w-full h-full object-contain">
                            @else
                                <i class="fas fa-user-cog text-xl text-[#1C6B98]"></i>
                            @endif
                        </div>
                        <div>
                            <span class="font-extrabold text-lg tracking-tight block leading-none">SRI <span class="text-[#F6C430]">PINTAR</span></span>
                            <p class="text-[11px] text-white/65 mt-1 font-medium">Admin Management Panel</p>
                        </div>
                    </div>
                    <button id="sidebar-close" class="lg:hidden text-white/70 hover:text-white transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 px-4 py-6 overflow-y-auto">
                    <div class="space-y-1">
                        <a href="{{ route('iot.admin.dashboard') }}" class="flex items-center px-4 py-3 rounded-xl hover:bg-white/10 transition-all duration-200 group @if(request()->routeIs('iot.admin.dashboard')) bg-white/10 shadow-lg @endif">
                            <i class="fas fa-tachometer-alt w-5 text-secondary group-hover:scale-110 transition-transform"></i>
                            <span class="ml-3 font-medium">Dashboard</span>
                            @if(request()->routeIs('iot.admin.dashboard'))
                                <div class="ml-auto w-1 h-8 bg-secondary rounded-full"></div>
                            @endif
                        </a>
                        
                        {{-- <a href="{{ route('iot.admin.users') }}" class="flex items-center px-4 py-3 rounded-xl hover:bg-white/10 transition-all duration-200 group @if(request()->routeIs('iot.admin.users')) bg-white/10 shadow-lg @endif">
                            <i class="fas fa-users w-5 text-secondary group-hover:scale-110 transition-transform"></i>
                            <span class="ml-3 font-medium">Manajemen User</span>
                            @if(request()->routeIs('iot.admin.users'))
                                <div class="ml-auto w-1 h-8 bg-secondary rounded-full"></div>
                            @endif
                        </a> --}}
                    </div>

                    <!-- Master Data Group -->
                    <div class="mt-8">
                        <div class="flex items-center space-x-2 px-4 mb-3">
                            <i class="fas fa-layer-group text-xs text-white/40"></i>
                            <div class="text-xs font-semibold text-white/40 uppercase tracking-wider">Master Data</div>
                        </div>
                        <div class="space-y-1">
                            {{-- <a href="{{ route('iot.admin.component_categories.index') }}" class="flex items-center px-4 py-2.5 rounded-xl hover:bg-white/10 transition-all duration-200 group @if(request()->routeIs('iot.admin.component_categories*')) bg-white/20 @endif">
                                <i class="fas fa-folder-open w-5 @if(request()->routeIs('iot.admin.component_categories*')) text-secondary @else text-white/60 @endif group-hover:scale-110 group-hover:text-secondary transition-all duration-200"></i>
                                <span class="ml-3 text-sm font-medium">Kategori Komponen</span>
                                @if(request()->routeIs('iot.admin.component_categories*'))
                                    <div class="ml-auto w-1 h-4 bg-secondary rounded-full"></div>
                                @endif
                            </a> --}}
                            <a href="{{ route('iot.admin.iot_types.index') }}" class="flex items-center px-4 py-2.5 rounded-xl hover:bg-white/10 transition-all duration-200 group @if(request()->routeIs('iot.admin.iot_types*')) bg-white/20 @endif">
                                <i class="fas fa-tags w-5 @if(request()->routeIs('iot.admin.iot_types*')) text-secondary @else text-white/60 @endif group-hover:scale-110 group-hover:text-secondary transition-all duration-200"></i>
                                <span class="ml-3 text-sm font-medium">Tipe IOT</span>
                                @if(request()->routeIs('iot.admin.iot_types*'))
                                    <div class="ml-auto w-1 h-4 bg-secondary rounded-full"></div>
                                @endif
                            </a>
                            <a href="{{ route('iot.admin.grain_types.index') }}" class="flex items-center px-4 py-2.5 rounded-xl hover:bg-white/10 transition-all duration-200 group @if(request()->routeIs('iot.admin.grain_types*')) bg-white/20 @endif">
                                <i class="fas fa-seedling w-5 @if(request()->routeIs('iot.admin.grain_types*')) text-secondary @else text-white/60 @endif group-hover:scale-110 group-hover:text-secondary transition-all duration-200"></i>
                                <span class="ml-3 text-sm font-medium">Tipe Gabah</span>
                                @if(request()->routeIs('iot.admin.grain_types*'))
                                    <div class="ml-auto w-1 h-4 bg-secondary rounded-full"></div>
                                @endif
                            </a>
                            {{-- <a href="{{ route('iot.admin.token-balances.index') }}" class="flex items-center px-4 py-2.5 rounded-xl hover:bg-white/10 transition-all duration-200 group @if(request()->routeIs('iot.admin.token-balances*')) bg-white/20 @endif">
                                <i class="fas fa-coins w-5 @if(request()->routeIs('iot.admin.token-balances*')) text-secondary @else text-white/60 @endif group-hover:scale-110 group-hover:text-secondary transition-all duration-200"></i>
                                <span class="ml-3 text-sm font-medium">Saldo Token</span>
                                @if(request()->routeIs('iot.admin.token-balances*'))
                                    <div class="ml-auto w-1 h-4 bg-secondary rounded-full"></div>
                                @endif
                            </a> --}}
                            {{-- <a href="{{ route('iot.admin.ml-models.index') }}" class="flex items-center px-4 py-2.5 rounded-xl hover:bg-white/10 transition-all duration-200 group @if(request()->routeIs('iot.admin.ml-models*')) bg-white/20 @endif">
                                <i class="fas fa-brain w-5 @if(request()->routeIs('iot.admin.ml-models*')) text-secondary @else text-white/60 @endif group-hover:scale-110 group-hover:text-secondary transition-all duration-200"></i>
                                <span class="ml-3 text-sm font-medium">Model ML</span>
                                @if(request()->routeIs('iot.admin.ml-models*'))
                                    <div class="ml-auto w-1 h-4 bg-secondary rounded-full"></div>
                                @endif
                            </a> --}}
                            <a href="{{ route('iot.admin.operation_thresholds.index') }}" class="flex items-center px-4 py-2.5 rounded-xl hover:bg-white/10 transition-all duration-200 group @if(request()->routeIs('iot.admin.operation_thresholds*')) bg-white/20 @endif">
                                <i class="fas fa-sliders-h w-5 @if(request()->routeIs('iot.admin.operation_thresholds*')) text-secondary @else text-white/60 @endif group-hover:scale-110 group-hover:text-secondary transition-all duration-200"></i>
                                <span class="ml-3 text-sm font-medium">Operasi & Threshold</span>
                                @if(request()->routeIs('iot.admin.operation_thresholds*'))
                                    <div class="ml-auto w-1 h-4 bg-secondary rounded-full"></div>
                                @endif
                            </a>
                        </div>
                    </div>

                    <!-- IoT Management Group -->
                    <div class="mt-8">
                        <div class="flex items-center space-x-2 px-4 mb-3">
                            <i class="fas fa-microchip text-xs text-white/40"></i>
                            <div class="text-xs font-semibold text-white/40 uppercase tracking-wider">IoT Management</div>
                        </div>
                        <div class="space-y-1">

                            <a href="{{ route('iot.admin.iot_devices.index') }}" class="flex items-center px-4 py-2.5 rounded-xl hover:bg-white/10 transition-all duration-200 group @if(request()->routeIs('iot.admin.iot_devices*')) bg-white/20 @endif">
                                <i class="fas fa-microchip w-5 @if(request()->routeIs('iot.admin.iot_devices*')) text-secondary @else text-white/60 @endif group-hover:scale-110 group-hover:text-secondary transition-all duration-200"></i>
                                <span class="ml-3 text-sm font-medium">Perangkat IOT</span>
                                @if(request()->routeIs('iot.admin.iot_devices*'))
                                    <div class="ml-auto w-1 h-4 bg-secondary rounded-full"></div>
                                @endif
                            </a>
                            <a href="{{ route('iot.admin.device-claim.index') }}" class="flex items-center px-4 py-2.5 rounded-xl hover:bg-white/10 transition-all duration-200 group @if(request()->routeIs('iot.admin.device-claim*')) bg-white/20 @endif">
                                <i class="fas fa-handshake w-5 @if(request()->routeIs('iot.admin.device-claim*')) text-secondary @else text-white/60 @endif group-hover:scale-110 group-hover:text-secondary transition-all duration-200"></i>
                                <span class="ml-3 text-sm font-medium">Klaim Perangkat</span>
                                @if(request()->routeIs('iot.admin.device-claim*'))
                                    <div class="ml-auto w-1 h-4 bg-secondary rounded-full"></div>
                                @endif
                            </a>
                        </div>
                    </div>

                    <div class="mt-8">
                        <div class="flex items-center space-x-2 px-4 mb-3">
                            <i class="fas fa-tools text-xs text-white/40"></i>
                            <div class="text-xs font-semibold text-white/40 uppercase tracking-wider">Setting</div>
                        </div>
                        <div class="space-y-1">
                            <a href="{{ route('iot.admin.settings.index') }}" class="flex items-center px-4 py-2.5 rounded-xl hover:bg-white/10 transition-all duration-200 group @if(request()->routeIs('iot.admin.settings*')) bg-white/20 @endif">
                                <i class="fas fa-cog w-5 @if(request()->routeIs('iot.admin.settings*')) text-secondary @else text-white/60 @endif group-hover:scale-110 group-hover:text-secondary transition-all duration-200"></i>
                                <span class="ml-3 text-sm font-medium">Pengaturan</span>
                                @if(request()->routeIs('iot.admin.settings*'))
                                    <div class="ml-auto w-1 h-4 bg-secondary rounded-full"></div>
                                @endif
                            </a>
                        </div>
                    </div>
                </nav>

                <!-- User Info & Logout -->
                <div class="p-4 border-t border-white/10">
                    <div class="mb-4 p-3 bg-white/5 rounded-xl lg:hidden">
                        <div class="flex items-center space-x-3">
                            @if (Auth::user()->profile_picture)
                                <img src="{{ Storage::url(Auth::user()->profile_picture) }}" class="w-10 h-10 rounded-xl object-cover border border-white/20 shadow-sm shrink-0">
                            @else
                                <div class="w-10 h-10 rounded-xl bg-secondary/20 flex items-center justify-center text-secondary font-bold text-lg shrink-0">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium truncate">{{ Auth::user()->name }}</p>
                                <p class="text-xs text-white/50 truncate">{{ Auth::user()->email ?? 'admin@example.com' }}</p>
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('iot.logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center w-full px-4 py-2.5 rounded-xl hover:bg-red-500/20 transition-all duration-200 group text-white/80 hover:text-red-400">
                            <i class="fas fa-sign-out-alt w-5 group-hover:rotate-180 transition-transform duration-300"></i>
                            <span class="ml-3 text-sm font-medium">Logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Modern Header -->
            <header class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-md border-b border-gray-200 dark:border-slate-800 sticky top-0 z-30 transition-colors duration-200">
                <div class="flex justify-between items-center px-4 py-4 lg:px-8">
                    <div class="flex items-center space-x-3">
                        <div class="lg:hidden">
                            <button id="menu-toggle" class="w-10 h-10 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-slate-700 rounded-xl flex items-center justify-center shadow-sm active:scale-95 transition-all focus:outline-none shrink-0" aria-label="Toggle Menu">
                                <i class="fas fa-bars text-base"></i>
                            </button>
                        </div>
                        <div>
                            <h1 class="text-xl lg:text-2xl font-bold bg-gradient-to-r from-primary to-dark dark:from-white dark:to-slate-300 bg-clip-text text-transparent">
                                @yield('header', 'Dashboard Admin')
                            </h1>
                            <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5 hidden sm:block">
                                Selamat datang kembali, {{ Auth::user()->name }}
                            </p>
                        </div>
                    </div>
                    
                    <!-- Right Side Header Actions -->
                    <div class="flex items-center space-x-4">
                        <!-- Notification Bell -->
                        <button class="relative text-gray-600 dark:text-slate-300 hover:text-primary dark:hover:text-sky-400 transition-colors" id="notification-bell">
                            <i class="fas fa-bell text-lg"></i>
                            <span class="absolute -top-1 -right-1 w-3 h-3 bg-accent rounded-full border-2 border-white dark:border-slate-900"></span>
                        </button>
                        
                        <!-- User Menu Dropdown -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" type="button" class="flex items-center space-x-3 focus:outline-none">
                                @if (Auth::user()->profile_picture)
                                    <img src="{{ Storage::url(Auth::user()->profile_picture) }}" class="w-9 h-9 rounded-xl object-cover border-2 border-primary dark:border-slate-700 shadow-sm shrink-0">
                                @else
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-secondary to-primary flex items-center justify-center text-white font-bold shadow-md shrink-0">
                                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                    </div>
                                @endif
                                <div class="hidden md:block text-left">
                                    <p class="text-sm font-semibold text-gray-800 dark:text-slate-200">{{ Auth::user()->name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-slate-400">Administrator</p>
                                </div>
                                <i class="fas fa-chevron-down hidden md:block text-xs text-gray-500 dark:text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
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
                                 class="absolute right-0 mt-2 w-48 bg-white dark:bg-slate-800 rounded-xl shadow-xl border border-gray-100 dark:border-slate-700/80 z-50 overflow-hidden"
                                 style="display: none;">
                                <a href="{{ route('iot.admin.profile') }}" class="flex items-center px-4 py-2.5 text-sm text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-700/60 rounded-t-xl transition-colors">
                                    <i class="fas fa-user-circle w-4 mr-3 text-primary dark:text-sky-400"></i> Profile Saya
                                </a>
                                <a href="{{ route('iot.admin.settings.index') }}" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-700/60">
                                    <i class="fas fa-cog w-4 mr-3 text-primary dark:text-sky-400"></i> Settings
                                </a>
                                <div class="border-t border-gray-100 dark:border-slate-700/80 my-1"></div>
                                <form method="POST" action="{{ route('iot.logout') }}" class="block">
                                    @csrf
                                    <button type="submit" class="flex items-center w-full px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-b-xl">
                                        <i class="fas fa-sign-out-alt w-4 mr-3"></i> Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content Area with Animation -->
            <main class="flex-1 overflow-y-auto p-4 lg:p-8">
                <div class="animate-fade-in">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Toast JavaScript -->
    <script>
        // Toast Notification System
        class ToastManager {
            constructor() {
                this.container = document.getElementById('toast-container');
                this.toasts = [];
                this.defaultDuration = 5000; // 5 seconds
            }

            /**
             * Show a toast notification
             * @param {string} message - The message to display
             * @param {string} type - Type of toast: 'success', 'error', 'warning', 'info'
             * @param {number} duration - Duration in milliseconds (default: 5000)
             */
            show(message, type = 'info', duration = this.defaultDuration) {
                const toast = this.createToastElement(message, type);
                this.container.appendChild(toast);
                
                const toastId = Date.now();
                this.toasts.push({ id: toastId, element: toast, timeout: null });
                
                // Set auto-remove timeout
                const timeout = setTimeout(() => {
                    this.remove(toastId);
                }, duration);
                
                // Update timeout reference
                const index = this.toasts.findIndex(t => t.id === toastId);
                if (index !== -1) {
                    this.toasts[index].timeout = timeout;
                }
                
                // Add click handler to close button
                const closeBtn = toast.querySelector('.toast-close');
                if (closeBtn) {
                    closeBtn.addEventListener('click', () => this.remove(toastId));
                }
                
                return toastId;
            }
            
            /**
             * Show success toast
             * @param {string} message - Success message
             * @param {number} duration - Duration in milliseconds
             */
            success(message, duration = 4000) {
                return this.show(message, 'success', duration);
            }
            
            /**
             * Show error toast
             * @param {string} message - Error message
             * @param {number} duration - Duration in milliseconds
             */
            error(message, duration = 6000) {
                return this.show(message, 'error', duration);
            }
            
            /**
             * Show warning toast
             * @param {string} message - Warning message
             * @param {number} duration - Duration in milliseconds
             */
            warning(message, duration = 5000) {
                return this.show(message, 'warning', duration);
            }
            
            /**
             * Show info toast
             * @param {string} message - Info message
             * @param {number} duration - Duration in milliseconds
             */
            info(message, duration = 4000) {
                return this.show(message, 'info', duration);
            }
            
            /**
             * Create toast DOM element
             * @param {string} message - Toast message
             * @param {string} type - Toast type
             * @returns {HTMLElement}
             */
            createToastElement(message, type) {
                const config = this.getToastConfig(type);
                const toast = document.createElement('div');
                toast.className = `toast bg-white rounded-xl shadow-lg border-l-4 ${config.borderColor} overflow-hidden`;
                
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
                
                // Add progress bar animation
                const progressBar = toast.querySelector('.progress-bar');
                if (progressBar) {
                    progressBar.style.animation = `shrink ${this.defaultDuration}ms linear forwards`;
                }
                
                return toast;
            }
            
            /**
             * Get toast configuration based on type
             * @param {string} type - Toast type
             * @returns {Object}
             */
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
            
            /**
             * Remove a toast by ID
             * @param {number} toastId
             */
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
            
            /**
             * Remove all toasts
             */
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
        
        // Auto-show session flash messages from Laravel
        document.addEventListener('DOMContentLoaded', function() {
            // Check for Laravel flash messages in session
            @if(session('success'))
                toast.success('{{ session('success') }}');
            @endif
            
            @if(session('error'))
                toast.error('{{ session('error') }}');
            @endif
            
            @if(session('warning'))
                toast.warning('{{ session('warning') }}');
            @endif
            
            @if(session('info'))
                toast.info('{{ session('info') }}');
            @endif
        });
        
        // Make toast available globally
        window.toast = toast;
        
        // Example: Show welcome toast
        // toast.info('Selamat datang di Admin Panel!', 3000);
    </script>

    <script>
        // Mobile menu functionality
        const menuToggle = document.getElementById('menu-toggle');
        const mobileHeaderMenuToggle = document.getElementById('mobile-header-menu-toggle');
        const sidebarClose = document.getElementById('sidebar-close');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('opacity-0', 'pointer-events-none');
            overlay.classList.add('opacity-100', 'pointer-events-auto');
            document.body.style.overflow = 'hidden';
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('opacity-0', 'pointer-events-none');
            overlay.classList.remove('opacity-100', 'pointer-events-auto');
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

        // Close sidebar on window resize if screen becomes desktop
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 1024) {
                closeSidebar();
                document.body.style.overflow = '';
            }
        });

        // Prevent body scroll when sidebar is open on mobile
        document.addEventListener('touchmove', function(e) {
            if (!sidebar.classList.contains('-translate-x-full') && window.innerWidth < 1024) {
                e.preventDefault();
            }
        }, { passive: false });
        
        // Demo notification bell (optional)
        const notificationBell = document.getElementById('notification-bell');
        if (notificationBell) {
            notificationBell.addEventListener('click', function() {
                toast.info('Tidak ada notifikasi baru', 3000);
            });
        }
    </script>

    @stack('scripts')
</body>
</html>