@extends('layouts.app')

@section('title', 'Delete Account - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('content')
    <div class="breadcrumb-bar">
        <div class="container">
            <nav aria-label="breadcrumb" class="page-breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Delete Account</li>
                </ol>
            </nav>
            <h1 class="breadcrumb-title">Delete your account</h1>
        </div>
    </div>

    <div class="content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body p-4">
                            <h4 class="mb-3">What happens when you delete your account</h4>
                            <ul class="text-muted mb-4">
                                <li>Your profile, login and saved items (favourites, health card, course access) are removed.</li>
                                <li>Upcoming appointments are cancelled. Refunds follow our refund policy.</li>
                                <li>Some records, such as prescriptions, invoices and payment records, may be kept for as long as the law requires. They are no longer linked to an active account.</li>
                                <li>We process requests within <strong>30 days</strong>. Until then you can cancel your request.</li>
                            </ul>

                            @guest
                                <div class="alert alert-info mb-0">
                                    Please <a href="{{ route('login') }}" class="alert-link">sign in</a> to the account you want to delete,
                                    then open this page again (it is also under your profile menu).
                                    If you cannot sign in, email us from the address registered on your account.
                                </div>
                            @else
                                @if($pending)
                                    <div class="alert alert-warning">
                                        You asked us to delete this account on {{ $pending->created_at->format('d M Y') }}.
                                        We will complete it within 30 days.
                                    </div>
                                    <form action="{{ route('account.delete.cancel') }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-primary">Cancel my request</button>
                                    </form>
                                @else
                                    <form action="{{ route('account.delete.store') }}" method="POST">
                                        @csrf
                                        <p class="mb-3">Signed in as <strong>{{ Auth::user()->name }}</strong> ({{ Auth::user()->email }})</p>

                                        <div class="mb-3">
                                            <label class="form-label" for="del_reason">Why are you leaving? <small class="text-muted">(optional)</small></label>
                                            <textarea name="reason" id="del_reason" rows="3" maxlength="1000"
                                                class="form-control @error('reason') is-invalid @enderror">{{ old('reason') }}</textarea>
                                            @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label" for="del_password">Enter your password to confirm</label>
                                            <input type="password" name="password" id="del_password" required autocomplete="current-password"
                                                class="form-control @error('password') is-invalid @enderror">
                                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="form-check mb-4">
                                            <input class="form-check-input @error('confirm') is-invalid @enderror" type="checkbox" name="confirm" value="1" id="del_confirm" required>
                                            <label class="form-check-label" for="del_confirm">
                                                I understand that my account and its data will be deleted and this cannot be undone.
                                            </label>
                                            @error('confirm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>

                                        <button type="submit" class="btn btn-danger">Request account deletion</button>
                                    </form>
                                @endif
                            @endguest
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
