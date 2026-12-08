@extends('layouts.app')

@section('title', 'Register - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('body_class', 'account-page')

@section('content')
    @include('frontend.partials.auth-styles')

    <section class="auth-band">
        <h1>Patient Sign Up ✨</h1>
        <p>Book doctors, order medicines and join health courses</p>
    </section>

    <div class="auth-card">
        <nav class="auth-tabs">
            <a href="{{ route('login') }}">Sign In</a>
            <a href="{{ route('register') }}" class="active" aria-current="page">Register</a>
        </nav>

        <a href="{{ route('register') }}" class="auth-link auth-back"><i class="fas fa-arrow-left"></i> Choose another account type</a>

        <form action="{{ route('register.submit') }}" method="POST">
            @csrf

            <label class="auth-label" for="regName">Full name</label>
            <div class="auth-field">
                <i class="fas fa-user lead-icon"></i>
                <input type="text" id="regName" class="auth-input" name="name" required autocomplete="name"
                    value="{{ old('name') }}" placeholder="Your full name">
            </div>
            @error('name') <span class="auth-error">{{ $message }}</span> @enderror

            <label class="auth-label mt-3" for="regMobile">Mobile number</label>
            <div class="auth-field">
                <i class="fas fa-mobile-alt lead-icon"></i>
                <input type="tel" id="regMobile" class="auth-input" name="mobile" required autocomplete="tel"
                    inputmode="tel" value="{{ old('mobile') }}" placeholder="01712345678">
            </div>
            @error('mobile') <span class="auth-error">{{ $message }}</span> @enderror

            <label class="auth-label mt-3" for="regEmail">Email <span class="auth-optional">(optional)</span></label>
            <div class="auth-field">
                <i class="fas fa-envelope lead-icon"></i>
                <input type="email" id="regEmail" class="auth-input" name="email" autocomplete="email"
                    value="{{ old('email') }}" placeholder="example@gmail.com">
            </div>
            @error('email') <span class="auth-error">{{ $message }}</span> @enderror

            <div class="auth-row-2 mt-3">
                <div>
                    <label class="auth-label" for="regPassword">Password</label>
                    <div class="auth-field">
                        <i class="fas fa-lock lead-icon"></i>
                        <input type="password" id="regPassword" class="auth-input" name="password" required
                            autocomplete="new-password" placeholder="Min. 8 characters">
                        <i class="far fa-eye eye-icon" onclick="authTogglePassword(this)" role="button" aria-label="Show password"></i>
                    </div>
                </div>
                <div>
                    <label class="auth-label" for="regPasswordConfirm">Confirm password</label>
                    <div class="auth-field">
                        <i class="fas fa-lock lead-icon"></i>
                        <input type="password" id="regPasswordConfirm" class="auth-input" name="password_confirmation"
                            required autocomplete="new-password" placeholder="Repeat password">
                        <i class="far fa-eye eye-icon" onclick="authTogglePassword(this)" role="button" aria-label="Show password"></i>
                    </div>
                </div>
            </div>
            @error('password') <span class="auth-error">{{ $message }}</span> @enderror

            <button class="auth-submit mt-4" type="submit">Create Account <i class="fas fa-arrow-right"></i></button>

            <p class="auth-switch">Already have an account? <a class="auth-link" href="{{ route('login') }}">Sign In</a></p>

            <div class="auth-trust">
                <span><i class="fas fa-shield-alt"></i>Secure login</span>
                <span><i class="fas fa-user-check"></i>Verified doctors</span>
                <span><i class="fas fa-headset"></i>24/7 support</span>
            </div>
        </form>
    </div>

@endsection
