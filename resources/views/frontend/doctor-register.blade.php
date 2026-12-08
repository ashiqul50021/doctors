@extends('layouts.app')

@section('title', 'Doctor Register - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('body_class', 'account-page')

@section('content')
    @include('frontend.partials.auth-styles')

    <section class="auth-band">
        <h1>Doctor Registration 🩺</h1>
        <p>Create your doctor account. Admin approval is required.</p>
    </section>

    <div class="auth-card">
        <nav class="auth-tabs">
            <a href="{{ route('doctor.login') }}">Sign In</a>
            <a href="{{ route('doctor.register') }}" class="active" aria-current="page">Register</a>
        </nav>

        <a href="{{ route('register') }}" class="auth-link auth-back"><i class="fas fa-arrow-left"></i> Choose another account type</a>

        <form action="{{ route('doctor.register.submit') }}" method="POST">
            @csrf

            <label class="auth-label" for="drName">Full name</label>
            <div class="auth-field">
                <i class="fas fa-user-md lead-icon"></i>
                <input type="text" id="drName" class="auth-input" name="name" required autocomplete="name"
                    value="{{ old('name') }}" placeholder="Dr. John Doe">
            </div>
            @error('name') <span class="auth-error">{{ $message }}</span> @enderror

            <label class="auth-label mt-3" for="drEmail">Email</label>
            <div class="auth-field">
                <i class="fas fa-envelope lead-icon"></i>
                <input type="email" id="drEmail" class="auth-input" name="email" required autocomplete="email"
                    value="{{ old('email') }}" placeholder="example@gmail.com">
            </div>
            @error('email') <span class="auth-error">{{ $message }}</span> @enderror

            <label class="auth-label mt-3" for="drMobile">Mobile number</label>
            <div class="auth-field">
                <i class="fas fa-mobile-alt lead-icon"></i>
                <span class="auth-prefix">+880</span>
                <input type="tel" id="drMobile" class="auth-input has-prefix" name="mobile" required inputmode="numeric"
                    value="{{ old('mobile') }}" placeholder="1XXXXXXXXX" maxlength="11" pattern="(01|1)[0-9]{9}"
                    oninput="this.value = this.value.replace(/[^0-9]/g, ''); if(this.value.startsWith('880')) this.value = this.value.substring(3); if(this.value.startsWith('0')) this.value = this.value.substring(1);">
            </div>
            <small class="auth-hint">Enter your 10 or 11-digit mobile number (e.g. 17XXXXXXXX)</small>
            @error('mobile') <span class="auth-error">{{ $message }}</span> @enderror

            <label class="auth-label mt-3" for="drPassword">Password</label>
            <div class="auth-field">
                <i class="fas fa-lock lead-icon"></i>
                <input type="password" id="drPassword" class="auth-input" name="password" required
                    autocomplete="new-password" placeholder="Min. 8 characters">
                <i class="far fa-eye eye-icon" onclick="authTogglePassword(this)" role="button" aria-label="Show password"></i>
            </div>
            @error('password') <span class="auth-error">{{ $message }}</span> @enderror

            <label class="auth-label mt-3" for="drPasswordConfirm">Confirm password</label>
            <div class="auth-field">
                <i class="fas fa-lock lead-icon"></i>
                <input type="password" id="drPasswordConfirm" class="auth-input" name="password_confirmation" required
                    autocomplete="new-password" placeholder="Repeat password">
                <i class="far fa-eye eye-icon" onclick="authTogglePassword(this)" role="button" aria-label="Show password"></i>
            </div>

            <label class="auth-check">
                <input type="checkbox" id="terms_accept" name="terms_accept" required {{ old('terms_accept') ? 'checked' : '' }}>
                <span>I agree to the <a href="{{ route('terms') }}" class="auth-link">Terms &amp; Conditions</a></span>
            </label>
            @error('terms_accept') <span class="auth-error">{{ $message }}</span> @enderror

            <button class="auth-submit mt-4" type="submit">Create Doctor Account <i class="fas fa-arrow-right"></i></button>

            <p class="auth-switch">Already have an account? <a class="auth-link" href="{{ route('doctor.login') }}">Sign In</a></p>
        </form>
    </div>
@endsection
