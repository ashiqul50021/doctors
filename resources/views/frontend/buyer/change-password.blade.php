@extends('layouts.app')

@section('title', 'Change Password - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('content')
<div class="content">
    <div class="container">
        <div class="row">
            <div class="col-md-5 col-lg-4 col-xl-3">
                @include('frontend.buyer.sidebar')
            </div>

            <div class="col-md-7 col-lg-8 col-xl-9">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12 col-lg-6">
                                <h4 class="mb-3">Change Password</h4>
                                @if(session('success'))
                                    <div class="alert alert-success">{{ session('success') }}</div>
                                @endif
                                @if($errors->any())
                                    <div class="alert alert-danger">
                                        <ul class="mb-0">
                                            @foreach($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <form action="{{ route('buyer.change.password.update') }}" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <label>Old Password <span class="text-danger">*</span></label>
                                        <input type="password" name="current_password" class="form-control" required>
                                        @if($user->password_is_default)
                                            <small class="text-muted">আপনার বর্তমান পাসওয়ার্ড 12345678 (পুরনো অ্যাকাউন্ট হলে আপনার মোবাইল নম্বর)।</small>
                                        @endif
                                    </div>
                                    <div class="mb-3">
                                        <label>New Password <span class="text-danger">*</span></label>
                                        <input type="password" name="new_password" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label>Confirm Password <span class="text-danger">*</span></label>
                                        <input type="password" name="new_password_confirmation" class="form-control" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Save Changes</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
