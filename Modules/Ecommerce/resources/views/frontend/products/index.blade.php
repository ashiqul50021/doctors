@extends('layouts.app')

@section('title', 'Products - abcsheba.com')

@section('content')
<div class="content product-page-wrap">
    <div class="container">
        <div class="product-page-head mb-4">
            <div>
                <p class="page-kicker mb-1">Online Pharmacy</p>
                <h2 class="mb-0">Find the right health products faster</h2>
            </div>
            <div class="head-count">
                <span>{{ $products->total() }}</span> items found
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-12 col-lg-4 col-xl-3">
                <div class="filter-panel card border-0">
                    <div class="card-header border-0 d-none d-lg-block">
                        <h4 class="mb-0">Filter Products</h4>
                    </div>
                    <div class="card-body">
                        <form id="productFilterForm" action="{{ route('ecommerce.products') }}" method="GET">
                            <div class="filter-widget mb-4">
                                <label class="filter-label">Search</label>
                                <input type="text" id="productSearchInput" name="search" class="form-control"
                                    placeholder="Type product name..." value="{{ request('search') }}">
                                <small class="filter-help-text d-none d-lg-block">Search applies automatically while typing.</small>
                            </div>

                            {{-- Mobile: categories fold away so the products show on the first screen. --}}
                            <button type="button" class="btn filter-toggle d-lg-none w-100" data-bs-toggle="collapse"
                                data-bs-target="#productFilterMore" aria-expanded="false" aria-controls="productFilterMore">
                                <span><i class="fas fa-sliders-h me-2"></i>Categories</span>
                                <span class="filter-toggle-value">
                                    {{ $selectedCategory->name ?? 'All' }} <i class="fas fa-chevron-down ms-1"></i>
                                </span>
                            </button>

                            <div class="collapse d-lg-block" id="productFilterMore">
                            <div class="filter-widget mb-4 mt-3 mt-lg-0">
                                <label class="filter-label d-none d-lg-block">Categories</label>
                                <div class="category-list">
                                    <label class="category-item">
                                        <input type="radio" name="category" value=""
                                            {{ request('category') ? '' : 'checked' }}>
                                        <span>All Categories</span>
                                    </label>
                                    @foreach($categories as $category)
                                        @if($category->children->isNotEmpty())
                                            <div class="category-group mb-2">
                                                <label class="category-item parent-category">
                                                    <input type="radio" name="category" value="{{ $category->id }}"
                                                        {{ (string) request('category') === (string) $category->id ? 'checked' : '' }}>
                                                    <span class="fw-bold">{{ $category->name }}</span>
                                                </label>
                                                <div class="subcategory-list">
                                                    @foreach($category->children as $child)
                                                        @if($child->children->isNotEmpty())
                                                            <div class="subcategory-group mb-2">
                                                                <label class="category-item subcategory-item fw-bold">
                                                                    <input type="radio" name="category" value="{{ $child->id }}"
                                                                        {{ (string) request('category') === (string) $child->id ? 'checked' : '' }}>
                                                                    <span>{{ $child->name }}</span>
                                                                </label>
                                                                <div class="sub-subcategory-list">
                                                                    @foreach($child->children as $grandchild)
                                                                        <label class="category-item sub-subcategory-item">
                                                                            <input type="radio" name="category" value="{{ $grandchild->id }}"
                                                                                {{ (string) request('category') === (string) $grandchild->id ? 'checked' : '' }}>
                                                                            <span>{{ $grandchild->name }}</span>
                                                                        </label>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @else
                                                            <label class="category-item subcategory-item">
                                                                <input type="radio" name="category" value="{{ $child->id }}"
                                                                    {{ (string) request('category') === (string) $child->id ? 'checked' : '' }}>
                                                                <span>{{ $child->name }}</span>
                                                            </label>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <label class="category-item">
                                                <input type="radio" name="category" value="{{ $category->id }}"
                                                    {{ (string) request('category') === (string) $category->id ? 'checked' : '' }}>
                                                <span>{{ $category->name }}</span>
                                            </label>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            <div class="filter-auto-note mb-3 d-none d-lg-block">
                                Filters update automatically. Use reset to clear all filters.
                            </div>

                            <div class="d-grid">
                                <a href="{{ route('ecommerce.products') }}" class="btn btn-clear">Reset</a>
                            </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-12 col-lg-8 col-xl-9">
                @if(session('success'))
                    <div class="alert alert-success shadow-sm border-0">{{ session('success') }}</div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger shadow-sm border-0">{{ session('error') }}</div>
                @endif

                @if(isset($errors) && $errors->any())
                    <div class="alert alert-danger shadow-sm border-0">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(request('search') || $selectedCategory)
                    <div class="active-filters mb-3">
                        @if(request('search'))
                            <span class="chip">Search: {{ request('search') }}</span>
                        @endif
                        @if($selectedCategory)
                            <span class="chip">Category: {{ $selectedCategory->name }}</span>
                        @endif
                    </div>
                @endif

                <div class="row" id="catalogProductsGrid">
                    @forelse($products as $product)
                        @php
                            $availableStock = $product->availableStock();
                            $hasVariants = $product->hasActiveVariants();
                            $displayPrice = $product->effectivePrice();
                            $displayRegularPrice = $product->effectiveRegularPrice();
                            $productReviewCount = (int) ($product->reviews_count ?? 0);
                            $productRating = $productReviewCount > 0 ? (float) ($product->rating ?? 0) : 0;
                        @endphp
                        <div class="col-lg-4 col-md-6 col-sm-6 col-6 mb-3 mb-md-4 product-grid-item">
                            <div class="product-card-modern">
                                <div class="stock-badge {{ $availableStock > 0 ? 'in-stock' : 'out-of-stock' }}">
                                    {{ $availableStock > 0 ? 'IN STOCK' : 'OUT OF STOCK' }}
                                </div>

                                <div class="product-image-container">
                                    <a href="{{ route('ecommerce.products.show', $product->id) }}" class="product-image-link">
                                        @php
                                            $image = $product->image;
                                            if (!$image && !empty($product->gallery) && is_array($product->gallery)) {
                                                $image = $product->gallery[0] ?? null;
                                            }
                                        @endphp
                                        <img src="{{ $image ? asset($image) : asset('assets/img/products/default-product.png') }}"
                                            class="product-main-img" alt="{{ $product->name ?? 'Health Product' }}" title="{{ $product->name ?? 'Health Product' }}">
                                    </a>
                                </div>

                                <div class="product-details">
                                    <div class="product-rating">
                                        <i class="fas fa-star"></i>
                                        <span class="rating-value">{{ number_format($productRating, 1) }}</span>
                                        <span class="review-count">({{ $productReviewCount }})</span>
                                    </div>

                                    <div class="product-brand">{{ $product->category->name ?? 'Medicine' }}</div>

                                    <h4 class="product-name">
                                        <a href="{{ route('ecommerce.products.show', $product->id) }}">{{ $product->name }}</a>
                                    </h4>

                                    <!-- Agent Commission Info -->
                                    @if(auth()->check() && auth()->user()->role === 'agent' && ($product->agent_commission_value || $product->coupon_commission_value))
                                        <div style="margin-bottom: 8px; padding: 6px 8px; background: #f0f9ff; border-radius: 4px; border-left: 3px solid #0ea5e9;">
                                            <small class="text-muted fw-bold d-block mb-1"><i class="fas fa-commission text-success" style="font-size: 11px;"></i> Commission</small>
                                            @if($product->agent_commission_value)
                                                @if($product->agent_commission_type === 'fixed')
                                                    <span class="badge bg-success" style="font-size: 10px;">৳{{ number_format($product->agent_commission_value, 2) }}/unit</span>
                                                @else
                                                    <span class="badge bg-success" style="font-size: 10px;">{{ $product->agent_commission_value }}%</span>
                                                @endif
                                            @endif
                                            @if($product->coupon_commission_value)
                                                <span style="display: block; margin-top: 3px; font-size: 10px; color: #ffc107; font-weight: bold;">
                                                    @if($product->coupon_commission_type === 'fixed')
                                                        Coupon: ৳{{ number_format($product->coupon_commission_value, 2) }}/unit
                                                    @else
                                                        Coupon: {{ $product->coupon_commission_value }}%
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="product-footer">
                                        <div class="product-price-tag">
                                            @if($hasVariants)
                                                <span class="d-block text-muted small mb-1">From</span>
                                            @endif

                                            <div class="price-display">
                                                @if($displayPrice < $displayRegularPrice)
                                                    <small class="price-label">Now</small>
                                                @endif
                                                <span class="price-current">৳{{ number_format($displayPrice, 0) }}</span>
                                            </div>

                                            @if($displayPrice < $displayRegularPrice)
                                                <div class="price-original-wrapper">
                                                    <small class="price-label">Was</small>
                                                    <span class="price-original">৳{{ number_format($displayRegularPrice, 0) }}</span>
                                                </div>
                                            @endif
                                        </div>

                                        @if($hasVariants)
                                            <a href="{{ route('ecommerce.products.show', $product->id) }}" class="btn-buy-modern btn-link-modern">
                                                Select Options
                                            </a>
                                        @else
                                            <form action="{{ route('ecommerce.cart.add') }}" method="POST" class="product-actions-form">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                                <input type="hidden" name="quantity" value="1">
                                                <div class="btn-group-modern">
                                                    <button type="submit" class="btn-cart-modern" title="Add to Cart" {{ $availableStock < 1 ? 'disabled' : '' }}>
                                                        <i class="fas fa-shopping-cart"></i>
                                                        <span class="btn-text">Add</span>
                                                    </button>
                                                    <button type="submit" name="buy_now" value="1" class="btn-buy-modern" {{ $availableStock < 1 ? 'disabled' : '' }}>
                                                        Buy Now
                                                    </button>
                                                </div>
                                            </form>
                                        @endif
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

                <div class="load-more text-center mt-3">
                    {{ $products->withQueryString()->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
@include('ecommerce::components.skeletons.styles')
<style>
    .product-page-wrap {
        background: radial-gradient(circle at top right, #eaf4ff 0%, #f7fbff 45%, #ffffff 100%);
    }

    .product-page-head {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        color: #0f172a;
        padding: 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
    }

    .page-kicker {
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #475569;
        font-size: 12px;
    }

    .head-count {
        background: #f8fafc;
        border: 1px solid #dbe2ea;
        padding: 10px 14px;
        border-radius: 12px;
        font-weight: 500;
        color: #0f172a;
    }

    .head-count span {
        font-weight: 700;
        font-size: 20px;
        margin-right: 4px;
    }

    .filter-panel {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        position: sticky;
        top: 90px;
    }

    .filter-panel .card-header {
        background: #fff;
        color: #0f172a;
        border-bottom: 1px solid #e2e8f0 !important;
        border-radius: 16px 16px 0 0;
        padding: 16px 18px;
    }

    .filter-label {
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 10px;
    }

    .filter-panel .form-control {
        background: #fff;
        border: 1px solid #dbe2ea;
    }

    .filter-panel .form-control:focus {
        border-color: #93c5fd;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
    }

    .filter-help-text {
        display: block;
        margin-top: 8px;
        color: #64748b;
        font-size: 12px;
    }

    .category-list {
        max-height: none;
        overflow: visible;
        padding-right: 0;
    }

    @media (max-height: 1200px) {
        .category-list {
            max-height: 400px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 4px;
        }
    }

    .category-item {
        display: flex;
        align-items: center;
        gap: 10px;
        border: 1px solid #dbe2ea;
        background: #fff;
        border-radius: 10px;
        padding: 10px 12px;
        margin-bottom: 10px;
        cursor: pointer;
        transition: all .2s ease;
    }

    .category-item:hover {
        border-color: #93c5fd;
        background: #fff;
    }

    .category-group {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px;
        margin-bottom: 10px;
        transition: all 0.2s ease;
    }

    .category-group:hover {
        border-color: #cbd5e1;
    }

    .category-item.parent-category {
        border: none !important;
        background: transparent !important;
        padding: 4px 6px !important;
        margin-bottom: 6px !important;
        font-weight: 700;
        color: #0f172a;
    }

    .subcategory-list {
        border-left: 2px solid #e2e8f0;
        margin-left: 10px;
        padding-left: 10px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .subcategory-item {
        border: 1px solid #e2e8f0 !important;
        background: #fff !important;
        border-radius: 8px !important;
        padding: 8px 10px !important;
        margin-bottom: 0 !important;
        font-size: 13px !important;
        color: #475569;
        font-weight: 500;
    }

    .subcategory-item:hover {
        border-color: #3b82f6 !important;
        color: #2563eb !important;
        transform: translateX(2px);
    }

    .sub-subcategory-list {
        border-left: 2px dashed #cbd5e1;
        margin-left: 12px;
        padding-left: 8px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        margin-top: 4px;
    }

    .sub-subcategory-item {
        border: 1px solid #f1f5f9 !important;
        background: #f8fafc !important;
        border-radius: 6px !important;
        padding: 6px 8px !important;
        margin-bottom: 0 !important;
        font-size: 12px !important;
        color: #64748b;
        font-weight: 500;
    }

    .sub-subcategory-item:hover {
        border-color: #3b82f6 !important;
        color: #2563eb !important;
        transform: translateX(2px);
    }

    .btn-filter {
        background: linear-gradient(120deg, #2563eb, #3b82f6);
        border: 0;
        color: #fff;
        border-radius: 10px;
        padding: 10px 14px;
        font-weight: 600;
    }

    .btn-clear {
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        color: #1e293b;
        padding: 10px 14px;
        font-weight: 600;
        background: #fff;
    }

    .filter-auto-note {
        border-radius: 10px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 13px;
        font-weight: 500;
        padding: 10px 12px;
    }

    #productFilterForm.is-filtering {
        opacity: 0.72;
        transition: opacity .2s ease;
    }

    .active-filters {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .chip {
        background: #e2e8f0;
        color: #0f172a;
        border-radius: 999px;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 600;
    }

    .product-grid-item {
        padding: 0 10px;
    }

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
        top: 15px;
        left: 15px;
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 10px;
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
        height: 180px;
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
        padding: 16px;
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
        padding: 16px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .product-rating {
        display: flex;
        align-items: center;
        gap: 4px;
        margin-bottom: 8px;
        font-size: 13px;
    }

    .product-rating i {
        color: #ffc107;
        font-size: 12px;
    }

    .product-rating .rating-value {
        font-weight: 600;
        color: #333;
    }

    .product-rating .review-count {
        color: #999;
        font-size: 12px;
    }

    .product-brand {
        font-size: 11px;
        color: #1D4ED8;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }

    .product-name {
        font-size: 14px;
        font-weight: 600;
        line-height: 1.4;
        margin-bottom: 12px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 40px;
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
    }

    .price-current {
        font-size: 18px;
        font-weight: 700;
        color: #272b41;
    }

    .price-display {
        display: flex;
        align-items: baseline;
        gap: 6px;
        margin-bottom: 2px;
    }

    .price-label {
        font-size: 10px;
        color: #666;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .price-current {
        font-size: 18px;
        font-weight: 700;
        color: #1D4ED8;
    }

    .price-original-wrapper {
        display: flex;
        align-items: center;
        gap: 5px;
        margin-bottom: 8px;
    }

    .price-original {
        font-size: 12px;
        color: #999;
        text-decoration: line-through;
    }

    .product-actions-form {
        display: flex;
    }

    .btn-group-modern {
        display: flex;
        gap: 6px;
    }

    .btn-cart-modern {
        min-width: 60px;
        height: 38px;
        padding: 0 10px;
        border-radius: 8px;
        border: 2px solid #1D4ED8;
        background: transparent;
        color: #1D4ED8;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.2s;
        font-size: 12px;
        font-weight: 600;
    }

    .btn-cart-modern .btn-text {
        display: none;
    }

    @media (min-width: 768px) {
        .btn-cart-modern .btn-text {
            display: inline;
        }
    }

    .btn-cart-modern:hover {
        background: #1D4ED8;
        color: #fff;
    }

    .btn-buy-modern {
        padding: 0 20px;
        height: 38px;
        border-radius: 8px;
        border: none;
        background: linear-gradient(135deg, #1D4ED8 0%, #60A5FA 100%);
        color: #fff;
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
        transition: all 0.2s;
    }

    /* Two cards per row on phones: price above, buttons on their own full-width row */
    @media (max-width: 575.98px) {
        .product-footer {
            flex-direction: column;
            align-items: stretch;
            gap: 8px;
        }

        .product-actions-form,
        .product-footer > .btn-link-modern {
            width: 100%;
        }

        .btn-group-modern {
            width: 100%;
        }

        .btn-cart-modern {
            min-width: 42px;
            flex: 0 0 42px;
            padding: 0;
        }

        .btn-group-modern .btn-buy-modern {
            flex: 1;
            padding: 0 8px;
        }

        .product-footer > .btn-link-modern {
            display: flex;
            align-items: center;
            justify-content: center;
        }
    }

    .btn-buy-modern:hover {
        background: linear-gradient(135deg, #1E40AF 0%, #3B82F6 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0, 102, 255, 0.3);
    }

    .btn-link-modern {
        width: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }

    .empty-state {
        border: 1px dashed #cbd5e1;
        background: #f8fafc;
        border-radius: 16px;
        padding: 42px 18px;
    }

    .filter-toggle {
        display: flex;
        align-items: center;
        justify-content: space-between;
        border: 1px solid #dbe2ea;
        border-radius: 10px;
        background: #f8fafc;
        color: #1e293b;
        font-weight: 600;
        padding: 10px 14px;
        margin-top: 12px;
    }

    .filter-toggle-value {
        color: #2563eb;
        font-weight: 500;
        max-width: 55%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .filter-toggle[aria-expanded="true"] .fa-chevron-down {
        transform: rotate(180deg);
    }

    @media (max-width: 991px) {
        .product-page-head {
            flex-direction: row;
            align-items: center;
            padding: 14px 16px !important;
            margin-bottom: 14px !important;
        }

        .product-page-head h2 {
            font-size: 18px;
        }

        .product-page-head .page-kicker {
            font-size: 10px;
        }

        .head-count {
            flex-shrink: 0;
            padding: 6px 10px;
            font-size: 12px;
        }

        .head-count span {
            font-size: 16px;
        }

        .filter-panel {
            position: static;
        }

        .filter-panel .card-body {
            padding: 14px;
        }

        .filter-panel .filter-widget:first-child {
            margin-bottom: 0 !important;
        }

        /* No scroll-inside-scroll on phones: the folded list grows with the page */
        .category-list {
            max-height: none !important;
            overflow: visible !important;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('productFilterForm');

        if (!form) {
            return;
        }

        const searchInput = document.getElementById('productSearchInput');
        const categoryInputs = form.querySelectorAll('input[name="category"]');
        let searchTimer = null;

        function buildFilterUrl() {
            const url = new URL(form.action, window.location.origin);
            const formData = new FormData(form);
            const search = (formData.get('search') || '').toString().trim();
            const category = (formData.get('category') || '').toString().trim();

            if (search) {
                url.searchParams.set('search', search);
            }

            if (category) {
                url.searchParams.set('category', category);
            }

            return url;
        }

        function getCurrentUrl() {
            const url = new URL(window.location.href);
            const normalizedUrl = new URL(url.pathname, window.location.origin);
            const search = (url.searchParams.get('search') || '').trim();
            const category = (url.searchParams.get('category') || '').trim();

            if (search) {
                normalizedUrl.searchParams.set('search', search);
            }

            if (category) {
                normalizedUrl.searchParams.set('category', category);
            }

            return normalizedUrl;
        }

        function showCatalogSkeletons(count = 6) {
            const grid = document.getElementById('catalogProductsGrid');
            if (!grid) return;
            let skeletonHtml = '';
            for (let i = 0; i < count; i++) {
                skeletonHtml += `
                    <div class="col-lg-4 col-md-6 col-sm-6 col-6 mb-3 mb-md-4 product-skeleton-item">
                        <div class="product-card-skeleton">
                            <div class="skeleton-img-wrap">
                                <div class="skeleton-badge skeleton-shimmer"></div>
                            </div>
                            <div class="skeleton-details">
                                <div class="skeleton-rating-row">
                                    <div class="skeleton-rating-stars skeleton-shimmer"></div>
                                    <div class="skeleton-rating-text skeleton-shimmer"></div>
                                </div>
                                <div class="skeleton-brand skeleton-shimmer"></div>
                                <div class="skeleton-title-1 skeleton-shimmer"></div>
                                <div class="skeleton-title-2 skeleton-shimmer"></div>
                                <div class="skeleton-footer">
                                    <div class="skeleton-price-block">
                                        <div class="skeleton-price-main skeleton-shimmer"></div>
                                        <div class="skeleton-price-sub skeleton-shimmer"></div>
                                    </div>
                                    <div class="skeleton-btn-group">
                                        <div class="skeleton-btn-cart skeleton-shimmer"></div>
                                        <div class="skeleton-btn-buy skeleton-shimmer"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }
            grid.innerHTML = skeletonHtml;
        }

        function submitFilters() {
            const nextUrl = buildFilterUrl();
            const currentUrl = getCurrentUrl();

            if (nextUrl.toString() === currentUrl.toString()) {
                return;
            }

            form.classList.add('is-filtering');
            showCatalogSkeletons(6);
            window.location.assign(nextUrl.toString());
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(submitFilters, 350);
            });

            searchInput.addEventListener('keydown', function (event) {
                if (event.key !== 'Enter') {
                    return;
                }

                event.preventDefault();
                window.clearTimeout(searchTimer);
                submitFilters();
            });
        }

        categoryInputs.forEach(function (input) {
            input.addEventListener('change', function () {
                window.clearTimeout(searchTimer);
                submitFilters();
            });
        });
    });
</script>
@endpush
