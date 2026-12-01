@extends('layouts.admin')

@section('title', 'Buyers - Admin')

@section('content')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h3 class="page-title">Buyers</h3>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Buyers</li>
            </ul>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="datatable table table-hover table-center mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>Orders</th>
                                <th class="text-end">Total</th>
                                <th>Last Order</th>
                                <th>Joined</th>
                                <th>Password</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($buyers as $buyer)
                            <tr>
                                <td><strong>{{ $buyer->user->name ?? 'N/A' }}</strong></td>
                                <td>{{ $buyer->user->email ?? 'N/A' }}</td>
                                <td>{{ $buyer->phone }}</td>
                                <td>{{ $buyer->address ?: '-' }}</td>
                                @php($stat = ($orderStats ?? collect())->get($buyer->user_id))
                                <td>{{ $stat->orders_count ?? 0 }}</td>
                                <td class="text-end">৳{{ number_format((float) ($stat->orders_total ?? 0), 2) }}</td>
                                <td>{{ !empty($stat->last_order_at) ? \Carbon\Carbon::parse($stat->last_order_at)->format('d/m/Y') : '-' }}</td>
                                <td>{{ $buyer->created_at->format('d/m/Y') }}</td>
                                <td class="text-nowrap">@include('admin.partials.password-status-cell', ['user' => $buyer->user])</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">No buyers found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
