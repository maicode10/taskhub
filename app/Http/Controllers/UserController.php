<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // ---------- show the list of accounts ----------
    public function index(Request $request)
    {
        $query = User::orderBy('role')->orderBy('name');

        // search by name or email
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }


    // ---------- show the add account form ----------
    public function create()
    {
        return view('admin.users.create');
    }


    // ---------- save the new account ----------
    public function store(Request $request)
    {
        // same password rules as the change password page
        $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|max:150|unique:users,email',
            'role'     => 'required|in:admin,staff',
            'password' => [
                'required',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[\W]).+$/',
            ],
        ], [
            'password.regex' => 'Password must have an uppercase letter, a lowercase letter, a number, and a symbol.',
            'password.min'   => 'Password must be at least 8 characters.',
        ]);

        // the User model has 'password' => 'hashed',
        // so Laravel turns this into a bcrypt hash before saving
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'role'     => $request->role,
            'password' => $request->password,
        ]);

        $this->writeLog('CREATE_USER', "Created {$user->role} account for {$user->email}");

        return redirect()->route('admin.users.index')
            ->with('success', 'Account created for ' . $user->name . '.');
    }


    // ---------- turn an account on or off ----------
    public function toggleActive(User $user)
    {
        // the admin must not be able to disable his own account
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot disable your own account.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $word = $user->is_active ? 'enabled' : 'disabled';
        $this->writeLog('TOGGLE_ACCOUNT', "Account {$user->email} was {$word}");

        return back()->with('success', "Account {$word}.");
    }


    // ---------- unlock an account that was locked out ----------
    public function unlock(User $user)
    {
        $user->locked_until    = null;
        $user->failed_attempts = 0;
        $user->save();

        $this->writeLog('UNLOCK_ACCOUNT', "Account {$user->email} was unlocked by the admin");

        return back()->with('success', 'Account unlocked.');
    }


    // ---------- helper: save to the audit log ----------
    private function writeLog(string $action, string $description)
    {
        AuditLog::create([
            'user_id'     => auth()->id(),
            'action'      => $action,
            'description' => $description,
            'ip_address'  => request()->ip(),
        ]);
    }
}
