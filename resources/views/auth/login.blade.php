@extends('layouts.app')

@section('content')

<style>
    /* the page background behind the card */
    body { background-color: #e9e5ec; }

    /* the login box */
    .login-card {
        background: #faf9f6;
        border: 1px solid #d8d2dc;
        border-radius: 6px;
        overflow: hidden;
    }

    /* the dark purple block on top */
    .card-head {
        background: #371c4b;
        padding: 22px 26px 20px;
    }

    /* the light strip at the bottom */
    .card-foot {
        background: #f1ecf3;
        border-top: 1px solid #e2dae6;
        padding: 12px;
        font-size: 12px;
        color: #7a6f84;
    }

    /* the input boxes */
    .field {
        border: 1px solid #d8d2dc;
        border-radius: 4px;
        height: 40px;
        font-size: 14px;
    }
    .field:focus {
        border-color: #371c4b;
        box-shadow: none;
    }
</style>

<div class="row justify-content-center mt-5">
    <div class="col-md-5 col-lg-4">

        <div class="login-card">

            {{-- the purple header with the shop name and services --}}
            <div class="card-head">
                <div class="fw-bold text-white" style="font-size:21px;">MEDJ Print Shop</div>
                <div style="font-size:12.5px; color:#b7a9c4;">Tarpaulin · Layout · Photocopy · Binding</div>
            </div>

            <div class="p-4">

                {{-- tells the user what system this is --}}
                <div class="fw-semibold mb-3" style="font-size:15px; color:#371c4b;">
                    Sign in to TaskHub
                </div>

                {{-- red message when login fails or the account is locked --}}
                @if (session('error'))
                    <div class="alert alert-danger py-2">{{ session('error') }}</div>
                @endif

                {{-- green message after logout --}}
                @if (session('success'))
                    <div class="alert alert-success py-2">{{ session('success') }}</div>
                @endif

                <form action="{{ route('login') }}" method="POST">
                    {{-- @csrf protects the form from fake requests from other websites --}}
                    @csrf

                    <div class="mb-3">
                        <label style="font-size:12px; font-weight:500; color:#5c564e;">Email</label>
                        <input type="email" name="email" class="form-control field"
                               value="{{ old('email') }}" required>
                        @error('email') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-4">
                        <label style="font-size:12px; font-weight:500; color:#5c564e;">Password</label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" class="form-control field" required>
                        <button type="button" class="btn btn-outline-secondary"
                                tabindex="-1"
                                aria-label="Show or hide password"
                                onclick="const p = document.getElementById('password'); p.type = p.type === 'password' ? 'text' : 'password'; this.innerHTML = p.type === 'password' ? '<i class=\'fa-regular fa-eye\'></i>' : '<i class=\'fa-regular fa-eye-slash\'></i>';">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                        @error('password') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <button type="submit" class="btn w-100 fw-semibold text-white"
                            style="background:#371c4b; border-radius:4px; height:40px;">
                        Sign in
                    </button>
                </form>

            </div>

            {{-- the bottom strip --}}
            <div class="card-foot text-center">
                Ask the owner for an account
            </div>

        </div>

    </div>
</div>
@endsection