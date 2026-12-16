<?php

namespace Tests\Feature;

use Tests\TestCase;

class SpaUserTest extends TestCase
{
    public function test_a_guest_gets_no_content_instead_of_a_401(): void
    {
        $this->getJson('/api/v1/spa/user')->assertNoContent();
    }
}
