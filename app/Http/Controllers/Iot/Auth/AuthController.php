<?php

namespace App\Http\Controllers\Iot\Auth;

use App\Models\User;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('iot.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if (Auth::attempt($credentials, $request->remember)) {
            $request->session()->regenerate();

            $user = Auth::user();

            // Redirect berdasarkan role, semua di area /iot
            if ($user->isAdmin()) {
                return redirect()->route('iot.admin.dashboard');
            } elseif ($user->isClient()) {
                return redirect()->route('iot.client.dashboard');
            } elseif ($user->isOperator()) {
                return redirect()->route('iot.operator.dashboard');
            }

            return redirect()->route('iot.dashboard');
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        return view('iot.auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6|confirmed',
            'rmu_name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:20',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        // Ambil role_id untuk client
        $clientRole = Role::where('role_name', 'client')->first();
        
        if (!$clientRole) {
            return back()->withErrors(['error' => 'Role client tidak ditemukan. Silakan jalankan seeder.']);
        }

        // Upload foto profil
        $photoPath = null;
        if ($request->hasFile('profile_picture')) {
            $photoPath = $request->file('profile_picture')->store('profile_pictures', 'public');
        }

        // Buat user dengan role client
        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'],
            'password' => Hash::make($validated['password']),
            'role_id' => $clientRole->id,
            'profile_picture' => $photoPath
        ]);

        // Buat data client
        Client::create([
            'user_id' => $user->id,
            'rmu_name' => $validated['rmu_name']
        ]);

        Auth::login($user);
        return redirect()->route('iot.client.dashboard')->with('success', 'Registrasi berhasil!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('iot.login');
    }
}