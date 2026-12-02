@extends('layouts.app')

@section('content')

<div class="row justify-content-center">
    <div class="col-md-6">

        <div class="card">
            <div class="card-top py-2 px-3">
                <span class="fw-semibold">Add Account</span>
            </div>

            <div class="card-body p-4">

                {{-- remind the admin of the password rules --}}
                <div class="small text-muted mb-3">
                    Password must be at least 8 characters, with one capital letter,
                    one small letter, one number, and one symbol.
                </div>

                <form action="{{ route('admin.users.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Name</label>
                        <input type="text" name="name" class="form-control"
                               value="{{ old('name') }}" required>
                        @error('name') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control"
                               value="{{ old('email') }}" required>
                        @error('email') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Role</label>
                        <select name="role" class="form-control" required>
                            <option value="staff" {{ old('role') === 'staff' ? 'selected' : '' }}>Staff</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        </select>
                        @error('role') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" required>
                        @error('password') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Confirm password</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>

                    <button class="btn btn-purple w-100 fw-semibold">Create Account</button>
                </form>

                {{-- back button so the admin is not stuck on this page --}}
                <div class="mt-3">
                    <a href="{{ route('admin.users.index') }}"
                       class="btn w-100 fw-semibold d-flex align-items-center justify-content-center"
                       style="border:1px solid var(--purple); color:var(--purple);">
                        &larr; Back to accounts
                    </a>
                </div>

            </div>
        </div>

    </div>
</div>

@endsection
