@extends('iot.admin.layouts.app')

@section('title', 'Saldo Token - ' . $client->user->name)
@section('header', 'Detail Saldo Token')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb -->
    <nav class="flex items-center space-x-2 text-xs font-medium text-gray-500 dark:text-slate-400">
        <a href="{{ route('iot.admin.dashboard') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors flex items-center gap-1">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <a href="{{ route('iot.admin.token-balances.index') }}" class="hover:text-primary dark:hover:text-sky-400 transition-colors">
            Saldo Token
        </a>
        <i class="fas fa-chevron-right text-[10px] text-gray-300 dark:text-slate-600"></i>
        <span class="text-gray-900 dark:text-slate-100 font-semibold">{{ $client->user->name }}</span>
    </nav>

    <!-- Client Info Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <div class="bg-gradient-to-r from-slate-900 via-dark to-slate-800 dark:from-slate-950 dark:via-indigo-950 dark:to-slate-900 p-6 text-white relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-primary/20 rounded-full blur-3xl"></div>
            <div class="relative flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <div class="w-14 h-14 bg-white/10 rounded-2xl flex items-center justify-center backdrop-blur-md border border-white/10 text-2xl font-bold">
                        <i class="fas fa-user text-white"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-white">{{ $client->user->name }}</h2>
                        <p class="text-xs text-gray-300 mt-1 font-mono flex items-center gap-2">
                            <span><i class="far fa-envelope text-secondary"></i> {{ $client->user->email }}</span>
                            <span>•</span>
                            <span><i class="fas fa-building text-secondary"></i> {{ $client->rmu_name }}</span>
                        </p>
                    </div>
                </div>
                {{-- <a href="{{ route('iot.admin.token-balances.index') }}" class="px-3.5 py-2 bg-white/10 hover:bg-white/20 text-white rounded-xl transition-all text-xs font-semibold backdrop-blur-sm hidden sm:flex items-center gap-1.5">
                    <i class="fas fa-arrow-left text-[11px]"></i>
                    <span>Kembali</span>
                </a> --}}
            </div>
        </div>
        
        <div class="p-6 md:p-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="text-center p-4 bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-100 dark:border-slate-700/60">
                    <p class="text-xs font-semibold text-gray-400 dark:text-slate-400 uppercase tracking-wider">Saldo Token</p>
                    <p class="text-3xl font-bold mt-1 {{ $tokenBalance->balance > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400 dark:text-slate-500' }}">
                        {{ number_format($tokenBalance->balance) }}
                    </p>
                    <p class="text-xs text-gray-400 dark:text-slate-400 font-mono mt-0.5">token</p>
                </div>
                <div class="text-center p-4 bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-100 dark:border-slate-700/60">
                    <p class="text-xs font-semibold text-gray-400 dark:text-slate-400 uppercase tracking-wider">Total Perangkat</p>
                    <p class="text-3xl font-bold text-primary dark:text-secondary mt-1">{{ $client->iotPartners->count() }}</p>
                    <p class="text-xs text-gray-400 dark:text-slate-400 font-mono mt-0.5">perangkat terpasang</p>
                </div>
                <div class="text-center p-4 bg-gray-50/80 dark:bg-slate-700/40 rounded-2xl border border-gray-100 dark:border-slate-700/60">
                    <p class="text-xs font-semibold text-gray-400 dark:text-slate-400 uppercase tracking-wider">Terakhir Diperbarui</p>
                    <p class="text-base font-bold text-gray-800 dark:text-slate-100 mt-1">{{ $tokenBalance->last_updated->format('d M Y H:i:s') }}</p>
                    <p class="text-xs text-gray-400 dark:text-slate-400 font-mono mt-0.5">{{ $tokenBalance->updated_at->diffForHumans() }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Add / Deduct Token Forms -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Add Token Form -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 p-6 space-y-4">
            <h3 class="font-bold text-gray-900 dark:text-slate-100 text-sm uppercase tracking-wider flex items-center">
                <i class="fas fa-plus-circle text-emerald-500 mr-2 text-base"></i>
                Tambah Token
            </h3>
            <form method="POST" action="{{ route('iot.admin.token-balances.add', $client) }}" class="space-y-3">
                @csrf
                <div>
                    <input type="number" name="amount" required min="1" placeholder="Jumlah token" class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
                </div>
                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-xl transition text-sm font-semibold flex items-center justify-center gap-1.5 shadow-sm">
                    <i class="fas fa-plus text-xs"></i> Tambah
                </button>
            </form>
        </div>

        <!-- Deduct Token Form -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 p-6 space-y-4">
            <h3 class="font-bold text-gray-900 dark:text-slate-100 text-sm uppercase tracking-wider flex items-center">
                <i class="fas fa-minus-circle text-rose-500 mr-2 text-base"></i>
                Kurangi Token
            </h3>
            <form method="POST" action="{{ route('iot.admin.token-balances.deduct', $client) }}" class="space-y-3">
                @csrf
                <div>
                    <input type="number" name="amount" required min="1" placeholder="Jumlah token" class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500">
                </div>
                <button type="submit" class="w-full bg-rose-600 hover:bg-rose-700 text-white px-4 py-2.5 rounded-xl transition text-sm font-semibold flex items-center justify-center gap-1.5 shadow-sm">
                    <i class="fas fa-minus text-xs"></i> Kurangi
                </button>
            </form>
        </div>

        <!-- Set Balance Form -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 p-6 space-y-4">
            <h3 class="font-bold text-gray-900 dark:text-slate-100 text-sm uppercase tracking-wider flex items-center">
                <i class="fas fa-sliders-h text-primary dark:text-secondary mr-2 text-base"></i>
                Tetapkan Saldo Token
            </h3>
            <form method="POST" action="{{ route('iot.admin.token-balances.set', $client) }}" class="space-y-3">
                @csrf
                <div>
                    <input type="number" name="balance" required min="0" value="{{ $tokenBalance->balance }}" placeholder="Balance baru" class="w-full px-4 py-2.5 bg-gray-50/50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl text-sm text-gray-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                </div>
                <button type="submit" class="w-full bg-gradient-to-r from-primary to-dark dark:from-indigo-600 dark:to-indigo-800 text-white px-4 py-2.5 rounded-xl hover:shadow-lg transition text-sm font-semibold flex items-center justify-center gap-1.5">
                    <i class="fas fa-save text-xs"></i> Tetapkan Saldo
                </button>
            </form>
        </div>
    </div>

    <!-- Device List -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100/80 dark:border-slate-700/60 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 bg-slate-50/40 dark:bg-slate-800/50">
            <h3 class="font-bold text-gray-900 dark:text-slate-100 text-sm uppercase tracking-wider flex items-center">
                <i class="fas fa-microchip mr-2 text-primary dark:text-secondary"></i>
                Perangkat yang Dimiliki Klien
            </h3>
        </div>
        <div class="p-6">
            @if($client->iotPartners->count() > 0)
                <div class="space-y-3">
                    @foreach($client->iotPartners as $partner)
                    <div class="flex items-center justify-between p-3.5 bg-gray-50/80 dark:bg-slate-700/40 rounded-xl border border-gray-100 dark:border-slate-700/60">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                                <i class="fas fa-microchip text-primary dark:text-secondary"></i>
                            </div>
                            <div>
                                <p class="font-bold text-gray-800 dark:text-slate-100 text-sm">{{ $partner->iotDevice->device_name }}</p>
                                <p class="text-xs text-gray-400 dark:text-slate-400">{{ $partner->iotDevice->iotType->name }}</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $partner->status == 'online' ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' : 'bg-gray-100 dark:bg-slate-700 text-gray-500 dark:text-slate-400' }}">
                                <i class="fas {{ $partner->status == 'online' ? 'fa-power-off' : 'fa-circle' }} mr-1 text-[10px]"></i>
                                {{ $partner->status == 'online' ? 'ONLINE' : 'OFFLINE' }}
                            </span>
                            @if($partner->devicePairing)
                                <p class="text-xs text-gray-400 dark:text-slate-500 mt-1 font-mono">
                                    Bed Dryer #{{ $partner->devicePairing->bed_dryer_id }}
                                </p>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 text-gray-500 dark:text-slate-400">
                    <i class="fas fa-microchip text-4xl mb-2 text-gray-300 dark:text-slate-600"></i>
                    <p class="font-medium text-sm">Client belum memiliki device</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Back Button -->
    <div class="pt-2">
        <a href="{{ route('iot.admin.token-balances.index') }}" class="inline-flex items-center text-xs font-semibold text-gray-600 dark:text-slate-300 hover:text-primary dark:hover:text-sky-400 transition gap-1.5">
            <i class="fas fa-arrow-left text-[11px]"></i> Kembali ke Daftar Client
        </a>
    </div>
</div>
@endsection