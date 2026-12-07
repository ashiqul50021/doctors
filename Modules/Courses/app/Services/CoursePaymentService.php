<?php

namespace Modules\Courses\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Agents\Models\Agent;
use Modules\Agents\Models\AgentTransaction;
use Modules\Courses\Models\Enrollment;

/**
 * SSLCommerz payments for course enrollments.
 *
 * tran_id format: "CRS-{enrollmentId}-{random}". A fresh tran_id is issued on every
 * payment attempt and stored on the enrollment, so a callback can only settle the
 * attempt it belongs to.
 */
class CoursePaymentService
{
    public const TRAN_PREFIX = 'CRS-';

    public static function isCourseTran(?string $tranId): bool
    {
        return $tranId !== null && str_starts_with($tranId, self::TRAN_PREFIX);
    }

    /**
     * Start a gateway session. Returns the gateway URL, or null on failure.
     */
    public function initiate(Enrollment $enrollment): ?string
    {
        $tranId = self::TRAN_PREFIX . $enrollment->id . '-' . Str::upper(Str::random(8));

        // Remember every attempt with the amount it charges: the student may finish paying in an
        // older tab, after a newer attempt has already replaced payment_tran_id.
        $attempts = (array) ($enrollment->payment_attempts ?? []);
        $attempts[$tranId] = number_format((float) $enrollment->amount, 2, '.', '');

        $enrollment->update([
            'payment_tran_id' => $tranId,
            'payment_attempts' => $attempts,
            'payment_status' => 'pending',
        ]);

        $user = $enrollment->user;
        $course = $enrollment->course;
        [$storeId, $storePassword, $isTestMode] = $this->credentials();

        $postData = [
            'store_id' => $storeId,
            'store_passwd' => $storePassword,
            'total_amount' => number_format((float) $enrollment->amount, 2, '.', ''),
            'currency' => 'BDT',
            'tran_id' => $tranId,
            'success_url' => route('courses.payment.callback', 'success'),
            'fail_url' => route('courses.payment.callback', 'fail'),
            'cancel_url' => route('courses.payment.callback', 'cancel'),
            'ipn_url' => url('/sslcommerz/ipn'),

            'cus_name' => $user->name,
            'cus_email' => $user->email,
            'cus_add1' => 'Dhaka',
            'cus_city' => 'Dhaka',
            'cus_postcode' => '1000',
            'cus_country' => 'Bangladesh',
            'cus_phone' => $user->phone ?? '01700000000',

            'shipping_method' => 'NO',
            'product_name' => Str::limit($course->title, 250, ''),
            'product_category' => 'Online Course',
            'product_profile' => 'non-physical-goods',
        ];

        $apiUrl = $isTestMode
            ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php';

        try {
            $response = Http::asForm()->timeout(30)->post($apiUrl, $postData)->json();
        } catch (\Throwable $e) {
            Log::error('SSLCommerz course payment init failed: ' . $e->getMessage());
            return null;
        }

        if (empty($response['GatewayPageURL'])) {
            Log::warning('SSLCommerz course payment init rejected for enrollment ' . $enrollment->id, ['response' => $response]);
            return null;
        }

        return $response['GatewayPageURL'];
    }

    public function findByTran(?string $tranId): ?Enrollment
    {
        if (!self::isCourseTran($tranId)) {
            return null;
        }

        $enrollment = Enrollment::where('payment_tran_id', $tranId)->first();
        if ($enrollment) {
            return $enrollment;
        }

        // An earlier attempt: CRS-{enrollmentId}-{random}, recorded in payment_attempts.
        if (preg_match('/^' . preg_quote(self::TRAN_PREFIX, '/') . '(\d+)-/', $tranId, $m)) {
            $enrollment = Enrollment::find((int) $m[1]);
            if ($enrollment && $this->attemptAmount($enrollment, $tranId) !== null) {
                return $enrollment;
            }
        }

        return null;
    }

    /** The amount a given attempt charged, or null if the tran_id is not one of this enrollment's attempts. */
    private function attemptAmount(Enrollment $enrollment, string $tranId): ?string
    {
        $attempts = (array) ($enrollment->payment_attempts ?? []);
        if (array_key_exists($tranId, $attempts)) {
            return (string) $attempts[$tranId];
        }

        // Rows created before attempts were recorded only know their latest tran_id.
        return $enrollment->payment_tran_id === $tranId
            ? number_format((float) $enrollment->amount, 2, '.', '')
            : null;
    }

    /**
     * Verify val_id with SSLCommerz and, if it is a real payment for this attempt,
     * activate the enrollment and credit agent commission exactly once.
     * Returns true when the enrollment is (now or already) paid.
     */
    public function confirm(Enrollment $enrollment, ?string $valId, string $tranId): bool
    {
        if ($enrollment->payment_status === 'paid') {
            return true;
        }

        $expectedAmount = $this->attemptAmount($enrollment, $tranId);
        if ($expectedAmount === null) {
            return false;
        }

        $validation = $this->validateWithGateway($valId, $tranId, $expectedAmount, $enrollment->id);
        if (!$validation) {
            return false;
        }

        return DB::transaction(function () use ($enrollment, $validation, $tranId, $expectedAmount) {
            // Lock the row so success redirect + IPN arriving together cannot double-credit.
            $locked = Enrollment::whereKey($enrollment->id)->lockForUpdate()->first();

            if ($locked->payment_status === 'paid') {
                return true;
            }
            if ($this->attemptAmount($locked, $tranId) === null) {
                return false;
            }

            $locked->update([
                'status' => 'active',
                'payment_status' => 'paid',
                // Record what was actually paid, and by which attempt.
                'amount' => $expectedAmount,
                'payment_tran_id' => $tranId,
                'transaction_id' => $validation['bank_tran_id'] ?? ($validation['val_id'] ?? null),
                'paid_at' => now(),
            ]);

            $this->creditAgentCommission($locked);

            return true;
        });
    }

    /** Mark a still-pending attempt as failed/cancelled. Never touches a paid enrollment. */
    public function abandon(?string $tranId, string $paymentStatus): ?Enrollment
    {
        $enrollment = $this->findByTran($tranId);

        // Only the latest attempt may cancel: a "fail" from an abandoned older tab must not
        // cancel the attempt the student is paying for right now.
        if ($enrollment && $enrollment->payment_tran_id === $tranId
            && $enrollment->status === 'pending' && $enrollment->payment_status === 'pending') {
            $enrollment->update(['status' => 'cancelled', 'payment_status' => $paymentStatus]);
        }

        return $enrollment;
    }

    private function creditAgentCommission(Enrollment $enrollment): void
    {
        if (!$enrollment->agent_id) {
            return;
        }

        $agent = Agent::whereKey($enrollment->agent_id)->lockForUpdate()->first();
        if (!$agent || $agent->status !== 'active' || !$agent->can_sell_courses) {
            return;
        }

        // No commission on an agent's own purchase (self-referral).
        if ((int) $agent->user_id === (int) $enrollment->user_id) {
            return;
        }

        $commission = round((float) $enrollment->amount * ((float) $agent->course_commission_rate / 100), 2);
        if ($commission <= 0) {
            return;
        }

        $agent->increment('wallet_balance', $commission);

        $course = $enrollment->course;
        $student = $enrollment->user;

        AgentTransaction::create([
            'agent_id' => $agent->id,
            'type' => 'commission_course',
            'amount' => $commission,
            'description' => 'Commission of ৳' . number_format($commission, 2) . ' credited for Course: '
                . ($course->title ?? '#' . $enrollment->course_id)
                . ' (Student: ' . ($student->name ?? '#' . $enrollment->user_id) . ')',
            'reference_id' => $enrollment->id,
            'status' => 'completed',
        ]);
    }

    private function validateWithGateway(?string $valId, string $tranId, string $expectedAmount, int $enrollmentId): ?array
    {
        if (!$valId) {
            return null;
        }

        [$storeId, $storePassword, $isTestMode] = $this->credentials();

        $url = $isTestMode
            ? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
            : 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php';

        try {
            $result = Http::timeout(20)->get($url, [
                'val_id' => $valId,
                'store_id' => $storeId,
                'store_passwd' => $storePassword,
                'format' => 'json',
            ])->json();
        } catch (\Throwable $e) {
            Log::error('SSLCommerz course validation request failed: ' . $e->getMessage());
            return null;
        }

        $valid = is_array($result)
            && in_array($result['status'] ?? '', ['VALID', 'VALIDATED'], true)
            && ($result['tran_id'] ?? '') === $tranId
            && ($result['currency_type'] ?? 'BDT') === 'BDT'
            && abs((float) ($result['currency_amount'] ?? $result['amount'] ?? 0) - (float) $expectedAmount) < 0.01;

        if (!$valid) {
            Log::warning('SSLCommerz validation rejected for enrollment ' . $enrollmentId, ['response' => $result]);
            return null;
        }

        return $result;
    }

    private function credentials(): array
    {
        return [
            SiteSetting::get('sslcz_store_id', env('SSLCZ_STORE_ID', 'testbox')),
            SiteSetting::get('sslcz_store_password', env('SSLCZ_STORE_PASSWORD', 'qwerty')),
            SiteSetting::get('sslcz_testmode', '1') == '1',
        ];
    }
}
