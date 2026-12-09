<?php

namespace App\Services\Auth;

use App\Models\AuthRefreshToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

/**
 * HttpOnly refresh cookie for the SPA session.
 *
 * The session cookie is the main token. Once a day, a still-valid refresh
 * token slides its own expiry and the session expiry by SESSION_LIFETIME
 * (15 days). A user who comes back within that window stays signed in.
 */
class RefreshTokenService
{
    public const COOKIE = 'refresh_token';

    public const SESSION_ROTATED_AT = 'auth_refresh_rotated_at';

    public const SESSION_ISSUED = 'auth_refresh_issued';

    /** How often the main session window is renewed. */
    public const ROTATION_HOURS = 24;

    public function lifetimeMinutes(): int
    {
        return max(1, (int) config('session.lifetime', 21600));
    }

    /** Signs the user out everywhere: refresh cookies, API tokens and, with the database driver, sessions. */
    public function revokeAllFor(User $user): void
    {
        AuthRefreshToken::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $user->tokens()->delete();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    public function issue(Request $request, User $user): SymfonyCookie
    {
        $this->revokePlain($request->cookie(self::COOKIE));

        AuthRefreshToken::query()
            ->where('user_id', $user->id)
            ->where(function ($query) {
                $query->whereNotNull('revoked_at')
                    ->orWhere('expires_at', '<=', now());
            })
            ->delete();

        $plain = Str::random(64);
        $rotatedAt = now();

        AuthRefreshToken::query()->create([
            'user_id' => $user->id,
            'token_hash' => $this->hash($plain),
            'expires_at' => $rotatedAt->copy()->addMinutes($this->lifetimeMinutes()),
            'last_rotated_at' => $rotatedAt,
        ]);

        $this->rememberRotation($request, $rotatedAt);

        return $this->makeCookie($plain, $this->lifetimeMinutes());
    }

    public function revokeFromRequest(Request $request): SymfonyCookie
    {
        $this->revokePlain($request->cookie(self::COOKIE));

        if ($request->hasSession()) {
            $request->session()->forget([
                self::SESSION_ROTATED_AT,
                self::SESSION_ISSUED,
            ]);
        }

        return $this->forgetCookie();
    }

    /**
     * Restore or slide the session from the refresh cookie.
     * No-ops when this browser was already renewed within the last day.
     */
    public function sync(Request $request): void
    {
        if (! $request->hasSession() || $this->recentlyRenewed($request)) {
            return;
        }

        $plain = $request->cookie(self::COOKIE);
        $user = Auth::guard('web')->user();

        if (! $plain) {
            if ($user && ! $request->session()->get(self::SESSION_ISSUED)) {
                Cookie::queue($this->issue($request, $user));
            }

            return;
        }

        $record = $this->findActive($plain);

        if ($record && $record->user && ! $record->user->active) {
            $this->revokeRecord($record);
            Cookie::queue($this->forgetCookie());
            $request->session()->forget([
                self::SESSION_ROTATED_AT,
                self::SESSION_ISSUED,
            ]);

            if (Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return;
        }

        if (! $record) {
            if ($user) {
                Cookie::queue($this->issue($request, $user));

                return;
            }

            Cookie::queue($this->forgetCookie());
            $request->session()->forget([
                self::SESSION_ROTATED_AT,
                self::SESSION_ISSUED,
            ]);

            return;
        }

        if ($user && $user->id !== $record->user_id) {
            Cookie::queue($this->issue($request, $user));

            return;
        }

        $due = $record->last_rotated_at === null
            || $record->last_rotated_at->lte(now()->subHours(self::ROTATION_HOURS));

        if ($due) {
            $rotatedAt = now();
            $record->forceFill([
                'expires_at' => $rotatedAt->copy()->addMinutes($this->lifetimeMinutes()),
                'last_rotated_at' => $rotatedAt,
            ])->save();

            Cookie::queue($this->makeCookie($plain, $this->lifetimeMinutes()));
        }

        $this->rememberRotation($request, $record->last_rotated_at);

        if (! Auth::guard('web')->check()) {
            Auth::guard('web')->login($record->user);
            $request->session()->regenerate();
            $this->rememberRotation($request, $record->last_rotated_at);
        }
    }

    public function forgetCookie(): SymfonyCookie
    {
        return Cookie::make(
            self::COOKIE,
            '',
            -2628000,
            config('session.path', '/'),
            config('session.domain'),
            config('session.secure'),
            true,
            false,
            config('session.same_site', 'lax')
        );
    }

    private function recentlyRenewed(Request $request): bool
    {
        if (! Auth::guard('web')->check() || ! $request->cookies->has(self::COOKIE)) {
            return false;
        }

        $rotatedAt = $request->session()->get(self::SESSION_ROTATED_AT);

        if (! is_string($rotatedAt)) {
            return false;
        }

        try {
            return Carbon::parse($rotatedAt)->greaterThan(now()->subHours(self::ROTATION_HOURS));
        } catch (\Throwable) {
            return false;
        }
    }

    private function findActive(string $plain): ?AuthRefreshToken
    {
        return AuthRefreshToken::query()
            ->with('user')
            ->where('token_hash', $this->hash($plain))
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    private function revokePlain(?string $plain): void
    {
        if (! $plain) {
            return;
        }

        AuthRefreshToken::query()
            ->where('token_hash', $this->hash($plain))
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    private function revokeRecord(AuthRefreshToken $record): void
    {
        if ($record->revoked_at === null) {
            $record->forceFill(['revoked_at' => now()])->save();
        }
    }

    private function rememberRotation(Request $request, Carbon $rotatedAt): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $request->session()->put(self::SESSION_ROTATED_AT, $rotatedAt->toIso8601String());
        $request->session()->put(self::SESSION_ISSUED, true);
    }

    private function makeCookie(string $value, int $minutes): SymfonyCookie
    {
        return Cookie::make(
            self::COOKIE,
            $value,
            $minutes,
            config('session.path', '/'),
            config('session.domain'),
            config('session.secure'),
            true,
            false,
            config('session.same_site', 'lax')
        );
    }

    private function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
