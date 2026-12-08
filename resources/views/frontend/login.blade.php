@extends('layouts.app')

@section('title', 'Login - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('body_class', 'account-page')

@section('content')
    @include('frontend.partials.auth-styles')

    <section class="auth-band">
        <h1>Welcome back 👋</h1>
        <p>Sign in to continue your healthcare journey</p>
    </section>

    <div class="auth-card">
        <nav class="auth-tabs">
            <a href="{{ route('login') }}" class="active" aria-current="page">Sign In</a>
            <a href="{{ route('register') }}">Register</a>
        </nav>

        @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif

        @if (session('status'))
            <div class="alert alert-success" role="alert">{{ session('status') }}</div>
        @endif

        @if (session('warning'))
            <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST">
            @csrf

            @php
                $loginRoles = [
                    'patient' => ['Patient', 'fas fa-user-injured'],
                    'doctor' => ['Doctor', 'fas fa-user-md'],
                    'buyer' => ['Buyer', 'fas fa-shopping-bag'],
                    'seller' => ['Seller', 'fas fa-store'],
                    'agent' => ['Agent', 'fas fa-user-tie'],
                    'supplier' => ['Supplier', 'fas fa-truck'],
                    'hospital' => ['Hospital', 'fas fa-hospital'],
                ];
                $selectedRole = old('role', request('role', 'patient'));
                if (!array_key_exists($selectedRole, $loginRoles)) { $selectedRole = 'patient'; }
            @endphp

            <span class="auth-label">Sign in as</span>
            <div class="role-pills" role="radiogroup" aria-label="Sign in as">
                @foreach($loginRoles as $value => [$label, $icon])
                    <label class="role-pill">
                        <input type="radio" name="role" value="{{ $value }}" {{ $selectedRole === $value ? 'checked' : '' }}>
                        <span><i class="{{ $icon }}"></i>{{ $label }}</span>
                    </label>
                @endforeach
            </div>

            <div class="auth-field">
                <i class="fas fa-mobile-alt lead-icon"></i>
                <input type="text" class="auth-input" name="login" required autocomplete="username"
                    value="{{ old('login', old('email')) }}" placeholder="Mobile number or email" aria-label="Mobile number or email">
            </div>
            @error('login') <span class="auth-error">{{ $message }}</span> @enderror
            @error('email') <span class="auth-error">{{ $message }}</span> @enderror

            <div class="auth-field mt-3">
                <i class="fas fa-lock lead-icon"></i>
                <input type="password" id="loginPassword" class="auth-input" name="password" required
                    autocomplete="current-password" placeholder="Password" aria-label="Password">
                <i class="far fa-eye eye-icon" id="togglePasswordIcon" onclick="authTogglePassword(this)" role="button" aria-label="Show password"></i>
            </div>
            @error('password') <span class="auth-error">{{ $message }}</span> @enderror

            <div class="auth-row">
                <label class="auth-remember">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> Remember me
                </label>
                <a class="auth-link" href="{{ route('forgot.password') }}">Forgot Password?</a>
            </div>

            <button class="auth-submit" type="submit">Sign In <i class="fas fa-arrow-right"></i></button>

            <p class="auth-tip">
                <i class="fas fa-info-circle"></i>
                Account created from an appointment or purchase? Use your mobile number and password
                <strong>12345678</strong> (older accounts: your mobile number).
            </p>

            <div class="auth-trust">
                <span><i class="fas fa-shield-alt"></i>Secure login</span>
                <span><i class="fas fa-user-check"></i>Verified doctors</span>
                <span><i class="fas fa-headset"></i>24/7 support</span>
            </div>
        </form>
    </div>

@endsection
