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

    <div class="min-h-screen relative flex flex-col justify-center items-center px-4 py-3 sm:py-4 sm:px-6 overflow-x-hidden bg-gradient-to-br from-[#13384F] via-[#17577B] to-[#214019] pcb-pattern">
        
        <!-- Decorative Glow Elements -->
        <div class="fixed -top-24 -left-24 w-96 h-96 bg-[#F6C430]/15 rounded-full blur-3xl pointer-events-none z-0"></div>
        <div class="fixed -bottom-24 -right-24 w-96 h-96 bg-[#46863C]/25 rounded-full blur-3xl pointer-events-none z-0"></div>

        <!-- Centered Container -->
        <div class="relative z-10 w-full @yield('container_width', 'max-w-[390px]') space-y-3">
            
            <!-- Centered Brand Lockup -->
            <div class="text-center">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 group">
                    <div class="w-10 h-10 rounded-xl bg-white/95 border border-white/50 flex items-center justify-center p-1.5 shadow-lg group-hover:scale-105 transition-transform duration-300 overflow-hidden">
                        @if($hasLogoImage)
                            <img src="{{ asset($logoPath) }}" alt="Logo SRI PINTAR" class="w-full h-full object-contain">
                        @else
                            <i class="fa-solid fa-wheat-awn text-xl text-[#1C6B98]"></i>
                        @endif
                    </div>
                    <div class="text-left drop-shadow-[0_2px_6px_rgba(0,0,0,0.45)]">
                        <span class="text-xl font-extrabold tracking-tight text-white block leading-none">SRI <span class="text-[#F6C430]">PINTAR</span></span>
                        <span class="text-[10px] font-semibold text-white/90 tracking-wider uppercase mt-0.5 block">IoT Smart Grain Drying</span>
                    </div>
                </a>
            </div>

            <!-- Flash Messages -->
            @if(session('success'))
                <div class="bg-[#EDF6EC]/95 backdrop-blur-sm border border-[#46863C]/30 text-[#214019] p-3 rounded-xl flex items-start gap-2.5 shadow-lg" role="alert">
                    <div class="p-0.5 text-[#46863C]">
                        <i class="fa-solid fa-circle-check text-base"></i>
                    </div>
                    <div class="text-xs font-medium">
                        {{ session('success') }}
                    </div>
                </div>
            @endif

            @if($errors->any())
                <div class="bg-red-50/95 backdrop-blur-sm border border-red-200 text-red-800 p-3 rounded-xl flex items-start gap-2.5 shadow-lg" role="alert">
                    <div class="p-0.5 text-red-600">
                        <i class="fa-solid fa-circle-exclamation text-base"></i>
                    </div>
                    <div class="text-xs">
                        <span class="font-semibold block mb-0.5">Terjadi kesalahan:</span>
                        <ul class="list-disc list-inside space-y-0.5 text-[11px] text-red-700">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <!-- Yield Content (Login or Register Form) -->
            @yield('content')

            <!-- Bottom Footer Info -->
            <div class="text-center text-[11px] font-medium text-white/90 drop-shadow-[0_1px_4px_rgba(0,0,0,0.5)]">
                <span>&copy; {{ date('Y') }} SRI PINTAR. All rights reserved.</span>
            </div>

        </div>

    </div>

</body>
</html>