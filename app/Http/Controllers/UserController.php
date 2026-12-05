<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::orderBy('role')->orderBy('name');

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

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        // same password rules as the change password page, so an account
        // created here cannot be weaker than one the user sets himself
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

        // the User model casts password to 'hashed', so bcrypt runs on save
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'role'     => $request->role,
            'password' => $request->password,
        ]);

        Audit::log('CREATE_USER', "Created {$user->role} account for {$user->email}");

        return redirect()->route('admin.users.index')
            ->with('success', 'Account created for ' . $user->name . '.');
    }

    public function toggleActive(User $user)
    {
        // an admin must not be able to lock himself out of the system
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot disable your own account.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $word = $user->is_active ? 'enabled' : 'disabled';
        Audit::log('TOGGLE_ACCOUNT', "Account {$user->email} was {$word}");

        return back()->with('success', "Account {$word}.");
    }

    public function unlock(User $user)
    {
        $user->locked_until    = null;
        $user->failed_attempts = 0;
        $user->save();

        Audit::log('UNLOCK_ACCOUNT', "Account {$user->email} was unlocked by the admin");

        return back()->with('success', 'Account unlocked.');
    }
}