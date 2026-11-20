<?php

namespace App\Http\Controllers\Iot\Client;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ClientProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $client = $user->client;
        return view('iot.client.profile.index', compact('user', 'client'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users')->ignore($user->id)
            ],
            'email' => [
                'required',
                'email',
                Rule::unique('users')->ignore($user->id)
            ],
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        // Handle profile photo upload
        if ($request->hasFile('profile_picture')) {
            // Delete old photo if exists
            if ($user->profile_picture && Storage::disk('public')->exists($user->profile_picture)) {
                Storage::disk('public')->delete($user->profile_picture);
            }
            
            $photoPath = $request->file('profile_picture')->store('profile_pictures', 'public');
            $validated['profile_picture'] = $photoPath;
        }

        $user->update($validated);

        return redirect()->route('iot.client.profile')
            ->with('success', 'Profil berhasil diperbarui!');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $user = Auth::user();

        // Check current password
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini salah!']);
        }

        // Update password
        $user->update([
            'password' => Hash::make($request->new_password)
        ]);

        return redirect()->route('iot.client.profile')
            ->with('success', 'Password berhasil diubah!');
    }

    public function updateClient(Request $request)
    {
        $user = Auth::user();
        $client = $user->client;
        
        $validated = $request->validate([
            'rmu_name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:20',
        ]);

        $client->update([
            'rmu_name' => $validated['rmu_name']
        ]);

        $user->update([
            'phone_number' => $validated['phone_number']
        ]);

        return redirect()->route('iot.client.profile')
            ->with('success', 'Data RMU berhasil diperbarui!');
    }
}