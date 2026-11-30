<?php

use App\Models\CmsEvent;
use App\Models\Notice;
use Database\Seeders\DemoSchoolSeeder;
use Database\Seeders\PhaseOneDemoSeeder;
use Database\Seeders\PlanSeeder;

beforeEach(function (): void {
    config()->set('schoolos.demo_mode', true);
    $this->seed(PlanSeeder::class);
    $this->seed(PhaseOneDemoSeeder::class);
    $this->seed(DemoSchoolSeeder::class);
});

it('serves all public pages with HTTP 200, single H1, and no double-escaped &amp; entities', function (): void {
    $routes = [
        '/',
        '/about',
        '/academics',
        '/facilities',
        '/admissions',
        '/apply',
        '/pay',
        '/results',
        '/gallery',
        '/events',
        '/notices',
        '/news',
        '/staff',
        '/achievements',
        '/testimonials',
        '/contact',
        '/privacy-policy',
        '/terms',
    ];

    $notice = Notice::query()->withoutGlobalScopes()->whereNotNull('published_at')->first();
    if ($notice !== null) {
        $routes[] = "/notices/{$notice->id}";
    }

    $news = CmsEvent::query()->withoutGlobalScopes()->where('type', 'news')->where('is_published', true)->first();
    if ($news !== null) {
        $routes[] = "/news/{$news->id}";
    }

    foreach ($routes as $url) {
        $response = $this->get($url);
        $response->assertStatus(200);

        $html = $response->getContent();
        expect($html)->not->toContain('&amp;amp;', "Found double-escaped &amp;amp; on {$url}");

        $h1Matches = preg_match_all('/<h1\b[^>]*>/i', $html);
        expect($h1Matches)->toBe(1, "Expected exactly 1 <h1> on {$url}, found {$h1Matches}");
    }

    $this->get('/sitemap.xml')
        ->assertStatus(200)
        ->assertHeader('Content-Type', 'application/xml; charset=utf-8');
});

it('renders custom 404 page for unknown public routes', function (): void {
    $this->get('/this-page-definitely-does-not-exist-xyz')
        ->assertStatus(404)
        ->assertSee('Page Not Found');
});

