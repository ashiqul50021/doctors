@extends('layouts.app')

@section('title', 'Health Packages - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@push('styles')
<style>
    .health-packages-page {
        background: #f8fafc;
        padding: 110px 0 40px;
        min-height: 70vh;
    }

    @include('frontend.partials.health-package-styles')

    @media (max-width: 991.98px) {
        .health-packages-page {
            padding-top: 90px;
        }
    }
</style>
@endpush

@section('content')
    <div class="health-packages-page">
        <div class="container">
            <div class="section-header text-center mb-4">
                <h2 class="fw-bold mb-1" style="color: #1e293b; font-size: 26px; line-height: 1.3;">Health Packages</h2>
                <p class="sub-title mb-0" style="color: #64748b; font-size: 14px;">Comprehensive health checkup packages at affordable prices</p>
            </div>

            <div class="row g-3 justify-content-center">
                @forelse($packages as $package)
                    <div class="col-lg-3 col-md-6 mb-3">
                        @include('frontend.partials.health-package-card', ['package' => $package])
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-info text-center mb-0">No health packages available right now.</div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
