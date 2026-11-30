<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Accounts that booking/checkout created before this release already use the mobile number
     * as password. Flag them so the admin list shows "Mobile number" for them too.
     * Only auto-created accounts (patient_/guest_ ...@abcsheba.com) are checked.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'password_is_default')) {
            return;
        }

        $rows = DB::table('users')
            ->join('patients', 'patients.user_id', '=', 'users.id')
            ->where('users.role', 'patient')
            ->where(function ($q) {
                $q->where('users.email', 'like', 'patient\_%@abcsheba.com')
                    ->orWhere('users.email', 'like', 'guest\_%@abcsheba.com');
            })
            ->select('users.id', 'users.password', 'patients.phone')
            ->get();

        foreach ($rows as $row) {
            $digits = preg_replace('/[^0-9]/', '', (string) $row->phone);
            $candidates = array_unique(array_filter([
                $digits,
                (str_starts_with($digits, '880') && strlen($digits) === 13) ? '0' . substr($digits, 3) : null,
            ]));
            foreach ($candidates as $candidate) {
                if (Hash::check($candidate, $row->password)) {
                    DB::table('users')->where('id', $row->id)->update(['password_is_default' => true]);
                    break;
                }
            }
        }
    }

    public function down(): void
    {
        // nothing to undo: the flag column itself is dropped by the previous migration's down()
    }
};
