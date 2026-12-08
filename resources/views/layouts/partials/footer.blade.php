<!-- Footer -->
<footer class="footer ftx">
    @php
        $siteName = trim((string) ($siteSettings['site_name'] ?? 'abcSheba'));
        $footerDescription = 'Book appointments with trusted doctors, order medicines and learn — all in one place.';
        $contactPhone = trim((string) ($siteSettings['contact_phone'] ?? ''));
        $contactEmail = trim((string) ($siteSettings['contact_email'] ?? ''));
        $phoneHref = preg_replace('/[^0-9+]/', '', $contactPhone);

        // The footer is dark: use an uploaded footer logo, otherwise the white logo.
        $uploadedFooterLogo = ltrim((string) ($siteSettings['footer_logo'] ?? ''), '/');
        $footerLogo = filled($uploadedFooterLogo)
            && $uploadedFooterLogo !== 'assets/img/footer-logo.png'
            && (file_exists(base_path($uploadedFooterLogo)) || file_exists(public_path($uploadedFooterLogo)))
                ? $uploadedFooterLogo
                : 'assets/img/logo-white.png';

        $socialLinks = collect([
            ['url' => $siteSettings['facebook_url'] ?? null, 'icon' => 'fab fa-facebook-f', 'label' => 'Facebook'],
            ['url' => $siteSettings['twitter_url'] ?? null, 'icon' => 'fab fa-twitter', 'label' => 'Twitter'],
            ['url' => $siteSettings['linkedin_url'] ?? null, 'icon' => 'fab fa-linkedin-in', 'label' => 'LinkedIn'],
            ['url' => $siteSettings['instagram_url'] ?? null, 'icon' => 'fab fa-instagram', 'label' => 'Instagram'],
        ])->filter(fn ($social) => filled($social['url']));

        $stores = [
            ['url' => $siteSettings['play_store_url'] ?? null, 'icon' => 'fab fa-google-play', 'top' => 'Get it on', 'name' => 'Google Play'],
            ['url' => $siteSettings['app_store_url'] ?? null, 'icon' => 'fab fa-apple', 'top' => 'Download on', 'name' => 'App Store'],
        ];
        $hasStoreLink = collect($stores)->contains(fn ($store) => filled($store['url']));

        $linkGroups = [
            'Services' => [
                ['Find a Doctor', route('doctors.search')],
                ['Book Appointment', route('doctors.search')],
                ['Products', route('ecommerce.products')],
                ['Courses', route('courses.index')],
            ],
            'For Patients' => auth()->check()
                ? [
                    ['My Dashboard', auth()->user()->dashboardUrl()],
                    ['My Courses', route('courses.my-courses')],
                    ['Find a Doctor', route('doctors.search')],
                ]
                : [
                    ['Sign In', route('login')],
                    ['Create Account', route('register')],
                    ['My Appointments', route('patient.dashboard')],
                    ['My Courses', route('courses.my-courses')],
                ],
            'Join Us' => [
                ['Join as a Doctor', route('doctor.register')],
                ['Become a Seller', route('signup.form', 'seller')],
                ['Become a Supplier', route('signup.form', 'supplier')],
                ['Become an Agent', route('agent.register')],
            ],
        ];
    @endphp

    <div class="footer-top">
        <div class="container">
            <div class="ftx-strip {{ filled($contactPhone) ? '' : 'single' }}">
                @if (filled($contactPhone))
                    <a class="ftx-box ftx-hot" href="tel:{{ $phoneHref ?: $contactPhone }}">
                        <span class="ftx-ic"><i class="fas fa-headset"></i></span>
                        <span class="ftx-box-text">
                            <strong>Help line</strong>
                            <small>Open 24/7</small>
                        </span>
                        <span class="ftx-num">{{ $contactPhone }}</span>
                    </a>
                @endif

                <div class="ftx-box ftx-app">
                    <span class="ftx-ic"><i class="fas fa-mobile-alt"></i></span>
                    <span class="ftx-box-text">
                        <strong>Get the app</strong>
                        <small>{{ $hasStoreLink ? 'Book faster, get reminders' : 'Coming soon to your phone' }}</small>
                    </span>
                    <span class="ftx-stores">
                        @foreach ($stores as $store)
                            @if (filled($store['url']))
                                <a href="{{ $store['url'] }}" target="_blank" rel="noopener noreferrer">
                                    <i class="{{ $store['icon'] }}"></i>
                                    <span>{{ $store['top'] }}<b>{{ $store['name'] }}</b></span>
                                </a>
                            @else
                                <span class="soon" title="Coming soon">
                                    <i class="{{ $store['icon'] }}"></i>
                                    <span>Coming soon<b>{{ $store['name'] }}</b></span>
                                </span>
                            @endif
                        @endforeach
                    </span>
                </div>
            </div>

            <div class="ftx-cols">
                <div class="ftx-brand">
                    <a href="{{ route('home') }}">
                        <img src="{{ asset($footerLogo) }}" alt="{{ $siteName }} logo"
                            onerror="this.onerror=null;this.src='{{ asset('assets/img/logo-white.png') }}';">
                    </a>
                    <p>{{ $footerDescription }}</p>
                    @if ($socialLinks->isNotEmpty())
                        <div class="ftx-socials">
                            @foreach ($socialLinks as $social)
                                <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}">
                                    <i class="{{ $social['icon'] }}"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                @foreach ($linkGroups as $title => $links)
                    <div class="ftx-links {{ $loop->last ? 'ftx-join' : '' }}">
                        <h2>{{ $title }}</h2>
                        <ul>
                            @foreach ($links as [$label, $url])
                                <li><a href="{{ $url }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container">
            <div class="ftx-bottom">
                <span>&copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.</span>
                @if (filled($contactEmail))
                    <a class="ftx-mail" href="mailto:{{ $contactEmail }}"><i class="fas fa-envelope"></i>{{ $contactEmail }}</a>
                @endif
                <span class="ftx-legal">
                    <a href="{{ route('terms') }}">Terms</a>
                    <a href="{{ route('privacy') }}">Privacy</a>
                    <span class="ftx-credit">Developed by <a href="#">Ashiqul Islam</a></span>
                </span>
            </div>
        </div>
    </div>
</footer>
<!-- /Footer -->
