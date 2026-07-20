<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::guard('admin')->attempt($credentials)) {
            $user = Auth::guard('admin')->user();

            if ($response = $this->rejectIfNotSuperAdmin($request, $user)) {
                return $response;
            }

            Auth::shouldUse('admin');
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }

        return back()->withErrors(['email' => 'Invalid credentials']);
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login.form');
    }

    private function rejectIfNotSuperAdmin(Request $request, ?User $user): ?RedirectResponse
    {
        if (! $user) {
            return redirect()
                ->route('admin.login.form')
                ->withErrors(['email' => 'Invalid credentials']);
        }

        $fail = function (string $message) use ($request): RedirectResponse {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('admin.login.form')
                ->withErrors(['email' => $message]);
        };

        if (! $user->active) {
            return $fail('Your account has been deactivated.');
        }

        if (! $user->hasRole(AdminPermissions::SUPER_ADMIN_ROLE, AdminPermissions::GUARD)) {
            return $fail('You do not have the super_admin role required for the admin portal.');
        }

        return null;
    }
}
