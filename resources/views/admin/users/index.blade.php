@extends('layouts.app')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-purple">Manage Accounts</h2>
        <p class="text-muted mb-0">
            Create staff accounts, disable them, or unlock them.
        </p>
    </div>

    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
        Back to Dashboard
    </a>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

{{-- search box and the add button --}}
<div class="card mb-4">
    <div class="card-body">
        <form action="{{ route('admin.users.index') }}" method="GET" class="d-flex gap-2">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Search name or email..."
                value="{{ request('search') }}"
            >

            <button type="submit" class="btn btn-purple">Search</button>

            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Clear</a>

            <a href="{{ route('admin.users.create') }}" class="btn btn-purple ms-auto text-nowrap">
                Add Account
            </a>
        </form>
    </div>
</div>

{{-- the list of accounts --}}
<div class="card">
    <div class="card-top p-3">
        <h5 class="mb-0">User Accounts</h5>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>

                        <td>
                            <span class="badge {{ $user->role === 'admin' ? 'bg-purple' : 'bg-secondary' }}">
                                {{ $user->role }}
                            </span>
                        </td>

                        <td>
                            {{-- an account can be disabled, locked, or normal --}}
                            @if (!$user->is_active)
                                <span class="badge bg-dark">Disabled</span>
                            @elseif ($user->isLocked())
                                <span class="badge bg-danger">Locked</span>
                            @else
                                <span class="badge bg-success">Active</span>
                            @endif
                        </td>

                        <td>
                            <div class="d-flex gap-2">

                                {{-- unlock only shows when the account is really locked --}}
                                @if ($user->isLocked())
                                    <form action="{{ route('admin.users.unlock', $user) }}" method="POST">
                                        @csrf
                                        <button class="btn btn-sm btn-purple">Unlock</button>
                                    </form>
                                @endif

                                {{-- the admin cannot disable his own account --}}
                                @if ($user->id !== auth()->id())
                                    <form action="{{ route('admin.users.toggle', $user) }}" method="POST">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary">
                                            {{ $user->is_active ? 'Disable' : 'Enable' }}
                                        </button>
                                    </form>
                                @endif

                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted">No accounts found.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{ $users->links() }}
    </div>
</div>

@endsection
