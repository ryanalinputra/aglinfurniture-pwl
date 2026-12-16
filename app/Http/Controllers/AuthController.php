<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = $this->authService->attempt(
            $validated['username'],
            $validated['password'],
        );

        if ($user === null) {
            return back()
                ->withErrors([
                    'username' => AuthService::GENERIC_LOGIN_ERROR,
                ])
                ->onlyInput('username');
        }

        $request->session()->regenerate();

        $intended = $request->session()->pull('url.intended');
        $fallback = route($this->authService->redirectRouteFor($user));

        if (is_string($intended) && $this->isIntendedCompatibleForUser($intended, $user, $request)) {
            return redirect()->to($intended);
        }

        return redirect()->to($fallback);
    }

    private function isIntendedCompatibleForUser(string $intended, User $user, Request $request): bool
    {
        $parsed = parse_url($intended);
        if ($parsed === false) {
            return false;
        }

        if (isset($parsed['host']) && strcasecmp($parsed['host'], $request->getHost()) !== 0) {
            return false;
        }

        $path = '/'.ltrim((string) ($parsed['path'] ?? '/'), '/');

        if ($path === '/logout' || str_starts_with($path, '/login')) {
            return false;
        }

        if (str_starts_with($path, '/owner') && ! $user->isOwner()) {
            return false;
        }

        if (str_starts_with($path, '/kasir') && ! $user->isKasir()) {
            return false;
        }

        return true;
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sesi.');
    }
}
