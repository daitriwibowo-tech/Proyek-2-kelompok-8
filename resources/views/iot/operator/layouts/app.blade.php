<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client - @yield('title')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                        amberBrand: '#F08519',
                        background: '#F8F9F4',
                        accent: '#F08519',
                        dark: '#13384F',
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-background font-sans antialiased">

    <div class="lg:hidden fixed top-4 left-4 z-50">
        <button id="menu-toggle" class="text-primary bg-white p-2 rounded-md shadow-md">
            <i class="fas fa-bars text-xl"></i>
        </button>
    </div>

    <div class="flex h-screen overflow-hidden">
        <aside id="sidebar"
            class="sidebar-transition fixed inset-y-0 left-0 z-40 w-64 bg-white shadow-lg transform -translate-x-full lg:relative lg:translate-x-0">
            <div class="flex flex-col h-full">
                <div class="flex items-center justify-center h-16 border-b border-gray-200">
                    <i class="fas fa-user-circle text-2xl text-primary mr-2"></i>
                    <span class="font-bold text-xl text-primary">Operator Panel</span>
                </div>
                <nav class="flex-1 px-3 py-4 space-y-2">
                    <a href="{{ route('iot.client.dashboard') }}"
                        class="flex items-center px-3 py-2 rounded-md text-gray-700 hover:bg-secondary/30 transition @if (request()->routeIs('iot.client.dashboard')) bg-secondary/30 text-primary font-medium @endif">
                        <i class="fas fa-tachometer-alt w-5"></i>
                        <span class="ml-3">Dashboard</span>
                    </a>
                    <a href="#"
                        class="flex items-center px-3 py-2 rounded-md text-gray-700 hover:bg-secondary/30 transition">
                        <i class="fas fa-building w-5"></i>
                        <span class="ml-3">Profil Instansi</span>
                    </a>
                    <a href="#"
                        class="flex items-center px-3 py-2 rounded-md text-gray-700 hover:bg-secondary/30 transition">
                        <i class="fas fa-file-alt w-5"></i>
                        <span class="ml-3">Dokumen Saya</span>
                    </a>
                </nav>
                <div class="p-4 border-t border-gray-200">
                    <form method="POST" action="{{ route('iot.logout') }}">
                        @csrf
                        <button type="submit"
                            class="flex items-center w-full px-3 py-2 rounded-md text-gray-700 hover:bg-red-100 transition">
                            <i class="fas fa-sign-out-alt w-5"></i>
                            <span class="ml-3">Logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex-1 flex flex-col overflow-y-auto">
            <header class="bg-white shadow-sm sticky top-0 z-10">
                <div class="flex justify-between items-center px-4 py-3 lg:px-6">
                    <h1 class="text-xl font-semibold text-gray-800">@yield('header', 'Dashboard Client')</h1>
                    <div class="flex items-center space-x-3">
                        <span class="text-sm text-gray-600 hidden sm:inline">{{ Auth::user()->name }}</span>
                        @if (Auth::user()->profile_picture)
                            <img src="{{ Storage::url(Auth::user()->profile_picture) }}"
                                class="w-8 h-8 rounded-full object-cover">
                        @else
                            <div
                                class="w-8 h-8 rounded-full bg-secondary flex items-center justify-center text-primary font-bold">
                                {{ substr(Auth::user()->name, 0, 1) }}
                            </div>
                        @endif
                    </div>
                </div>
            </header>
            <main class="p-4 lg:p-6">
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        const menuToggle = document.getElementById('menu-toggle');
        const sidebar = document.getElementById('sidebar');
        if (menuToggle) {
            menuToggle.addEventListener('click', () => {
                sidebar.classList.toggle('-translate-x-full');
            });
        }
    </script>
</body>

</html>
