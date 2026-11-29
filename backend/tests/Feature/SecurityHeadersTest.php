<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_html_has_a_script_hash_and_supported_resource_sources(): void
    {
        config(['site.document' => __DIR__.'/../Fixtures/site.html']);
        $response = $this->get('/contact')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeaderMissing('Strict-Transport-Security')
            ->assertHeaderMissing('X-ADB-Website');
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("'sha256-".base64_encode(hash('sha256', 'void 0', true))."'", $csp);
        $this->assertStringContainsString('https://fonts.googleapis.com', $csp);
        $this->assertStringContainsString('https://open.er-api.com', $csp);
        $this->assertStringContainsString('https://www.youtube-nocookie.com https://player.vimeo.com', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
    }

    public function test_production_redirect_uses_configured_host_and_secure_responses_get_hsts(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'app.url' => 'https://adb.example.test',
            'app.debug' => false,
            'session.secure' => true,
            'site.document' => __DIR__.'/../Fixtures/site.html',
        ]);
        $this->get('http://untrusted.example.test/contact?subject=hello')
            ->assertStatus(308)
            ->assertRedirect('https://adb.example.test/contact?subject=hello');
        $this->get('https://adb.example.test/contact')->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');

        $response = $this->get('https://adb.example.test/admin/login')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $cookie = $response->getCookie(config('session.cookie'));
        $this->assertTrue($cookie->isSecure());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_unsafe_stored_schemes_never_reach_public_media_or_social_links(): void
    {
        $this->seed();
        $settings = SiteSetting::firstOrFail();
        $data = $settings->content;
        $data['company']['instagram'] = 'javascript:void(0)';
        $data['company']['facebook'] = 'https://www.facebook.com/example';
        $data['images']['office'] = '//outside.example.test/photo.jpg';
        $settings->update(['content' => $data]);

        $property = Property::where('published', true)->firstOrFail();
        $property->update([
            'images' => [['path' => '/adb/heights.jpg'], ['path' => '/uploads/../.env']],
            'videos' => [['url' => 'javascript:void(0)'], ['url' => 'https://youtu.be/dQw4w9WgXcQ']],
        ]);
        $this->getJson('/api/settings')->assertOk()
            ->assertJsonPath('company.instagram', null)
            ->assertJsonPath('company.facebook', 'https://www.facebook.com/example')
            ->assertJsonPath('images.office', null);
        $this->getJson('/api/properties/'.$property->slug)->assertOk()
            ->assertJsonCount(1, 'videos')->assertJsonCount(1, 'images');
    }
}
