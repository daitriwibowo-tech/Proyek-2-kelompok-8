<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminSettingsController extends Controller
{
    /**
     * Display the admin settings page.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $currentTheme = session('admin_theme', 'light');

        return view('iot.admin.settings.index', compact('user', 'currentTheme'));
    }

    /**
     * Update admin theme setting.
     */
    public function updateTheme(Request $request)
    {
        $request->validate([
            'theme' => 'required|in:light,dark,system',
        ]);

        $theme = $request->input('theme');
        session(['admin_theme' => $theme]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pengaturan tema berhasil diperbarui!',
                'theme' => $theme
            ]);
        }

        return redirect()->route('iot.admin.settings.index')
            ->with('success', 'Pengaturan tema berhasil diperbarui!');
    }
}
