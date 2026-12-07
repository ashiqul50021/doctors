<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountDeletionRequest;
use Illuminate\Http\Request;

/** Admin list of account deletion requests, processed by hand. */
class AccountDeletionRequestController extends Controller
{
    public function index()
    {
        $requests = AccountDeletionRequest::latest()->paginate(25);
        $pendingCount = AccountDeletionRequest::where('status', 'pending')->count();

        return view('admin.account-deletion-requests.index', compact('requests', 'pendingCount'));
    }

    public function update(Request $request, AccountDeletionRequest $deletionRequest)
    {
        $data = $request->validate([
            'status' => ['required', 'in:completed,rejected'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $deletionRequest->update($data + ['processed_at' => now()]);

        return back()->with('success', 'Request marked as ' . $data['status'] . '.');
    }
}
