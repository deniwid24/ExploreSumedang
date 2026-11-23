<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->dontFlash(['owner_whatsapp', 'business_name', 'business_address']);

        $exceptions->report(function (QueryException $exception): ?bool {
            if (! request()->routeIs('partner-applications.*')) {
                return null;
            }

            Log::error('Penyimpanan registrasi mitra gagal.');

            return false;
        });

        $exceptions->render(function (QueryException $exception, Request $request): ?Response {
            if (! $request->routeIs('partner-applications.*')) {
                return null;
            }

            $message = 'Pengajuan belum dapat diproses. Silakan coba lagi nanti.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 503)
                : response($message, 503);
        });
    })->create();
