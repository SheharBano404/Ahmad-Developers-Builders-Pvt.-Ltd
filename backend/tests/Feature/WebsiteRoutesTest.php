<?php

namespace Tests\Feature;

use Tests\TestCase;

class WebsiteRoutesTest extends TestCase
{
    public function test_frontend_routes_serve_the_built_shell_only_for_browser_paths(): void
    {
        config(['site.document' => __DIR__.'/../Fixtures/site.html']);

        $this->get('/contact')->assertOk()->assertSee('ADB frontend');
        $this->get('/properties/test-listing')->assertOk()->assertSee('ADB frontend');
        $this->get('/')->assertOk()->assertSee('ADB frontend');
        $this->get('/api/unknown')->assertNotFound();
        $this->get('/admin/unknown')->assertNotFound();
        $this->get('/uploads/missing.jpg')->assertNotFound();
        $this->get('/assets/missing.js')->assertNotFound();
    }
}
