@extends('layouts.admin')

@section('title', 'Account Deletion Requests - Admin')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Account Deletion Requests</h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Account Deletion Requests</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="alert alert-info">
        {{ $pendingCount }} pending. Users are promised processing within <strong>30 days</strong>.
        Delete or anonymise the account by hand (keep records the law requires), then mark the request completed.
    </div>

    <div class="card card-table">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-center mb-0">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Reason</th>
                            <th>Requested</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $req)
                            <tr>
                                <td>
                                    <strong>{{ $req->name }}</strong>
                                    <div class="small text-muted">{{ $req->email }} · #{{ $req->user_id ?? 'deleted' }}</div>
                                </td>
                                <td>{{ ucfirst($req->role ?? '-') }}</td>
                                <td class="small" style="max-width: 280px; white-space: normal;">{{ $req->reason ?: '—' }}</td>
                                <td class="text-nowrap">{{ $req->created_at->format('d/m/Y') }}</td>
                                <td>
                                    @php $cls = ['pending' => 'bg-warning-light', 'completed' => 'bg-success-light', 'rejected' => 'bg-danger-light'][$req->status] ?? 'bg-info-light'; @endphp
                                    <span class="badge badge-pill {{ $cls }}">{{ ucfirst($req->status) }}</span>
                                    @if($req->admin_note)
                                        <div class="small text-muted">{{ $req->admin_note }}</div>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if($req->status === 'pending')
                                        <form action="{{ route('admin.account-deletion-requests.update', $req) }}" method="POST" class="d-inline-block"
                                            onsubmit="return confirm('Mark this request as completed? Make sure the account has been deleted first.');">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="completed">
                                            <button type="submit" class="btn btn-sm bg-success-light">Mark completed</button>
                                        </form>
                                        <form action="{{ route('admin.account-deletion-requests.update', $req) }}" method="POST" class="d-inline-block"
                                            onsubmit="var n = prompt('Reason for rejecting (shown to staff only):'); if (n === null) return false; this.admin_note.value = n; return true;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="rejected">
                                            <input type="hidden" name="admin_note" value="">
                                            <button type="submit" class="btn btn-sm bg-danger-light">Reject</button>
                                        </form>
                                    @else
                                        <span class="small text-muted">{{ optional($req->processed_at)->format('d/m/Y') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted p-4">No deletion requests.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $requests->links() }}</div>
        </div>
    </div>
@endsection
