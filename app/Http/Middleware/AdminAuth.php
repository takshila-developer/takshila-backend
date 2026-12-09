<?php

namespace App\Http\Middleware;

use App\Support\AdminPermissions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuth
{
    public const STARTED_AT = 'admin_session_started_at';

    public const LAST_SEEN_AT = 'admin_session_last_seen_at';

    public function handle(Request $request, Closure $next)
    {
        if (! Auth::guard('admin')->check()) {
            return redirect()->route('admin.login.form');
        }

        Auth::shouldUse('admin');

        $user = Auth::guard('admin')->user();

        if (! AdminPermissions::canAccessPortal($user)) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login.form')
                ->withErrors(['email' => 'Invalid credentials']);
        }

        if ($this->sessionExpired($request)) {
            Auth::guard('admin')->logout();
            $request->session()->forget([self::STARTED_AT, self::LAST_SEEN_AT]);
            $request->session()->regenerateToken();

            return redirect()->route('admin.login.form')
                ->withErrors(['email' => 'Your session has expired. Please sign in again.']);
        }

        $request->session()->put(self::LAST_SEEN_AT, now()->getTimestamp());

        return $next($request);
    }

    /** Staff sessions end after a period of inactivity, and in any case some hours after sign-in. */
    private function sessionExpired(Request $request): bool
    {
        $now = now()->getTimestamp();
        $startedAt = (int) $request->session()->get(self::STARTED_AT, $now);
        $lastSeenAt = (int) $request->session()->get(self::LAST_SEEN_AT, $now);

        if (! $request->session()->has(self::STARTED_AT)) {
            $request->session()->put(self::STARTED_AT, $now);
        }

        return $now - $lastSeenAt > 60 * (int) config('session.admin_idle_minutes', 60)
            || $now - $startedAt > 60 * (int) config('session.admin_max_minutes', 720);
    }
}
