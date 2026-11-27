<?php

namespace Tests\Unit\Auth;

use App\Http\Controllers\Api\Auth\FacebookAuthController;
use App\Http\Controllers\Api\Auth\GoogleAuthController;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The Google and Facebook sign-in checks. Accounts are matched by email, so these
 * checks are what stop someone signing in as another person. Google and Facebook
 * are faked; nothing leaves the machine.
 */
class SocialTokenVerificationTest extends TestCase
{
    private const GOOGLE_CLIENT = 'our-client.apps.googleusercontent.com';
    private const FB_APP = '1234567890';

    private function invokePrivate(object $controller, string $method, ...$args)
    {
        $ref = new \ReflectionMethod($controller, $method);
        $ref->setAccessible(true);

        return $ref->invoke($controller, ...$args);
    }

    private function google(): GoogleAuthController
    {
        return app(GoogleAuthController::class);
    }

    private function googleConfig(): array
    {
        return ['client_id' => self::GOOGLE_CLIENT];
    }

    // ---------- Google ID token (Google's own button / One Tap) ----------

    private function fakeIdToken(array $overrides = []): void
    {
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response(array_merge([
                'iss' => 'https://accounts.google.com',
                'aud' => self::GOOGLE_CLIENT,
                'sub' => '1001',
                'email' => 'anna@example.com',
                'email_verified' => 'true', // tokeninfo sends strings
                'name' => 'Anna',
                'exp' => (string) (time() + 3600),
            ], $overrides)),
        ]);
    }

    public function test_id_token_for_our_client_with_verified_email_is_accepted(): void
    {
        $this->fakeIdToken();
        $user = $this->invokePrivate($this->google(), 'verifyGoogleToken', 'id-token', $this->googleConfig());

        $this->assertSame('anna@example.com', $user['email']);
        $this->assertSame('1001', $user['sub']);
    }

    public function test_id_token_with_unverified_email_is_rejected(): void
    {
        $this->fakeIdToken(['email_verified' => 'false']);
        $this->assertNull($this->invokePrivate($this->google(), 'verifyGoogleToken', 'id-token', $this->googleConfig()));
    }

    public function test_id_token_for_another_app_is_rejected(): void
    {
        $this->fakeIdToken(['aud' => 'someone-else.apps.googleusercontent.com']);
        $this->assertNull($this->invokePrivate($this->google(), 'verifyGoogleToken', 'id-token', $this->googleConfig()));
    }

    public function test_id_token_from_another_issuer_is_rejected(): void
    {
        $this->fakeIdToken(['iss' => 'https://evil.example']);
        $this->assertNull($this->invokePrivate($this->google(), 'verifyGoogleToken', 'id-token', $this->googleConfig()));
    }

    public function test_id_token_is_rejected_when_client_id_is_not_configured(): void
    {
        $this->fakeIdToken(['aud' => null]);
        $this->assertNull($this->invokePrivate($this->google(), 'verifyGoogleToken', 'id-token', ['client_id' => null]));
    }

    // ---------- Google access token (our designed button's popup) ----------

    private function fakeAccessToken(array $info = [], array $profile = []): void
    {
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response(array_merge([
                'aud' => self::GOOGLE_CLIENT,
                'azp' => self::GOOGLE_CLIENT,
                'sub' => '1001',
                'expires_in' => '3500',
            ], $info)),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response(array_merge([
                'sub' => '1001',
                'email' => 'anna@example.com',
                'email_verified' => true,
                'name' => 'Anna',
            ], $profile)),
        ]);
    }

    public function test_access_token_for_our_client_is_accepted(): void
    {
        $this->fakeAccessToken();
        $user = $this->invokePrivate($this->google(), 'verifyGoogleAccessToken', 'ya29.token', $this->googleConfig());

        $this->assertSame('anna@example.com', $user['email']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'userinfo') && $r->hasHeader('Authorization', 'Bearer ya29.token'));
    }

    public function test_access_token_for_another_app_is_rejected(): void
    {
        $this->fakeAccessToken(['aud' => 'other', 'azp' => 'other']);
        $this->assertNull($this->invokePrivate($this->google(), 'verifyGoogleAccessToken', 'ya29.token', $this->googleConfig()));
    }

    public function test_access_token_with_unverified_email_is_rejected(): void
    {
        $this->fakeAccessToken([], ['email_verified' => false]);
        $this->assertNull($this->invokePrivate($this->google(), 'verifyGoogleAccessToken', 'ya29.token', $this->googleConfig()));
    }

    public function test_access_token_whose_profile_is_someone_else_is_rejected(): void
    {
        $this->fakeAccessToken([], ['sub' => '2002']);
        $this->assertNull($this->invokePrivate($this->google(), 'verifyGoogleAccessToken', 'ya29.token', $this->googleConfig()));
    }

    public function test_rejected_access_token_is_rejected(): void
    {
        Http::fake(['oauth2.googleapis.com/tokeninfo*' => Http::response(['error' => 'invalid_token'], 400)]);
        $this->assertNull($this->invokePrivate($this->google(), 'verifyGoogleAccessToken', 'bad', $this->googleConfig()));
    }

    // ---------- Facebook ----------

    private function facebookConfig(): array
    {
        return ['client_id' => self::FB_APP, 'client_secret' => 'secret'];
    }

    private function fakeFacebook(array $debug = [], array $me = []): void
    {
        Http::fake([
            'graph.facebook.com/debug_token*' => Http::response(['data' => array_merge([
                'app_id' => self::FB_APP,
                'is_valid' => true,
                'user_id' => '555',
            ], $debug)]),
            'graph.facebook.com/me/picture*' => Http::response(['data' => ['url' => 'https://pic']]),
            'graph.facebook.com/me*' => Http::response(array_merge([
                'id' => '555',
                'name' => 'Anna',
                'email' => 'anna@example.com',
            ], $me)),
        ]);
    }

    public function test_facebook_token_for_our_app_is_accepted(): void
    {
        $this->fakeFacebook();
        $user = $this->invokePrivate(app(FacebookAuthController::class), 'verifyFacebookToken', 'fb-token', $this->facebookConfig());

        $this->assertSame('anna@example.com', $user['email']);
    }

    public function test_facebook_token_from_another_app_is_rejected(): void
    {
        $this->fakeFacebook(['app_id' => '999']);
        $this->assertNull($this->invokePrivate(app(FacebookAuthController::class), 'verifyFacebookToken', 'fb-token', $this->facebookConfig()));
    }

    public function test_invalid_facebook_token_is_rejected(): void
    {
        $this->fakeFacebook(['is_valid' => false]);
        $this->assertNull($this->invokePrivate(app(FacebookAuthController::class), 'verifyFacebookToken', 'fb-token', $this->facebookConfig()));
    }

    public function test_facebook_profile_without_email_is_rejected(): void
    {
        $this->fakeFacebook([], ['email' => null]);
        $this->assertNull($this->invokePrivate(app(FacebookAuthController::class), 'verifyFacebookToken', 'fb-token', $this->facebookConfig()));
    }

    public function test_facebook_is_refused_when_app_secret_is_missing(): void
    {
        $this->fakeFacebook();
        $this->assertNull($this->invokePrivate(app(FacebookAuthController::class), 'verifyFacebookToken', 'fb-token', ['client_id' => self::FB_APP]));
        Http::assertNothingSent();
    }
}
