<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * List users with role filter and search.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = UserRole::tryFrom((string) $request->query('role', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter !== null, fn ($query) => $query->where('role', $roleFilter->value))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'roleCounts' => $roleCounts,
            'roleFilter' => $roleFilter,
            'search' => $search,
            'permissionMatrix' => AppServiceProvider::PERMISSIONS,
        ]);
    }

    /**
     * Create a new user account with a role.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::query()->create([
            ...$request->validated(),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return back()->with('success', "Pengguna {$user->name} berhasil dibuat dengan role {$user->role->label()}.");
    }

    /**
     * Update user profile, role and status.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $isSelf = $request->user()->is($user);
        $newRole = UserRole::from($validated['role']);
        $isActive = $request->boolean('is_active');

        if ($isSelf && ($newRole !== UserRole::Administrator || ! $isActive)) {
            return back()->with('error', 'Anda tidak dapat menurunkan role atau menonaktifkan akun Anda sendiri.');
        }

        if ($user->isAdministrator() && ($newRole !== UserRole::Administrator || ! $isActive) && $this->activeAdministratorCount() <= 1) {
            return back()->with('error', 'Minimal harus ada 1 Administrator aktif di sistem.');
        }

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $newRole,
            'is_active' => $isActive,
        ];

        if (! empty($validated['password'])) {
            $attributes['password'] = $validated['password'];
        }

        $user->update($attributes);

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Delete a user account.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->isAdministrator() && $this->activeAdministratorCount() <= 1) {
            return back()->with('error', 'Minimal harus ada 1 Administrator aktif di sistem.');
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', "Pengguna {$name} telah dihapus.");
    }

    protected function activeAdministratorCount(): int
    {
        return User::query()
            ->where('role', UserRole::Administrator->value)
            ->where('is_active', true)
            ->count();
    }
}
