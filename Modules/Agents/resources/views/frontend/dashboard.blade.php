@extends('layouts.app')

@section('title', 'Agent Dashboard - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@push('styles')
<style>
    .content {
        background-color: #f8f9fa;
        padding: 40px 0;
    }
    .dash-card {
        border-radius: 15px;
        border: none;
        box-shadow: 0 4px 25px rgba(0, 0, 0, 0.05);
        margin-bottom: 30px;
        background: #fff;
    }
    .dash-widget {
        display: flex;
        align-items: center;
        padding: 25px 20px;
        position: relative;
    }
    .dct-border-rht {
        border-right: 1px solid #f0f0f0;
    }
    .circle-bar {
        width: 70px;
        height: 70px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 20px;
        flex-shrink: 0;
        position: relative;
        overflow: hidden;
    }
    .circle-bar1 { background: rgba(52, 92, 206, 0.1); }
    .circle-bar2 { background: rgba(15, 183, 107, 0.1); }
    .circle-bar3 { background: rgba(247, 53, 99, 0.1); }
    
    .dash-widget-info {
        flex: 1;
    }
    .dash-widget-info h6 {
        font-size: 0.85rem;
        color: #6b7280;
        font-weight: 600;
        margin-bottom: 5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .dash-widget-info h3 {
        font-size: 1.6rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 3px;
    }
    .dash-widget-info p {
        font-size: 0.8rem;
        margin-bottom: 0;
        color: #9ca3af;
    }
    @media (max-width: 991px) {
        .dct-border-rht {
            border-right: none;
            border-bottom: 1px solid #f0f0f0;
        }
    }

    /* Product Card Modern - From Home Page */
    .product-card-modern {
        background: #fff;
        border-radius: 0;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
        overflow: hidden;
        transition: all 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
        position: relative;
        border: 1px solid #f0f0f0;
    }

    .product-card-modern:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 35px rgba(0, 102, 255, 0.12);
    }

    .stock-badge {
        position: absolute;
        top: 8px;
        left: 8px;
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 0.5px;
        z-index: 10;
        text-transform: uppercase;
    }

    .stock-badge.in-stock {
        background: #e8f5e9;
        color: #2e7d32;
    }

    .stock-badge.out-of-stock {
        background: #ffebee;
        color: #c62828;
    }

    .product-image-container {
        position: relative;
        height: 135px;
        overflow: hidden;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0;
    }

    .product-image-link {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 8px;
    }

    .product-main-img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        object-position: center;
        transition: transform 0.3s ease;
    }

    .product-card-modern:hover .product-main-img {
        transform: scale(1.03);
    }

    .product-details {
        padding: 10px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .product-rating {
        display: flex;
        align-items: center;
        gap: 4px;
        margin-bottom: 4px;
        font-size: 11px;
    }

    .product-rating i {
        color: #ffc107;
        font-size: 11px;
    }

    .product-rating .rating-value {
        font-weight: 600;
        color: #333;
    }

    .product-rating .review-count {
        color: #999;
        font-size: 11px;
    }

    .product-brand {
        font-size: 10px;
        color: #1D4ED8;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }

    .product-name {
        font-size: 13px;
        font-weight: 600;
        line-height: 1.3;
        margin-bottom: 8px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 34px;
    }

    .product-name a {
        color: #272b41;
        text-decoration: none;
        transition: color 0.2s;
    }

    .product-name a:hover {
        color: #1D4ED8;
    }

    .product-footer {
        margin-top: auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .product-price-tag {
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 2px;
    }

    .product-price-tag .price-current {
        font-size: 15px;
        font-weight: 700;
        color: #1f2937;
    }

    .product-price-tag .price-original {
        font-size: 11px;
        color: #999;
        text-decoration: line-through;
    }

    .btn-group-modern {
        display: flex;
        gap: 6px;
    }

    .btn-cart-modern,
    .btn-buy-modern {
        border: none;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 6px 8px;
    }

    .btn-cart-modern {
        background: #f3f4f6;
        color: #333;
    }

    .btn-cart-modern:hover {
        background: #e5e7eb;
        color: #000;
    }

    .btn-buy-modern {
        background: #2563eb;
        color: #fff;
        flex: 1;
    }

    .btn-buy-modern:hover {
        background: #1d4ed8;
    }

    .product-actions-form {
        display: flex;
        gap: 6px;
        width: 100%;
    }

    @media (max-width: 768px) {
        .product-card-modern {
            border-radius: 0;
        }
        .product-image-container {
            height: 120px;
        }
        .product-name {
            font-size: 12px;
        }
    }

    @media (max-width: 576px) {
        .product-image-container {
            height: 100px;
        }
        .product-details {
            padding: 8px;
        }
    }
</style>
@endpush

@section('content')
    <!-- Breadcrumb -->
    <div class="breadcrumb-bar">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-12 col-12">
                    <nav aria-label="breadcrumb" class="page-breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Agent Dashboard</li>
                        </ol>
                    </nav>
                    <h2 class="breadcrumb-title">Dashboard</h2>
                </div>
            </div>
        </div>
    </div>
    <!-- /Breadcrumb -->

    <!-- Page Content -->
    <div class="content">
        <div class="container">
            <div class="row">
                <div class="col-md-5 col-lg-4 col-xl-3 theiaStickySidebar">
                    @include('agents::frontend.includes.agent-sidebar')
                </div>

                <div class="col-md-7 col-lg-8 col-xl-9">
                    <!-- Stats Section -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card dash-card">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-12 col-lg-4">
                                            <div class="dash-widget dct-border-rht">
                                                <div class="circle-bar circle-bar1">
                                                    <i class="fas fa-wallet text-primary" style="font-size: 1.8rem; z-index: 2;"></i>
                                                </div>
                                                <div class="dash-widget-info">
                                                    <h6>Wallet Balance</h6>
                                                    <h3>৳{{ number_format($availableBalance, 2) }}</h3>
                                                    <p>Available for Cashout</p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-12 col-lg-4">
                                            <div class="dash-widget dct-border-rht">
                                                <div class="circle-bar circle-bar2">
                                                    <i class="fas fa-hand-holding-usd text-success" style="font-size: 1.8rem; z-index: 2;"></i>
                                                </div>
                                                <div class="dash-widget-info">
                                                    <h6>Total Earned</h6>
                                                    <h3>৳{{ number_format($totalEarned, 2) }}</h3>
                                                    <p>Life-time Commissions</p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-12 col-lg-4">
                                            <div class="dash-widget">
                                                <div class="circle-bar circle-bar3">
                                                    <i class="fas fa-chart-line text-danger" style="font-size: 1.8rem; z-index: 2;"></i>
                                                </div>
                                                <div class="dash-widget-info">
                                                    <h6>Sales & Bookings</h6>
                                                    <h3>{{ $bookingsCount + $salesCount + $coursesCount }}</h3>
                                                    <p class="text-muted" style="font-size: 0.75rem !important;">{{ $bookingsCount }} B | {{ $salesCount }} P | {{ $coursesCount }} C</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- New Tabs Section: Products, Appointments, Courses -->
                    <div class="card mt-4 shadow-sm">
                        <div class="card-body px-0 py-0">
                            <nav>
                                <div class="nav nav-tabs nav-tabs-solid px-4 pt-3 border-bottom-0" id="nav-items-tab" role="tablist">
                                    <button class="nav-link active" id="nav-products-tab" data-bs-toggle="tab" data-bs-target="#nav-products" type="button" role="tab" aria-controls="nav-products" aria-selected="true">
                                        <i class="fas fa-box me-2"></i>Products
                                    </button>
                                    <button class="nav-link" id="nav-appointments-tab" data-bs-toggle="tab" data-bs-target="#nav-appointments" type="button" role="tab" aria-controls="nav-appointments" aria-selected="false">
                                        <i class="fas fa-calendar-check me-2"></i>Appointments
                                    </button>
                                    <button class="nav-link" id="nav-courses-tab" data-bs-toggle="tab" data-bs-target="#nav-courses" type="button" role="tab" aria-controls="nav-courses" aria-selected="false">
                                        <i class="fas fa-graduation-cap me-2"></i>Courses
                                    </button>
                                </div>
                            </nav>
                            <div class="tab-content p-4" id="nav-items-tabContent">
                                <!-- Products Tab - EXACT Home Page Card Design -->
                                <div class="tab-pane fade show active" id="nav-products" role="tabpanel" aria-labelledby="nav-products-tab">
                                    <div class="row">
                                        @forelse ($agentProducts as $product)
                                            @php
                                                $productImage = $product->image ?? ($product->gallery[0] ?? null);
                                            @endphp
                                            <div class="col-lg-4 col-md-6 col-sm-6 mb-4 product-grid-item">
                                                <div class="product-card-modern">
                                                    <div class="stock-badge in-stock">
                                                        IN STOCK
                                                    </div>

                                                    <div class="product-image-container">
                                                        <a href="{{ route('ecommerce.products.show', $product->id) }}" class="product-image-link">
                                                            <img src="{{ $productImage ? asset($productImage) : asset('assets/img/products/default-product.png') }}"
                                                                class="product-main-img" alt="{{ $product->name }}">
                                                        </a>
                                                    </div>

                                                    <div class="product-details">
                                                        <div class="product-rating">
                                                            <i class="fas fa-star"></i>
                                                            <span class="rating-value">0.0</span>
                                                            <span class="review-count">(0)</span>
                                                        </div>

                                                        <div class="product-brand">{{ $product->category->name ?? 'Medicine' }}</div>

                                                        <h4 class="product-name">
                                                            <a href="{{ route('ecommerce.products.show', $product->id) }}">{{ $product->name }}</a>
                                                        </h4>

                                                        @if($product->agent_commission_value || $product->coupon_commission_value)
                                                            <div style="margin-bottom: 8px; padding: 6px 8px; background: #f0f9ff; border-radius: 4px; border-left: 3px solid #0ea5e9;">
                                                                <small class="text-muted fw-bold d-block mb-1"><i class="fas fa-commission text-success" style="font-size: 11px;"></i> Commission</small>
                                                                @if($product->agent_commission_value)
                                                                    @if($product->agent_commission_type === 'percent')
                                                                        <span class="badge bg-success" style="font-size: 10px;">{{ $product->agent_commission_value }}%</span>
                                                                    @else
                                                                        <span class="badge bg-success" style="font-size: 10px;">৳{{ number_format($product->agent_commission_value, 2) }}/unit</span>
                                                                    @endif
                                                                @endif
                                                            </div>
                                                        @endif

                                                        <div class="product-footer">
                                                            <div class="product-price-tag">
                                                                <span class="price-current">৳{{ number_format($product->sale_price, 0) }}</span>
                                                            </div>

                                                            <form action="{{ route('ecommerce.cart.add') }}" method="POST" class="product-actions-form">
                                                                @csrf
                                                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                                                <input type="hidden" name="quantity" value="1">
                                                                <div class="btn-group-modern">
                                                                    <button type="submit" class="btn-cart-modern" title="Add to Cart">
                                                                        <i class="fas fa-shopping-cart"></i>
                                                                    </button>
                                                                    <button type="submit" name="buy_now" value="1" class="btn-buy-modern">
                                                                        Buy
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="col-12">
                                                <div class="empty-state text-center">
                                                    <h4 class="mb-2">No products found</h4>
                                                    <p class="mb-3">Try another keyword or clear your filters.</p>
                                                    <a href="{{ route('ecommerce.products') }}" class="btn btn-filter">View All Products</a>
                                                </div>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>

                                <!-- Appointments Tab -->
                                <div class="tab-pane fade" id="nav-appointments" role="tabpanel" aria-labelledby="nav-appointments-tab">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-center mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Doctor</th>
                                                    <th>Patient</th>
                                                    <th>Date</th>
                                                    <th>Time</th>
                                                    <th>Fee</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($allAppointments as $appointment)
                                                    <tr>
                                                        <td>
                                                            <strong>Dr. {{ $appointment->doctor->user->name ?? 'N/A' }}</strong><br>
                                                            <small class="text-muted">{{ $appointment->doctor->speciality->name ?? '' }}</small>
                                                        </td>
                                                        <td>{{ $appointment->patient->user->name ?? 'N/A' }}</td>
                                                        <td>{{ $appointment->appointment_date->format('d/m/Y') }}</td>
                                                        <td>{{ date('h:i A', strtotime($appointment->appointment_time)) }}</td>
                                                        <td>৳{{ number_format($appointment->consultation_fee ?? 0, 2) }}</td>
                                                        <td>
                                                            <span class="badge rounded-pill bg-{{ $appointment->status === 'completed' ? 'success' : ($appointment->status === 'confirmed' ? 'info' : ($appointment->status === 'pending' ? 'warning' : 'danger')) }}-light">
                                                                {{ ucfirst($appointment->status) }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center py-4 text-muted">No appointments booked yet.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Courses Tab -->
                                <div class="tab-pane fade" id="nav-courses" role="tabpanel" aria-labelledby="nav-courses-tab">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-center mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Course Title</th>
                                                    <th>Instructor</th>
                                                    <th>Enrollment Date</th>
                                                    <th>Amount</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($allCourses as $enrollment)
                                                    <tr>
                                                        <td>
                                                            <strong>{{ $enrollment->course->title ?? 'N/A' }}</strong>
                                                        </td>
                                                        <td>{{ $enrollment->course->instructor->name ?? 'N/A' }}</td>
                                                        <td>{{ $enrollment->created_at->format('d/m/Y') }}</td>
                                                        <td>৳{{ number_format((float) $enrollment->amount, 2) }}</td>
                                                        <td>
                                                            <span class="badge rounded-pill bg-{{ $enrollment->status === 'active' ? 'success' : ($enrollment->status === 'completed' ? 'info' : 'warning') }}-light">
                                                                {{ ucfirst($enrollment->status ?? 'active') }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="5" class="text-center py-4 text-muted">No paid course sales yet.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Referral Links Card -->
                    <div class="card mt-4 shadow-sm">
                        <div class="card-header bg-white border-bottom-0 pt-4 px-4">
                            <h4 class="card-title font-weight-bold mb-0">Your Affiliate Referral Links</h4>
                            <p class="text-muted mb-0 small">Share these links with customers. Anyone purchasing via these links will earn you commissions.</p>
                        </div>
                        <div class="card-body px-4 pb-4">
                            @if ($agent->can_sell_products)
                                <div class="mb-3">
                                    <label class="form-label font-weight-bold text-muted small">Products Shop Link</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" value="{{ url('/products?ref=' . $agent->referral_code) }}" id="product_ref_link" readonly>
                                        <button class="btn btn-outline-primary" type="button" onclick="copyLink('product_ref_link')">Copy Link</button>
                                    </div>
                                </div>
                            @endif

                            @if ($agent->can_sell_courses)
                                <div class="mb-0">
                                    <label class="form-label font-weight-bold text-muted small">Online Courses Link</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" value="{{ url('/courses?ref=' . $agent->referral_code) }}" id="course_ref_link" readonly>
                                        <button class="btn btn-outline-primary" type="button" onclick="copyLink('course_ref_link')">Copy Link</button>
                                    </div>
                                </div>
                            @endif

                            <div class="mb-3">
                                <label class="form-label font-weight-bold text-muted small">Health Package Link (হাসপাতালে টেস্ট প্যাকেজ)</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" value="{{ url('/health-packages?ref=' . $agent->referral_code) }}" id="package_ref_link" readonly>
                                    <button class="btn btn-outline-primary" type="button" onclick="copyLink('package_ref_link')">Copy Link</button>
                                </div>
                                <small class="text-muted">অথবা রোগীকে রেফারেল কোড <b>{{ $agent->referral_code }}</b> বলুন; বুকিংয়ের সময় লিখলেই হবে।</small>
                            </div>

                            @php
                                $linkedCoupon = $agent->coupons()->first();
                            @endphp
                            <div class="mt-4 pt-3 border-top">
                                <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                                    <div>
                                        <label class="form-label font-weight-bold text-muted small mb-0">Your Personal Discount Coupon Code</label>
                                        <p class="text-muted mb-0 small">Customers can use this coupon at checkout to get a discount. You will still receive your referral commission!</p>
                                    </div>
                                    @if ($linkedCoupon && $linkedCoupon->status)
                                        <span class="badge bg-success-light text-success font-weight-bold px-2 py-1 mt-1 mt-md-0" id="couponDiscountBadge">
                                            {{ $linkedCoupon->type == 'percent' ? $linkedCoupon->amount . '%' : '৳' . number_format($linkedCoupon->amount, 0) }} OFF
                                        </span>
                                    @endif
                                </div>

                                <form id="agentCouponForm" class="mt-2">
                                    <div class="input-group" style="max-width: 480px;">
                                        <span class="input-group-text bg-light"><i class="fas fa-tag text-primary"></i></span>
                                        <input type="text" 
                                               class="form-control font-weight-bold text-uppercase" 
                                               id="coupon_code_input" 
                                               placeholder="e.g. {{ strtoupper($agent->referral_code) }}" 
                                               value="{{ $linkedCoupon ? $linkedCoupon->code : '' }}" 
                                               maxlength="50"
                                               autocomplete="off"
                                               style="letter-spacing: 1.5px;">
                                        <button class="btn btn-primary" type="button" id="saveCouponBtn" disabled>
                                            <span class="spinner-border spinner-border-sm d-none" id="saveCouponSpinner" role="status"></span>
                                            <span id="saveCouponBtnText">{{ $linkedCoupon ? 'Update' : 'Save' }}</span>
                                        </button>
                                        <button class="btn btn-outline-secondary {{ $linkedCoupon ? '' : 'd-none' }}" type="button" id="copyCouponBtn" onclick="copyLink('coupon_code_input')" title="Copy Coupon Code">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                    <div id="couponFeedback" class="mt-2 small" style="min-height: 22px;">
                                        @if ($linkedCoupon)
                                            <span class="text-success"><i class="fas fa-check-circle me-1"></i> Current Active Coupon: <strong>{{ $linkedCoupon->code }}</strong></span>
                                        @else
                                            <span class="text-muted"><i class="fas fa-info-circle me-1"></i> Type your preferred coupon code to check availability and save.</span>
                                        @endif
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Tabs Section for Recent Activity -->
                    <div class="card mt-4 shadow-sm">
                        <div class="card-body px-0 py-0">
                            <nav>
                                <div class="nav nav-tabs nav-tabs-solid px-4 pt-3 border-bottom-0" id="nav-tab" role="tablist">
                                    <button class="nav-link active" id="nav-bookings-tab" data-bs-toggle="tab" data-bs-target="#nav-bookings" type="button" role="tab" aria-controls="nav-bookings" aria-selected="true">Recent Bookings</button>
                                    <button class="nav-link" id="nav-orders-tab" data-bs-toggle="tab" data-bs-target="#nav-orders" type="button" role="tab" aria-controls="nav-orders" aria-selected="false">Recent Orders</button>
                                    <button class="nav-link" id="nav-txs-tab" data-bs-toggle="tab" data-bs-target="#nav-txs" type="button" role="tab" aria-controls="nav-txs" aria-selected="false">Wallet Ledger</button>
                                </div>
                            </nav>
                            <div class="tab-content p-4" id="nav-tabContent">
                                <!-- Bookings Tab -->
                                <div class="tab-pane fade show active" id="nav-bookings" role="tabpanel" aria-labelledby="nav-bookings-tab">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-center mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Doctor</th>
                                                    <th>Patient</th>
                                                    <th>Appt Date</th>
                                                    <th>Appt Time</th>
                                                    <th>Fee</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($recentBookings as $appt)
                                                    <tr>
                                                        <td>
                                                            <strong>{{ $appt->doctor->user->name ?? 'N/A' }}</strong><br>
                                                            <small class="text-muted">{{ $appt->doctor->speciality->name ?? '' }}</small>
                                                        </td>
                                                        <td>{{ $appt->patient->user->name ?? 'N/A' }}</td>
                                                        <td>{{ $appt->appointment_date->format('d/m/Y') }}</td>
                                                        <td>{{ date('h:i A', strtotime($appt->appointment_time)) }}</td>
                                                        <td>৳{{ number_format($appt->fee, 2) }}</td>
                                                        <td>
                                                            <span class="badge rounded-pill bg-{{ $appt->status === 'completed' ? 'success' : ($appt->status === 'confirmed' ? 'info' : ($appt->status === 'pending' ? 'warning' : 'danger')) }}-light">
                                                                {{ ucfirst($appt->status) }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center py-4 text-muted">No appointments booked yet.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Orders Tab -->
                                <div class="tab-pane fade" id="nav-orders" role="tabpanel" aria-labelledby="nav-orders-tab">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-center mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Order No.</th>
                                                    <th>Customer</th>
                                                    <th>Total</th>
                                                    <th>Date</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($recentOrders as $order)
                                                    <tr>
                                                        <td><strong>#{{ $order->order_number }}</strong></td>
                                                        <td>
                                                            {{ $order->customer_name ?? 'Guest' }}<br>
                                                            <small class="text-muted">{{ $order->customer_phone }}</small>
                                                        </td>
                                                        <td>৳{{ number_format($order->total, 2) }}</td>
                                                        <td>{{ $order->created_at->format('d/m/Y') }}</td>
                                                        <td>
                                                            <span class="badge rounded-pill bg-{{ $order->status === 'delivered' ? 'success' : ($order->status === 'cancelled' ? 'danger' : 'info') }}-light">
                                                                {{ ucfirst($order->status) }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="5" class="text-center py-4 text-muted">No product orders placed yet.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Ledger Tab -->
                                <div class="tab-pane fade" id="nav-txs" role="tabpanel" aria-labelledby="nav-txs-tab">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-center mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Type</th>
                                                    <th>Ref ID</th>
                                                    <th>Description</th>
                                                    <th>Amount</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($recentTransactions as $tx)
                                                    <tr>
                                                        <td>{{ $tx->created_at->format('d/m/Y, h:i A') }}</td>
                                                        <td>
                                                            <span class="badge bg-{{ in_array($tx->type, ['commission_booking', 'commission_product', 'commission_course', 'commission_health_card']) ? 'success' : 'danger' }}">
                                                                {{ str_replace('_', ' ', ucfirst($tx->type)) }}
                                                            </span>
                                                        </td>
                                                        <td>{{ $tx->reference_id ?? '-' }}</td>
                                                        <td>{{ $tx->description }}</td>
                                                        <td>
                                                            <span class="font-weight-bold text-{{ in_array($tx->type, ['commission_booking', 'commission_product', 'commission_course', 'commission_health_card']) ? 'success' : 'danger' }}">
                                                                {{ in_array($tx->type, ['commission_booking', 'commission_product', 'commission_course', 'commission_health_card']) ? '+' : '-' }}৳{{ number_format($tx->amount, 2) }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span class="badge rounded-pill bg-{{ $tx->status === 'completed' ? 'success' : ($tx->status === 'pending' ? 'warning' : 'danger') }}-light">
                                                                {{ ucfirst($tx->status) }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center py-4 text-muted">No transactions found.</td>
                                                    </tr>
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
        </div>
    </div>
    <!-- /Page Content -->

    <script>
        function copyLink(inputId) {
            const copyText = document.getElementById(inputId);
            copyText.select();
            copyText.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(copyText.value);
            
            if (typeof toastr !== 'undefined') {
                toastr.success("Copied to clipboard!");
            } else {
                alert("Copied: " + copyText.value);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const couponInput = document.getElementById('coupon_code_input');
            const saveBtn = document.getElementById('saveCouponBtn');
            const saveBtnText = document.getElementById('saveCouponBtnText');
            const saveSpinner = document.getElementById('saveCouponSpinner');
            const feedback = document.getElementById('couponFeedback');
            const copyBtn = document.getElementById('copyCouponBtn');
            const csrfToken = '{{ csrf_token() }}';
            let checkTimeout = null;
            let currentSavedCode = "{{ $linkedCoupon ? $linkedCoupon->code : '' }}";

            if (couponInput) {
                couponInput.addEventListener('input', function() {
                    // Auto-uppercase and sanitize invalid characters
                    let val = this.value.toUpperCase().replace(/[^A-Z0-9_-]/g, '');
                    this.value = val;

                    clearTimeout(checkTimeout);
                    saveBtn.disabled = true;

                    if (val.length === 0) {
                        this.classList.remove('is-valid', 'is-invalid');
                        feedback.innerHTML = '<span class="text-muted"><i class="fas fa-info-circle me-1"></i> Type your preferred coupon code.</span>';
                        return;
                    }

                    if (val.length < 3) {
                        this.classList.remove('is-valid');
                        this.classList.add('is-invalid');
                        feedback.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle me-1"></i> Coupon code must be at least 3 characters.</span>';
                        return;
                    }

                    // Show checking status
                    feedback.innerHTML = '<span class="text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Checking availability...</span>';

                    checkTimeout = setTimeout(function() {
                        fetch("{{ route('agent.coupon.check') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ code: val })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.available) {
                                couponInput.classList.remove('is-invalid');
                                if (data.is_current) {
                                    couponInput.classList.remove('is-valid');
                                    feedback.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i> This is your current saved coupon code.</span>';
                                    saveBtn.disabled = true;
                                } else {
                                    couponInput.classList.add('is-valid');
                                    feedback.innerHTML = '<span class="text-success font-weight-bold"><i class="fas fa-check-circle text-success me-1"></i> ' + data.message + '</span>';
                                    saveBtn.disabled = false;
                                }
                            } else {
                                couponInput.classList.remove('is-valid');
                                couponInput.classList.add('is-invalid');
                                feedback.innerHTML = '<span class="text-danger font-weight-bold"><i class="fas fa-times-circle text-danger me-1"></i> ' + data.message + '</span>';
                                saveBtn.disabled = true;
                            }
                        })
                        .catch(err => {
                            console.error('Error checking coupon:', err);
                            feedback.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i> Could not check code availability.</span>';
                        });
                    }, 350);
                });

                saveBtn.addEventListener('click', function() {
                    const code = couponInput.value.trim();
                    if (!code || code.length < 3) return;

                    saveBtn.disabled = true;
                    saveSpinner.classList.remove('d-none');
                    saveBtnText.textContent = 'Saving...';

                    fetch("{{ route('agent.coupon.save') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ code: code })
                    })
                    .then(res => res.json())
                    .then(data => {
                        saveSpinner.classList.add('d-none');
                        saveBtnText.textContent = 'Update';

                        if (data.success) {
                            currentSavedCode = data.code;
                            couponInput.classList.remove('is-invalid');
                            couponInput.classList.add('is-valid');
                            feedback.innerHTML = '<span class="text-success font-weight-bold"><i class="fas fa-check-circle me-1"></i> ' + data.message + ' (Active: ' + data.code + ')</span>';
                            
                            if (copyBtn) copyBtn.classList.remove('d-none');
                            
                            let badge = document.getElementById('couponDiscountBadge');
                            if (!badge) {
                                const badgeContainer = document.querySelector('#agentCouponForm').previousElementSibling;
                                badge = document.createElement('span');
                                badge.id = 'couponDiscountBadge';
                                badge.className = 'badge bg-success-light text-success font-weight-bold px-2 py-1 mt-1 mt-md-0';
                                badgeContainer.appendChild(badge);
                            }
                            badge.textContent = data.discount + ' OFF';

                            if (typeof toastr !== 'undefined') {
                                toastr.success(data.message);
                            }
                        } else {
                            couponInput.classList.add('is-invalid');
                            feedback.innerHTML = '<span class="text-danger font-weight-bold"><i class="fas fa-times-circle me-1"></i> ' + (data.message || 'Error saving coupon.') + '</span>';
                            saveBtn.disabled = false;
                        }
                    })
                    .catch(err => {
                        saveSpinner.classList.add('d-none');
                        saveBtnText.textContent = 'Update';
                        saveBtn.disabled = false;
                        console.error('Error saving coupon:', err);
                        feedback.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i> An error occurred while saving. Please try again.</span>';
                    });
                });
            }
        });
    </script>
@endsection
