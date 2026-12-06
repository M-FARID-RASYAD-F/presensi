<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * Tampilkan daftar pengguna.
     */
    public function index(Request $request): View
    {
        $users = User::query()
            ->with('faceProfile')
            ->when($request->query('search'), function ($query, $search) {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->query('role'), function ($query, $role) {
                $query->where('role', $role);
            })
            ->when($request->query('status') === 'active', function ($query) {
                $query->where('is_active', true);
            })
            ->when($request->query('status') === 'inactive', function ($query) {
                $query->where('is_active', false);
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'filters' => [
                'search' => $request->query('search', ''),
                'role' => $request->query('role', ''),
                'status' => $request->query('status', ''),
            ],
            'stats' => [
                'total' => User::query()->count(),
                'active' => User::query()->where('is_active', true)->count(),
                'pending_faces' => User::query()->whereHas('faceProfile', function ($query) {
                    $query->where('status', 'pending');
                })->count(),
            ],
        ]);
    }

    /**
     * Tampilkan formulir tambah pengguna.
     */
    public function create(): View
    {
        return view('users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Simpan pengguna baru.
     */
    public function store(StoreUserRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = User::query()->create($request->validated());

        $auditLogger->log('user.created', $user, [], [
            'name' => $user->name,
            'nip' => $user->nip,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active,
        ]);

        return redirect()
            ->route('users.index')
            ->with('status', "Akun {$user->name} berhasil dibuat.");
    }

    /**
     * Tampilkan formulir ubah pengguna.
     */
    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user->load('faceProfile'),
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Perbarui data pengguna.
     */
    public function update(UpdateUserRequest $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validated();
        $password = $data['password'] ?? null;
        unset($data['password']);

        if ($user->is($request->user()) && $data['role'] !== $user->role) {
            return back()->withErrors(['role' => 'Anda tidak dapat mengubah role akun sendiri.'])->withInput();
        }

        if ($user->is($request->user()) && ! $data['is_active']) {
            return back()->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.'])->withInput();
        }

        if ($error = $this->adminCoverageError($user, (bool) $data['is_active'], (string) $data['role'])) {
            return back()->withErrors(['user' => $error])->withInput();
        }

        $oldValues = $user->toArray();

        $user->fill($data);

        if (filled($password)) {
            $user->password = $password;
        }

        $user->save();

        $auditLogger->log('user.updated', $user, $oldValues, $user->fresh()?->toArray() ?? []);

        return redirect()
            ->route('users.index')
            ->with('status', "Akun {$user->name} berhasil diperbarui.");
    }

    /**
     * Nonaktifkan akun pengguna.
     */
    public function destroy(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        if ($error = $this->adminCoverageError($user, false, (string) $user->role)) {
            return back()->withErrors(['user' => $error]);
        }

        $user->update(['is_active' => false]);

        $auditLogger->log('user.deactivated', $user, ['is_active' => true], ['is_active' => false]);

        return redirect()
            ->route('users.index')
            ->with('status', "Akun {$user->name} berhasil dinonaktifkan.");
    }

    /**
     * Aktifkan atau nonaktifkan akun pengguna.
     */
    public function toggleActive(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $willBeActive = ! $user->is_active;

        if ($user->is($request->user()) && ! $willBeActive) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        if ($error = $this->adminCoverageError($user, $willBeActive, (string) $user->role)) {
            return back()->withErrors(['user' => $error]);
        }

        $user->update(['is_active' => $willBeActive]);

        $auditLogger->log(
            $willBeActive ? 'user.activated' : 'user.deactivated',
            $user,
            ['is_active' => ! $willBeActive],
            ['is_active' => $willBeActive],
        );

        return back()->with('status', "Status akun {$user->name} berhasil diperbarui.");
    }

    /**
     * Reset kata sandi pengguna dan tampilkan kata sandi sementara sekali.
     */
    public function resetPassword(User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $temporaryPassword = Str::password(12, symbols: false);

        $user->update(['password' => $temporaryPassword]);

        $auditLogger->log('user.password_reset', $user, [], [
            'user_id' => $user->id,
            'reset_by' => auth()->id(),
        ]);

        return redirect()
            ->route('users.edit', $user)
            ->with('status', 'Kata sandi sementara berhasil dibuat.')
            ->with('generated_password', $temporaryPassword);
    }

    /**
     * Prevent removing the last active administrator.
     */
    protected function adminCoverageError(User $user, bool $willBeActive, string $willBeRole): ?string
    {
        if (! $user->isAdmin() || ($willBeActive && $willBeRole === 'admin')) {
            return null;
        }

        $otherActiveAdmins = User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->whereKeyNot($user->getKey())
            ->count();

        return $otherActiveAdmins === 0
            ? 'Sistem harus memiliki minimal satu administrator aktif.'
            : null;
    }
}
