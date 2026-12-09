<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - {{ config('app.name') }}</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Custom warna -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#1C6B98',
                        secondary: '#9CD5FF',
                        paddy: '#46863C',
                        forest: '#214019',
                        gold: '#F6C430',
                        accent: '#F08519',
                        cream: '#F8F9F4',
                    }
                }
            }
        }
    </script>
    <!-- Font Awesome Icons (opsional) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Untuk sidebar mobile */
        .sidebar-mobile {
            transition: transform 0.3s ease-in-out;
            transform: translateX(-100%);
        }
        .sidebar-mobile.open {
            transform: translateX(0);
        }
        @media (min-width: 768px) {
            .sidebar-mobile {
                transform: translateX(0) !important;
            }
        }
    </style>
</head>
<body class="bg-cream font-sans antialiased">

    <!-- Mobile Header -->
    <div class="md:hidden fixed top-0 left-0 right-0 bg-primary p-4 z-20 shadow-md flex justify-between items-center">
        <div class="text-white font-bold text-lg">{{ config('app.name') }}</div>
        <button id="mobile-menu-btn" class="text-white focus:outline-none">
            <i class="fas fa-bars text-xl"></i>
        </button>
    </div>

    <!-- Sidebar (Desktop & Mobile) -->
    <div id="sidebar" class="sidebar-mobile fixed top-0 left-0 h-full w-64 bg-primary shadow-lg z-30 overflow-y-auto">
        <div class="p-6 border-b border-blue-800">
            <h2 class="text-white text-2xl font-bold">{{ config('app.name') }}</h2>
            <p class="text-secondary text-sm mt-1">@yield('role_name')</p>
        </div>
        <nav class="mt-6">
            @yield('sidebar_menu')
        </nav>
        <div class="absolute bottom-0 w-full p-4 border-t border-blue-800">
            <form method="POST" action="{{ route('iot.logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center text-white hover:text-secondary transition">
                    <i class="fas fa-sign-out-alt mr-3"></i> Logout
                </button>
            </form>
        </div>
    </div>

    <!-- Overlay untuk mobile -->
    <div id="overlay" class="fixed inset-0 bg-black bg-opacity-50 z-20 hidden md:hidden"></div>

    <!-- Main Content -->
    <div class="md:ml-64 min-h-screen">
        <div class="p-4 md:p-8 mt-16 md:mt-0">
            @if(session('success'))
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-md" role="alert">
                    {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-md">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </div>
    </div>

    <script>
        // Mobile sidebar toggle
        const menuBtn = document.getElementById('mobile-menu-btn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');

        function toggleSidebar() {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('hidden');
        }

        if(menuBtn) {
            menuBtn.addEventListener('click', toggleSidebar);
        }
        if(overlay) {
            overlay.addEventListener('click', toggleSidebar);
        }

        // Tutup saat resize ke desktop
        window.addEventListener('resize', function() {
            if(window.innerWidth >= 768) {
                sidebar.classList.add('open');
                overlay.classList.add('hidden');
            } else {
                if(!sidebar.classList.contains('open')) {
                    overlay.classList.add('hidden');
                }
            }
        });
        // Inisialisasi desktop
        if(window.innerWidth >= 768) {
            sidebar.classList.add('open');
        }
    </script>
    @stack('scripts')
</body>
</html>