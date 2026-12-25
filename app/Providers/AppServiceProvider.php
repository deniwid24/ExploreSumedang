<?php

namespace App\Providers;

use App\Http\BinoConversation;
use App\Http\Middleware\RequireCurrentSession;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('bino-chat', fn (Request $request): array => [
            Limit::perMinute(6)->by(BinoConversation::key($request)),
            Limit::perMinute(20)->by('ip:'.hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'))),
        ]);

        RateLimiter::for('visitor-reviews', fn (Request $request): Limit => Limit::perMinutes(10, 10)
            ->by(hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'))));

        RateLimiter::for('about-complaints', fn (Request $request): Limit => Limit::perMinutes(10, 5)
            ->by(hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'))));

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'web' && $event->user instanceof User && request()->hasSession()) {
                request()->session()->put(RequireCurrentSession::KEY, (int) $event->user->session_revision);
            }
        });
    }
}
