<?php

namespace App\Http\Controllers\Iot\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use App\Models\IotDevice;
use App\Models\IotPartner;
use App\Models\Client;
use App\Models\DeviceClaimRequest;
use App\Models\DeviceStatusLog;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    public function dashboard()
    {
        // User statistics by role
        $roles = Role::all();
        $userStats = [];
        foreach ($roles as $role) {
            $userStats[$role->role_name] = User::where('role_id', $role->id)->count();
        }
        $totalUsers = User::count();

        // IoT Device stats
        $totalIoTDevices = IotDevice::count();
        $activeDevices = IotPartner::whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', now()->subSeconds(10))
            ->count();
        $brokenDevices = IotDevice::where('status', 'broken')->count();
        $availableDevices = IotDevice::where('status', 'normal')->count();
        
        // Clients count
        $totalClients = Client::count();

        // Recent users
        $recentUsers = User::with('role')->latest()->take(5)->get();

        // Recent claims
        $recentClaims = DeviceClaimRequest::with(['iotDevice', 'client.user'])
            ->latest()
            ->take(5)
            ->get();

        // Recent status logs
        $recentStatusLogs = DeviceStatusLog::with(['iotPartner.iotDevice', 'iotPartner.client.user'])
            ->latest()
            ->take(5)
            ->get();

        return view('iot.super-admin.dashboard', compact(
            'userStats',
            'totalUsers',
            'totalIoTDevices',
            'activeDevices',
            'brokenDevices',
            'availableDevices',
            'totalClients',
            'recentUsers',
            'recentClaims',
            'recentStatusLogs'
        ));
    }
}
