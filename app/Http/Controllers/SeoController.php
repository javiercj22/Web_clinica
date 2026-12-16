<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Specialty;
use Illuminate\Http\Response;

/** robots.txt y sitemap.xml dinámicos. Mientras el sitio no sea indexable (prototipo), se bloquea a los buscadores. */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = config('clinic.seo.indexable')
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /livewire', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $urls = collect(['home', 'about', 'specialties.index', 'team', 'promotions', 'facilities', 'blog.index', 'contact', 'appointment', 'privacy'])
            ->map(fn ($r) => ['loc' => route($r), 'lastmod' => null]);

        $urls = $urls->merge(Specialty::active()->get(['slug', 'updated_at'])
            ->map(fn ($s) => ['loc' => route('specialties.show', $s), 'lastmod' => $s->updated_at]));
        $urls = $urls->merge(Post::published()->get(['slug', 'updated_at'])
            ->map(fn ($p) => ['loc' => route('blog.show', $p), 'lastmod' => $p->updated_at]));

        return response()->view('seo.sitemap', ['urls' => $urls], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
