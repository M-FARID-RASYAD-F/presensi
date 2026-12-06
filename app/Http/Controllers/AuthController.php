<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SchoolSetting;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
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

        if (Auth::attempt([...$credentials, 'is_active' => true], (bool) $request->boolean('remember'))) {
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
}
