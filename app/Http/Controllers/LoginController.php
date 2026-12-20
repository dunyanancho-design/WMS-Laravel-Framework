<?php

namespace App\Http\Controllers;

use App\Mail\LoginOtpMail;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private OtpService $otp)
    {
    }

    public function showEmailForm(): View
    {
        return view('auth.login');
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = strtolower(trim($data['email']));

        $user = User::where('email', $email)->where('is_active', true)->first();

        if ($user) {
            $code = $this->otp->issue($user, $request->ip());
            Mail::to($user->email)->send(new LoginOtpMail($code, OtpService::TTL_MINUTES));
        }

        // ตอบเหมือนกันเสมอ ไม่บอกว่าอีเมลนี้มีในระบบหรือไม่
        $request->session()->put('login.email', $email);

        return redirect()->route('login.code');
    }

    public function showCodeForm(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.email')) {
            return redirect()->route('login');
        }

        return view('auth.code', ['email' => $request->session()->get('login.email')]);
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']]);

        $email = $request->session()->get('login.email');
        $user = $email
            ? User::where('email', $email)->where('is_active', true)->first()
            : null;

        if (! $user || ! $this->otp->verify($user, $request->input('code'))) {
            return back()->withErrors(['code' => 'รหัสไม่ถูกต้อง หรือหมดอายุ']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('login.email');

        return redirect()->intended('/');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}