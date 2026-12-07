<?php

namespace Tests\Feature;

use App\Models\AccountDeletionRequest;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** Site support for the abcSheba WebView app: app detection, staying signed in, push tokens, account deletion. */
class MobileAppTest extends TestCase
{
    use RefreshDatabase;

    private const APP_UA = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/131 Mobile Safari/537.36 abcshebaApp/1.0.0 (android)';

    private const TOKEN = 'fcmTokenABC123:APA91b-test_token_value_0001';

    protected function setUp(): void
    {
        parent::setUp();

        if (!str_ends_with((string) config('database.connections.' . config('database.default') . '.database'), '_test')) {
            $this->markTestSkipped('Refusing to run against a non-test database.');
        }
    }

    private function user(string $role = 'patient'): User
    {
        return User::create([
            'name' => ucfirst($role) . ' ' . uniqid(),
            'email' => uniqid($role) . '@qa.test',
            'password' => bcrypt('secret123'),
            'role' => $role,
        ]);
    }

    public function test_app_user_is_kept_signed_in_with_a_remember_cookie(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->withHeader('User-Agent', self::APP_UA)->get('/');

        $response->assertCookie(Auth::guard('web')->getRecallerName());
    }

    public function test_browser_user_gets_no_remember_cookie(): void
    {
        $this->actingAs($this->user())->get('/')->assertCookieMissing(Auth::guard('web')->getRecallerName());
    }

    public function test_app_push_token_is_linked_to_the_signed_in_user(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->withHeader('User-Agent', self::APP_UA)
            ->withUnencryptedCookie('app_device_token', self::TOKEN)
            ->get('/');

        $this->assertDatabaseHas('device_tokens', ['user_id' => $user->id, 'token' => self::TOKEN, 'platform' => 'android', 'app_version' => '1.0.0']);
    }

    public function test_token_moves_to_whoever_signs_in_on_the_phone_next(): void
    {
        $first = $this->user();
        $second = $this->user();
        DeviceToken::register($first->id, self::TOKEN, 'android');

        $this->actingAs($second)
            ->withHeader('User-Agent', self::APP_UA)
            ->withUnencryptedCookie('app_device_token', self::TOKEN)
            ->get('/');

        $this->assertSame([$second->id], DeviceToken::pluck('user_id')->all());
    }

    public function test_logout_on_the_phone_removes_its_push_token(): void
    {
        $user = $this->user();
        DeviceToken::register($user->id, self::TOKEN, 'android');

        $this->actingAs($user)
            ->withHeader('User-Agent', self::APP_UA)
            ->withUnencryptedCookie('app_device_token', self::TOKEN)
            ->post(route('logout'));

        $this->assertDatabaseMissing('device_tokens', ['token' => self::TOKEN]);
    }

    public function test_tokens_from_ordinary_browsers_are_ignored(): void
    {
        $this->actingAs($this->user())->withUnencryptedCookie('app_device_token', self::TOKEN)->get('/');

        $this->assertDatabaseCount('device_tokens', 0);
    }

    public function test_agent_api_stores_the_fcm_token(): void
    {
        $agent = $this->user('agent');

        $this->actingAs($agent, 'sanctum')
            ->postJson('/api/v1/agent/fcm-token', ['fcm_token' => self::TOKEN, 'platform' => 'ios'])
            ->assertOk();

        $this->assertDatabaseHas('device_tokens', ['user_id' => $agent->id, 'token' => self::TOKEN, 'platform' => 'ios']);
    }

    public function test_account_deletion_page_is_public(): void
    {
        $this->get(route('account.delete'))->assertOk()->assertSee('sign in');
    }

    public function test_user_can_request_and_cancel_account_deletion(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('account.delete.store'), ['password' => 'wrong', 'confirm' => 1])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseCount('account_deletion_requests', 0);

        $this->actingAs($user)->post(route('account.delete.store'), ['password' => 'secret123', 'confirm' => 1, 'reason' => 'Not using it'])
            ->assertRedirect(route('account.delete'));
        $this->assertDatabaseHas('account_deletion_requests', ['user_id' => $user->id, 'status' => 'pending', 'reason' => 'Not using it']);

        // A second submit does not create a duplicate.
        $this->actingAs($user)->post(route('account.delete.store'), ['password' => 'secret123', 'confirm' => 1]);
        $this->assertDatabaseCount('account_deletion_requests', 1);

        $this->actingAs($user)->delete(route('account.delete.cancel'));
        $this->assertDatabaseCount('account_deletion_requests', 0);
    }

    public function test_deletion_needs_explicit_confirmation(): void
    {
        $this->actingAs($this->user())->post(route('account.delete.store'), ['password' => 'secret123'])
            ->assertSessionHasErrors('confirm');
    }

    public function test_admin_processes_deletion_requests(): void
    {
        $user = $this->user();
        $req = AccountDeletionRequest::create(['user_id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => 'patient']);
        $admin = $this->user('admin');

        $this->actingAs($admin)->get(route('admin.account-deletion-requests.index'))->assertOk()->assertSee($user->email);
        $this->actingAs($admin)->patch(route('admin.account-deletion-requests.update', $req), ['status' => 'completed'])->assertRedirect();
        $this->assertSame('completed', $req->fresh()->status);

        $this->actingAs($this->user())->get(route('admin.account-deletion-requests.index'))->assertRedirect();
    }
}
