<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SchoolSetting;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    /**
     * Failed logins allowed per email and IP address before the account is locked out.
     */
    private const MAX_FAILED_ATTEMPTS_PER_EMAIL = 5;

    /**
     * Failed logins allowed per IP address across all emails, which stops password
     * spraying while leaving room for many teachers sharing the school network.
     */
    private const MAX_FAILED_ATTEMPTS_PER_IP = 20;

    /**
     * Seconds until the failed login counters expire.
     */
    private const FAILED_ATTEMPTS_DECAY_SECONDS = 60;

    /**
     * Tampilkan formulir login.
     */
    public function showLogin(): View
    {
        $schoolSetting = null;

        try {
            if (Schema::hasTable('school_settings')) {
                $schoolSetting = SchoolSetting::current();
            }
        } catch (Throwable) {
            $schoolSetting = null;
        }

        return view('auth.login', [
            'schoolSetting' => $schoolSetting,
        ]);
    }

    /**
     * Proses autentikasi pengguna.
     */
    public function login(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $this->ensureLoginIsNotRateLimited($request, $credentials['email']);

        if (Auth::attempt([...$credentials, 'is_active' => true], (bool) $request->boolean('remember'))) {
            RateLimiter::clear($this->emailThrottleKey($request, $credentials['email']));

            $request->session()->regenerate();

            $auditLogger->log('auth.login', $request->user(), [], [
                'email' => $credentials['email'],
            ]);

            return redirect()->intended(
                $request->user()?->isFaceApproved()
                    ? route('attendance.scan')
                    : route('profile.enroll-face'),
            );
        }

        RateLimiter::hit($this->emailThrottleKey($request, $credentials['email']), self::FAILED_ATTEMPTS_DECAY_SECONDS);
        RateLimiter::hit($this->ipThrottleKey($request), self::FAILED_ATTEMPTS_DECAY_SECONDS);

        $auditLogger->log('auth.failed', null, [], [
            'email' => $credentials['email'],
            'ip_address' => $request->ip(),
        ]);

        throw ValidationException::withMessages([
            'email' => 'Email, kata sandi, atau status akun tidak valid.',
        ]);
    }

    /**
     * Keluar dari sesi aplikasi.
     */
    public function logout(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $auditLogger->log('auth.logout', $request->user());

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Reject the login attempt while too many recent attempts have failed.
     *
     * Only failed attempts are counted, so teachers who sign in successfully
     * from the same school network never lock each other out.
     */
    protected function ensureLoginIsNotRateLimited(Request $request, string $email): void
    {
        $limits = [
            $this->emailThrottleKey($request, $email) => self::MAX_FAILED_ATTEMPTS_PER_EMAIL,
            $this->ipThrottleKey($request) => self::MAX_FAILED_ATTEMPTS_PER_IP,
        ];

        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $seconds = RateLimiter::availableIn($key);

                throw new ThrottleRequestsException(
                    "Terlalu banyak percobaan login yang gagal. Coba lagi dalam {$seconds} detik.",
                    headers: ['Retry-After' => $seconds],
                );
            }
        }
    }

    /**
     * Build the failed login counter key for one email on one IP address.
     */
    protected function emailThrottleKey(Request $request, string $email): string
    {
        return 'login-failures:email:'.Str::transliterate(Str::lower($email).'|'.$request->ip());
    }

    /**
     * Build the failed login counter key for one IP address.
     */
    protected function ipThrottleKey(Request $request): string
    {
        return 'login-failures:ip:'.$request->ip();
    }
}
