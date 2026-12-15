<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        $demoAccounts = app()->environment('local')
            ? User::query()
                ->with(['role', 'divisi'])
                ->where('is_active', true)
                ->where('email', 'like', '%@paperbagabadi.test')
                ->whereHas('role', fn ($query) => $query->where('is_active', true))
                ->orderBy('role_id')
                ->get()
            : collect();

        return view('auth.login', [
            'demoAccounts' => $demoAccounts,
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        /** @var User $user */
        $user = Auth::user();
        $user->load(['role', 'divisi']);

        if (! $user->is_active || ! $user->role?->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Akun pegawai Anda tidak aktif. Hubungi Asisten Pimpinan.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        AuditLogger::record(
            action: 'login',
            user: $user,
            auditable: $user,
            nomorDokumen: $user->kode_pegawai,
            request: $request,
        );

        return redirect()->intended(route($user->dashboardRouteName()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user) {
            $user->loadMissing('role');
            AuditLogger::record(
                action: 'logout',
                user: $user,
                auditable: $user,
                nomorDokumen: $user->kode_pegawai,
                request: $request,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sistem.');
    }
}
