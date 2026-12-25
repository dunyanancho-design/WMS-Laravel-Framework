<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_requesting_codes_is_limited_per_email(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email])->assertRedirect('/login/code');
        }

        $this->post('/login', ['email' => $user->email])->assertStatus(429);
    }

    public function test_the_email_limit_ignores_letter_case(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'case@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'case@example.com']);
        }

        $this->post('/login', ['email' => 'CASE@example.com'])->assertStatus(429);
    }

    public function test_one_email_hitting_its_limit_does_not_block_another(): void
    {
        Mail::fake();
        $a = User::factory()->create();
        $b = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $a->email]);
        }

        $this->post('/login', ['email' => $b->email])->assertRedirect('/login/code');
    }

    public function test_one_ip_cannot_probe_unlimited_emails(): void
    {
        Mail::fake();

        for ($i = 0; $i < 20; $i++) {
            $this->post('/login', ['email' => "probe{$i}@example.com"])
                ->assertRedirect('/login/code');
        }

        $this->post('/login', ['email' => 'probe99@example.com'])->assertStatus(429);
    }

    public function test_verifying_codes_is_limited(): void
    {
        $user = User::factory()->create();
        app(OtpService::class)->issue($user);

        for ($i = 0; $i < 10; $i++) {
            $this->withSession(['login.email' => $user->email])
                ->post('/login/code', ['code' => '000000']);
        }

        $this->withSession(['login.email' => $user->email])
            ->post('/login/code', ['code' => '000000'])
            ->assertStatus(429);
    }
	
	public function test_limit_page_is_friendly_and_tells_when_to_retry(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email]);
        }

        $this->post('/login', ['email' => $user->email])
            ->assertStatus(429)
            ->assertSee('ทำรายการถี่เกินไป')
            ->assertHeader('Retry-After');
    }
	
}