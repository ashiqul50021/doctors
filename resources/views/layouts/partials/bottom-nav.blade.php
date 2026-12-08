@php
    // Public doctor pages belong to the Doctors tab; the rest of doctors.* is the doctor's own panel.
    $doctorsTab = Route::is('doctors.search', 'doctors.profile', 'doctors.')
        || (Route::is('home') && request('view') === 'doctors');
    $accountTab = auth()->check() && !$doctorsTab && Route::is(
        'patient.*', 'doctors.*', 'agent.*', 'buyer.*', 'supplier.*', 'hospital.*',
        'ecommerce.seller.*', 'courses.my-courses', 'account.delete'
    );
@endphp
<div class="bottom-nav-container d-md-none">
    <div class="bottom-nav-menu">
        <!-- Home -->
        <a href="{{ route('home') }}" wire:navigate class="nav-item {{ Route::is('home') && request('view') !== 'doctors' ? 'active' : '' }}">
            <div class="nav-icon-container">
                <i class="fas fa-home"></i>
            </div>
            <span>Home</span>
        </a>

        <!-- Products (Pharmacy) -->
        <a href="{{ route('ecommerce.products') }}" wire:navigate
            class="nav-item {{ Route::is('ecommerce.products', 'ecommerce.products.*', 'ecommerce.shop.*', 'ecommerce.campaigns.*', 'ecommerce.cart', 'ecommerce.checkout', 'ecommerce.order.success') ? 'active' : '' }}">
            <div class="nav-icon-container">
                <i class="fas fa-capsules"></i>
            </div>
            <span>Products</span>
        </a>

        <!-- Courses -->
        <a href="{{ route('courses.index') }}" wire:navigate class="nav-item {{ Route::is('courses.*') ? 'active' : '' }}">
            <div class="nav-icon-container">
                <i class="fas fa-book-medical"></i>
            </div>
            <span>Courses</span>
        </a>

        <!-- Doctors -->
        <a href="{{ route('home', ['view' => 'doctors']) }}" wire:navigate
            class="nav-item {{ $doctorsTab ? 'active' : '' }}">
            <div class="nav-icon-container">
                <i class="fas fa-user-md"></i>
            </div>
            <span>Doctors</span>
        </a>

        <!-- Account: sign in for guests, the user's own panel otherwise -->
        @auth
            <a href="{{ auth()->user()->dashboardUrl() }}" class="nav-item {{ $accountTab ? 'active' : '' }}">
                <div class="nav-icon-container">
                    <img src="{{ auth()->user()->profile_image_url }}" alt="" class="nav-avatar">
                </div>
                <span>Account</span>
            </a>
        @else
            <a href="{{ route('login') }}" class="nav-item {{ Route::is('login', 'register', 'signup', 'signup.*', 'doctor.login', 'doctor.register', 'agent.register', 'forgot.password') ? 'active' : '' }}">
                <div class="nav-icon-container">
                    <i class="fas fa-user-circle"></i>
                </div>
                <span>Sign In</span>
            </a>
        @endauth
    </div>
</div>
