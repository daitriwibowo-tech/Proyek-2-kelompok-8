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
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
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
    </style>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#1C6B98',
                        secondary: '#9CD5FF',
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
    <script>
        (function() {
            const savedTheme = localStorage.getItem('client_theme') || 'light';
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

        /* ==========================================================
           SRI PINTAR Client Portal — Deep Marine Dark Mode
           ========================================================== */
        html.dark body {
            background-color: #0D1821 !important;
            color: #F3F7F5 !important;
        }

        html.dark aside#sidebar {
            background-color: #111F2C !important;
            border-color: #243B4D !important;
        }

        html.dark header {
            background-color: rgba(13, 24, 33, 0.92) !important;
            border-color: #243B4D !important;
        }

        html.dark .bg-white,
        html.dark .bg-white\/95,
        html.dark .bg-white\/90 {
            background-color: #152533 !important;
            border-color: #243B4D !important;
        }

        html.dark .client-logo-box {
            background-color: rgba(255, 255, 255, 0.95) !important;
            border-color: rgba(255, 255, 255, 0.25) !important;
        }

        html.dark .bg-gray-50,
        html.dark .bg-gray-50\/90,
        html.dark .bg-gray-50\/80,
        html.dark .bg-gray-50\/70,
        html.dark .bg-gray-50\/60,
        html.dark .bg-gray-50\/50,
        html.dark .bg-slate-50,
        html.dark .bg-slate-50\/80,
        html.dark .bg-\[\#F8F9F4\],
        html.dark .bg-\[\#F4F6F1\]:not(:hover) {
            background-color: #1B3042 !important;
        }

        html.dark .bg-gray-100,
        html.dark .bg-gray-200,
        html.dark .bg-slate-100 {
            background-color: #1F364A !important;
        }

        html.dark .bg-\[\#EBF5FA\],
        html.dark .bg-\[\#EBF5FA\]\/80:not(:hover),
        html.dark .bg-\[\#EBF5FA\]\/70,
        html.dark .bg-blue-50,
        html.dark .bg-blue-50\/80,
        html.dark .bg-blue-50\/70,
        html.dark .bg-blue-50\/50,
        html.dark .bg-sky-50 {
            background-color: rgba(28, 107, 152, 0.20) !important;
            border-color: rgba(114, 185, 222, 0.25) !important;
        }

        html.dark .bg-\[\#EDF6EC\],
        html.dark .bg-\[\#EDF6EC\]\/80:not(:hover),
        html.dark .bg-emerald-50,
        html.dark .bg-emerald-50\/80,
        html.dark .bg-emerald-50\/60,
        html.dark .bg-emerald-50\/40,
        html.dark .bg-green-50,
        html.dark .bg-green-100,
        html.dark .bg-emerald-100 {
            background-color: rgba(70, 134, 60, 0.22) !important;
            border-color: rgba(70, 134, 60, 0.35) !important;
        }

        html.dark .bg-\[\#FEF2E6\],
        html.dark .bg-\[\#FEF2E6\]\/80:not(:hover),
        html.dark .bg-\[\#FEF2E6\]\/70,
        html.dark .bg-amber-50,
        html.dark .bg-amber-50\/80,
        html.dark .bg-amber-100,
        html.dark .bg-orange-50 {
            background-color: rgba(240, 133, 25, 0.18) !important;
            border-color: rgba(240, 133, 25, 0.32) !important;
        }

        html.dark .bg-\[\#FEF9E6\],
        html.dark .bg-\[\#FEF9E6\]\/90:not(:hover) {
            background-color: rgba(246, 196, 48, 0.16) !important;
            border-color: rgba(246, 196, 48, 0.28) !important;
        }

        html.dark .bg-rose-50,
        html.dark .bg-rose-50\/80,
        html.dark .bg-rose-50\/50,
        html.dark .bg-red-50,
        html.dark .bg-red-100,
        html.dark .bg-rose-100 {
            background-color: rgba(225, 29, 72, 0.18) !important;
            border-color: rgba(251, 113, 133, 0.30) !important;
        }

        html.dark .bg-blue-100 {
            background-color: rgba(28, 107, 152, 0.30) !important;
        }

        html.dark .bg-gradient-to-r.from-gray-50,
        html.dark .bg-gradient-to-r.from-gray-50\/50,
        html.dark .bg-gradient-to-r.from-blue-50\/80,
        html.dark .bg-gradient-to-r.from-blue-50\/70,
        html.dark .bg-gradient-to-r.from-blue-50,
        html.dark .bg-gradient-to-r.from-primary\/5,
        html.dark .bg-gradient-to-br.from-\[\#F8F9F4\] {
            background-image: none !important;
            background-color: #1B3042 !important;
        }

        html.dark .text-\[\#1A2421\],
        html.dark .text-gray-900,
        html.dark .text-gray-800,
        html.dark .text-gray-700,
        html.dark .text-slate-900,
        html.dark .text-slate-800 {
            color: #F3F7F5 !important;
        }

        html.dark .text-\[\#60706B\],
        html.dark .text-gray-600,
        html.dark .text-gray-500,
        html.dark .text-gray-400,
        html.dark .text-slate-500 {
            color: #9BB0C1 !important;
        }

        html.dark .text-\[\#1C6B98\],
        html.dark .text-primary,
        html.dark .text-blue-900,
        html.dark .text-blue-800,
        html.dark .text-blue-700,
        html.dark .text-blue-600 {
            color: #72B9DE !important;
        }

        html.dark .text-\[\#214019\],
        html.dark .text-\[\#46863C\],
        html.dark .text-emerald-900,
        html.dark .text-emerald-800,
        html.dark .text-emerald-700,
        html.dark .text-green-800,
        html.dark .text-green-700 {
            color: #86EFAC !important;
        }

        html.dark .text-\[\#7A5E06\],
        html.dark .text-\[\#946E04\],
        html.dark .text-\[\#C86A0B\],
        html.dark .text-\[\#B08408\],
        html.dark .text-amber-900,
        html.dark .text-amber-800,
        html.dark .text-amber-700 {
            color: #F6C430 !important;
        }

        html.dark .text-rose-900,
        html.dark .text-rose-800,
        html.dark .text-rose-700,
        html.dark .text-red-800,
        html.dark .text-red-700 {
            color: #FDA4AF !important;
        }

        html.dark .text-white {
            color: #FFFFFF !important;
        }

        html.dark .border-\[\#E5E9E2\],
        html.dark .border-gray-100,
        html.dark .border-gray-100\/80,
        html.dark .border-gray-200,
        html.dark .border-gray-200\/80,
        html.dark .border-gray-200\/90,
        html.dark .border-gray-300,
        html.dark .border-slate-100,
        html.dark .border-slate-200,
        html.dark .border-blue-100 {
            border-color: #243B4D !important;
        }

        html.dark .divide-gray-100 > * + *,
        html.dark .divide-gray-200 > * + * {
            border-color: #243B4D !important;
        }

        html.dark input,
        html.dark select,
        html.dark textarea {
            background-color: #0D1821 !important;
            color: #F3F7F5 !important;
            border-color: #243B4D !important;
        }

        html.dark input::placeholder,
        html.dark textarea::placeholder {
            color: #6B8296 !important;
        }

        html.dark tr:hover,
        html.dark .hover\:bg-gray-50:hover,
        html.dark .hover\:bg-gray-50\/70:hover,
        html.dark .hover\:bg-gray-100:hover {
            background-color: rgba(255, 255, 255, 0.04) !important;
        }

        html.dark .filter-btn:not(.active) {
            color: #9BB0C1 !important;
        }

        html.dark .filter-btn:not(.active):hover {
            background-color: #1F364A !important;
            color: #F3F7F5 !important;
        }

        html.dark aside#sidebar nav a:hover {
            background-color: rgba(28, 107, 152, 0.22) !important;
            color: #F3F7F5 !important;
        }

        html.dark .toast {
            background-color: #152533 !important;
            color: #F3F7F5 !important;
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
            background: #1C6B98;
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
            class="sidebar-transition fixed inset-y-0 left-0 z-40 w-72 bg-white border-r border-[#E5E9E2] shadow-xl lg:shadow-none transform -translate-x-full lg:relative lg:translate-x-0">
            <div class="flex flex-col h-full">
                <!-- Logo Area -->
                <div class="flex items-center justify-between px-6 py-5 border-b border-[#E5E9E2]">
                    <div class="flex items-center space-x-3">
                        <div class="client-logo-box w-11 h-11 bg-[#F8F9F4] border border-[#E5E9E2] rounded-xl flex items-center justify-center p-1.5 shadow-sm overflow-hidden flex-shrink-0">
                            @if($hasLogoImage)
                                <img src="{{ asset($logoPath) }}" alt="Logo SRI PINTAR" class="w-full h-full object-contain">
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-[#1C6B98] to-[#46863C] rounded-lg flex items-center justify-center">
                                    <span class="material-symbols-outlined text-white text-xl">account_circle</span>
                                </div>
                            @endif
                        </div>
                        <div>
                            <span class="font-extrabold text-lg text-[#1C6B98] tracking-tight block leading-none">SRI <span class="text-[#46863C]">PINTAR</span></span>
                            <p class="text-[11px] text-[#60706B] mt-1 font-medium">Portal Client IoT</p>
                        </div>
                    </div>
                    <button id="sidebar-close" class="lg:hidden text-gray-400 hover:text-gray-600 transition-colors">
                        <span class="material-symbols-outlined text-xl">close</span>
                    </button>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 px-4 py-6 overflow-y-auto">
                    <p class="px-4 mb-2.5 text-[10px] font-bold uppercase tracking-widest text-[#60706B]/70">Navigasi Utama</p>
                    <div class="space-y-1">
                        <a href="{{ route('iot.client.dashboard') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-[#1A2421] hover:bg-[#EBF5FA]/70 hover:text-[#1C6B98] transition-all duration-200 group @if (request()->routeIs('iot.client.dashboard')) bg-[#EBF5FA] text-[#1C6B98] font-bold @endif">
                            <span class="material-symbols-outlined text-[#1C6B98] group-hover:scale-110 transition-transform text-[22px]">dashboard</span>
                            <span class="ml-3 text-sm">Dashboard</span>
                            @if (request()->routeIs('iot.client.dashboard'))
                                <div class="ml-auto w-1.5 h-6 bg-[#F6C430] rounded-full"></div>
                            @endif
                        </a>

                        <a href="{{ route('iot.client.addresses.index') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-[#1A2421] hover:bg-[#EBF5FA]/70 hover:text-[#1C6B98] transition-all duration-200 group @if (request()->routeIs('iot.client.addresses.*')) bg-[#EBF5FA] text-[#1C6B98] font-bold @endif">
                            <span class="material-symbols-outlined text-[#1C6B98] group-hover:scale-110 transition-transform text-[22px]">location_on</span>
                            <span class="ml-3 text-sm">Alamat</span>
                            @if (request()->routeIs('iot.client.addresses.*'))
                                <div class="ml-auto w-1.5 h-6 bg-[#F6C430] rounded-full"></div>
                            @endif
                        </a>

                        <a href="{{ route('iot.client.warehouses.index') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-[#1A2421] hover:bg-[#EBF5FA]/70 hover:text-[#1C6B98] transition-all duration-200 group @if (request()->routeIs('iot.client.warehouses.*')) bg-[#EBF5FA] text-[#1C6B98] font-bold @endif">
                            <span class="material-symbols-outlined text-[#46863C] group-hover:scale-110 transition-transform text-[22px]">warehouse</span>
                            <span class="ml-3 text-sm">Gudang</span>
                            @if (request()->routeIs('iot.client.warehouses.*'))
                                <div class="ml-auto w-1.5 h-6 bg-[#F6C430] rounded-full"></div>
                            @endif
                        </a>

                        <a href="{{ route('iot.client.bed_dryers.index') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-[#1A2421] hover:bg-[#EBF5FA]/70 hover:text-[#1C6B98] transition-all duration-200 group @if (request()->routeIs('iot.client.bed_dryers.*')) bg-[#EBF5FA] text-[#1C6B98] font-bold @endif">
                            <span class="material-symbols-outlined text-[#F08519] group-hover:scale-110 transition-transform text-[22px]">local_fire_department</span>
                            <span class="ml-3 text-sm">Bed Dryer</span>
                            @if (request()->routeIs('iot.client.bed_dryers.*'))
                                <div class="ml-auto w-1.5 h-6 bg-[#F6C430] rounded-full"></div>
                            @endif
                        </a>

                        <a href="{{ route('iot.client.devices.index') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-[#1A2421] hover:bg-[#EBF5FA]/70 hover:text-[#1C6B98] transition-all duration-200 group @if (request()->routeIs('iot.client.devices.*')) bg-[#EBF5FA] text-[#1C6B98] font-bold @endif">
                            <span class="material-symbols-outlined text-[#1C6B98] group-hover:scale-110 transition-transform text-[22px]">memory</span>
                            <span class="ml-3 text-sm">Device Saya</span>
                            @if (request()->routeIs('iot.client.devices.*'))
                                <div class="ml-auto w-1.5 h-6 bg-[#F6C430] rounded-full"></div>
                            @endif
                        </a>

                        <a href="{{ route('iot.client.dryers.index') }}"
                            class="flex items-center px-4 py-3 rounded-xl text-[#1A2421] hover:bg-[#EBF5FA]/70 hover:text-[#1C6B98] transition-all duration-200 group @if (request()->routeIs('iot.client.dryers.*')) bg-[#EBF5FA] text-[#1C6B98] font-bold @endif">
                            <span class="material-symbols-outlined text-[#F08519] group-hover:scale-110 transition-transform text-[22px]">thermostat</span>
                            <span class="ml-3 text-sm">Pengeringan</span>
                            @if (request()->routeIs('iot.client.dryers.*'))
                                <div class="ml-auto w-1.5 h-6 bg-[#F6C430] rounded-full"></div>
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
            <header class="bg-white/95 backdrop-blur-md border-b border-[#E5E9E2] sticky top-0 z-30 transition-colors duration-200">
                <div class="flex justify-between items-center gap-2 px-4 py-4 lg:px-8">
                    <!-- Page Title -->
                    <div class="flex items-center space-x-3 min-w-0">
                        <div class="lg:hidden">
                            <button id="menu-toggle"
                                class="w-10 h-10 bg-[#F4F6F1] hover:bg-[#EBF5FA] text-[#1C6B98] border border-[#E5E9E2] rounded-xl flex items-center justify-center shadow-sm active:scale-95 transition-all focus:outline-none shrink-0" aria-label="Toggle Menu">
                                <span class="material-symbols-outlined text-xl">menu</span>
                            </button>
                        </div>
                        <div class="min-w-0">
                            <h1 class="text-lg sm:text-xl lg:text-2xl font-extrabold text-[#1C6B98] tracking-tight truncate">
                                @yield('header', 'Dashboard Client')
                            </h1>
                            <p class="text-xs text-[#60706B] mt-0.5 hidden sm:block">
                                Selamat datang kembali, {{ Auth::user()->name }}
                            </p>
                        </div>
                    </div>

                    <!-- Right Side Header Actions -->
                    @php
                        $laravelTimezone = config('app.timezone', 'Asia/Jakarta');
                        $laravelTzLabel = match ($laravelTimezone) {
                            'Asia/Jakarta', 'Asia/Pontianak' => 'WIB',
                            'Asia/Makassar', 'Asia/Ujung_Pandang' => 'WITA',
                            'Asia/Jayapura' => 'WIT',
                            default => now()->format('T'),
                        };
                    @endphp
                    <div class="flex items-center space-x-2 sm:space-x-3.5 shrink-0">
                        <!-- Laravel Server Time -->
                        <div class="h-9 px-2.5 sm:px-3 rounded-xl bg-[#F4F6F1] dark:bg-[#1B3042] border border-[#E5E9E2] dark:border-[#243B4D] flex items-center gap-1.5 shadow-2xs select-none transition-colors"
                            title="Waktu Server Laravel ({{ $laravelTimezone }})">
                            <span class="material-symbols-outlined text-[17px] text-[#1C6B98] dark:text-[#72B9DE] hidden sm:inline-block">schedule</span>
                            <span id="client-server-time"
                                data-server-epoch-ms="{{ (int) round(microtime(true) * 1000) }}"
                                data-server-tz="{{ $laravelTimezone }}"
                                class="text-xs sm:text-[13px] font-bold text-[#1A2421] tabular-nums tracking-tight">{{ now()->format('H:i:s') }}</span>
                            <span class="text-[10px] font-bold text-[#1C6B98] bg-[#EBF5FA] px-1.5 py-0.5 rounded-md leading-none">{{ $laravelTzLabel }}</span>
                        </div>

                        <!-- Dark Mode Toggle -->
                        <button type="button" id="client-theme-toggle"
                            class="w-9 h-9 rounded-xl bg-[#F4F6F1] dark:bg-[#1B3042] border border-[#E5E9E2] dark:border-[#243B4D] text-[#1C6B98] dark:text-[#F6C430] hover:bg-[#EBF5FA] dark:hover:bg-[#243B4D] transition-all flex items-center justify-center shadow-2xs active:scale-95"
                            title="Ganti Mode Terang / Gelap" aria-label="Toggle Dark Mode">
                            <span id="client-theme-icon" class="material-symbols-outlined text-[20px]">dark_mode</span>
                        </button>

                        <!-- Notification Bell -->
                        <button class="relative text-[#60706B] hover:text-[#1C6B98] transition-colors flex items-center justify-center" id="notification-bell">
                            <span class="material-symbols-outlined text-xl">notifications</span>
                            <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-[#F08519] rounded-full border-2 border-white"></span>
                        </button>
                        
                        <!-- User Menu Dropdown -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" type="button" class="flex items-center space-x-3 focus:outline-none">
                                @if (Auth::user()->profile_picture)
                                    <img src="{{ Storage::url(Auth::user()->profile_picture) }}"
                                        class="w-9 h-9 rounded-xl object-cover border-2 border-[#1C6B98] shadow-sm shrink-0">
                                @else
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#1C6B98] to-[#46863C] flex items-center justify-center text-white font-bold shadow-md shrink-0">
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

        // Laravel Server Time Clock
        (function() {
            const timeEl = document.getElementById('client-server-time');
            if (!timeEl) return;

            const baseEpochMs = Number(timeEl.dataset.serverEpochMs) || Date.now();
            const serverTz = timeEl.dataset.serverTz || 'Asia/Jakarta';
            const basePerfMs = performance.now();

            let formatter;
            try {
                formatter = new Intl.DateTimeFormat('en-GB', {
                    timeZone: serverTz,
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hourCycle: 'h23',
                });
            } catch (e) {
                formatter = new Intl.DateTimeFormat('en-GB', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hourCycle: 'h23',
                });
            }

            function tickServerClock() {
                const nowMs = baseEpochMs + (performance.now() - basePerfMs);
                timeEl.textContent = formatter.format(new Date(nowMs));
            }

            tickServerClock();
            setInterval(tickServerClock, 1000);
        })();

        // Client Dark Mode Toggle
        (function() {
            const toggleBtn = document.getElementById('client-theme-toggle');
            const themeIcon = document.getElementById('client-theme-icon');

            function syncThemeUI() {
                const isDark = document.documentElement.classList.contains('dark');
                if (themeIcon) {
                    themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
                }
                if (toggleBtn) {
                    toggleBtn.title = isDark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap';
                }
            }

            syncThemeUI();

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function() {
                    const isDarkNow = document.documentElement.classList.toggle('dark');
                    localStorage.setItem('client_theme', isDarkNow ? 'dark' : 'light');
                    syncThemeUI();
                });
            }
        })();
    </script>

    @stack('scripts')

</body>

</html>
