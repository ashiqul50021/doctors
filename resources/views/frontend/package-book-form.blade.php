@extends('layouts.app')

@section('title', 'Book - ' . $package->title . ' - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('content')
@php $fmt = fn ($n) => number_format((float) $n, 2); @endphp
<div class="content" style="padding-top: 110px;">
    <div class="container" style="max-width: 720px;">
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

        <div class="card mb-3">
            <div class="card-body">
                <div class="fw-bold fs-5"><i class="{{ $package->icon }} text-primary me-1"></i>{{ $package->title }}</div>
                <div class="mt-1"><i class="fas fa-hospital text-success me-1"></i><b>{{ $hospital->name }}</b>
                    <div class="small text-muted">{{ $hospital->address }}@if($hospital->area) · {{ $hospital->area }}@endif, {{ $hospital->district }}</div>
                </div>
                @if(count($doctors))
                    <div class="small mt-1"><i class="fas fa-user-md text-primary me-1"></i>@foreach($doctors as $d){{ $d['name'] }}{{ !$loop->last ? ', ' : '' }}@endforeach</div>
                @endif
                <div class="mt-2">Total payable: <b class="text-success fs-5">৳{{ $fmt($amounts['total_payable']) }}</b>
                    <span class="text-muted small">(ডাক্তার ফি ধরে@if($refAgent), কুপন ছাড়সহ@endif)</span></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="mb-3">রোগীর তথ্য দিয়ে নিশ্চিত করুন</h5>
                <form action="{{ route('health-packages.book.store', [$package->id, $hospital->id]) }}" method="POST">
                    @csrf
                    <input type="hidden" name="referral_code" value="{{ $refCode }}">
                    <div class="mb-3">
                        <label class="form-label">রোগীর নাম <span class="text-danger">*</span></label>
                        <input type="text" name="patient_name" class="form-control @error('patient_name') is-invalid @enderror" value="{{ $prefill['name'] }}" required maxlength="120">
                        @error('patient_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">মোবাইল নম্বর <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ $prefill['phone'] }}" required maxlength="30" placeholder="01XXXXXXXXX">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ইমেইল <span class="text-muted small">(ঐচ্ছিক, দিলে ইনভয়েসের লিংক ইমেইলে যাবে)</span></label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ $prefill['email'] }}" maxlength="255">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if($refAgent)<div class="small text-success mb-3"><i class="fas fa-check-circle me-1"></i>কুপন প্রযোজ্য: বাড়তি ছাড় ইনভয়েসে যোগ হয়েছে।</div>@endif
                    <button class="btn btn-success btn-lg w-100"><i class="fas fa-check me-1"></i> Confirm — ইনভয়েস তৈরি করুন</button>
                    <a href="{{ route('health-packages.book', ['healthPackage' => $package->id, 'ref' => $refCode ?: null]) }}" class="btn btn-link w-100 mt-1">← অন্য হাসপাতাল</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
