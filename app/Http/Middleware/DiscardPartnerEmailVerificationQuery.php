<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DiscardPartnerEmailVerificationQuery
{
    public static function appliesTo(Request $request): bool
    {
        return $request->is('verifikasi-email', 'verifikasi-email/kirim-ulang');
    }

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::appliesTo($request)) {
            return $next($request);
        }

        $request->query->replace([]);
        $request->server->remove('QUERY_STRING');

        $response = $next($request);
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
