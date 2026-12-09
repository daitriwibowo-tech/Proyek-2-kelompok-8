<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Client;
use App\Models\Role;
use App\Models\Warehouse;
use App\Models\BedDryer;
use App\Models\IotDevice;
use App\Models\IotType;
use App\Models\IotPartner;
use App\Models\DevicePairing;
use App\Models\GrainType;
use App\Models\ComponentCategory;
use App\Models\MLModel;
use App\Models\OperationType;
use App\Models\TokenBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function dashboard()
    {
        // Total counts
        $totalUsers = User::count();
        $totalClients = Client::count();
        $totalIoTDevices = IotDevice::count();
        $totalIoTTypes = IotType::where('component_category_id', 1)->count();
        $totalComponentCategories = ComponentCategory::count();
        $totalWarehouses = Warehouse::count();
        $totalBedDryers = BedDryer::count();
        $totalGrainTypes = GrainType::count();
        $totalMlModels = MLModel::count();
        $totalOperationTypes = OperationType::count();
        $totalAssignments = IotPartner::count();
        $totalTokenClients = TokenBalance::count();
        
        // Device status distribution
        $deviceStatusCounts = [
            'normal' => IotDevice::where('status', 'normal')->count(),
            'taken' => IotDevice::where('status', 'taken')->count(),
            'broken' => IotDevice::where('status', 'broken')->count(),
        ];
        
        $totalDevices = array_sum($deviceStatusCounts);
        $deviceStatusPercentages = [
            'normal' => $totalDevices > 0 ? round(($deviceStatusCounts['normal'] / $totalDevices) * 100) : 0,
            'taken' => $totalDevices > 0 ? round(($deviceStatusCounts['taken'] / $totalDevices) * 100) : 0,
            'broken' => $totalDevices > 0 ? round(($deviceStatusCounts['broken'] / $totalDevices) * 100) : 0,
        ];
        
        // Active devices (online within last 10 seconds)
        $activeDevices = IotPartner::whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', now()->subSeconds(10))
            ->count();
        
        // Installed devices
        $pairedDevices = DevicePairing::count();
        
        // Device usage rate (devices with ownership that are paired)
        $deviceUsageRate = $totalAssignments > 0 ? round(($pairedDevices / $totalAssignments) * 100) : 0;
        
        // Recent data
        $recentClients = Client::with('user')->latest()->take(5)->get();
        $recentDevices = IotDevice::with('iotType', 'iotPartner.client.user')->latest()->take(5)->get();
        $recentPairings = DevicePairing::with('iotPartner.client.user', 'iotPartner.iotDevice', 'bedDryer.warehouse')
            ->latest()
            ->take(5)
            ->get();
        
        return view('iot.admin.dashboard', compact(
            'totalUsers',
            'totalClients',
            'totalIoTDevices',
            'totalIoTTypes',
            'totalComponentCategories',
            'totalWarehouses',
            'totalBedDryers',
            'totalGrainTypes',
            'totalMlModels',
            'totalOperationTypes',
            'totalAssignments',
            'totalTokenClients',
            'deviceStatusCounts',
            'deviceStatusPercentages',
            'activeDevices',
            'pairedDevices',
            'deviceUsageRate',
            'recentClients',
            'recentDevices',
            'recentPairings'
        ));
    }

    public function users(Request $request)
    {
        // ==================== QUERY UNTUK STATISTIK (TOTAL SELURUH DATABASE) ====================
        // Statistik ini TIDAK terpengaruh oleh search atau filter
        
        // Hitung dari SELURUH database (tanpa filter apapun)
        $totalUsers = User::count();
        $adminCount = User::whereHas('role', function($q) { 
            $q->where('role_name', 'admin'); 
        })->count();
        $technicianCount = User::whereHas('role', function($q) { 
            $q->where('role_name', 'technician'); 
        })->count();
        $clientCount = User::whereHas('role', function($q) { 
            $q->where('role_name', 'client'); 
        })->count();
        $operatorCount = User::whereHas('role', function($q) { 
            $q->where('role_name', 'operator'); 
        })->count();
        
        // ==================== QUERY UNTUK PAGINATION (DENGAN FILTER) ====================
        $query = User::with('role', 'client');
        
        // Server-side search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
            });
        }
        
        // Server-side role filter
        if ($request->filled('role') && $request->role != 'all') {
            $query->whereHas('role', function($q) use ($request) {
                $q->where('role_name', $request->role);
            });
        }
        
        // Ambil data untuk pagination
        $users = $query->orderBy('id', 'asc')->paginate(10);
        
        if ($request->filled('search')) {
            $users->appends(['search' => $request->search]);
        }
        if ($request->filled('role') && $request->role != 'all') {
            $users->appends(['role' => $request->role]);
        }
        
        if ($request->ajax()) {
            return response()->json([
                'tableRows' => view('iot.admin.users.partials.table_rows', compact('users'))->render(),
                'mobileCards' => view('iot.admin.users.partials.mobile_cards', compact('users'))->render(),
                'pagination' => $users->links()->render(),
                // ========== KIRIM STATISTIK TOTAL ==========
                // Statistik ini TIDAK BERUBAH saat search/filter
                'total' => $totalUsers,
                'adminCount' => $adminCount,
                'technicianCount' => $technicianCount,
                'clientCount' => $clientCount,
                'operatorCount' => $operatorCount,
            ]);
        }
        
        $roles = Role::all();
        return view('iot.admin.users.index', compact('users', 'roles', 'totalUsers', 'adminCount', 'technicianCount', 'clientCount', 'operatorCount'));
    }

    public function showUser(User $user)
    {
        $user->load('role', 'client');
        return view('iot.admin.users.show', compact('user'));
    }

    public function createUser()
    {
        $roles = Role::all();
        return view('iot.admin.users.create', compact('roles'));
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6|confirmed',
            'role_id' => 'required|exists:roles,id',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'phone_number' => 'nullable|string|max:20'
        ]);

        $photoPath = null;
        if ($request->hasFile('profile_picture')) {
            $photoPath = $request->file('profile_picture')->store('profile_pictures', 'public');
        }

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'] ?? null,
            'password' => Hash::make($validated['password']),
            'role_id' => $validated['role_id'],
            'profile_picture' => $photoPath
        ]);

        $role = Role::find($validated['role_id']);
        
        if ($role->role_name == 'client') {
            Client::create([
                'user_id' => $user->id,
                'rmu_name' => $request->rmu_name ?? 'Instansi ' . $user->name
            ]);
        }

        return redirect()->route('iot.admin.users')->with('success', 'User berhasil ditambahkan');
    }

    public function editUser(User $user)
    {
        $roles = Role::all();
        return view('iot.admin.users.edit', compact('user', 'roles'));
    }

    public function updateUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username,' . $user->id,
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role_id' => 'required|exists:roles,id',
            'password' => 'nullable|min:6|confirmed',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'phone_number' => 'nullable|string|max:20'
        ]);

        $user->name = $validated['name'];
        $user->username = $validated['username'];
        $user->email = $validated['email'];
        $user->role_id = $validated['role_id'];
        $user->phone_number = $validated['phone_number'] ?? null;
        
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        
        if ($request->hasFile('profile_picture')) {
            if ($user->profile_picture && Storage::disk('public')->exists($user->profile_picture)) {
                Storage::disk('public')->delete($user->profile_picture);
            }
            $photoPath = $request->file('profile_picture')->store('profile_pictures', 'public');
            $user->profile_picture = $photoPath;
        }
        
        $user->save();

        $role = Role::find($validated['role_id']);
        
        if ($role->role_name == 'client') {
            $client = Client::where('user_id', $user->id)->first();
            if ($client) {
                $client->update([
                    'rmu_name' => $request->rmu_name ?? $client->rmu_name
                ]);
            } else {
                Client::create([
                    'user_id' => $user->id,
                    'rmu_name' => $request->rmu_name ?? 'Instansi ' . $user->name
                ]);
            }
        }

        return redirect()->route('iot.admin.users')->with('success', 'User berhasil diupdate');
    }

    public function destroyUser(User $user)
    {
        if ($user->id == auth()->id()) {
            return redirect()->route('iot.admin.users')->with('error', 'Tidak dapat menghapus akun sendiri!');
        }
        
        if ($user->profile_picture && Storage::disk('public')->exists($user->profile_picture)) {
            Storage::disk('public')->delete($user->profile_picture);
        }
        
        $user->delete();
        
        return redirect()->route('iot.admin.users')->with('success', 'User berhasil dihapus');
    }
}