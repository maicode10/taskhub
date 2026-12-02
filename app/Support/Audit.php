<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class Audit
{
    // one place that writes to audit_logs
    public static function log(string $action, string $description): void
    {
        AuditLog::create([
            'user_id'     => Auth::id(),        // who did it
            'action'      => $action,           // what kind of action
            'description' => $description,      // readable details
            'ip_address'  => request()->ip(),   // where from
        ]);
    }
}