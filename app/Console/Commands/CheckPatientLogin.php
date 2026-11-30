<?php

namespace App\Console\Commands;

use App\Models\Patient;
use App\Models\User;
use App\Support\AutoAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Why can't this mobile number log in? Shows every account linked to the number, and with --fix
 * makes sure there is a patient account whose password is the mobile number.
 *
 *   php artisan patient:check-login 01954684449
 *   php artisan patient:check-login 01954684449 --fix
 */
class CheckPatientLogin extends Command
{
    protected $signature = 'patient:check-login {phone} {--fix : Make the number log in with itself as password}';

    protected $description = 'Diagnose (and optionally fix) mobile-number login for a patient';

    public function handle(): int
    {
        $phone = AutoAccount::normalizePhone($this->argument('phone'));
        if (strlen($phone) < 10) {
            $this->error('Invalid mobile number.');
            return self::FAILURE;
        }
        $last10 = substr($phone, -10);

        $profiles = Patient::with('user')
            ->where(fn ($q) => $q->where('phone', $phone)->orWhere('phone', 'like', '%' . $last10))
            ->orderBy('id')->get();

        $this->info("Mobile number: {$phone}");
        if ($profiles->isEmpty()) {
            $this->warn('No patient profile uses this number (the booking may have been saved without it).');
        }

        $rows = [];
        foreach ($profiles as $p) {
            $u = $p->user;
            $rows[] = [
                $p->id,
                $u?->id ?? '-',
                $u?->name ?? '(no user)',
                $u?->role ?? '-',
                $u?->email ?? '-',
                $p->appointments()->count(),
                $u ? (Hash::check($phone, $u->password) ? 'YES' : 'no') : '-',
            ];
        }
        if ($rows) {
            $this->table(['patient_id', 'user_id', 'name', 'role', 'email', 'appointments', 'password = mobile?'], $rows);
        }

        $patientAccounts = $profiles->filter(fn ($p) => $p->user && $p->user->role === 'patient');
        $working = $patientAccounts->first(fn ($p) => Hash::check($phone, $p->user->password));

        if ($working) {
            $this->info("OK: user #{$working->user_id} can log in with {$phone} / {$phone}.");
            if (!$this->option('fix')) {
                $this->line('If login still fails on the website, the latest AuthController.php is probably not uploaded yet.');
            }
            return self::SUCCESS;
        }

        if (!$this->option('fix')) {
            $this->warn('No patient account here uses the mobile number as password. Run again with --fix to repair.');
            return self::SUCCESS;
        }

        // --fix
        if ($patientAccounts->isNotEmpty()) {
            // Patient account exists with another password: set it back to the mobile number
            $target = AutoAccount::findPatientByPhone($phone) ?? $patientAccounts->first();
            $user = $target->user;
            $user->password = $phone;
            if (Schema::hasColumn('users', 'password_is_default')) {
                $user->password_is_default = true;
            }
            $user->save();
            $this->info("Fixed: password of user #{$user->id} ({$user->name}) is now {$phone}.");
            return self::SUCCESS;
        }

        // Only a doctor/agent/admin profile holds this number: give the patient their own account
        $name = $profiles->first()?->user?->role === 'patient' ? $profiles->first()->user->name : 'Patient ' . $phone;
        $user = AutoAccount::createPatientUser($name, $phone, null, 'patient');
        Patient::create(['user_id' => $user->id, 'phone' => $phone, 'address' => '']);
        $this->info("Fixed: created patient account user #{$user->id}. Login: {$phone} / {$phone}.");
        if ($profiles->isNotEmpty()) {
            $this->warn('Older appointments with this number belong to a non-patient account (listed above) and were not moved.');
        }
        return self::SUCCESS;
    }
}
