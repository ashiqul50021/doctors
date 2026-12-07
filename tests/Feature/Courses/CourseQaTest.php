<?php

namespace Tests\Feature\Courses;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Agents\Models\Agent;
use Modules\Agents\Models\AgentTransaction;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\Enrollment;
use Modules\Courses\Models\Lesson;
use Tests\TestCase;

/**
 * QA suite for the Courses module. Each test asserts the CORRECT behaviour;
 * a failing test is a bug report. Run ONLY against an isolated database:
 *
 *   php artisan test tests/Feature/Courses   (phpunit.xml points at the doctors_test database)
 */
class CourseQaTest extends TestCase
{
    use RefreshDatabase;

    /** SSLCommerz validator response the fake gateway returns (null = invalid). */
    private ?array $validatorResponse = null;

    private bool $gatewayDown = false;

    protected function setUp(): void
    {
        parent::setUp();

        // Safety net: RefreshDatabase wipes the database. Never run on a non-test DB.
        $db = DB::connection()->getDatabaseName();
        if (!str_ends_with($db, '_test') && $db !== ':memory:') {
            $this->markTestSkipped("Refusing to run on database '{$db}'. Point phpunit.xml at a *_test database.");
        }

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'gwprocess')) {
                return $this->gatewayDown
                    ? Http::response(['status' => 'FAILED', 'failedreason' => 'Store inactive'])
                    : Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.test/pay']);
            }
            if (str_contains($request->url(), 'validator')) {
                return Http::response($this->validatorResponse ?? ['status' => 'INVALID_TRANSACTION']);
            }

            return Http::response([], 404);
        });
    }

    // ------------------------------------------------------------------ helpers

    private function user(string $role = 'patient', array $attrs = []): User
    {
        return User::create($attrs + [
            'name' => ucfirst($role) . ' ' . uniqid(),
            'email' => uniqid($role) . '@qa.test',
            'password' => bcrypt('secret123'),
            'role' => $role,
        ]);
    }

    private function course(array $attrs = []): Course
    {
        static $n = 0;
        $n++;

        return Course::create($attrs + [
            'title' => "QA Course {$n}",
            'slug' => "qa-course-{$n}-" . uniqid(),
            'price' => 0,
            'level' => 'beginner',
            'is_active' => true,
            // Deliberately a path with no file behind it: deleting a course must never touch real assets.
            'image' => 'uploads/courses/qa-does-not-exist.jpg',
        ]);
    }

    /** A course that can be bought: live and with at least one lesson. */
    private function sellable(array $attrs = []): Course
    {
        $course = $this->course($attrs);
        $this->lesson($course);

        return $course->fresh();
    }

    /** The course page's price/enroll card only (the layout itself mentions "Buy Now" in scripts). */
    private function priceCard(string $html): string
    {
        $start = strpos($html, '<div class="price-card">');
        $this->assertNotFalse($start, 'price card missing');

        return substr($html, $start, strpos($html, 'course-includes', $start) - $start);
    }

    private function lesson(Course $course, array $attrs = []): Lesson
    {
        return $course->lessons()->create($attrs + [
            'title' => 'Lesson ' . uniqid(),
            'order' => (int) $course->lessons()->max('order') + 1,
            'is_free' => false,
        ]);
    }

    private function enroll(User $user, Course $course, string $status = 'active', array $attrs = []): Enrollment
    {
        return Enrollment::create($attrs + [
            'course_id' => $course->id,
            'user_id' => $user->id,
            'status' => $status,
            'amount' => $course->effectivePrice(),
            'payment_status' => $status === 'active' ? 'paid' : 'pending',
        ]);
    }

    private function agent(array $attrs = []): Agent
    {
        $user = $this->user('agent');

        return Agent::create($attrs + [
            'user_id' => $user->id,
            'referral_code' => 'AGT-' . strtoupper(uniqid()),
            'status' => 'active',
            'can_sell_courses' => true,
            'course_commission_rate' => 10,
            'wallet_balance' => 0,
        ]);
    }

    /** Start a paid enrollment through the real enroll endpoint and return it. */
    private function startPayment(User $user, Course $course, ?string $refCode = null): Enrollment
    {
        if (!$course->lessons()->exists()) {
            $this->lesson($course); // only courses with lessons are on sale
        }
        $req = $this->actingAs($user);
        if ($refCode) {
            $req = $req->withSession(['ref_code' => $refCode]);
        }
        $req->post(route('courses.enroll', $course->id))->assertRedirect('https://sandbox.test/pay');

        return Enrollment::where('course_id', $course->id)->where('user_id', $user->id)->firstOrFail();
    }

    /** POST like SSLCommerz does: no session, no authenticated user. */
    private function gateway(string $uri, array $data)
    {
        $this->app['auth']->forgetGuards();

        return $this->post($uri, $data);
    }

    private function validPaymentFor(Enrollment $e, ?string $amount = null, ?string $tran = null): void
    {
        $this->validatorResponse = [
            'status' => 'VALID',
            'tran_id' => $tran ?? $e->payment_tran_id,
            'currency_type' => 'BDT',
            'currency_amount' => $amount ?? (string) $e->amount,
            'bank_tran_id' => 'BANK' . uniqid(),
            'val_id' => 'VAL' . uniqid(),
        ];
    }

    // ============================================================ A. Listing & visibility

    public function test_TC01_list_shows_active_courses_and_hides_inactive(): void
    {
        $this->course(['title' => 'Visible Heart Course']);
        $this->course(['title' => 'Hidden Draft Course', 'is_active' => false]);

        $this->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Visible Heart Course')
            ->assertDontSee('Hidden Draft Course');
    }

    public function test_TC02_hidden_course_detail_is_404_for_guest(): void
    {
        $c = $this->course(['is_active' => false]);
        $this->get(route('courses.show', $c->id))->assertNotFound();
    }

    public function test_TC03_unknown_course_is_404(): void
    {
        $this->get(route('courses.show', 999999))->assertNotFound();
    }

    public function test_TC04_pagination_links_keep_the_search_filter(): void
    {
        for ($i = 0; $i < 14; $i++) {
            $this->course(['title' => "Alpha Topic {$i}"]);
        }

        $html = $this->get(route('courses.index', ['search' => 'Alpha']))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/[?&](amp;)?search=Alpha[^"]*page=2|page=2[^"]*search=Alpha/', $html,
            'Page-2 link drops the search query, so page 2 shows unfiltered courses.');
    }

    public function test_TC05_search_treats_percent_and_underscore_literally(): void
    {
        $this->course(['title' => 'Diabetes Basics']);

        $this->get(route('courses.index', ['search' => '%']))
            ->assertOk()
            ->assertDontSee('Diabetes Basics');
    }

    public function test_TC06_course_without_image_shows_a_placeholder_not_a_broken_image(): void
    {
        $this->course(['title' => 'No Image Course', 'image' => null]);

        $html = $this->get(route('courses.index'))->getContent();
        $root = preg_quote(rtrim(url('/'), '/'), '/');

        $this->assertDoesNotMatchRegularExpression('/src="' . $root . '\/?"/', $html,
            'Card <img> points at the site root when a course has no image (broken image).');
    }

    public function test_TC07_fractional_price_is_not_rounded_on_screen(): void
    {
        $c = $this->course(['price' => 99.50]);

        $this->get(route('courses.show', $c->id))->assertSee('99.50');
    }

    public function test_TC08_home_page_price_matches_checkout_price_when_sale_price_is_zero(): void
    {
        $c = $this->course(['title' => 'Promo Free Course', 'price' => 500, 'sale_price' => 0]);
        $this->assertSame(0.0, $c->effectivePrice(), 'precondition: checkout treats it as free');

        $html = $this->get('/')->getContent();
        $pos = strpos($html, 'Promo Free Course');
        $this->assertNotFalse($pos, 'course should be on the home page');
        $card = substr($html, max(0, $pos - 2500), 2600);

        $this->assertStringNotContainsString('৳500', $card, 'Home shows ৳500 while checkout charges ৳0.');
    }

    // ============================================================ B. Lesson access

    public function test_TC10_guest_can_watch_free_preview(): void
    {
        $c = $this->course(['price' => 500]);
        $l = $this->lesson($c, ['is_free' => true]);

        $this->get(route('courses.lesson', [$c->id, $l->id]))->assertOk();
    }

    public function test_TC11_guest_is_sent_to_login_for_locked_lesson(): void
    {
        $c = $this->course(['price' => 500]);
        $l = $this->lesson($c);

        $this->get(route('courses.lesson', [$c->id, $l->id]))->assertRedirectContains('login');
    }

    public function test_TC12_logged_in_but_not_enrolled_cannot_open_locked_lesson(): void
    {
        $c = $this->course(['price' => 500]);
        $l = $this->lesson($c);

        $this->actingAs($this->user())->get(route('courses.lesson', [$c->id, $l->id]))
            ->assertRedirect(route('courses.show', $c->id));
    }

    public function test_TC13_pending_payment_does_not_unlock_lessons(): void
    {
        $c = $this->course(['price' => 500]);
        $l = $this->lesson($c);
        $u = $this->user();
        $this->enroll($u, $c, 'pending');

        $this->actingAs($u)->get(route('courses.lesson', [$c->id, $l->id]))
            ->assertRedirect(route('courses.show', $c->id));
    }

    public function test_TC14_lesson_id_from_another_course_is_404(): void
    {
        $free = $this->course();
        $paid = $this->course(['price' => 900]);
        $paidLesson = $this->lesson($paid);
        $u = $this->user();
        $this->enroll($u, $free);

        $this->actingAs($u)->get(route('courses.lesson', [$free->id, $paidLesson->id]))->assertNotFound();
    }

    public function test_TC15_admin_can_open_any_locked_lesson(): void
    {
        $c = $this->course(['price' => 500]);
        $l = $this->lesson($c);

        $this->actingAs($this->user('admin'))->get(route('courses.lesson', [$c->id, $l->id]))->assertOk();
    }

    public function test_TC16_enrolled_student_keeps_access_after_course_is_hidden(): void
    {
        $c = $this->course(['price' => 500]);
        $l = $this->lesson($c);
        $u = $this->user();
        $this->enroll($u, $c);
        $c->update(['is_active' => false]);

        $this->actingAs($u)->get(route('courses.lesson', [$c->id, $l->id]))->assertOk();
    }

    public function test_TC17_lesson_notes_html_is_sanitised_no_stored_xss(): void
    {
        $c = $this->course();
        $l = $this->lesson($c, ['is_free' => true, 'description' => '<p>ok</p><img src=x onerror="alert(1)">']);

        $this->get(route('courses.lesson', [$c->id, $l->id]))
            ->assertOk()
            ->assertDontSee('onerror="alert(1)"', false);
    }

    public function test_TC18_course_description_html_is_sanitised_no_stored_xss(): void
    {
        $c = $this->course(['description' => '<p>About</p><script>alert(document.cookie)</script>']);

        $this->get(route('courses.show', $c->id))->assertDontSee('<script>alert(document.cookie)</script>', false);
    }

    // ============================================================ C. Enrollment

    public function test_TC20_free_course_enrolls_immediately(): void
    {
        $c = $this->sellable();
        $u = $this->user();

        $this->actingAs($u)->post(route('courses.enroll', $c->id))->assertRedirect(route('courses.my-courses'));

        $this->assertDatabaseHas('enrollments', ['course_id' => $c->id, 'user_id' => $u->id, 'status' => 'active', 'payment_status' => 'free']);
    }

    public function test_TC21_cannot_enroll_in_hidden_course(): void
    {
        $c = $this->course(['is_active' => false]);
        $this->actingAs($this->user())->post(route('courses.enroll', $c->id))->assertNotFound();
    }

    public function test_TC22_enrolling_twice_does_not_duplicate(): void
    {
        $c = $this->sellable();
        $u = $this->user();
        $this->actingAs($u)->post(route('courses.enroll', $c->id));
        $this->actingAs($u)->post(route('courses.enroll', $c->id))->assertRedirect(route('courses.my-courses'));

        $this->assertSame(1, Enrollment::where('course_id', $c->id)->where('user_id', $u->id)->count());
    }

    public function test_TC23_paid_course_creates_pending_enrollment_at_sale_price(): void
    {
        $c = $this->course(['price' => 1200, 'sale_price' => 960]);
        $e = $this->startPayment($this->user(), $c);

        $this->assertSame('pending', $e->status);
        $this->assertSame('960.00', (string) $e->amount);
        $this->assertStringStartsWith('CRS-' . $e->id . '-', $e->payment_tran_id);
    }

    public function test_TC24_gateway_failure_shows_error_and_does_not_grant_access(): void
    {
        $this->gatewayDown = true;
        $c = $this->sellable(['price' => 500]);
        $u = $this->user();

        $this->actingAs($u)->post(route('courses.enroll', $c->id))
            ->assertRedirect(route('courses.show', $c->id))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('enrollments', ['course_id' => $c->id, 'user_id' => $u->id, 'status' => 'active']);
    }

    public function test_TC25_guest_cannot_enroll(): void
    {
        $c = $this->course();
        $this->post(route('courses.enroll', $c->id))->assertRedirectContains('login');
    }

    // ============================================================ D. Payment

    public function test_TC30_verified_payment_activates_and_credits_commission_exactly_once(): void
    {
        $agent = $this->agent(['course_commission_rate' => 10]);
        $c = $this->course(['price' => 1000]);
        $e = $this->startPayment($this->user(), $c, $agent->referral_code);
        $this->validPaymentFor($e);

        $this->gateway(route('courses.payment.callback', 'success'), ['tran_id' => $e->payment_tran_id, 'val_id' => 'v1'])
            ->assertRedirect();
        // Replays: IPN + a second browser POST.
        $this->gateway('/sslcommerz/ipn', ['tran_id' => $e->payment_tran_id, 'val_id' => 'v1']);
        $this->gateway(route('courses.payment.callback', 'success'), ['tran_id' => $e->payment_tran_id, 'val_id' => 'v1']);

        $e->refresh();
        $this->assertSame(['active', 'paid'], [$e->status, $e->payment_status]);
        $this->assertSame('100.00', (string) $agent->fresh()->wallet_balance);
        $this->assertSame(1, AgentTransaction::where('reference_id', $e->id)->where('type', 'commission_course')->count());
    }

    public function test_TC31_underpaid_amount_is_rejected(): void
    {
        $c = $this->course(['price' => 1000]);
        $e = $this->startPayment($this->user(), $c);
        $this->validPaymentFor($e, '10.00');

        $this->gateway(route('courses.payment.callback', 'success'), ['tran_id' => $e->payment_tran_id, 'val_id' => 'v']);

        $this->assertSame('pending', $e->fresh()->status);
    }

    public function test_TC32_validation_for_a_different_transaction_is_rejected(): void
    {
        $c = $this->course(['price' => 1000]);
        $e = $this->startPayment($this->user(), $c);
        $this->validPaymentFor($e, null, 'CRS-999-OTHER');

        $this->gateway(route('courses.payment.callback', 'success'), ['tran_id' => $e->payment_tran_id, 'val_id' => 'v']);

        $this->assertSame('pending', $e->fresh()->status);
    }

    public function test_TC33_failed_payment_cancels_and_pays_no_commission(): void
    {
        $agent = $this->agent();
        $c = $this->course(['price' => 1000]);
        $e = $this->startPayment($this->user(), $c, $agent->referral_code);

        $this->gateway(route('courses.payment.callback', 'fail'), ['tran_id' => $e->payment_tran_id]);

        $this->assertSame(['cancelled', 'failed'], [$e->fresh()->status, $e->fresh()->payment_status]);
        $this->assertSame('0.00', (string) $agent->fresh()->wallet_balance);
    }

    public function test_TC34_late_fail_callback_cannot_undo_a_paid_enrollment(): void
    {
        $c = $this->course(['price' => 1000]);
        $e = $this->startPayment($this->user(), $c);
        $this->validPaymentFor($e);
        $this->gateway(route('courses.payment.callback', 'success'), ['tran_id' => $e->payment_tran_id, 'val_id' => 'v']);

        $this->gateway(route('courses.payment.callback', 'fail'), ['tran_id' => $e->payment_tran_id]);

        $this->assertSame('active', $e->fresh()->status);
    }

    public function test_TC35_payment_result_page_does_not_leak_other_users_payments(): void
    {
        $c = $this->course(['price' => 1000]);
        $owner = $this->user();
        $e = $this->startPayment($owner, $c);

        $this->actingAs($this->user())
            ->get(route('courses.payment.result', ['tran_id' => $e->payment_tran_id, 'outcome' => 'success']))
            ->assertRedirect(route('courses.my-courses'))
            ->assertSessionHas('error');
    }

    public function test_TC36_agent_does_not_earn_commission_on_own_purchase(): void
    {
        $agent = $this->agent();
        $c = $this->course(['price' => 1000]);
        $e = $this->startPayment($agent->user, $c, $agent->referral_code);
        $this->validPaymentFor($e);

        $this->gateway(route('courses.payment.callback', 'success'), ['tran_id' => $e->payment_tran_id, 'val_id' => 'v']);

        $this->assertSame('active', $e->fresh()->status);
        $this->assertSame('0.00', (string) $agent->fresh()->wallet_balance, 'Agent earned commission on their own purchase (self-referral).');
    }

    public function test_TC37_payment_from_an_earlier_gateway_tab_is_still_honoured(): void
    {
        // Student opens the gateway twice (two tabs / back button). The second click
        // issues a new tran_id. If they pay in the FIRST tab, the money is taken...
        $c = $this->course(['price' => 1000]);
        $u = $this->user();
        $first = $this->startPayment($u, $c);
        $firstTran = $first->payment_tran_id;
        $this->startPayment($u, $c); // second attempt overwrites payment_tran_id

        $this->validatorResponse = [
            'status' => 'VALID', 'tran_id' => $firstTran, 'currency_type' => 'BDT',
            'currency_amount' => '1000.00', 'bank_tran_id' => 'B1', 'val_id' => 'V1',
        ];
        $this->gateway(route('courses.payment.callback', 'success'), ['tran_id' => $firstTran, 'val_id' => 'V1']);

        // ...so the student must be enrolled.
        $this->assertSame('active', $first->fresh()->status, 'Paid via the first tab but enrollment stayed pending.');
    }

    public function test_TC38_price_change_between_attempts_charges_the_new_price(): void
    {
        $c = $this->course(['price' => 1000]);
        $u = $this->user();
        $this->startPayment($u, $c);
        $c->update(['price' => 1500]);
        $e = $this->startPayment($u, $c);

        $this->assertSame('1500.00', (string) $e->amount);
    }

    // ============================================================ E. Progress

    public function test_TC40_completing_every_lesson_completes_the_course(): void
    {
        $c = $this->course();
        $l1 = $this->lesson($c);
        $l2 = $this->lesson($c);
        $u = $this->user();
        $e = $this->enroll($u, $c);

        $this->actingAs($u)->post(route('courses.lesson.complete', [$c->id, $l1->id]));
        $this->actingAs($u)->post(route('courses.lesson.complete', [$c->id, $l2->id]));

        $this->assertSame(['completed', 100], [$e->fresh()->status, $e->fresh()->progress]);
    }

    public function test_TC41_non_enrolled_user_cannot_record_progress(): void
    {
        $c = $this->course();
        $l = $this->lesson($c, ['is_free' => true]);
        $u = $this->user();

        $this->actingAs($u)->post(route('courses.lesson.complete', [$c->id, $l->id]))
            ->assertRedirect(route('courses.show', $c->id));
        $this->assertDatabaseCount('lesson_completions', 0);
    }

    public function test_TC42_new_lesson_after_completion_reopens_the_course(): void
    {
        $c = $this->course();
        $l1 = $this->lesson($c);
        $u = $this->user();
        $e = $this->enroll($u, $c);
        $this->actingAs($u)->post(route('courses.lesson.complete', [$c->id, $l1->id]));
        $this->assertSame('completed', $e->fresh()->status);

        $this->lesson($c); // admin publishes another lesson

        $html = $this->actingAs($u)->get(route('courses.my-courses'))->getContent();
        $this->assertStringContainsString('1 of 2 lessons', $html);
        $this->assertStringNotContainsString('Completed</span>', $html, 'Card says Completed while 1 of 2 lessons are done.');
    }

    public function test_TC43_progress_on_lesson_page_reflects_deleted_lessons(): void
    {
        $c = $this->course();
        $l1 = $this->lesson($c);
        $l2 = $this->lesson($c);
        $l3 = $this->lesson($c);
        $u = $this->user();
        $this->enroll($u, $c);
        $this->actingAs($u)->post(route('courses.lesson.complete', [$c->id, $l1->id]));
        $this->actingAs($u)->post(route('courses.lesson.complete', [$c->id, $l2->id]));

        $l3->delete(); // 2 of 2 now done

        $this->actingAs($u)->get(route('courses.lesson', [$c->id, $l1->id]))
            ->assertSee('2 of 2 lessons')
            ->assertSee('100%');
    }

    public function test_TC44_my_courses_hides_payment_button_for_hidden_course(): void
    {
        $c = $this->course(['title' => 'Retired Paid Course', 'price' => 700]);
        $u = $this->user();
        $this->enroll($u, $c, 'pending');
        $c->update(['is_active' => false]);

        // "Complete payment" would POST to enroll, which 404s for a hidden course.
        $this->actingAs($u)->get(route('courses.my-courses'))->assertDontSee('Complete payment');
    }

    // ============================================================ F. Admin

    public function test_TC50_non_admin_cannot_reach_course_admin(): void
    {
        $c = $this->course();
        $patient = $this->user();

        // The app answers unauthorised roles with a redirect to their own dashboard (by design).
        $this->actingAs($patient)->get(route('courses.admin.courses.index'))->assertRedirect();
        $this->actingAs($patient)->delete(route('courses.admin.courses.destroy', $c))->assertRedirect();
        $this->assertDatabaseHas('courses', ['id' => $c->id]);
    }

    public function test_TC51_admin_validation_rejects_bad_prices(): void
    {
        $admin = $this->user('admin');
        $base = ['title' => 'Priced', 'level' => 'beginner', 'is_active' => 1];

        $this->actingAs($admin)->post(route('courses.admin.courses.store'), $base + ['price' => -5])->assertSessionHasErrors('price');
        $this->actingAs($admin)->post(route('courses.admin.courses.store'), $base + ['price' => 100, 'sale_price' => 150])->assertSessionHasErrors('sale_price');
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_TC52_duplicate_and_bangla_titles_get_unique_non_empty_slugs(): void
    {
        $admin = $this->user('admin');
        foreach (['Same Title', 'Same Title', 'ডায়াবেটিস কোর্স', 'ডায়াবেটিস কোর্স'] as $title) {
            $this->actingAs($admin)->post(route('courses.admin.courses.store'), ['title' => $title, 'price' => 0, 'level' => 'beginner'])
                ->assertSessionHasNoErrors();
        }

        $slugs = Course::pluck('slug');
        $this->assertCount(4, $slugs->unique());
        $this->assertTrue($slugs->every(fn ($s) => $s !== ''));
    }

    public function test_TC53_javascript_urls_are_rejected_for_videos(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('courses.admin.courses.store'), [
            'title' => 'Bad video', 'price' => 0, 'level' => 'beginner', 'video_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('video_url');
    }

    public function test_TC54_course_with_students_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        $c = $this->course();
        $this->enroll($this->user(), $c);

        $this->actingAs($admin)->delete(route('courses.admin.courses.destroy', $c))->assertSessionHas('error');
        $this->assertDatabaseHas('courses', ['id' => $c->id]);
    }

    public function test_TC55_status_toggle_flips_and_persists(): void
    {
        $admin = $this->user('admin');
        $c = $this->course();

        $this->actingAs($admin)->patchJson(route('courses.admin.courses.toggle-status', $c))
            ->assertOk()->assertJson(['is_active' => false]);
        $this->assertFalse($c->fresh()->is_active);
    }

    public function test_TC56_lesson_admin_routes_reject_lesson_of_another_course(): void
    {
        $admin = $this->user('admin');
        $a = $this->course();
        $b = $this->course();
        $lb = $this->lesson($b);

        $this->actingAs($admin)->get(route('courses.admin.courses.lessons.edit', [$a, $lb]))->assertNotFound();
        $this->actingAs($admin)->delete(route('courses.admin.courses.lessons.destroy', [$a, $lb]))->assertNotFound();
        $this->assertDatabaseHas('lessons', ['id' => $lb->id]);
    }

    public function test_TC57_editing_course_without_touching_sale_price_keeps_it(): void
    {
        $admin = $this->user('admin');
        $c = $this->course(['price' => 800, 'sale_price' => 600]);

        $this->actingAs($admin)->get(route('courses.admin.courses.edit', $c))->assertOk()->assertSee('value="600.00"', false);
    }

    public function test_TC58_deleting_a_course_does_not_delete_an_image_another_course_uses(): void
    {
        // Seeded courses point at shared theme images (assets/img/features/...). Use a disposable
        // copy so the test can never destroy a real asset.
        $shared = 'assets/img/qa-shared-' . uniqid() . '.jpg';
        copy(base_path('assets/img/features/feature-01.jpg'), base_path($shared));

        try {
            $admin = $this->user('admin');
            $a = $this->course(['image' => $shared]);
            $this->course(['image' => $shared]);

            $this->actingAs($admin)->delete(route('courses.admin.courses.destroy', $a));

            $this->assertFileExists(base_path($shared), 'Deleting a course removed an image another course still uses.');
        } finally {
            @unlink(base_path($shared));
        }
    }

    // ============================================================ G. Other entry points

    public function test_TC60_courses_api_returns_json(): void
    {
        $this->course(['title' => 'API Course']);

        $this->actingAs($this->user(), 'sanctum')->getJson('/api/v1/courses')->assertOk()->assertJsonFragment(['title' => 'API Course']);
    }

    public function test_TC61_broken_livewire_course_components_are_removed(): void
    {
        // They pointed at a missing model and fake demo lessons; the module's controllers serve courses.
        $this->assertFalse(class_exists(\App\Livewire\Courses\CourseExplorer::class));
        $this->assertFalse(class_exists(\App\Livewire\Courses\LessonPlayer::class));
    }

    public function test_R12_failed_payment_is_not_labelled_pending(): void
    {
        $c = $this->course(['price' => 500]);
        $u = $this->user();
        $this->enroll($u, $c, 'cancelled', ['payment_status' => 'failed']);

        $this->actingAs($u)->get(route('courses.my-courses'))
            ->assertSee('Payment failed')
            ->assertDontSee('Payment pending');
    }

    public function test_R17_singular_lesson_and_no_zero_hours(): void
    {
        $c = $this->course(['title' => 'Tiny Course', 'duration_hours' => 0]);
        $this->lesson($c);

        $this->get(route('courses.index'))
            ->assertSee('1 Lesson')
            ->assertDontSee('1 Lessons')
            ->assertDontSee('0 hrs');
    }

    public function test_R19_gateway_callback_survives_without_session_even_if_logged_in(): void
    {
        $c = $this->course(['price' => 500]);
        $u = $this->user();
        $e = $this->enroll($u, $c, 'pending');

        // Simulate the browser sending the login cookie on the cross-site POST (SameSite=None).
        $this->actingAs($u)
            ->post(route('courses.payment.callback', 'cancel'), ['tran_id' => 'CRS-' . $e->id . '-NOPE1234'])
            ->assertStatus(303);
    }

    public function test_TC62_agent_dashboard_counts_only_paid_course_sales(): void
    {
        $agent = $this->agent();
        $c = $this->course(['price' => 500]);
        $this->enroll($this->user(), $c, 'active', ['agent_id' => $agent->id]);
        $this->enroll($this->user(), $c, 'pending', ['agent_id' => $agent->id]);

        $this->actingAs($agent->user, 'sanctum')->getJson('/api/v1/agent/dashboard')
            ->assertOk()
            ->assertJsonPath('data.courses_count', 1);
    }

    // ============================================================ H. Regression tests for fixed bugs

    public function test_R01_unused_uploaded_course_image_is_removed_on_delete(): void
    {
        $path = 'uploads/courses/qa-' . uniqid() . '.jpg';
        @mkdir(base_path('uploads/courses'), 0775, true);
        copy(base_path('assets/img/features/feature-01.jpg'), base_path($path));

        try {
            $c = $this->course(['image' => $path]);
            $this->actingAs($this->user('admin'))->delete(route('courses.admin.courses.destroy', $c));

            $this->assertFileDoesNotExist(base_path($path));
        } finally {
            @unlink(base_path($path));
        }
    }

    public function test_R03_my_courses_is_reachable_from_the_user_menu(): void
    {
        $this->actingAs($this->user())->get(route('courses.index'))
            ->assertSee(route('courses.my-courses'), false);
    }

    public function test_R04_fail_from_an_old_tab_does_not_cancel_the_current_attempt(): void
    {
        $c = $this->course(['price' => 1000]);
        $u = $this->user();
        $old = $this->startPayment($u, $c)->payment_tran_id;
        $current = $this->startPayment($u, $c);

        $this->gateway(route('courses.payment.callback', 'fail'), ['tran_id' => $old]);

        $this->assertSame('pending', $current->fresh()->status);
    }

    public function test_R04b_old_attempt_is_validated_against_its_own_amount(): void
    {
        $c = $this->course(['price' => 1000]);
        $u = $this->user();
        $first = $this->startPayment($u, $c);
        $firstTran = $first->payment_tran_id;
        $c->update(['price' => 1500]);
        $this->startPayment($u, $c); // new attempt at 1500

        // The first tab charged 1000; paying it must enroll, and the paid amount is recorded.
        $this->validatorResponse = ['status' => 'VALID', 'tran_id' => $firstTran, 'currency_type' => 'BDT',
            'currency_amount' => '1000.00', 'bank_tran_id' => 'B', 'val_id' => 'V'];
        $this->gateway(route('courses.payment.callback', 'success'), ['tran_id' => $firstTran, 'val_id' => 'V']);

        $fresh = $first->fresh();
        $this->assertSame(['active', '1000.00', $firstTran], [$fresh->status, (string) $fresh->amount, $fresh->payment_tran_id]);
    }

    public function test_R05_self_referral_is_not_attached_to_the_enrollment(): void
    {
        $agent = $this->agent();
        $e = $this->startPayment($agent->user, $this->course(['price' => 500]), $agent->referral_code);

        $this->assertNull($e->agent_id);
    }

    public function test_R07_api_hides_paid_lesson_videos_from_non_students(): void
    {
        $c = $this->course(['price' => 500]);
        $this->lesson($c, ['is_free' => true, 'video_url' => 'https://youtu.be/free0000001']);
        $this->lesson($c, ['is_free' => false, 'video_url' => 'https://youtu.be/paid0000001']);

        $this->actingAs($this->user(), 'sanctum')->getJson("/api/v1/courses/{$c->id}")
            ->assertOk()
            ->assertJsonPath('data.lessons.0.video_url', 'https://youtu.be/free0000001')
            ->assertJsonPath('data.lessons.1.video_url', null)
            ->assertJsonPath('data.lessons.1.locked', true);
    }

    public function test_R07b_api_does_not_expose_hidden_courses(): void
    {
        $c = $this->course(['is_active' => false]);

        $this->actingAs($this->user(), 'sanctum')->getJson("/api/v1/courses/{$c->id}")->assertNotFound();
        $this->actingAs($this->user(), 'sanctum')->postJson('/api/v1/courses', ['title' => 'x'])->assertStatus(405);
    }

    public function test_R08_array_query_values_do_not_crash_the_list(): void
    {
        $this->get('/courses?search[]=x&category[]=1')->assertOk();
    }

    public function test_R09_deleting_the_last_unfinished_lesson_completes_the_course(): void
    {
        $c = $this->course();
        $l1 = $this->lesson($c);
        $l2 = $this->lesson($c);
        $u = $this->user();
        $e = $this->enroll($u, $c);
        $this->actingAs($u)->post(route('courses.lesson.complete', [$c->id, $l1->id]));

        $l2->delete();

        $this->assertSame(['completed', 100], [$e->fresh()->status, $e->fresh()->progress]);
    }

    // ============================================================ I. Regression tests, second QA round (B20–B33)

    public function test_R20_patient_dashboard_shows_courses_in_an_in_page_tab(): void
    {
        $c = $this->sellable(['title' => 'Dashboard Tab Course']);
        $u = $this->user();
        $this->enroll($u, $c);

        $html = $this->actingAs($u)->get(route('patient.dashboard'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~href="#pat_courses"\s+data-bs-toggle="tab"~', $html, 'My Courses must switch tabs like the others.');
        $this->assertStringContainsString('id="pat_courses"', $html);
        $this->assertStringContainsString('Dashboard Tab Course', $html);
    }

    public function test_R21_my_courses_is_in_the_sidebar_and_the_page_keeps_the_sidebar(): void
    {
        $patient = $this->user();
        $this->actingAs($patient)->get(route('patient.dashboard'))
            ->assertSee('href="' . route('courses.my-courses') . '"', false);
        $this->actingAs($patient)->get(route('courses.my-courses'))
            ->assertOk()->assertSee('dashboard-menu', false)->assertSee('Package Bookings');

        $agent = $this->agent();
        $this->actingAs($agent->user)->get(route('courses.my-courses'))
            ->assertOk()->assertSee('Commission Breakdown');
    }

    public function test_R22_agent_dashboard_counts_only_paid_course_sales(): void
    {
        $agent = $this->agent();
        $c = $this->sellable(['price' => 500]);
        $this->enroll($this->user(), $c, 'active', ['agent_id' => $agent->id]);                                   // paid
        $this->enroll($this->user(), $c, 'cancelled', ['agent_id' => $agent->id, 'payment_status' => 'failed']); // failed
        $this->enroll($this->user(), $this->sellable(), 'active', ['agent_id' => $agent->id, 'payment_status' => 'free']);

        $this->actingAs($agent->user)->get(route('agent.dashboard'))
            ->assertOk()
            ->assertSee('0 B | 0 P | 1 C', false);
    }

    public function test_R23_commission_page_uses_the_sale_price_and_skips_free_courses(): void
    {
        $agent = $this->agent();
        $this->sellable(['title' => 'Sale Course', 'price' => 800, 'sale_price' => 600]);
        $this->sellable(['title' => 'Zero Course', 'price' => 0]);

        $this->actingAs($agent->user)->get(route('agent.commissions'))
            ->assertOk()
            ->assertSee('৳60.00')
            ->assertDontSee('৳80.00')
            ->assertDontSee('Zero Course');
    }

    public function test_R24_a_course_without_lessons_cannot_be_bought(): void
    {
        $c = $this->course(['price' => 400]);
        $u = $this->user();

        $card = $this->priceCard($this->actingAs($u)->get(route('courses.show', $c->id))->getContent());
        $this->assertStringContainsString('Coming soon', $card);
        $this->assertStringNotContainsString('Buy Now', $card);
        $this->actingAs($u)->post(route('courses.enroll', $c->id))->assertRedirect(route('courses.show', $c->id));
        $this->assertDatabaseMissing('enrollments', ['course_id' => $c->id]);
    }

    public function test_R25_admin_student_count_ignores_failed_payments(): void
    {
        $c = $this->sellable(['title' => 'Counted Course', 'price' => 500]);
        $this->enroll($this->user(), $c, 'active');
        $this->enroll($this->user(), $c, 'cancelled', ['payment_status' => 'failed']);
        $this->enroll($this->user(), $c, 'pending');

        $this->actingAs($this->user('admin'))->get(route('courses.admin.courses.show', $c))
            ->assertOk()
            ->assertSeeInOrder(['Students', '>1</a>'], false);
    }

    public function test_R26_admin_manages_course_categories(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('courses.admin.categories.store'), ['name' => 'Dental Care', 'is_active' => 1])
            ->assertRedirect(route('courses.admin.categories.index'));
        $cat = \Modules\Courses\Models\CourseCategory::where('name', 'Dental Care')->firstOrFail();
        $this->assertSame('dental-care', $cat->slug);

        // Duplicate names are rejected.
        $this->actingAs($admin)->post(route('courses.admin.categories.store'), ['name' => 'Dental Care'])->assertSessionHasErrors('name');

        // A category in use cannot be deleted.
        $this->course(['course_category_id' => $cat->id]);
        $this->actingAs($admin)->delete(route('courses.admin.categories.destroy', $cat))->assertSessionHas('error');
        $this->assertDatabaseHas('course_categories', ['id' => $cat->id]);

        // Hidden categories disappear from the public filter.
        $this->actingAs($admin)->put(route('courses.admin.categories.update', $cat), ['name' => 'Dental Care', 'is_active' => 0]);
        $this->get(route('courses.index'))->assertDontSee('Dental Care');

        // Patients cannot reach it.
        $this->actingAs($this->user())->get(route('courses.admin.categories.index'))->assertRedirect();
    }

    public function test_R26b_admin_sees_enrollments_and_payments(): void
    {
        $c = $this->sellable(['title' => 'Paid Report Course', 'price' => 500]);
        $buyer = $this->user('patient', ['name' => 'Report Buyer']);
        $this->enroll($buyer, $c, 'active', ['payment_tran_id' => 'CRS-1-REPORT01']);
        $this->enroll($this->user('patient', ['name' => 'Failed Buyer']), $c, 'cancelled', ['payment_status' => 'failed']);

        $this->actingAs($this->user('admin'))->get(route('courses.admin.enrollments.index'))
            ->assertOk()->assertSee('Report Buyer')->assertSee('CRS-1-REPORT01')->assertSee('৳500.00');

        $this->actingAs($this->user('admin'))->get(route('courses.admin.enrollments.index', ['status' => 'cancelled']))
            ->assertOk()->assertSee('Failed Buyer')->assertDontSee('Report Buyer');

        $this->actingAs($this->user())->get(route('courses.admin.enrollments.index'))->assertRedirect();
    }

    public function test_R27_course_list_banner_uses_the_same_container_as_other_pages(): void
    {
        $html = $this->get(route('courses.index'))->getContent();
        $this->assertMatchesRegularExpression('~class="breadcrumb-bar">\s*<div class="container">~', $html);
    }

    public function test_R28_course_page_resumes_at_the_first_unfinished_lesson(): void
    {
        $c = $this->sellable(['price' => 0]);
        $l2 = $this->lesson($c, ['title' => 'Second']);
        $u = $this->user();
        $e = $this->enroll($u, $c, 'active', ['payment_status' => 'free']);
        $e->completedLessons()->attach($c->lessons()->first()->id, ['completed_at' => now()]);
        $e->syncProgress();

        $card = $this->priceCard($this->actingAs($u)->get(route('courses.show', $c->id))->getContent());
        $this->assertStringContainsString(route('courses.lesson', [$c->id, $l2->id]), $card);
        $this->assertStringContainsString('Continue learning', $card);
        $this->assertStringContainsString('btn btn-primary', $card);
        $this->assertStringNotContainsString('btn-success', $card);
    }

    public function test_R29_admin_and_instructor_see_the_course_as_open(): void
    {
        $instructor = $this->user('doctor');
        $c = $this->sellable(['price' => 500, 'instructor_id' => $instructor->id]);

        foreach ([$this->user('admin'), $instructor] as $who) {
            $html = $this->actingAs($who)->get(route('courses.show', $c->id))->getContent();
            $card = $this->priceCard($html);
            $this->assertStringContainsString('Open course', $card);
            $this->assertStringNotContainsString('Buy Now', $card);
            $this->assertStringNotContainsString('fa-lock', $html);
        }
    }

    public function test_R30_lessons_with_the_same_order_keep_a_stable_sequence(): void
    {
        $c = $this->course();
        $a = $this->lesson($c, ['order' => 1, 'title' => 'A']);
        $b = $this->lesson($c, ['order' => 1, 'title' => 'B']);

        $this->assertSame([$a->id, $b->id], $c->fresh()->lessons->pluck('id')->all());
    }

    public function test_R31_login_from_a_course_accepts_a_non_patient_account(): void
    {
        $c = $this->sellable();
        $agent = $this->agent();
        $agent->user->update(['password' => bcrypt('secret123')]);

        $this->withSession(['url.intended' => route('courses.show', $c->id)])
            ->post(route('login.submit'), ['login' => $agent->user->email, 'password' => 'secret123', 'role' => 'patient'])
            ->assertRedirect(route('courses.show', $c->id));
        $this->assertAuthenticatedAs($agent->user);
    }

    public function test_R31b_normal_login_still_respects_the_chosen_role(): void
    {
        $agent = $this->agent();

        $this->post(route('login.submit'), ['login' => $agent->user->email, 'password' => 'secret123', 'role' => 'patient'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_R32_admin_description_box_is_tall_and_prices_are_consistent(): void
    {
        $c = $this->sellable(['price' => 499.5, 'sale_price' => 299]);
        $admin = $this->user('admin');

        $this->actingAs($admin)->get(route('courses.admin.courses.create'))
            ->assertSee('<textarea style="height: auto;" name="description"', false);
        $this->actingAs($admin)->get(route('courses.admin.courses.show', $c))
            ->assertSee('৳299')->assertDontSee('৳299.00')->assertSee('৳499.50');
    }
}
