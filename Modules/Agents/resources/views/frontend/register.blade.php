@extends('layouts.app')

@section('title', 'Agent Registration - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('body_class', 'account-page')

@section('content')
    @include('frontend.partials.auth-styles')

    <section class="auth-band">
        <h1>Join as an Agent 🤝</h1>
        <p>Earn commission on bookings and sales. Admin approval is required.</p>
    </section>

    <div class="auth-card">
        <nav class="auth-tabs">
            <a href="{{ route('agent.login') }}">Sign In</a>
            <a href="{{ route('agent.register') }}" class="active" aria-current="page">Register</a>
        </nav>

        <a href="{{ route('register') }}" class="auth-link auth-back"><i class="fas fa-arrow-left"></i> Choose another account type</a>

        <form action="{{ route('agent.register.submit') }}" method="POST">
            @csrf

            <label class="auth-label" for="agName">Full name</label>
            <div class="auth-field">
                <i class="fas fa-user lead-icon"></i>
                <input type="text" id="agName" class="auth-input" name="name" required autocomplete="name"
                    value="{{ old('name') }}" placeholder="Your full name">
            </div>
            @error('name') <span class="auth-error">{{ $message }}</span> @enderror

            <label class="auth-label mt-3" for="agEmail">Email</label>
            <div class="auth-field">
                <i class="fas fa-envelope lead-icon"></i>
                <input type="email" id="agEmail" class="auth-input" name="email" required autocomplete="email"
                    value="{{ old('email') }}" placeholder="example@gmail.com">
            </div>
            @error('email') <span class="auth-error">{{ $message }}</span> @enderror

            <label class="auth-label mt-3" for="agMobile">Mobile number</label>
            <div class="auth-field">
                <i class="fas fa-mobile-alt lead-icon"></i>
                <input type="tel" id="agMobile" class="auth-input" name="mobile" required inputmode="tel" autocomplete="tel"
                    value="{{ old('mobile') }}" placeholder="01712345678">
            </div>
            @error('mobile') <span class="auth-error">{{ $message }}</span> @enderror

            <label class="auth-label mt-3" for="agPassword">Password</label>
            <div class="auth-field">
                <i class="fas fa-lock lead-icon"></i>
                <input type="password" id="agPassword" class="auth-input" name="password" required
                    autocomplete="new-password" placeholder="Min. 8 characters">
                <i class="far fa-eye eye-icon" onclick="authTogglePassword(this)" role="button" aria-label="Show password"></i>
            </div>
            @error('password') <span class="auth-error">{{ $message }}</span> @enderror

            <label class="auth-label mt-3" for="agPasswordConfirm">Confirm password</label>
            <div class="auth-field">
                <i class="fas fa-lock lead-icon"></i>
                <input type="password" id="agPasswordConfirm" class="auth-input" name="password_confirmation" required
                    autocomplete="new-password" placeholder="Repeat password">
                <i class="far fa-eye eye-icon" onclick="authTogglePassword(this)" role="button" aria-label="Show password"></i>
            </div>

            <button class="auth-submit mt-4" type="submit">Submit Application <i class="fas fa-arrow-right"></i></button>

            <p class="auth-switch">Already have an agent account? <a class="auth-link" href="{{ route('agent.login') }}">Sign In</a></p>
        </form>
    </div>
@endsection
