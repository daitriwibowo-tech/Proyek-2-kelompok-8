@extends('iot.client.layouts.app')

@section('title', 'Device Status History')

@section('header', 'Device Status History')

@section('content')
<div class="container mx-auto px-4 py-6">
    {{-- Device Info --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
        <div class="flex justify-between items-start flex-wrap gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">
                    {{ $iotPartner->iotDevice->device_name ?? 'Unknown Device' }}
                </h2>
                <p class="text-gray-500 mt-1">
                    Device ID: {{ $iotPartner->iot_device_id }} | 
                    Partner ID: {{ $iotPartner->id }}
                </p>
            </div>
            <div class="text-right">
                @if($stats['is_online'])
                    <span class="inline-flex items-center px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm">
                        <span class="w-2 h-2 bg-green-500 rounded-full mr-2 animate-pulse"></span>
                        ONLINE
                    </span>
                @else
                    <span class="inline-flex items-center px-3 py-1 bg-red-100 text-red-700 rounded-full text-sm">
                        <span class="w-2 h-2 bg-red-500 rounded-full mr-2"></span>
                        OFFLINE
                    </span>
                @endif
                @if($iotPartner->last_seen_at)
                    <p class="text-xs text-gray-400 mt-2">
                        Last seen: {{ $iotPartner->last_seen_at->format('d/m/Y H:i:s') }}
                    </p>
                @endif
            </div>
        </div>
    </div>

    {{-- Statistics Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-sm p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Total Logs</p>
                    <p class="text-2xl font-bold text-gray-800">{{ $statusLogs->total() }}</p>
                </div>
                <i class="fas fa-history text-3xl text-gray-400"></i>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Online Events</p>
                    <p class="text-2xl font-bold text-green-600">{{ $stats['total_online'] }}</p>
                </div>
                <i class="fas fa-check-circle text-3xl text-green-500"></i>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Offline Events</p>
                    <p class="text-2xl font-bold text-red-600">{{ $stats['total_offline'] }}</p>
                </div>
                <i class="fas fa-times-circle text-3xl text-red-500"></i>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Uptime (7 days)</p>
                    <p class="text-2xl font-bold text-blue-600">
                        {{ $iotPartner->getUptimePercentage(now()->subDays(7), now()) }}%
                    </p>
                </div>
                <i class="fas fa-chart-line text-3xl text-blue-500"></i>
            </div>
        </div>
    </div>

    {{-- Status Logs Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center flex-wrap gap-4">
            <h3 class="font-semibold text-gray-800">Status Change History</h3>
            <div class="flex space-x-2">
                <a href="{{ route('iot.client.device_status.export', $iotPartner, ['start_date' => now()->subDays(30), 'end_date' => now()]) }}" 
                   class="px-3 py-1.5 bg-gray-100 text-gray-700 rounded-lg text-sm hover:bg-gray-200 transition">
                    <i class="fas fa-download mr-1"></i> Export CSV
                </a>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timestamp</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($statusLogs as $index => $log)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $statusLogs->firstItem() + $index }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-800">
                                {{ $log->created_at->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($log->status == 'online')
                                    <span class="px-2 py-1 bg-green-100 text-green-700 text-xs rounded-full">
                                        <i class="fas fa-power-off mr-1"></i> ONLINE
                                    </span>
                                @else
                                    <span class="px-2 py-1 bg-red-100 text-red-700 text-xs rounded-full">
                                        <i class="fas fa-power-off mr-1"></i> OFFLINE
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                @if(!$loop->last)
                                    {{ $log->created_at->diffForHumans($statusLogs[$index + 1]->created_at) }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-2 block"></i>
                                No status history found
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $statusLogs->links() }}
        </div>
    </div>
</div>
@endsection