<?php

namespace App\Http\Controllers\Iot;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        if ($user->isAdmin()) {
            return redirect()->route('iot.admin.dashboard');
        } elseif ($user->isClient()) {
            return redirect()->route('iot.client.dashboard');
        } elseif ($user->isOperator()) {
            return redirect()->route('iot.operator.dashboard');
        }
        
        return abort(403);
    }
}