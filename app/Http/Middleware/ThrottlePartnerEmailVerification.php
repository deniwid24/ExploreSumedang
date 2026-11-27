<?php

namespace App\Http\Middleware;

use App\Http\PartnerEmailVerification;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ThrottlePartnerEmailVerification
{
    public function __construct(private PartnerEmailVerification $verification) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $this->verification->countVerificationAttempt($request->user('web'), $request->ip());

        return $next($request);
    }
}
