<?php

namespace App\Http\Controllers;

use App\Http\BinoCatalog;
use App\Http\BinoConversation;
use App\Http\BinoQuery;
use App\Http\BinoResponse;
use App\Http\GeminiProvider;
use App\Http\PublicCatalog;
use App\Http\Requests\AskBinoRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class BinoAiController extends Controller
{
    public const CATALOG_TOPICS = [
        ['food', 'Tahu Renyah Legendaris', 'tahu'],
        ['nature', 'Wisata Alam Citengah', 'Citengah'],
        ['craft', 'Sentra Anyaman Bambu', 'anyaman'],
        ['souvenir', 'Oleh-Oleh Khas', 'oleh-oleh'],
    ];

    public function __invoke(Request $request, PublicCatalog $catalog, BinoCatalog $bino, GeminiProvider $provider): View
    {
        $destination = $catalog->withRatings($bino->destinations())->latest('published_at')->latest('id')->first();
        $culinary = $catalog->withRatings($bino->businesses())
            ->whereHas('category', fn (Builder $query): Builder => $query->where('slug', 'kuliner'))
            ->withExists(['products as has_public_menu' => fn (Builder $query) => $query->published()])
            ->latest('published_at')->latest('id')->first();

        return view('bino-ai.index', [
            'prompts' => self::CATALOG_TOPICS,
            'destination' => $destination === null ? null : $catalog->card($destination),
            'culinary' => $culinary === null ? null : $catalog->card($culinary) + ['hasMenu' => $culinary->has_public_menu],
            'providerEnabled' => $provider->configuration() === 'configured',
            'isPreview' => app()->environment(['local', 'testing']) && $request->query('preview') === 'figma'
                && $provider->configuration() !== 'configured',
        ]);
    }

    public function ask(
        AskBinoRequest $request,
        BinoConversation $conversation,
        BinoCatalog $catalog,
        GeminiProvider $provider,
        BinoResponse $response,
    ): JsonResponse {
        try {
            $answer = $conversation->exclusively($request, function () use ($request, $conversation, $catalog, $provider, $response): array {
                $prior = $conversation->read($request);
                $query = BinoQuery::from($request->validated('message'), $prior);
                $needsTarget = $prior === null && $query->category === null && $query->terms === []
                    && $query->budget === null && $query->rating === null && $query->focus !== 'recommend';
                $candidates = $query->unsupported || $needsTarget ? collect() : $catalog->search($query);
                if ($candidates->isEmpty()) {
                    return $response->present($query, [], 'catalog', clarify: $needsTarget);
                }

                $allowed = $candidates->keys()->all();
                $generated = $provider->generate($query, $candidates->map($catalog->facts(...))->values()->all());
                $selection = $generated['status'] === 'received'
                    ? $response->validate($generated['payload'], $allowed)
                    : ['status' => $generated['status'], 'ids' => []];
                $source = in_array($selection['status'], ['selected', 'clarify'], true) ? 'gemini' : 'catalog';
                $clarify = $selection['status'] === 'clarify';
                $ids = $source === 'gemini' ? $selection['ids'] : array_slice($allowed, 0, 3);
                $cards = $catalog->cards($query, $ids);
                $conversation->remember($request, $query, array_column($cards, 'id'));

                return $response->present($query, $cards, $source, $clarify, $source === 'catalog' ? $selection['status'] : null);
            });
        } catch (Throwable) {
            return response()->json(['message' => 'Bino belum bisa menjawab. Silakan coba lagi.'], 503);
        }

        return $answer === false
            ? response()->json(['message' => 'Bino masih memproses permintaan sebelumnya.'], 409)
            : response()->json($answer, options: JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    public function reset(Request $request, BinoConversation $conversation): JsonResponse
    {
        try {
            $cleared = $conversation->exclusively($request, function () use ($conversation, $request): bool {
                $conversation->reset($request);

                return true;
            });
        } catch (Throwable) {
            return response()->json(['message' => 'Percakapan belum bisa direset. Coba lagi.'], 503);
        }

        return $cleared
            ? response()->json(['reset' => true])
            : response()->json(['message' => 'Tunggu hingga jawaban sebelumnya selesai.'], 409);
    }
}
