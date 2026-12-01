{{--
    Login details after a booking / order.
    $newAccount: true when this booking/order created the account (password = mobile number)
    $loginPhone: the mobile number used as login ID
    $loginRole:  'patient' (default) or 'buyer' - which account was used/created
--}}
@php
    $loginRole = ($loginRole ?? 'patient') === 'buyer' ? 'buyer' : 'patient';
    $changePasswordUrl = $loginRole === 'buyer' ? route('buyer.change.password') : route('patient.change.password');
@endphp
@if(!empty($loginPhone))
    <div class="card mb-4 border-0 account-login-info" style="background: #F8FAFC; border: 1px dashed #93C5FD !important; border-radius: 8px;">
        <div class="card-body p-3 p-md-4 text-start">
            <div class="d-flex align-items-start">
                <span class="d-inline-flex align-items-center justify-content-center text-white rounded-circle me-3 flex-shrink-0" style="width: 36px; height: 36px; background: #1D4ED8; font-size: 16px;">
                    <i class="fas fa-user-lock"></i>
                </span>
                <div class="flex-grow-1">
                    @if($newAccount)
                        <h6 class="fw-bold mb-1" style="color: #1E293B;">আপনার অ্যাকাউন্ট তৈরি হয়েছে</h6>
                        <p class="mb-2 text-muted small" style="line-height: 1.5;">
                            পরবর্তীতে অ্যাপয়েন্টমেন্ট, প্রেসক্রিপশন, ভিডিও কল ও কেনাকাটার হিস্ট্রি দেখতে এই তথ্য দিয়ে লগইন করুন:
                        </p>
                        <div class="d-flex flex-wrap gap-3 p-2 px-3 rounded mb-2" style="background: #EFF6FF; border: 1px solid #DBEAFE; font-size: 13px;">
                            <div><span class="text-muted">লগইন আইডি (মোবাইল):</span> <strong style="color: #1D4ED8;">{{ $loginPhone }}</strong></div>
                            <div><span class="text-muted">পাসওয়ার্ড:</span> <strong class="text-dark">আপনার মোবাইল নম্বর</strong></div>
                        </div>
                        <p class="mb-0 small">
                            <i class="fas fa-key text-warning me-1"></i>
                            If you want to change password, <a href="{{ $changePasswordUrl }}" class="fw-semibold">Change Password</a>
                            (পাসওয়ার্ড পরিবর্তন করতে চাইলে)
                        </p>
                    @else
                        <h6 class="fw-bold mb-1" style="color: #1E293B;">এটি আপনার অ্যাকাউন্টে যুক্ত হয়েছে</h6>
                        <p class="mb-2 text-muted small" style="line-height: 1.5;">
                            মোবাইল নম্বর <strong style="color: #1D4ED8;">{{ $loginPhone }}</strong> ও আপনার পাসওয়ার্ড দিয়ে লগইন করে সব দেখতে পারবেন।
                        </p>
                        <p class="mb-0 small">
                            <a href="{{ route('login', ['role' => $loginRole]) }}" class="fw-semibold">Login</a>
                            · পাসওয়ার্ড ভুলে গেলে <a href="{{ route('forgot.password') }}" class="fw-semibold">Forgot Password</a> অথবা সাপোর্টে যোগাযোগ করুন।
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
