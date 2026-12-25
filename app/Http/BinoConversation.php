<?php

namespace App\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class BinoConversation
{
    private const TTL_MINUTES = 20;

    private const MAX_HISTORY_MESSAGES = 8;

    public static function key(Request $request): string
    {
        return 'bino:conversation:'.hash_hmac('sha256', $request->session()->getId(), (string) config('app.key'));
    }

    public function exclusively(Request $request, Closure $operation): mixed
    {
        return Cache::lock(self::key($request).':lock', 40)->get($operation);
    }

    /** @return array{category: ?string, budget: ?int, rating: ?float, ids: list<string>, history?: list<array{role: string, text: string}>}|null */
    public function read(Request $request): ?array
    {
        return Cache::get(self::key($request));
    }

    /** @param list<string> $ids
     * @param  list<array{role: string, text: string}>  $history
     */
    public function remember(Request $request, BinoQuery $query, array $ids, string $message, string $answer): void
    {
        $history = $this->history($request);
        $history[] = ['role' => 'user', 'text' => mb_substr($message, 0, 500)];
        $history[] = ['role' => 'model', 'text' => mb_substr($answer, 0, 1200)];
        Cache::put(self::key($request), [
            'category' => $query->category, 'budget' => $query->budget, 'rating' => $query->rating, 'ids' => array_slice($ids, 0, 6),
            'history' => array_slice($history, -self::MAX_HISTORY_MESSAGES),
        ], now()->addMinutes(self::TTL_MINUTES));
    }

    /** @return list<array{role: string, text: string}> */
    private function history(Request $request): array
    {
        $context = Cache::get(self::key($request), []);
        $history = is_array($context) ? ($context['history'] ?? []) : [];

        if (! is_array($history) || ! array_is_list($history)) {
            return [];
        }

        return array_values(array_filter($history, static fn (mixed $turn): bool => is_array($turn)
            && in_array($turn['role'] ?? null, ['user', 'model'], true)
            && is_string($turn['text'] ?? null)));
    }

    public function reset(Request $request): void
    {
        Cache::forget(self::key($request));
    }
}
