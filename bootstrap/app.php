<?php

use App\Http\Middleware\DiscardPartnerEmailVerificationQuery;
use App\Http\Middleware\RequireCurrentSession;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->append(DiscardPartnerEmailVerificationQuery::class);
        $middleware->web(append: [RequireCurrentSession::class]);
        $middleware->trimStrings(except: ['otp']);
        $middleware->redirectGuestsTo(fn (Request $request): string => route($request->routeIs('admin.*') ? 'admin.login' : 'login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->dontFlash(['owner_whatsapp', 'business_name', 'business_address', 'otp', 'reason', 'public_address']);

        $exceptions->report(function (Throwable $exception): ?bool {
            if (! DiscardPartnerEmailVerificationQuery::appliesTo(request())) {
                return null;
            }

            Log::warning('Verifikasi email mitra gagal diproses.');

            return false;
        });

        $exceptions->render(function (Throwable $exception, Request $request): ?Response {
            if (! DiscardPartnerEmailVerificationQuery::appliesTo($request)) {
                return null;
            }

            if ($exception instanceof AuthenticationException) {
                return $request->expectsJson() ? null : to_route('login');
            }

            if ($exception instanceof ValidationException) {
                return $request->expectsJson()
                    ? null
                    : to_route('partner-email-verification.show')->withErrors($exception->errors());
            }

            $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 503;
            $headers = ['Cache-Control' => 'private, no-store'];
            if ($exception instanceof HttpExceptionInterface) {
                $headers += $exception->getHeaders();
            }

            $message = match ($status) {
                403, 404 => 'Verifikasi email tidak tersedia untuk akun ini.',
                405 => 'Metode permintaan tidak didukung.',
                419 => 'Sesi formulir berakhir. Buka kembali halaman verifikasi email.',
                429 => 'Terlalu banyak percobaan. Silakan coba lagi nanti.',
                default => 'Verifikasi email belum dapat diproses. Silakan coba lagi nanti.',
            };

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], $status, $headers);
            }

            return in_array($status, [403, 404, 419, 429, 500, 503], true)
                ? response()->view('errors.'.$status, ['description' => $message], $status, $headers)
                : response($message, $status, $headers);
        });

        $exceptions->report(function (QueryException $exception): ?bool {
            if (request()->routeIs('admin.*')) {
                Log::error('Operasi database admin gagal diproses.');

                return false;
            }
            if (! request()->routeIs('partner-applications.*')) {
                if (app()->environment('production')) {
                    Log::error('Operasi database gagal.', ['driver_code' => (int) ($exception->errorInfo[1] ?? 0)]);

                    return false;
                }

                return null;
            }

            Log::error('Penyimpanan registrasi mitra gagal.');

            return false;
        });

        $exceptions->render(function (QueryException $exception, Request $request): ?Response {
            if ($request->routeIs('admin.*')) {
                $message = 'Operasi admin belum dapat diproses. Silakan coba lagi nanti.';
                $headers = ['Cache-Control' => 'private, no-store'];

                return $request->expectsJson()
                    ? response()->json(['message' => $message], 503, $headers)
                    : response()->view('errors.503', ['description' => $message], 503, $headers);
            }
            if (! $request->routeIs('partner-applications.*')) {
                return null;
            }

            $message = 'Pengajuan belum dapat diproses. Silakan coba lagi nanti.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 503)
                : response()->view('errors.503', ['description' => $message], 503);
        });
    })->create();
