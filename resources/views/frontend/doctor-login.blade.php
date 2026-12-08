@extends('layouts.app')

@section('title', 'Doctor Login - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('body_class', 'account-page')

@section('content')
    @include('frontend.partials.auth-styles')

    <section class="auth-band">
        <h1>Doctor Login 🩺</h1>
        <p>Sign in to manage your patients and appointments</p>
    </section>

    <div class="auth-card">
        <nav class="auth-tabs">
            <a href="{{ route('doctor.login') }}" class="active" aria-current="page">Sign In</a>
            <a href="{{ route('doctor.register') }}">Register</a>
        </nav>

        @foreach (['status' => 'success', 'success' => 'success', 'warning' => 'warning'] as $key => $type)
            @if (session($key))
                <div class="alert alert-{{ $type }}" role="alert">{{ session($key) }}</div>
            @endif
        @endforeach

        <form action="{{ route('doctor.login.submit') }}" method="POST">
            @csrf

            <div class="auth-field">
                <i class="fas fa-envelope lead-icon"></i>
                <input type="email" class="auth-input" name="email" required autocomplete="username"
                    value="{{ old('email') }}" placeholder="Email address" aria-label="Email address">
            </div>
            @error('email') <span class="auth-error">{{ $message }}</span> @enderror

            <div class="auth-field mt-3">
                <i class="fas fa-lock lead-icon"></i>
                <input type="password" class="auth-input" name="password" required autocomplete="current-password"
                    placeholder="Password" aria-label="Password">
                <i class="far fa-eye eye-icon" onclick="authTogglePassword(this)" role="button" aria-label="Show password"></i>
            </div>
            @error('password') <span class="auth-error">{{ $message }}</span> @enderror

            <div class="auth-row">
                <label class="auth-remember">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> Remember me
                </label>
                <a class="auth-link" href="{{ route('forgot.password') }}">Forgot Password?</a>
            </div>

            <button class="auth-submit" type="submit">Sign In <i class="fas fa-arrow-right"></i></button>

            <p class="auth-switch">Not a doctor? <a class="auth-link" href="{{ route('login') }}">Sign in here</a></p>

            <div class="auth-trust">
                <span><i class="fas fa-shield-alt"></i>Secure login</span>
                <span><i class="fas fa-user-check"></i>Verified doctors</span>
                <span><i class="fas fa-headset"></i>24/7 support</span>
            </div>
        </form>
    </div>
@endsection
