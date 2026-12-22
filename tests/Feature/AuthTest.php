<?php

namespace Tests\Feature;

use App\Mail\OtpVerificationMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_success_returns_user_and_token(): void
    {
        $this->seed();
        $res = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@lensflow.test',
            'password' => 'password',
        ]);
        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'admin@lensflow.test')
            ->assertJsonPath('data.user.role', 'admin');
        $this->assertNotEmpty($res->json('data.token'));
    }

    public function test_login_wrong_password_returns_401(): void
    {
        $this->seed();
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@lensflow.test',
            'password' => 'nope',
        ])->assertStatus(401)->assertJsonPath('success', false);
    }

    public function test_unverified_user_cannot_login(): void
    {
        $this->seed();
        User::create([
            'name' => 'Unverified',
            'email' => 'unv@example.com',
            'password' => 'password',
            'role' => 'client',
        ]);
        $this->postJson('/api/v1/auth/login', [
            'email' => 'unv@example.com',
            'password' => 'password',
        ])->assertStatus(403);
    }

    public function test_logout_revokes_token(): void
    {
        $this->seed();
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'client@lensflow.test',
            'password' => 'password',
        ])->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        // In tests, Sanctum's RequestGuard caches the resolved user in the same app instance.
        // Real HTTP requests get a fresh guard per request, so this reset mimics production behavior.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_registration_otp_flow_creates_verified_user(): void
    {
        $this->seed();
        Mail::fake();

        $this->postJson('/api/v1/auth/register/send-otp', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertOk()->assertJsonPath('success', true);

        $code = null;
        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$code) {
            $code = $mail->code;
            return true;
        });
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $code);

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'newuser@example.com',
            'code' => $code,
        ])->assertCreated()->assertJsonPath('data.user.email', 'newuser@example.com');

        $user = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('client', $user->role);
    }

    public function test_verify_otp_with_wrong_code_returns_422(): void
    {
        $this->seed();
        Mail::fake();

        $this->postJson('/api/v1/auth/register/send-otp', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertOk();

        $code = null;
        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$code) {
            $code = $mail->code;
            return true;
        });
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'newuser@example.com',
            'code' => $wrong,
        ])->assertStatus(422);
    }
}