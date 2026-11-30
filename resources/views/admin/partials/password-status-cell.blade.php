{{--
    Password column for patient / buyer lists. $user = App\Models\User (may be null).
    Passwords are stored hashed, so they are never shown. "Mobile number" means the password is
    still the default (the user's mobile number); otherwise the user chose their own password.
--}}
@if($user)
    @if($user->password_is_default)
        <span class="badge bg-info text-dark" title="Password is the user's mobile number">Mobile number</span>
    @else
        <span class="badge bg-secondary" title="The user set their own password">Own password</span>
    @endif
    <form action="{{ route('admin.users.reset-password-to-phone', $user->id) }}" method="POST" class="d-inline ms-1"
          onsubmit="return confirm('Reset {{ addslashes($user->name) }}\'s password to their mobile number?');">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2" title="Set password back to the mobile number">
            <i class="fas fa-key"></i> Reset to mobile
        </button>
    </form>
@else
    <span class="text-muted">-</span>
@endif
