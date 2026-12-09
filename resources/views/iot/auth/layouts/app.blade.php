@php
    $bgImagePath = 'images/bgauthiot.jpg';
    $logoPath = 'images/LogoSriPintar.png';
    $hasBgImage = file_exists(public_path($bgImagePath));
    $hasLogoImage = file_exists(public_path($logoPath));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>@yield('title', 'Authentication') - {{ config('app.name', 'Sri Pintar') }}</title>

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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Alpine.js untuk interaksi ringan -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Custom Tailwind Configuration -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            DEFAULT: '#1C6B98',
                            50: '#EBF5FA',
                            100: '#D4EAF6',
                            200: '#A9D5EC',
                            300: '#72B9DE',
                            400: '#3D96C4',
                            500: '#1C6B98',
                            600: '#155275',
                            700: '#11425E',
                            800: '#0D3349',
                            900: '#0A2535',
                        },
                        paddy: {
                            DEFAULT: '#46863C',
                            soft: '#EDF6EC',
                            forest: '#214019',
                        },
                        gold: {
                            DEFAULT: '#F6C430',
                            soft: '#FEF9E6',
                        },
                        accent: {
                            DEFAULT: '#F08519',
                            hover: '#D97310',
                            soft: '#FEF2E6',
                        },
                        darkAccent: '#214019',
                        cream: '#F8F9F4',
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8F9F4;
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
        .glass-badge {
            background: rgba(255, 255, 255, 0.13);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.22);
        }
    </style>
</head>
<body class="font-sans antialiased text-[#1A2421] selection:bg-[#1C6B98]/20 selection:text-[#1C6B98]">

    <div class="min-h-screen flex flex-col lg:flex-row bg-[#F8F9F4]">
        
        <!-- Left Side: Branding & Features Showcase (Visible on Large Screens) -->
        <div class="hidden lg:flex lg:w-5/12 xl:w-1/2 bg-gradient-to-br from-[#1C6B98] via-[#17577B] to-[#214019] text-white relative overflow-hidden p-12 flex-col justify-between shadow-2xl {{ !$hasBgImage ? 'pcb-pattern' : '' }}">
            
            @if($hasBgImage)
                <!-- Custom Background Image with SRI PINTAR Gradient Overlay -->
                <img src="{{ asset($bgImagePath) }}" alt="Bed Dryer SRI PINTAR" class="absolute inset-0 w-full h-full object-cover object-center z-0">
                <div class="absolute inset-0 bg-gradient-to-br from-[#13384F]/78 via-[#17577B]/55 to-[#214019]/68 z-0"></div>
            @endif

            <!-- Decorative Glow Elements -->
            <div class="absolute -top-24 -left-24 w-96 h-96 bg-[#F6C430]/15 rounded-full blur-3xl pointer-events-none z-0"></div>
            <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-[#46863C]/25 rounded-full blur-3xl pointer-events-none z-0"></div>
            
            <!-- Top Branding Header -->
            <div class="relative z-10">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3.5 group">
                    <div class="w-12 h-12 rounded-2xl bg-white/95 border border-white/40 flex items-center justify-center p-1.5 shadow-lg group-hover:scale-105 transition-transform duration-300 overflow-hidden">
                        @if($hasLogoImage)
                            <img src="{{ asset($logoPath) }}" alt="Logo SRI PINTAR" class="w-full h-full object-contain">
                        @else
                            <i class="fa-solid fa-wheat-awn text-2xl text-[#1C6B98]"></i>
                        @endif
                    </div>
                    <div>
                        <span class="text-2xl font-extrabold tracking-tight text-white block leading-none">SRI <span class="text-[#F6C430]">PINTAR</span></span>
                        <span class="text-[11px] font-medium text-white/75 tracking-wider uppercase mt-1 block">IoT Smart Grain Drying</span>
                    </div>
                </a>
            </div>

            <!-- Middle Feature Showcase -->
            <div class="relative z-10 space-y-8 my-auto py-10">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full glass-badge text-xs font-semibold text-[#FEF9E6]">
                    <span class="w-2 h-2 rounded-full bg-[#F6C430] animate-pulse"></span>
                    Sistem Monitoring IoT Real-Time
                </div>

                <h1 class="text-4xl xl:text-5xl font-extrabold tracking-tight text-white leading-tight">
                    Kelola Pengering Gabah &amp; Operasional RMU Secara <span class="text-[#F6C430]">Cerdas</span>.
                </h1>

                <p class="text-white/80 text-base xl:text-lg leading-relaxed max-w-xl">
                    Pantau kadar air gabah, suhu inlet, kelembapan ruang, serta status blower dan agitator secara presisi langsung dari sensor SPR &amp; SPHA.
                </p>

                <!-- Telemetry Preview Chips -->
                <div class="grid grid-cols-3 gap-3 pt-2">
                    <div class="glass-badge p-4 rounded-2xl">
                        <div class="w-9 h-9 rounded-xl bg-[#1C6B98]/50 border border-white/20 flex items-center justify-center text-[#F6C430] mb-2.5">
                            <i class="fa-solid fa-droplet text-sm"></i>
                        </div>
                        <p class="text-[11px] text-white/70 font-semibold uppercase tracking-wider">Kadar Air</p>
                        <p class="text-lg font-extrabold text-white mt-0.5 tabular-nums">14.2%</p>
                        <p class="text-[10px] text-[#F6C430] mt-0.5">Sensor SPR</p>
                    </div>
                    <div class="glass-badge p-4 rounded-2xl">
                        <div class="w-9 h-9 rounded-xl bg-[#F08519]/40 border border-white/20 flex items-center justify-center text-[#FEF9E6] mb-2.5">
                            <i class="fa-solid fa-temperature-high text-sm"></i>
                        </div>
                        <p class="text-[11px] text-white/70 font-semibold uppercase tracking-wider">Suhu Inlet</p>
                        <p class="text-lg font-extrabold text-white mt-0.5 tabular-nums">52.4°C</p>
                        <p class="text-[10px] text-white/80 mt-0.5">Sensor SPHA</p>
                    </div>
                    <div class="glass-badge p-4 rounded-2xl">
                        <div class="w-9 h-9 rounded-xl bg-[#46863C]/50 border border-white/20 flex items-center justify-center text-[#EDF6EC] mb-2.5">
                            <i class="fa-solid fa-wind text-sm"></i>
                        </div>
                        <p class="text-[11px] text-white/70 font-semibold uppercase tracking-wider">Kelembapan</p>
                        <p class="text-lg font-extrabold text-white mt-0.5 tabular-nums">58.0%</p>
                        <p class="text-[10px] text-white/80 mt-0.5">Real-Time</p>
                    </div>
                </div>
            </div>

            <!-- Bottom Footer Info -->
            <div class="relative z-10 flex items-center justify-between text-xs text-white/70 border-t border-white/15 pt-6">
                <span>&copy; {{ date('Y') }} SRI PINTAR. All rights reserved.</span>
                <span class="inline-flex items-center gap-1.5 text-white/80 font-medium">
                    <i class="fa-solid fa-shield-halved text-[#F6C430]"></i> Portal Aman
                </span>
            </div>
        </div>

        <!-- Right Side: Auth Form Container -->
        <div class="flex-1 flex flex-col justify-center items-center p-6 sm:p-12 lg:p-16 relative">
            
            <!-- Mobile Brand Bar (Only visible on small screens) -->
            <div class="w-full max-w-md lg:hidden mb-8 text-center">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-white border border-[#E5E9E2] shadow-md flex items-center justify-center p-1.5 overflow-hidden">
                        @if($hasLogoImage)
                            <img src="{{ asset($logoPath) }}" alt="Logo SRI PINTAR" class="w-full h-full object-contain">
                        @else
                            <i class="fa-solid fa-wheat-awn text-xl text-[#1C6B98]"></i>
                        @endif
                    </div>
                    <div class="text-left">
                        <span class="text-xl font-extrabold tracking-tight text-[#1C6B98] block leading-none">SRI <span class="text-[#46863C]">PINTAR</span></span>
                        <span class="text-[10px] font-semibold text-[#60706B] uppercase tracking-wider">IoT Smart Grain Drying</span>
                    </div>
                </a>
            </div>

            <div class="w-full max-w-md space-y-6">
                
                <!-- Flash Messages -->
                @if(session('success'))
                    <div class="bg-[#EDF6EC] border border-[#46863C]/30 text-[#214019] p-4 rounded-2xl flex items-start gap-3 shadow-sm" role="alert">
                        <div class="p-0.5 text-[#46863C]">
                            <i class="fa-solid fa-circle-check text-lg"></i>
                        </div>
                        <div class="text-sm font-medium">
                            {{ session('success') }}
                        </div>
                    </div>
                @endif

                @if($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-800 p-4 rounded-2xl flex items-start gap-3 shadow-sm" role="alert">
                        <div class="p-0.5 text-red-600">
                            <i class="fa-solid fa-circle-exclamation text-lg"></i>
                        </div>
                        <div class="text-sm">
                            <span class="font-semibold block mb-1">Terjadi kesalahan:</span>
                            <ul class="list-disc list-inside space-y-0.5 text-xs text-red-700">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <!-- Yield Content (Login or Register Form) -->
                @yield('content')

            </div>

            <!-- Mobile Back Button -->
            <div class="lg:hidden mt-8 text-center">
                <a href="{{ url('/') }}" class="text-xs font-medium text-[#60706B] hover:text-[#1C6B98] transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
                </a>
            </div>

        </div>

    </div>

</body>
</html>