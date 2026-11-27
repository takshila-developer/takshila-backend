<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Sign-in is rate limited per visitor so passwords can't be brute-forced.
 * Validation fails before any database work, so this needs no database.
 */
class AuthRateLimitTest extends TestCase
{
    public function test_spa_login_is_limited_to_ten_attempts_a_minute(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->postJson('/api/v1/spa/login', [])->assertStatus(422);
        }

        $this->postJson('/api/v1/spa/login', [])->assertStatus(429);
    }

    public function test_failed_sign_ins_do_not_block_forgot_password(): void
    {
        // Each limit keeps its own counter. They used to share one per visitor, so after
        // 10 wrong passwords the person couldn't even ask for a reset link.
        for ($i = 1; $i <= 11; $i++) {
            $this->postJson('/api/v1/spa/login', []);
        }

        $this->postJson('/api/v1/password/forgot', [])->assertStatus(422);
        $this->postJson('/api/v1/register', [])->assertStatus(422);
    }

    public function test_forgot_password_is_limited_to_five_requests_a_minute(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->assertNotSame(429, $this->postJson('/api/v1/password/forgot', [])->status());
        }

        $this->postJson('/api/v1/password/forgot', [])->assertStatus(429);
    }

    public function test_google_verify_is_limited_to_twenty_requests_a_minute(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->postJson('/api/v1/auth/google/verify', [])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/google/verify', [])->assertStatus(429);
    }

    public function test_artisan_login_is_limited_to_ten_attempts_a_minute(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/artisan/login', [])->assertStatus(422);
            $this->postJson('/api/v1/artisan/spa/login', [])->assertStatus(422);
        }

        $this->postJson('/api/v1/artisan/login', [])->assertStatus(429);
    }

    public function test_admin_portal_login_is_limited_to_five_attempts_a_minute(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/portal/login', [])->assertStatus(422);
        }

        $this->postJson('/portal/login', [])->assertStatus(429);
    }
}
