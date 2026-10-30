<?php

namespace Tests\Unit\Studio;

use App\Services\Design\Studio\TrustedImageUrl;
use Tests\TestCase;

class TrustedImageUrlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cdn.bunny.url' => 'https://takshila.b-cdn.net',
            'filesystems.disks.s3.url' => null,
            'filesystems.disks.s3.bucket' => 'takshila-images',
            'filesystems.disks.s3.region' => 'eu-north-1',
            'app.url' => 'https://api.takshila.test',
            'services.frontend.url' => 'https://takshila.test',
        ]);
    }

    public function test_platform_image_hosts_are_trusted(): void
    {
        foreach ([
            'https://takshila.b-cdn.net/designs/a.png',
            'https://takshila-images.s3.eu-north-1.amazonaws.com/designs/a.png',
            'https://takshila-images.s3.amazonaws.com/designs/a.png',
            'https://takshila.test/assets/ring.png',
        ] as $url) {
            $this->assertTrue(TrustedImageUrl::isTrusted($url), $url);
        }
    }

    public function test_anything_that_could_steer_the_server_elsewhere_is_refused(): void
    {
        foreach ([
            'http://takshila.b-cdn.net/a.png',
            'https://evil.example.com/a.png',
            'https://takshila.b-cdn.net.evil.example.com/a.png',
            'https://user:pass@takshila.b-cdn.net/a.png',
            'https://takshila.b-cdn.net:8443/a.png',
            'https://127.0.0.1/a.png',
            'https://169.254.169.254/latest/meta-data',
            'https://localhost/a.png',
            'file:///etc/passwd',
            '//takshila.b-cdn.net/a.png',
            'not a url',
            '',
        ] as $url) {
            $this->assertFalse(TrustedImageUrl::isTrusted($url), $url);
        }
    }
}
