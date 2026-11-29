<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        $demoAccounts = app()->isProduction()
            ? collect()
            : User::query()
                ->where('is_active', true)
                ->whereIn('email', [
                    'admin@autoinventory.local',
                    'supervisor@autoinventory.local',
                    'gudang@autoinventory.local',
                ])
                ->orderBy('id')
                ->get(['name', 'email', 'role']);

        return view('auth.login', [
            'demoAccounts' => $demoAccounts,
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $request->user()?->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('inventory.dashboard'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Quickly switch between demo role accounts in non-production environments.
     */
    public function switchDemoRole(Request $request): RedirectResponse
    {
        abort_if(app()->isProduction(), 403);

        $role = UserRole::from((string) $request->input('role'));

        $targetUser = User::query()
            ->where('role', $role->value)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($targetUser === null) {
            return back()->with('error', "Tidak ada pengguna aktif dengan role {$role->label()}.");
        }

        Auth::login($targetUser);
        $request->session()->regenerate();
        $targetUser->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('inventory.dashboard')
            ->with('success', "Berhasil beralih akses ke akun {$targetUser->name} ({$targetUser->role->label()}).");
    }
}
