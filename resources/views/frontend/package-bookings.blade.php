@extends('layouts.app')

@section('title', 'Package Bookings - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('content')
@php
    $label = ['booked' => ['হাসপাতালে দেখান', 'warning text-dark'], 'billed' => ['পেমেন্টের পর নিশ্চিত করুন', 'info'], 'confirmed' => ['নিশ্চিত', 'success'], 'disputed' => ['আপত্তি জানানো হয়েছে', 'danger'], 'cancelled' => ['বাতিল', 'secondary']];
@endphp
<div class="content">
    <div class="container">
        <div class="row">
            <div class="col-md-5 col-lg-4 col-xl-3 theiaStickySidebar">@include('frontend.includes.patient-sidebar')</div>
            <div class="col-md-7 col-lg-8 col-xl-9">
                @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h4 class="card-title mb-0"><i class="fas fa-file-invoice text-primary me-2"></i>Package Bookings</h4>
                        <a href="{{ route('health-packages') }}" class="btn btn-sm btn-primary">নতুন প্যাকেজ</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead><tr><th>Invoice</th><th>Package</th><th>Hospital</th><th class="text-end">Payable</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                @forelse($bookings as $b)
                                    @php [$t, $c] = $label[$b->stage()]; @endphp
                                    <tr>
                                        <td class="text-nowrap">{{ $b->invoice_no }}<div class="small text-muted">{{ $b->created_at->format('d/m/Y') }}</div></td>
                                        <td>{{ $b->package_title }}</td>
                                        <td>{{ optional($b->hospital)->name }}</td>
                                        <td class="text-end">৳{{ number_format($b->total_payable, 2) }}</td>
                                        <td><span class="badge bg-{{ $c }}">{{ $t }}</span></td>
                                        <td><a href="{{ route('patient.package.booking.show', $b->id) }}" class="btn btn-sm btn-outline-primary">দেখুন</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">কোনো বুকিং নেই। Health Packages থেকে Book Now চাপুন।</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
