<?php

namespace App\Http\Controllers;

use App\Models\AccountDeletionRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * "Delete my account" page. Google Play and the App Store require apps with sign-up to let people
 * ask for their account to be deleted, both inside the app and from a public web page.
 */
class AccountDeletionController extends Controller
{
    public function show()
    {
        $pending = Auth::check()
            ? AccountDeletionRequest::where('user_id', Auth::id())->where('status', 'pending')->latest()->first()
            : null;

        return view('frontend.account-delete', compact('pending'));
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'password' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'confirm' => ['accepted'],
        ], [
            'confirm.accepted' => 'Please confirm that you understand your account will be deleted.',
        ]);

        if (!Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'The password is incorrect.'])->withInput($request->except('password'));
        }

        AccountDeletionRequest::firstOrCreate(
            ['user_id' => $user->id, 'status' => 'pending'],
            ['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'reason' => $request->input('reason')]
        );

        return redirect()->route('account.delete')
            ->with('success', 'Your request has been received. We will delete your account within 30 days and let you know.');
    }

    public function cancel(Request $request)
    {
        AccountDeletionRequest::where('user_id', $request->user()->id)->where('status', 'pending')->delete();

        return redirect()->route('account.delete')->with('success', 'Your deletion request has been cancelled.');
    }
}
