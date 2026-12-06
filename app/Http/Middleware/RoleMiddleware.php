<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        if (!in_array(Auth::user()->role, $roles)) {

            // Prepare a shorter audit log description
            $description = 'Unauthorized access attempt. '
                . 'Role: ' . Auth::user()->role
                . ' | Required: ' . implode(', ', $roles)
                . ' | Page: ' . $request->path();

            // Prevent duplicate entries within 3 seconds
            $recentLog = AuditLog::where('user_id', Auth::id())
                ->where('action', 'access_blocked')
                ->where('description', $description)
                ->where('created_at', '>=', now()->subSeconds(3))
                ->exists();

            if (!$recentLog) {
                AuditLog::create([
                    'user_id' => Auth::id(),
                    'action' => 'access_blocked',
                    'description' => $description,
                    'ip_address' => $request->ip(),
                ]);
            }

            abort(403, 'You are not authorized to access this page.');
        }

        return $next($request);
    }
}
