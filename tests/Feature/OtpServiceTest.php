<?php

namespace Tests\Feature;

use App\Models\LoginOtp;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    private OtpService $otp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->otp = new OtpService();
    }

    public function test_issue_returns_a_six_digit_code_and_stores_only_its_hash(): void
    {
        $user = User::factory()->create();

        $code = $this->otp->issue($user, '127.0.0.1');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $row = LoginOtp::where('user_id', $user->id)->first();
        $this->assertNotNull($row);
        $this->assertNotSame($code, $row->code_hash);
        $this->assertTrue(Hash::check($code, $row->code_hash));
    }

    public function test_correct_code_verifies_once_and_cannot_be_reused(): void
    {
        $user = User::factory()->create();
        $code = $this->otp->issue($user);

        $this->assertTrue($this->otp->verify($user, $code));
        $this->assertFalse($this->otp->verify($user, $code));
    }

    public function test_wrong_code_is_rejected_and_counts_an_attempt(): void
    {
        $user = User::factory()->create();
        $this->otp->issue($user);

        $this->assertFalse($this->otp->verify($user, '000000'));
        $this->assertSame(1, LoginOtp::where('user_id', $user->id)->first()->attempts);
    }

    public function test_code_is_locked_after_too_many_wrong_attempts(): void
    {
        $user = User::factory()->create();
        $code = $this->otp->issue($user);

        for ($i = 0; $i < OtpService::MAX_ATTEMPTS; $i++) {
            $this->otp->verify($user, '000000');
        }

        // รหัสที่ถูกต้องก็ใช้ไม่ได้แล้ว
        $this->assertFalse($this->otp->verify($user, $code));
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = User::factory()->create();
        $code = $this->otp->issue($user);

        $this->travel(OtpService::TTL_MINUTES + 1)->minutes();

        $this->assertFalse($this->otp->verify($user, $code));
    }

    public function test_issuing_a_new_code_invalidates_the_old_one(): void
    {
        $user = User::factory()->create();
        $old = $this->otp->issue($user);
        $new = $this->otp->issue($user);

        $this->assertFalse($this->otp->verify($user, $old));
        $this->assertTrue($this->otp->verify($user, $new));
    }

    public function test_code_for_one_user_does_not_work_for_another(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $code = $this->otp->issue($alice);

        $this->assertFalse($this->otp->verify($bob, $code));
    }
}