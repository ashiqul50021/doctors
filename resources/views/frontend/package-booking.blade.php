@extends('layouts.app')

@section('title', 'Invoice ' . $booking->invoice_no . ' - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@push('styles')
<style>
    .inv-box { border: 1px solid #e2e8f0; border-radius: 10px; padding: 22px; background: #fff; }
    .inv-box h5 { font-weight: 800; }
    @media print {
        body * { visibility: hidden !important; }
        #invoicePrint, #invoicePrint * { visibility: visible !important; }
        #invoicePrint { position: absolute; left: 0; top: 0; width: 100%; border: 0; }
        .no-print { display: none !important; }
        @page { size: A4; margin: 12mm; }
    }
</style>
@endpush

@section('content')
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $st = $booking->stage();
    $label = ['booked' => ['হাসপাতালে দেখান', 'warning text-dark'], 'billed' => ['হাসপাতাল বিল করেছে', 'info'], 'confirmed' => ['পেমেন্ট নিশ্চিত', 'success'], 'disputed' => ['আপত্তি জানানো হয়েছে', 'danger'], 'cancelled' => ['বাতিল', 'secondary']][$st];
    $user = $patient->user;
@endphp
<div class="content">
    <div class="container">
        <div class="row">
            <div class="col-md-5 col-lg-4 col-xl-3 theiaStickySidebar no-print">@include('frontend.includes.patient-sidebar')</div>
            <div class="col-md-7 col-lg-8 col-xl-9">
                @if(session('success'))<div class="alert alert-success no-print">{{ session('success') }}</div>@endif
                @if(session('error'))<div class="alert alert-danger no-print">{{ session('error') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger no-print">{{ $errors->first() }}</div>@endif

                @if($st === 'billed')
                    <div class="alert alert-info no-print">
                        <b>{{ optional($booking->hospital)->name }}</b> আপনার ইনভয়েস গ্রহণ করেছে। হাসপাতালে <b>৳{{ $fmt($booking->total_payable) }}</b> পরিশোধ করুন, তারপর নিচের বাটনে নিশ্চিত করুন। অন্য অঙ্ক চাইলে "আপত্তি জানান" চাপুন।
                    </div>
                @endif

                <div class="inv-box" id="invoicePrint">
                    <div class="d-flex justify-content-between flex-wrap mb-3">
                        <div>
                            <h5 class="mb-0">{{ $siteSettings['site_name'] ?? 'abcsheba' }} — Health Package Invoice</h5>
                            <div class="text-muted small">Invoice: <b>{{ $booking->invoice_no }}</b> · {{ $booking->created_at->format('d/m/Y') }}</div>
                        </div>
                        <div class="text-end"><span class="badge bg-{{ $label[1] }}">{{ $label[0] }}</span></div>
                    </div>
                    <div class="row mb-3 small">
                        <div class="col-sm-6"><b>রোগী:</b> {{ $user->name }}@if($patient->phone) · {{ $patient->phone }}@endif<br>PT{{ sprintf('%04d', $patient->id) }}</div>
                        <div class="col-sm-6"><b>হাসপাতাল:</b> {{ optional($booking->hospital)->name }}<br>{{ optional($booking->hospital)->address }}@if(optional($booking->hospital)->phone) · {{ $booking->hospital->phone }}@endif</div>
                    </div>
                    <h6 class="mb-2">{{ $booking->package_title }}</h6>
                    <table class="table table-sm">
                        <thead><tr><th>#</th><th>Test</th><th class="text-end">Price (৳)</th></tr></thead>
                        <tbody>
                        @foreach($booking->tests as $i => $t)<tr><td>{{ $i + 1 }}</td><td>{{ $t['name'] }}</td><td class="text-end">{{ $fmt($t['price']) }}</td></tr>@endforeach
                        <tr class="fw-bold"><td colspan="2">Total price</td><td class="text-end">{{ $fmt($booking->subtotal) }}</td></tr>
                        <tr><td colspan="2">Discount ({{ rtrim(rtrim(number_format($booking->discount_percent, 2), '0'), '.') }}%)</td><td class="text-end">− {{ $fmt($booking->discount_amount) }}</td></tr>
                        @if((float) $booking->coupon_discount > 0)<tr><td colspan="2">Coupon discount @if($booking->coupon_code)({{ $booking->coupon_code }})@endif</td><td class="text-end">− {{ $fmt($booking->coupon_discount) }}</td></tr>@endif
                        <tr><td colspan="2">Doctor fee</td><td class="text-end">+ {{ $fmt($booking->doctor_fee) }}</td></tr>
                        <tr class="fw-bold table-success"><td colspan="2">Total payable</td><td class="text-end">৳{{ $fmt($booking->total_payable) }}</td></tr>
                        <tr><td colspan="2">Due (হাসপাতালে পরিশোধযোগ্য)</td><td class="text-end">৳{{ $fmt($st === 'confirmed' ? 0 : $booking->total_payable) }}</td></tr>
                        </tbody>
                    </table>
                    @if(!empty($booking->doctors))
                        <div class="mb-2"><b class="small"><i class="fas fa-user-md me-1"></i>প্যাকেজে অন্তর্ভুক্ত ডাক্তার ({{ optional($booking->hospital)->name }}):</b>
                            <ul class="mb-0 small">@foreach($booking->doctors as $d)<li>{{ $d['name'] }}@if(!empty($d['degree'])) — {{ $d['degree'] }}@endif @if(!empty($d['speciality'])) · {{ $d['speciality'] }}@endif</li>@endforeach</ul></div>
                    @endif
                    <div class="small text-muted">এই ইনভয়েস হাসপাতালে দেখান। পেমেন্ট হাসপাতালে সরাসরি দিতে হবে।</div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3 no-print">
                    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fas fa-print me-1"></i> Print / PDF</button>
                    <a href="{{ route('patient.package.bookings') }}" class="btn btn-outline-secondary">সব বুকিং</a>

                    @if($st === 'booked')
                        <form action="{{ route('patient.package.booking.cancel', $booking->id) }}" method="POST" onsubmit="return confirm('ইনভয়েসটি বাতিল করবেন?');">@csrf
                            <button class="btn btn-outline-danger">বাতিল করুন</button></form>
                    @endif
                    @if($st === 'billed')
                        <form action="{{ route('patient.package.booking.confirm', $booking->id) }}" method="POST">@csrf
                            <button class="btn btn-success"><i class="fas fa-check me-1"></i> ৳{{ $fmt($booking->total_payable) }} পরিশোধ করেছি, নিশ্চিত করছি</button></form>
                    @endif
                    @if(in_array($st, ['billed', 'confirmed'], true) && !optional($booking->redemption)->received_at)
                        <form action="{{ route('patient.package.booking.dispute', $booking->id) }}" method="POST" class="d-flex gap-2"
                              onsubmit="var r = prompt('আপত্তির কারণ লিখুন (যেমন: বেশি টাকা চেয়েছে):'); if (!r) return false; this.reason.value = r; return true;">
                            @csrf <input type="hidden" name="reason" value="">
                            <button class="btn btn-outline-danger">আপত্তি জানান</button></form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
