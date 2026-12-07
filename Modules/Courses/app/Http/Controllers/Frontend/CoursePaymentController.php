<?php

namespace Modules\Courses\Http\Controllers\Frontend;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Courses\Models\Enrollment;
use Modules\Courses\Services\CoursePaymentService;

/**
 * SSLCommerz sends the buyer back with a cross-site POST. Browsers do not attach the
 * (SameSite=Lax) session cookie to that POST, so if it went through the session
 * middleware Laravel would issue a fresh session cookie and log the buyer out.
 *
 * So: callback() runs WITHOUT session middleware, settles the payment, and redirects to
 * result(), a normal GET request on which the browser sends the real session cookie.
 */
class CoursePaymentController extends Controller
{
    public function callback(Request $request, string $outcome, CoursePaymentService $payments)
    {
        $tranId = (string) $request->input('tran_id');

        if ($outcome === 'success') {
            $enrollment = $payments->findByTran($tranId);
            if ($enrollment) {
                $payments->confirm($enrollment, $request->input('val_id'), $tranId);
            }
        } else {
            $payments->abandon($tranId, $outcome === 'fail' ? 'failed' : 'cancelled');
        }

        return redirect()->route('courses.payment.result', ['tran_id' => $tranId, 'outcome' => $outcome], 303);
    }

    public function result(Request $request)
    {
        $enrollment = Enrollment::where('payment_tran_id', (string) $request->query('tran_id'))
            ->where('user_id', auth()->id())
            ->first();

        if (!$enrollment) {
            return redirect()->route('courses.my-courses')->with('error', 'We could not find that payment.');
        }

        if ($enrollment->payment_status === 'paid') {
            return redirect()->route('courses.my-courses')->with('success', 'Payment successful. You are now enrolled!');
        }

        $message = match ($request->query('outcome')) {
            'fail' => 'Payment failed. You have not been charged and are not enrolled.',
            'cancel' => 'Payment cancelled. You can try again any time.',
            default => 'Payment could not be verified yet. If money was deducted, please contact support.',
        };

        return redirect()->route('courses.show', $enrollment->course_id)->with('error', $message);
    }
}
