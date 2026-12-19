<?php

namespace App\Services;

use App\Models\LoginOtp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;

    /**
     * ออกรหัสใหม่ให้ผู้ใช้ และยกเลิกรหัสเก่าที่ยังไม่ถูกใช้ทั้งหมด
     * คืนรหัสจริง (ใช้ส่งอีเมลเท่านั้น) ฐานข้อมูลเก็บแค่แฮช
     */
    public function issue(User $user, ?string $ip = null): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($user, $code, $ip) {
            LoginOtp::where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            LoginOtp::create([
                'user_id' => $user->id,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
                'ip_address' => $ip,
            ]);
        });

        return $code;
    }

    /**
     * ตรวจรหัส: ถูกต้อง หมดอายุ ใช้ไปแล้ว หรือผิดเกินกำหนดไม่ได้
     */
    public function verify(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code) {
            $otp = LoginOtp::where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                return false;
            }

            if ($otp->expires_at->isPast() || $otp->attempts >= self::MAX_ATTEMPTS) {
                return false;
            }

            if (! Hash::check($code, $otp->code_hash)) {
                $otp->increment('attempts');

                return false;
            }

            $otp->update(['consumed_at' => now()]);

            return true;
        });
    }
}