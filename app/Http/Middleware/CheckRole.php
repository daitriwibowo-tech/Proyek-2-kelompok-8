<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!Auth::check()) {
            if ($request->is('iot*')) {
                return redirect()->route('iot.login');
            }
            return redirect('/login');
        }

        $user = Auth::user();

        if ($user->is_suspended) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('web-client.login')->withErrors([
                'email' => 'Akun Anda telah ditangguhkan (Suspended). Silakan hubungi administrator.'
            ]);
        }

        $userRole = strtolower($user->role->role_name ?? '');
        $normalizedRoles = array_map('strtolower', $roles);

        if (!in_array($userRole, $normalizedRoles)) {
            abort(403, 'Unauthorized - Anda tidak memiliki akses ke halaman ini');
        }

        return $next($request);
    }
}
