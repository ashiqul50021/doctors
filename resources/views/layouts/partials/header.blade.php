<!-- Header -->
<style>
    .header .navbar .container {
        display: flex;
        align-items: center;
    }

    .header .main-menu-wrapper {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        flex: 1;
    }

    .header .main-nav {
        visibility: visible !important;
        opacity: 1 !important;
    }

    .header .main-nav > li {
        visibility: visible !important;
    }

    /* Desktop bar only: on mobile the same list is the slide-out drawer. */
    @media (min-width: 992px) {
        .header .main-nav {
            display: flex !important;
            align-items: center;
            margin: 0;
            padding: 0;
        }

        .header .main-nav > li {
            display: inline-flex !important;
        }
    }

    .header .main-nav > li > a {
        color: #1e293b !important;
        opacity: 1 !important;
        font-weight: 600;
    }

    .header .main-nav > li > a:hover,
    .header .main-nav > li.active > a {
        color: #2563eb !important;
    }

    @media (max-width: 991.98px) {
        .header .main-menu-wrapper {
            display: block !important;
        }
    }

    .doctor-entry .dropdown-menu {
        min-width: 210px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 8px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
    }

    .doctor-entry .dropdown-item {
        border-radius: 8px;
        font-weight: 600;
        padding: 9px 12px;
    }

    .doctor-entry .dropdown-item:hover {
        background: #eff6ff;
        color: #1d4ed8;
    }

    .mobile-doctor-submenu {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-top: -2px;
    }

    .mobile-doctor-submenu-link {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.12);
        color: #fff !important;
        border: 1px solid rgba(255, 255, 255, 0.28);
        border-radius: 10px;
        padding: 11px 14px;
        font-weight: 600;
        text-decoration: none;
    }

    /* Hide Sign Up button on account pages */
    body.account-page .nav-link[href*="register"] {
        display: none !important;
    }

    body.account-page .mobile-btn-signup {
        display: none !important;
    }

    .mobile-menu-user {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 14px;
    }

    .mobile-menu-user img {
        width: 44px;
        height: 44px;
        object-fit: cover;
    }

    .mobile-menu-user strong {
        display: block;
        color: #111827;
        font-size: 15px;
        line-height: 1.3;
    }

    .mobile-menu-user small {
        color: #6b7280;
    }

    .mobile-menu-buttons .mobile-btn-login.text-danger {
        color: #dc2626 !important;
        border-color: #fecaca !important;
    }
</style>
<header class="header">
    <nav class="navbar navbar-expand-lg header-nav">
        <div class="container">
            <div class="navbar-header">
                <a id="mobile_btn" href="javascript:void(0);">
                    <span class="bar-icon">
                        <span></span>
                        <span></span>
                        <span></span>
                    </span>
                </a>
                <a href="{{ route('home') }}" wire:navigate class="navbar-brand logo">
                    <img src="{{ !empty($siteSettings['logo']) ? asset($siteSettings['logo']) : asset('assets/img/logo.png') }}"
                        class="img-fluid" alt="Logo">
                </a>
            </div>
            <div class="main-menu-wrapper">
                <div class="menu-header">
                    <a href="{{ route('home') }}" wire:navigate class="menu-logo">
                        <img src="{{ !empty($siteSettings['logo']) ? asset($siteSettings['logo']) : asset('assets/img/logo.png') }}"
                            class="img-fluid" alt="Logo">
                    </a>
                    <a id="menu_close" class="menu-close" href="javascript:void(0);">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
                <ul class="main-nav">
                    @php
                        $renderedMainMenu = collect($mainMenu ?? [])
                            ->filter(fn($menu) => !empty(trim((string) ($menu->title ?? ''))))
                            ->values();

                        // If DB menus exist but none has a usable URL/child, fallback to default static menu.
                        $hasUsableMenu = $renderedMainMenu->contains(function ($menu) {
                            $hasChildren = method_exists($menu, 'children') && $menu->children && $menu->children->count() > 0;
                            $url = method_exists($menu, 'getUrl') ? $menu->getUrl() : '#';
                            return $hasChildren || ($url !== '#');
                        });
                    @endphp

                    @if($renderedMainMenu->count() > 0 && $hasUsableMenu)
                        @foreach($renderedMainMenu as $menu)
                            @if($menu->children->count() > 0)
                                {{-- Menu with submenu --}}
                                <li class="has-submenu">
                                    <a href="{{ $menu->getUrl() }}">
                                        @if($menu->icon)<i class="{{ $menu->icon }}"></i> @endif
                                        {{ $menu->title }} <i class="fas fa-chevron-down"></i>
                                    </a>
                                    <ul class="submenu">
                                        @foreach($menu->children as $child)
                                            <li>
                                                <a href="{{ $child->getUrl() }}" @if($child->open_in_new_tab) target="_blank" @endif>
                                                    @if($child->icon)<i class="{{ $child->icon }}"></i> @endif
                                                    {{ $child->title }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @else
                                {{-- Single menu item --}}
                                @php
                                    $menuUrl = $menu->getUrl() === route('doctors.search') ? route('home', ['view' => 'doctors']) : $menu->getUrl();
                                    // Also highlight a section on its sub-pages (e.g. /courses/5 under /courses), but never the site root.
                                    $menuBase = rtrim(strtok($menuUrl, '?'), '/');
                                    $isMenuActive = request()->fullUrl() == $menuUrl || request()->url() == $menuUrl
                                        || ($menuBase !== rtrim(url('/'), '/') && $menuBase !== '' && str_starts_with(request()->url(), $menuBase . '/'));
                                @endphp
                                <li class="{{ $isMenuActive ? 'active' : '' }}">
                                    <a href="{{ $menuUrl }}" wire:navigate @if($menu->open_in_new_tab) target="_blank" @endif>
                                        @if($menu->icon)<i class="{{ $menu->icon }}"></i> @endif
                                        {{ $menu->title }}
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    @else
                        {{-- Default menu if no database menus --}}
                        <li class="{{ request()->routeIs('home') && request('view') !== 'doctors' ? 'active' : '' }}">
                            <a href="{{ route('home') }}" wire:navigate>Home</a>
                        </li>
                        <li class="{{ request()->routeIs('doctors.*') || (request()->routeIs('home') && request('view') === 'doctors') ? 'active' : '' }}">
                            <a href="{{ route('home', ['view' => 'doctors']) }}" wire:navigate>Doctors</a>
                        </li>
                        <li class="{{ request()->routeIs('ecommerce.*') ? 'active' : '' }}">
                            <a href="{{ route('ecommerce.products') }}" wire:navigate style="text-transform: capitalize;">Products</a>
                        </li>
                        <li class="{{ request()->routeIs('courses.*') ? 'active' : '' }}">
                            <a href="{{ route('courses.index') }}" wire:navigate>Courses</a>
                        </li>
                    @endif
                </ul>

                <!-- Mobile Menu Buttons -->
                <div class="mobile-menu-buttons">
                    @guest
                        <a class="mobile-btn-login" href="{{ route('login') }}">
                            <i class="fas fa-sign-in-alt"></i> Sign In
                        </a>
                        <a class="mobile-btn-signup" href="{{ route('register') }}">
                            <i class="fas fa-user-plus"></i> Sign Up
                        </a>
                    @else
                        <div class="mobile-menu-user">
                            <img src="{{ Auth::user()->profile_image_url }}" alt="" class="rounded-circle">
                            <div>
                                <strong>{{ Auth::user()->name }}</strong>
                                <small>{{ ucfirst(Auth::user()->role) }}</small>
                            </div>
                        </div>
                        <a class="mobile-btn-login" href="{{ Auth::user()->dashboardUrl() }}">
                            <i class="fas fa-th-large"></i> Dashboard
                        </a>
                        <a class="mobile-btn-login text-danger" href="{{ route('logout') }}"
                            onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    @endguest
                </div>
            </div>
            <ul class="nav header-navbar-rht">
                <li class="nav-item">
                    <a class="nav-link cart-icon-wrapper" href="{{ route('ecommerce.cart') }}" id="cart-icon-btn" title="Shopping Cart">
                        <div class="cart-icon-circle">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        @php $cartCount = count(session('cart', [])); @endphp
                        @if($cartCount > 0)
                            <span class="cart-badge">{{ $cartCount }}</span>
                        @endif
                    </a>
                </li>
                @guest
                    <li class="nav-item">
                        <a class="nav-link btn text-white ms-2 px-3 py-2" href="{{ route('register') }}" style="background: #2563eb !important; border: 1.5px solid #2563eb !important; border-radius: 4px !important; font-size: 14px; font-weight: 600; box-shadow: 0 4px 10px rgba(37,99,235,0.2) !important;">Sign Up</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn ms-2 px-3 py-2" href="{{ route('login') }}" style="border: 1.5px solid #2563eb !important; color: #2563eb !important; border-radius: 4px !important; font-size: 14px; font-weight: 600; background: #ffffff !important;">Sign In</a>
                    </li>
                @else
                    <li class="nav-item dropdown has-arrow logged-item">
                        <a href="#" class="dropdown-toggle nav-link" data-bs-toggle="dropdown">
                            <span class="user-img">
                                <img class="rounded-circle" src="{{ Auth::user()->profile_image_url }}"
                                    width="31" alt="{{ Auth::user()->name }}">
                            </span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end">
                            <div class="user-header">
                                <div class="avatar avatar-sm">
                                    <img src="{{ Auth::user()->profile_image_url }}" alt="User Image"
                                        class="avatar-img rounded-circle">
                                </div>
                                <div class="user-text">
                                    <h6>{{ Auth::user()->name }}</h6>
                                    <p class="text-muted mb-0">{{ ucfirst(Auth::user()->role) }}</p>
                                </div>
                            </div>
                            @if(Auth::user()->role === 'doctor')
                                <a class="dropdown-item" href="{{ route('doctors.dashboard') }}">Dashboard</a>
                                <a class="dropdown-item" href="{{ route('doctors.profile.settings') }}">Profile Settings</a>
                            @elseif(Auth::user()->role === 'agent')
                                <a class="dropdown-item" href="{{ route('agent.dashboard') }}">Dashboard</a>
                            @elseif(Auth::user()->role === 'admin')
                                <a class="dropdown-item" href="{{ route('admin.dashboard') }}">Dashboard</a>
                            @else
                                <a class="dropdown-item" href="{{ route('patient.dashboard') }}">Dashboard</a>
                                <a class="dropdown-item" href="{{ route('patient.profile.settings') }}">Profile Settings</a>
                            @endif
                            {{-- Any signed-in user can buy courses, so every role gets a way back to them. --}}
                            <a class="dropdown-item" href="{{ route('courses.my-courses') }}">My Courses</a>
                            <a class="dropdown-item text-danger" href="{{ route('account.delete') }}">Delete Account</a>
                            <a class="dropdown-item" href="{{ route('logout') }}"
                                onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Logout</a>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                @csrf
                            </form>
                        </div>
                    </li>
                @endguest
            </ul>
        </div>
    </nav>
</header>
<!-- /Header -->
