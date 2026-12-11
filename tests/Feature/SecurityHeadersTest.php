<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private function directive(string $csp, string $name): string
    {
        foreach (array_map('trim', explode(';', $csp)) as $d) {
            if (str_starts_with($d, $name . ' ')) {
                return $d;
            }
        }
        return '';
    }

    public function test_csp_allows_instagram_cdn_images_and_videos(): void
    {
        $csp = $this->get('/up')->headers->get('Content-Security-Policy');

        $this->assertNotNull($csp);
        foreach (['img-src', 'media-src'] as $name) {
            $directive = $this->directive($csp, $name);
            $this->assertStringContainsString('https://*.cdninstagram.com', $directive, "$name must allow Instagram CDN");
            $this->assertStringContainsString('https://*.fbcdn.net', $directive, "$name must allow Facebook CDN");
        }
    }
}
