@extends('layouts.app')

@section('title', 'Login - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('body_class', 'account-page')

@section('content')
    <style>
        .main-wrapper {
            padding: 0;
            margin: 0;
            background-color: #fff;
        }

        .content {
            padding: 40px 0;
        }

        /* Centered Layout */
        .split-layout {
            display: flex;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
            background: #fff;
            margin-top: 80px;
        }

        /* Right Side - Form */
        .split-right {
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #fff;
            padding: 2rem;
            width: 100%;
        }

        .split-form-container {
            width: 100%;
            max-width: 400px;
        }

        .form-header-logo {
            max-width: 130px;
            margin-bottom: 2rem;
        }

        .login-role-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }

        .login-role-option {
            margin: 0;
            cursor: pointer;
        }

        .login-role-option input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .login-role-option span {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 6px;
            border: 1.5px solid #dbe3ef;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            background: #fff;
            transition: all .15s;
            user-select: none;
        }

        .login-role-option span i {
            color: #2958B7;
        }

        .login-role-option input:checked + span {
            background: #2958B7;
            border-color: #2958B7;
            color: #fff;
        }

        .login-role-option input:checked + span i {
            color: #fff;
        }

        .login-role-option input:focus-visible + span {
            outline: 2px solid #93c5fd;
            outline-offset: 2px;
        }

        .form-title {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
            line-height: 1.2;
        }

        .form-subtitle {
            color: #6b7280;
            margin-bottom: 2.5rem;
            font-size: 0.95rem;
        }

        /* Custom Input Styling */
        .split-input {
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            color: #1f2937;
            background-color: #fff;
            transition: border-color 0.2s;
        }

        .split-input:focus {
            border-color: #345cce;
            box-shadow: 0 0 0 3px rgba(52, 92, 206, 0.1);
            outline: none;
        }

        .split-input-group {
            position: relative;
        }

        .split-input-icon {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            cursor: pointer;
        }

        .split-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            display: block;
        }

        .split-btn {
            background-color: #345cce;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 0.875rem 1rem;
            font-weight: 600;
            font-size: 1rem;
            transition: background-color 0.2s;
        }

        .split-btn:hover {
            background-color: #2a4aaa;
            color: #fff;
        }

        .forgot-link {
            font-size: 0.875rem;
            color: #345cce;
            text-decoration: none;
            font-weight: 600;
        }

        .forgot-link:hover {
            text-decoration: underline;
        }

    </style>

    <div class="split-layout">
        <!-- Centered Login Form -->
        <div class="split-right">
            <div class="split-form-container">
                <img src="{{ !empty($siteSettings['logo']) ? asset($siteSettings['logo']) : asset('assets/img/logo.png') }}"
                    class="form-header-logo" alt="{{ $siteSettings['site_name'] ?? 'abcSheba' }} logo">

                <h3 class="form-title">Sign In</h3>
                <p class="form-subtitle">Enter your credentials to access your account</p>

                @if (session('success'))
                    <div class="alert alert-success" role="alert">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('status'))
                    <div class="alert alert-success" role="alert">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('warning'))
                    <div class="alert alert-warning" role="alert">
                        {{ session('warning') }}
                    </div>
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
                    <div class="mb-3">
                        <label class="split-label">আপনি কে হিসেবে লগইন করবেন? (Login as)</label>
                        <div class="login-role-grid">
                            @foreach($loginRoles as $value => [$label, $icon])
                                <label class="login-role-option">
                                    <input type="radio" name="role" value="{{ $value }}" {{ $selectedRole === $value ? 'checked' : '' }}>
                                    <span><i class="{{ $icon }}"></i> {{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="split-label">ইমেইল অথবা মোবাইল নম্বর (Email or Phone)</label>
                        <input type="text" class="form-control split-input" name="login" required
                            value="{{ old('login', old('email')) }}" placeholder="017xxxxxxxx বা example@gmail.com">
                        @error('login') <span class="text-danger small d-block mt-1">{{ $message }}</span> @enderror
                        @error('email') <span class="text-danger small d-block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-2">
                        <label class="split-label">পাসওয়ার্ড (Password)</label>
                        <div class="split-input-group">
                            <input type="password" id="loginPassword" class="form-control split-input pe-5" name="password" required
                                placeholder="••••••••••••••">
                            <i class="far fa-eye split-input-icon" id="togglePasswordIcon" onclick="togglePasswordVisibility()"></i>
                        </div>
                        @error('password') <span class="text-danger small d-block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="p-2 px-3 my-3 rounded-2" style="background-color: #EFF6FF; border-left: 3px solid #1D4ED8; font-size: 12.5px; color: #1E40AF; line-height: 1.5;">
                        <i class="fas fa-info-circle me-1" style="color: #1D4ED8;"></i> 
                        <strong>টিপস:</strong> অ্যাপয়েন্টমেন্ট বা কেনাকাটা থেকে অ্যাকাউন্ট তৈরি হলে মোবাইল নম্বর দিন, পাসওয়ার্ড <strong>12345678</strong> (পুরনো অ্যাকাউন্ট হলে আপনার মোবাইল নম্বর)।
                    </div>

                    <div class="text-end mb-4">
                        <a class="forgot-link" href="{{ route('forgot.password') }}">Forgot Password?</a>
                    </div>

                    <div class="d-grid mb-4">
                        <button class="btn split-btn" type="submit">Sign In</button>
                    </div>

                    <div class="text-center mt-5" style="padding-top: 1rem; border-top: 1px solid #e5e7eb;">
                        <span style="font-size: 0.95rem; color: #4b5563;">Don't have an account? <a
                                href="{{ route('register') }}"
                                style="color: #345cce; font-weight: 700; text-decoration: none;">Sign Up</a></span>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Manually handle floating label interactions to ensure they work reliably
        document.addEventListener('DOMContentLoaded', function () {
            const formInputs = document.querySelectorAll('.form-focus .form-control');

            formInputs.forEach(input => {
                // Initial check
                updateLabel(input);

                // Events
                input.addEventListener('focus', function () {
                    this.parentElement.classList.add('focused');
                });

                input.addEventListener('blur', function () {
                    updateLabel(this);
                });

                input.addEventListener('input', function () {
                    updateLabel(this);
                });
            });

            function updateLabel(input) {
                if (input.value.length > 0 || document.activeElement === input) {
                    input.parentElement.classList.add('focused');
                } else {
                    input.parentElement.classList.remove('focused');
                }
            }
        });

        function togglePasswordVisibility() {
            const pwdInput = document.getElementById('loginPassword');
            const icon = document.getElementById('togglePasswordIcon');
            if (pwdInput.type === 'password') {
                pwdInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                pwdInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
@endsection
