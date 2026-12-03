<?php

namespace App\Http;

use Illuminate\Support\Facades\Cache;
use Throwable;

final class BinoUsage
{
    public function limit(): int
    {
        return max(1, min(10_000, (int) config('bino.daily_requests')));
    }

    public function reserve(): bool
    {
        $driver = config('cache.stores.'.config('cache.default').'.driver');
        if (! in_array($driver, ['database', 'redis', 'memcached', 'dynamodb'], true)
            && ! (app()->environment(['local', 'testing']) && $driver === 'array')) {
            return false;
        }

        try {
            $window = now('UTC');
            $key = $this->key($window->toDateString());

            return Cache::lock($key.':lock', 15)->get(function () use ($key, $window): bool {
                $used = (int) Cache::get($key, 0);
                if ($used >= $this->limit()) {
                    return false;
                }

                return Cache::put($key, $used + 1, $window->copy()->addDay()->startOfDay());
            }) === true;
        } catch (Throwable) {
            return false;
        }
    }

    public function used(): int
    {
        return (int) Cache::get($this->key(now('UTC')->toDateString()), 0);
    }

    private function key(string $day): string
    {
        return 'bino:provider-attempts:'.$day;
    }
}
