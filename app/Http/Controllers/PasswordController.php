<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class PasswordController extends Controller
{
    /**
     * Tampilkan formulir ganti kata sandi.
     */
    public function edit(): View
    {
        return view('profile.password');
    }

    /**
     * Perbarui kata sandi pengguna yang sedang login.
     */
    public function update(ChangePasswordRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'password' => $request->validated('password'),
        ]);

        $auditLogger->log('user.password_changed', $user, [], [
            'user_id' => $user->id,
        ]);

        return redirect()
            ->route('password.edit')
            ->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
