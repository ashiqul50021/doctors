<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Modules\Doctors\Models\Doctor;

/**
 * LOCAL TESTING ONLY — never run on the live server.
 *
 * Creates a test patient and an online appointment for today with the first approved doctor,
 * and marks it as "called" so the patient can join the video room straight away.
 *
 *   php artisan db:seed --class=VideoCallTestSeeder
 *
 * Test login:  videotest.patient@example.test  /  VideoTest#2026
 */
class VideoCallTestSeeder extends Seeder
{
    public const EMAIL = 'videotest.patient@example.test';
    public const PASSWORD = 'VideoTest#2026';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('VideoCallTestSeeder is for local testing only.');
            return;
        }

        $user = User::updateOrCreate(
            ['email' => self::EMAIL],
            ['name' => 'Video Test Patient', 'password' => Hash::make(self::PASSWORD), 'role' => 'patient']
        );
        $patient = Patient::firstOrCreate(['user_id' => $user->id], ['phone' => '01900000999']);

        $doctor = Doctor::where('status', 'approved')->whereNotNull('user_id')->orderBy('id')->firstOrFail();

        $appointment = Appointment::create([
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => now()->toDateString(),
            'appointment_time' => now()->format('H:i:00'),
            'type' => 'online',
            'status' => 'confirmed',
            'fee' => 0,
            'payment_method' => 'bkash',
            'payment_status' => 'pending',
            'token_number' => 'ONL-TEST',
            'reason' => 'Video call test',
        ]);

        // the doctor has "called" this patient
        Cache::put("doctor_{$doctor->id}_online_serving_appt_id", (string) $appointment->id, now()->endOfDay());

        $this->command?->info("appointment {$appointment->id} doctor_user {$doctor->user_id}");
    }
}
