<?php

namespace App\Http\Middleware;

use App\Http\PartnerRegistration;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePartnerRegistrationAvailable
{
    public function __construct(private PartnerRegistration $registration) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->registration->isAvailable(), 404);

        return $next($request);
    }
}
