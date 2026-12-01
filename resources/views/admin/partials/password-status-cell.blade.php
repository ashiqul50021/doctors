{{--
    Password column for patient / buyer lists. $user = App\Models\User (may be null).
    Passwords are stored hashed, so they are never shown. "Default" means the password was set
    automatically (12345678, or the mobile number on older accounts); otherwise the user chose their own.
--}}
@if($user)
    @if($user->password_is_default)
        <span class="badge bg-info text-dark" title="Automatic password: 12345678 (older accounts: mobile number)">Default</span>
    @else
        <span class="badge bg-secondary" title="The user set their own password">Own password</span>
    @endif
    <form action="{{ route('admin.users.reset-password-to-phone', $user->id) }}" method="POST" class="d-inline ms-1"
          onsubmit="return confirm(@js('Reset password of ' . $user->name . ' to 12345678?'));">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2" title="Set password to 12345678">
            <i class="fas fa-key"></i> Reset to 12345678
        </button>
    </form>
@else
    <span class="text-muted">-</span>
@endif
