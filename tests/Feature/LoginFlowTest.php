<?php

namespace Tests\Feature;

use App\Mail\LoginOtpMail;
use App\Models\LoginOtp;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LoginFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_known_user_receives_an_otp_email(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email])
            ->assertRedirect('/login/code');

        Mail::assertSent(LoginOtpMail::class, fn ($mail) => $mail->hasTo($user->email));
    }

    public function test_email_contains_the_code_that_was_issued(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email]);

        Mail::assertSent(LoginOtpMail::class, function ($mail) {
            return Hash::check($mail->code, LoginOtp::first()->code_hash);
        });
    }

    public function test_unknown_email_gets_the_same_response_and_no_mail(): void
    {
        Mail::fake();

        $this->post('/login', ['email' => 'nobody@example.com'])
            ->assertRedirect('/login/code');

        Mail::assertNothingSent();
    }

    public function test_inactive_user_receives_no_mail(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $user->forceFill(['is_active' => false])->save();

        $this->post('/login', ['email' => $user->email])
            ->assertRedirect('/login/code');

        Mail::assertNothingSent();
    }

    public function test_correct_code_signs_the_user_in(): void
    {
        $user = User::factory()->create();
        $code = app(OtpService::class)->issue($user);

        $this->withSession(['login.email' => $user->email])
            ->post('/login/code', ['code' => $code])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_code_does_not_sign_in(): void
    {
        $user = User::factory()->create();
        app(OtpService::class)->issue($user);

        $this->withSession(['login.email' => $user->email])
            ->post('/login/code', ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_code_page_without_a_pending_email_goes_back_to_login(): void
    {
        $this->get('/login/code')->assertRedirect('/login');
    }

    public function test_inactive_user_cannot_sign_in_even_with_a_valid_code(): void
    {
        $user = User::factory()->create();
        $code = app(OtpService::class)->issue($user);
        $user->forceFill(['is_active' => false])->save();

        $this->withSession(['login.email' => $user->email])
            ->post('/login/code', ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_logout_signs_the_user_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }
	
	public function test_login_page_shows_an_email_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee(route('login.send'), false);
    }
	
	public function test_code_page_renders_with_the_pending_email(): void
    {
        $this->withSession(['login.email' => 'someone@example.com'])
            ->get('/login/code')
            ->assertOk()
            ->assertSee('someone@example.com')
            ->assertSee('name="code"', false);
    }
	
	public function test_mail_failure_is_logged_and_does_not_reveal_the_account(): void
    {
        Log::spy();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email])
            ->assertRedirect('/login/code');

        Log::shouldHaveReceived('error')->once();
    }
	
	public function test_dashboard_shows_a_logout_form_for_signed_in_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('ออกจากระบบ');
    }
	
}