{{-- One health package card. Expects $package (model or object). --}}
<div class="health-package-card {{ $package->is_featured ? 'featured' : '' }}">
    @if($package->is_featured)
        <div class="featured-ribbon">Most Popular</div>
    @endif
    <div class="package-icon">
        <i class="{{ $package->icon }}"></i>
    </div>
    <div class="package-badge">{{ $package->badge_label }}</div>
    <h4 class="package-title">{{ $package->title }}</h4>
    <p class="package-tests"><i class="fas fa-vial"></i> {{ $package->test_count }}+ Tests Included</p>
    @if(is_array($package->features) && count($package->features) > 0)
    <ul class="package-features">
        @foreach($package->features as $feature)
            <li><i class="fas fa-check"></i> {{ $feature }}</li>
        @endforeach
    </ul>
    @endif
    <div class="package-price">
        <span class="price">৳{{ number_format($package->price, 0) }}</span>
        <span class="period">{{ $package->price_label }}</span>
    </div>
    <a href="{{ $package->link ?: (isset($package->id) ? route('health-packages.book', $package->id) : route('ecommerce.products')) }}" class="btn-package">
        Book Now <i class="fas fa-arrow-right"></i>
    </a>
</div>
