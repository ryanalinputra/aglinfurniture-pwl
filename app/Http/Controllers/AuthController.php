<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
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

        return redirect()->intended(route($this->authService->redirectRouteFor($user)));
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
