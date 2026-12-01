@extends('layouts.app')

@section('title', 'My Orders - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('content')
<div class="content">
    <div class="container">
        <div class="row">
            <div class="col-md-5 col-lg-4 col-xl-3">
                @include('frontend.buyer.sidebar')
            </div>

            <div class="col-md-7 col-lg-8 col-xl-9">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="card">
                    <div class="card-header bg-white">
                        <h4 class="card-title mb-0"><i class="fas fa-box me-2 text-primary"></i>My Orders</h4>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-center mb-0">
                                <thead>
                                    <tr>
                                        <th>Order No.</th>
                                        <th>Date</th>
                                        <th>Products</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($orders as $order)
                                        @php
                                            $orderStatusClass = [
                                                'pending' => 'bg-warning-light',
                                                'processing' => 'bg-info-light',
                                                'shipped' => 'bg-primary-light',
                                                'delivered' => 'bg-success-light',
                                                'cancelled' => 'bg-danger-light',
                                            ][$order->status] ?? 'bg-info-light';
                                        @endphp
                                        <tr>
                                            <td>#{{ $order->order_number }}</td>
                                            <td>{{ optional($order->created_at)->format('d/m/Y') }}</td>
                                            <td>
                                                @foreach($order->items as $item)
                                                    <div>{{ optional($item->product)->name ?? ($item->product_name ?? 'Product') }} &times; {{ $item->quantity }}</div>
                                                @endforeach
                                            </td>
                                            <td>৳{{ number_format((float) $order->total, 2) }}</td>
                                            <td><span class="badge rounded-pill {{ $orderStatusClass }}">{{ ucfirst($order->status) }}</span></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-4">
                                                No orders yet. <a href="{{ route('ecommerce.products') }}">Shop now</a>
                                            </td>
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
@endsection
