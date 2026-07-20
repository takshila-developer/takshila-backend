<?php

namespace App\Http\Middleware;

use App\Support\AdminPermissions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::guard('admin')->check()) {
            return redirect()->route('admin.login.form');
        }

        Auth::shouldUse('admin');

        $user = Auth::guard('admin')->user();

        if (
            ! $user
            || ! $user->active
            || ! $user->hasRole(AdminPermissions::SUPER_ADMIN_ROLE, AdminPermissions::GUARD)
        ) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login.form')
                ->withErrors(['email' => 'You do not have the super_admin role required for the admin portal.']);
        }

        return $next($request);
    }
}
