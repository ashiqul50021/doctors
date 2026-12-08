@extends('layouts.app')

@section('title', $config['title'] . ' - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('body_class', 'account-page')

@section('content')
    @include('frontend.partials.auth-styles')

    @php
        $fieldIcons = [
            'phone' => 'fa-mobile-alt',
            'address' => 'fa-map-marker-alt',
            'store_name' => 'fa-store',
            'company_name' => 'fa-building',
            'trade_license_no' => 'fa-id-card',
            'products_description' => 'fa-boxes',
        ];
        $fieldPlaceholders = [
            'store_name' => 'e.g. Rahim Medical Store',
            'company_name' => 'e.g. ABC Pharma Ltd.',
            'trade_license_no' => 'e.g. TRAD/DNCC/012345/2025',
            'address' => 'House, road, area, city',
            'products_description' => 'e.g. Medicines, surgical items, lab equipment',
        ];
    @endphp

    <section class="auth-band">
        <h1>{{ $config['title'] }} ✨</h1>
        <p>{{ $config['subtitle'] }}</p>
    </section>

    <div class="auth-card wide">
        <nav class="auth-tabs">
            <a href="{{ route('login') }}">Sign In</a>
            <a href="{{ route('register') }}" class="active" aria-current="page">Register</a>
        </nav>

        <a href="{{ route('register') }}" class="auth-link auth-back"><i class="fas fa-arrow-left"></i> Choose another account type</a>

        @php
            $sectionTitle = ['buyer' => 'Delivery details', 'seller' => 'Store details', 'supplier' => 'Business details'][$role] ?? 'More details';
            $phoneField = collect($config['fields'])->firstWhere('name', 'phone');
            $extraFields = collect($config['fields'])->reject(fn ($f) => $f['name'] === 'phone')->values();
            $textCount = $extraFields->where('type', '!=', 'textarea')->count();
            $textSeen = 0;
        @endphp

        <form action="{{ route('signup.submit', $role) }}" method="POST">
            @csrf

            <div class="auth-section first">Account details</div>
            <div class="auth-grid">
                <div>
                    <label class="auth-label" for="su_name">Full name <span class="text-danger">*</span></label>
                    <div class="auth-field">
                        <i class="fas fa-user lead-icon"></i>
                        <input type="text" id="su_name" class="auth-input" name="name" value="{{ old('name') }}" required
                            autocomplete="name" placeholder="Your full name">
                    </div>
                    @error('name') <span class="auth-error">{{ $message }}</span> @enderror
                </div>

                @if ($phoneField)
                    <div>
                        <label class="auth-label" for="su_phone">
                            {{ $phoneField['label'] }}
                            @if ($phoneField['required']) <span class="text-danger">*</span> @else <span class="auth-optional">(optional)</span> @endif
                        </label>
                        <div class="auth-field">
                            <i class="fas fa-mobile-alt lead-icon"></i>
                            <input type="tel" id="su_phone" class="auth-input" name="phone" value="{{ old('phone') }}"
                                inputmode="tel" autocomplete="tel" placeholder="01712345678"
                                @if ($phoneField['required']) required @endif>
                        </div>
                        @error('phone') <span class="auth-error">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div class="{{ $phoneField ? 'span-2' : '' }}">
                    <label class="auth-label" for="su_email">Email <span class="text-danger">*</span></label>
                    <div class="auth-field">
                        <i class="fas fa-envelope lead-icon"></i>
                        <input type="email" id="su_email" class="auth-input" name="email" value="{{ old('email') }}" required
                            autocomplete="email" placeholder="example@gmail.com">
                    </div>
                    @error('email') <span class="auth-error">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="auth-label" for="su_password">Password <span class="text-danger">*</span></label>
                    <div class="auth-field">
                        <i class="fas fa-lock lead-icon"></i>
                        <input type="password" id="su_password" class="auth-input" name="password" required
                            autocomplete="new-password" placeholder="Min. 8 characters">
                        <i class="far fa-eye eye-icon" onclick="authTogglePassword(this)" role="button" aria-label="Show password"></i>
                    </div>
                    @error('password') <span class="auth-error">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="auth-label" for="su_password_confirmation">Confirm password <span class="text-danger">*</span></label>
                    <div class="auth-field">
                        <i class="fas fa-lock lead-icon"></i>
                        <input type="password" id="su_password_confirmation" class="auth-input" name="password_confirmation"
                            required autocomplete="new-password" placeholder="Repeat password">
                        <i class="far fa-eye eye-icon" onclick="authTogglePassword(this)" role="button" aria-label="Show password"></i>
                    </div>
                </div>
            </div>

            @if ($extraFields->isNotEmpty())
                <div class="auth-section">{{ $sectionTitle }}</div>
                <div class="auth-grid">
                    @foreach ($extraFields as $field)
                        @php
                            $icon = $fieldIcons[$field['name']] ?? 'fa-pen';
                            $isTextarea = $field['type'] === 'textarea';
                            if (! $isTextarea) { $textSeen++; }
                            // Textareas, and a short field left without a partner, take the full row.
                            $span = $isTextarea || ($textSeen === $textCount && $textCount % 2 === 1);
                        @endphp
                        <div class="{{ $span ? 'span-2' : '' }}">
                            <label class="auth-label" for="su_{{ $field['name'] }}">
                                {{ $field['label'] }}
                                @if ($field['required']) <span class="text-danger">*</span> @else <span class="auth-optional">(optional)</span> @endif
                            </label>
                            <div class="auth-field">
                                @if ($isTextarea)
                                    <i class="fas {{ $icon }} lead-icon top"></i>
                                    <textarea id="su_{{ $field['name'] }}" class="auth-input" name="{{ $field['name'] }}" rows="2"
                                        placeholder="{{ $fieldPlaceholders[$field['name']] ?? '' }}"
                                        @if ($field['required']) required @endif>{{ old($field['name']) }}</textarea>
                                @else
                                    <i class="fas {{ $icon }} lead-icon"></i>
                                    <input type="text" id="su_{{ $field['name'] }}" class="auth-input" name="{{ $field['name'] }}"
                                        value="{{ old($field['name']) }}" placeholder="{{ $fieldPlaceholders[$field['name']] ?? '' }}" @if ($field['required']) required @endif>
                                @endif
                            </div>
                            @error($field['name']) <span class="auth-error">{{ $message }}</span> @enderror
                        </div>
                    @endforeach
                </div>
            @endif

            <button class="auth-submit mt-4" type="submit">Create Account <i class="fas fa-arrow-right"></i></button>

            <p class="auth-switch">Already have an account? <a class="auth-link" href="{{ route('login') }}">Sign In</a></p>
        </form>
    </div>
@endsection
