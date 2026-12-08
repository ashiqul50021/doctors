@extends('layouts.app')

@section('title', 'Sign Up - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('body_class', 'account-page')

@section('content')
    @include('frontend.partials.auth-styles')

    <section class="auth-band">
        <h1>Join {{ $siteSettings['site_name'] ?? 'abcsheba' }} ✨</h1>
        <p>Choose how you want to join</p>
    </section>

    <div class="auth-card wide">
        <nav class="auth-tabs">
            <a href="{{ route('login') }}">Sign In</a>
            <a href="{{ route('register') }}" class="active" aria-current="page">Register</a>
        </nav>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <span class="auth-label">I want to join as</span>
        <div class="role-tiles">
            @foreach ($cards as $card)
                <a href="{{ $card['url'] }}" class="role-tile">
                    <span class="tile-icon"><i class="fas {{ $card['icon'] }}"></i></span>
                    <span>
                        <span class="tile-title">{{ $card['title'] }}</span>
                        <span class="tile-desc">{{ $card['desc'] }}</span>
                    </span>
                    <i class="fas fa-chevron-right tile-arrow"></i>
                </a>
            @endforeach
        </div>

        <p class="auth-switch">Already have an account? <a class="auth-link" href="{{ route('login') }}">Sign In</a></p>

        <div class="auth-trust">
            <span><i class="fas fa-shield-alt"></i>Secure login</span>
            <span><i class="fas fa-user-check"></i>Verified doctors</span>
            <span><i class="fas fa-headset"></i>24/7 support</span>
        </div>
    </div>
@endsection
