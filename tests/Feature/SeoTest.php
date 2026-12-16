<?php

namespace Tests\Feature;

use App\Models\Post;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    public function test_prototype_blocks_indexing(): void
    {
        config(['clinic.seo.indexable' => false]);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
        $this->get('/')->assertSee('noindex, nofollow', false);
    }

    public function test_indexable_site_exposes_sitemap_and_metadata(): void
    {
        config(['clinic.seo.indexable' => true]);
        $this->get('/robots.txt')->assertSee('Disallow: /admin')->assertSee('Sitemap: '.route('sitemap'));

        $draft = Post::query()->first();
        $draft->update(['published_at' => null]);
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString(route('privacy'), $xml);
        $this->assertStringNotContainsString(route('blog.show', $draft), $xml);
        $this->assertStringNotContainsString('/admin', $xml);

        $home = $this->get('/')->assertSee('index, follow', false)->assertSee('og:title', false)->assertSee('rel="canonical"', false)->getContent();
        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $home, $m);
        $this->assertSame('MedicalClinic', json_decode($m[1], true)['@type']);
    }
}
