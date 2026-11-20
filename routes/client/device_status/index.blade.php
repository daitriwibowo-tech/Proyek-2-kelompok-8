@extends('iot.client.layouts.app')

@section('title', 'Device Status Monitoring')

@section('header', 'Device Status Monitoring')

@section('content')
<div class="container mx-auto px-4 py-6">
    {{-- Device Selection Cards --}}
    <div class="mb-8">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Your Devices</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($devices as $device)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
                    <div class="p-4">
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <h3 class="font-semibold text-gray-800">
                                    {{ $device->iotDevice->device_name ?? 'Unknown Device' }}
                                </h3>
                                <p class="text-xs text-gray-500 mt-1">ID: {{ $device->id }}</p>
                            </div>
                            <div class="flex flex-col items-end">
                                @php $stats = $deviceStats[$device->id] ?? []; @endphp
                                @if($stats['is_online'] ?? false)
                                    <span class="px-2 py-1 bg-green-100 text-green-700 text-xs rounded-full flex items-center">
                                        <span class="w-2 h-2 bg-green-500 rounded-full mr-1 animate-pulse"></span>
                                        ONLINE
                                    </span>
                                @else
                                    <span class="px-2 py-1 bg-red-100 text-red-700 text-xs rounded-full flex items-center">
                                        <span class="w-2 h-2 bg-red-500 rounded-full mr-1"></span>
                                        OFFLINE
                                    </span>
                                @endif
                                @if(isset($stats['last_seen']))
                                    <span class="text-xs text-gray-400 mt-1">
                                        Last seen: {{ $stats['last_seen']->diffForHumans() }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        
                        <div class="space-y-2 mb-4">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Uptime (7 days):</span>
                                <span class="font-semibold {{ ($stats['uptime_percentage'] ?? 0) >= 95 ? 'text-green-600' : (($stats['uptime_percentage'] ?? 0) >= 80 ? 'text-yellow-600' : 'text-red-600') }}">
                                    {{ $stats['uptime_percentage'] ?? 0 }}%
                                </span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Online Logs:</span>
                                <span class="text-green-600 font-semibold">{{ $stats['total_online_logs'] ?? 0 }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Offline Logs:</span>
                                <span class="text-red-600 font-semibold">{{ $stats['total_offline_logs'] ?? 0 }}</span>
                            </div>
                        </div>
                        
                        <div class="flex space-x-2">
                            <a href="{{ route('iot.client.device_status.show', $device) }}" class="flex-1 text-center px-3 py-2 bg-primary text-white rounded-lg text-sm hover:bg-primary-dark transition">
                                View History
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-12 bg-white rounded-xl">
                    <i class="fas fa-microchip text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">No devices found</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection