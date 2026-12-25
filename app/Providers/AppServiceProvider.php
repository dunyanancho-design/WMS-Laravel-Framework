<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        Gate::define('manage-users', function (User $user): bool {
            return (bool) $user->is_active && $user->role === 'admin';
        });
    }

    private function configureRateLimiting(): void
    {
        // ขอรหัส OTP: จำกัดต่ออีเมล (กำหนดงบการเดา) และต่อ IP (กันไล่ยิงหลายบัญชี)
        RateLimiter::for('login-send', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email')));

            return [
                Limit::perMinutes(15, 5)->by('email|'.$email),
                Limit::perMinutes(15, 20)->by('ip|'.$request->ip()),
            ];
        });

        // กรอกรหัส OTP: ชั้นเสริมจากการล็อกต่อรหัส
        RateLimiter::for('login-verify', function (Request $request) {
            $email = strtolower((string) $request->session()->get('login.email'));

            return Limit::perMinutes(15, 10)->by('verify|'.$email.'|'.$request->ip());
        });
    }
}