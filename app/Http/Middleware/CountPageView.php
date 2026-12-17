<?php

namespace App\Http\Middleware;

use App\Support\Availability;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Cuenta visitas a páginas públicas de forma anónima: no guarda IP, cookies ni identificadores.
 * Excluye robots, personal con sesión iniciada, el panel y a quien pide no ser rastreado (DNT / GPC).
 */
class CountPageView
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|monitor|headless|lighthouse|curl|wget|python|http-client/i';

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200 || $request->ajax()
            || $request->is('admin', 'admin/*', 'portal', 'portal/*', 'livewire/*', 'up', 'robots.txt', 'sitemap.xml')
            || $request->user() || $request->header('DNT') === '1' || $request->header('Sec-GPC') === '1'
            || preg_match(self::BOTS, (string) $request->userAgent()) || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return;
        }

        try {
            DB::table('page_views')->upsert(
                [['day' => now(Availability::TZ)->toDateString(), 'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 191), 'views' => 1]],
                ['day', 'path'],
                ['views' => DB::raw('page_views.views + 1')],
            );
        } catch (Throwable $e) {
            Log::debug('Visita no contada: '.$e->getMessage());
        }
    }
}
