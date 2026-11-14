<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Krátká HTTP cache pro veřejné čtecí endpointy (prohlížeč / CDN / proxy).
 * Data se na serveru navíc cachují a při změně okamžitě zneplatňují (viz PublicCache).
 */
class PublicApiCache
{
    public function handle(Request $request, Closure $next, int $maxAge = 60): Response
    {
        $response = $next($request);

        if ($request->isMethodCacheable() && $response->isSuccessful()) {
            $response->headers->set('Cache-Control', "public, max-age={$maxAge}, stale-while-revalidate=300");
        }

        return $response;
    }
}
