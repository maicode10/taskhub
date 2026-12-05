<?php

namespace App\Http\Controllers;

use App\Models\LoginAttempt;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function redirect()
    {
        if (Auth::user()->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('staff.dashboard');
    }

    public function admin()
    {
        // count failed logins in the last 15 minutes, this feeds the intrusion alert
        $failedAttempts = LoginAttempt::where('successful', false)
            ->where('created_at', '>=', now()->subMinutes(15))
            ->count();

        return view('admin.dashboard', compact('failedAttempts'));
    }

    public function staff()
    {
        return view('staff.dashboard');
    }
}