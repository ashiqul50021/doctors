@php($buyerProfile = $user->buyerProfile)
<div class="card buyer-sidebar mb-4">
    <div class="card-body text-center">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white mb-2"
              style="width:64px;height:64px;background:#2958B7;font-size:26px;">
            <i class="fas fa-shopping-bag"></i>
        </span>
        <h5 class="mb-1">{{ $user->name }}</h5>
        <div class="text-muted small">Buyer</div>
        @if($buyerProfile && $buyerProfile->phone)
            <div class="small mt-1"><i class="fas fa-phone-alt me-1 text-primary"></i>{{ $buyerProfile->phone }}</div>
        @endif
    </div>
    <div class="list-group list-group-flush">
        <a href="{{ route('buyer.orders') }}" class="list-group-item list-group-item-action {{ request()->routeIs('buyer.orders') ? 'active' : '' }}">
            <i class="fas fa-box me-2"></i> My Orders
        </a>
        <a href="{{ route('ecommerce.products') }}" class="list-group-item list-group-item-action">
            <i class="fas fa-store me-2"></i> Shop
        </a>
        <a href="{{ route('buyer.change.password') }}" class="list-group-item list-group-item-action {{ request()->routeIs('buyer.change.password') ? 'active' : '' }}">
            <i class="fas fa-lock me-2"></i> Change Password
        </a>
        <form action="{{ route('logout') }}" method="POST" class="m-0">
            @csrf
            <button type="submit" class="list-group-item list-group-item-action text-danger border-0 w-100 text-start">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </button>
        </form>
    </div>
</div>
