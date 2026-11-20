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
                            DEFAULT: '#355872',
                            50: '#f0f6fa',
                            100: '#dcebf5',
                            200: '#bcd8ec',
                            300: '#9cd5ff',
                            400: '#589ac7',
                            500: '#355872',
                            600: '#27445a',
                            700: '#1d3345',
                            800: '#162735',
                            900: '#101c27',
                        },
                        accent: {
                            DEFAULT: '#FFB347',
                            hover: '#f5a22d',
                        },
                        darkAccent: '#2C3E50',
                        cream: '#F7F8F0',
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F7F8F0;
        }
        .auth-bg-pattern {
            background-image: radial-gradient(rgba(255, 255, 255, 0.15) 1px, transparent 1px);
            background-size: 24px 24px;
        }
        .glass-badge {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.25);
        }
    </style>
</head>
<body class="font-sans antialiased text-gray-800 selection:bg-primary-300 selection:text-primary-900">

    <div class="min-h-screen flex flex-col lg:flex-row bg-[#F7F8F0]">
        
        <!-- Left Side: Branding & Features Showcase (Visible on Large Screens) -->
        <div class="hidden lg:flex lg:w-5/12 xl:w-1/2 bg-gradient-to-br from-primary-700 via-primary-500 to-primary-800 text-white relative overflow-hidden p-12 flex-col justify-between auth-bg-pattern shadow-2xl">
            
            @if($hasBgImage)
                <!-- Custom Background Image with Gradient Overlay -->
                <div class="absolute inset-0 bg-cover bg-center z-0" style="background-image: url('{{ asset($bgImagePath) }}');"></div>
                <div class="absolute inset-0 bg-gradient-to-br from-primary-900/90 via-primary-800/85 to-primary-900/90 z-0"></div>
            @endif

            <!-- Decorative Glow Elements -->
            <div class="absolute -top-24 -left-24 w-96 h-96 bg-primary-300/20 rounded-full blur-3xl pointer-events-none z-0"></div>
            <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-accent/20 rounded-full blur-3xl pointer-events-none z-0"></div>
            
            <!-- Top Branding Header -->
            <div class="relative z-10">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3 group">
                    <div class="w-12 h-12 rounded-2xl bg-white/15 glass-badge flex items-center justify-center p-2 shadow-lg group-hover:scale-105 transition-transform duration-300 overflow-hidden">
                        @if($hasLogoImage)
                            <img src="{{ asset($logoPath) }}" alt="Logo Sri Pintar" class="w-full h-full object-contain">
                        @else
                            <i class="fa-solid fa-wheat-awn text-2xl text-accent"></i>
                        @endif
                    </div>
                    <div>
                        <span class="text-2xl font-extrabold tracking-tight text-white block">Sri <span class="text-accent">Pintar</span></span>
                    </div>
                </a>
            </div>

            <!-- Middle Feature Showcase -->
            <div class="relative z-10 space-y-8 my-auto py-12">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full glass-badge text-xs font-semibold text-primary-100">
                    <span class="w-2 h-2 rounded-full bg-accent animate-pulse"></span>
                    Monitoring Real-Time
                </div>

                <h1 class="text-4xl xl:text-5xl font-extrabold tracking-tight text-white leading-tight">
                    Kelola Pengering Gabah & Operasional RMU Secara <span class="text-accent underline decoration-accent/40 decoration-wavy decoration-2">Cerdas</span>.
                </h1>

                <p class="text-primary-100 text-base xl:text-lg leading-relaxed max-w-xl">
                    Integrasi sensor IoT terkoneksi langsung dengan sistem pengering bed dryer.
                </p>

                <!-- Feature Grid Badges -->
                <div class="grid grid-cols-2 gap-4 pt-4">
                    <div class="glass-badge p-4 rounded-xl flex items-start gap-3">
                        <div class="p-2.5 rounded-lg bg-white/10 text-accent">
                            <i class="fa-solid fa-microchip text-lg"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold text-sm text-white">Sensor Real-time</h4>
                            <p class="text-xs text-primary-200 mt-0.5">Suhu, kelembapan & kadar air gabah</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Footer Info -->
            <div class="relative z-10 flex items-center justify-between text-xs text-primary-200 border-t border-white/10 pt-6">
                <span>&copy; {{ date('Y') }} Sri Pintar. All rights reserved.</span>
            </div>
        </div>

        <!-- Right Side: Auth Form Container -->
        <div class="flex-1 flex flex-col justify-center items-center p-6 sm:p-12 lg:p-16 relative">
            
            <!-- Mobile Brand Bar (Only visible on small screens) -->
            <div class="w-full max-w-md lg:hidden mb-8 text-center">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white/80 border border-gray-200 shadow-md flex items-center justify-center p-1.5 overflow-hidden">
                        @if($hasLogoImage)
                            <img src="{{ asset($logoPath) }}" alt="Logo Sri Pintar" class="w-full h-full object-contain">
                        @else
                            <i class="fa-solid fa-wheat-awn text-xl text-primary"></i>
                        @endif
                    </div>
                    <span class="text-xl font-bold tracking-tight text-primary">Sri <span class="text-accent">Pintar</span></span>
                </a>
            </div>

            <div class="w-full max-w-md space-y-6">
                
                <!-- Flash Messages -->
                @if(session('success'))
                    <div class="bg-green-50 border border-green-200 text-green-800 p-4 rounded-2xl flex items-start gap-3 shadow-sm animate-fade-in" role="alert">
                        <div class="p-1 text-green-600">
                            <i class="fa-solid fa-circle-check text-lg"></i>
                        </div>
                        <div class="text-sm font-medium">
                            {{ session('success') }}
                        </div>
                    </div>
                @endif

                @if($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-800 p-4 rounded-2xl flex items-start gap-3 shadow-sm animate-fade-in" role="alert">
                        <div class="p-1 text-red-600">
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
                <a href="{{ url('/') }}" class="text-xs font-medium text-gray-500 hover:text-primary transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
                </a>
            </div>

        </div>

    </div>

</body>
</html>