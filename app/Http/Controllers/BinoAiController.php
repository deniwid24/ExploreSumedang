<?php

namespace App\Http\Controllers;

use App\Http\BinoCatalog;
use App\Http\BinoConversation;
use App\Http\BinoQuery;
use App\Http\BinoResponse;
use App\Http\GeminiProvider;
use App\Http\PublicCatalog;
use App\Http\Requests\AskBinoRequest;
use App\Models\BinoQuickPrompt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class BinoAiController extends Controller
{
    public const CATALOG_TOPICS = [
        ['food', 'Kuliner Tahu', 'tahu'],
        ['nature', 'Wisata di Citengah', 'Citengah'],
        ['craft', 'Kerajinan Anyaman', 'anyaman'],
        ['souvenir', 'Oleh-Oleh Khas', 'oleh-oleh'],
    ];

    public function __invoke(PublicCatalog $catalog, BinoCatalog $bino, GeminiProvider $provider): View
    {
        $destination = $catalog->withRatings($bino->destinations())->latest('published_at')->latest('id')->first();
        $businessCard = function (string $category) use ($catalog, $bino): ?array {
            $business = $catalog->withRatings($bino->businesses())
                ->whereHas('category', fn (Builder $query): Builder => $query->where('slug', $category))
                ->latest('published_at')->latest('id')->first();

            return $business === null ? null : $catalog->card($business);
        };
        $catalogRecommendations = [
            [
                'key' => 'wisata',
                'label' => 'Wisata',
                'description' => 'Jelajahi destinasi wisata yang tersedia di katalog Sumedang.',
                'href' => route('wisata.index'),
                'card' => $destination === null ? null : $catalog->card($destination),
            ],
            [
                'key' => 'kuliner',
                'label' => 'Kuliner',
                'description' => 'Temukan pilihan kuliner lokal yang sudah dipublikasikan.',
                'href' => route('umkm.index', ['category' => 'kuliner']),
                'card' => $businessCard('kuliner'),
            ],
            [
                'key' => 'oleh-oleh',
                'label' => 'Oleh-Oleh',
                'description' => 'Cari toko dan produk oleh-oleh khas Sumedang.',
                'href' => route('umkm.index', ['category' => 'oleh-oleh']),
                'card' => $businessCard('oleh-oleh'),
            ],
            [
                'key' => 'kerajinan',
                'label' => 'Kerajinan',
                'description' => 'Jelajahi produk kerajinan lokal yang tersedia.',
                'href' => route('umkm.index', ['category' => 'kerajinan']),
                'card' => $businessCard('kerajinan'),
            ],
        ];

        return view('bino-ai.index', [
            'catalogRecommendations' => $catalogRecommendations,
            'providerEnabled' => $provider->configuration() === 'configured',
            'quickPrompts' => BinoQuickPrompt::query()->where('is_active', true)->orderBy('sort_order')->latest('id')->get(),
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
                $needsClarification = $query->category !== null
                    && $query->terms === []
                    && $query->budget === null
                    && $query->rating === null
                    && $query->focus === 'recommend';
                $needsGemini = $query->generalConversation || $needsTarget || $needsClarification;
                $candidates = $query->unsupported || $query->generalConversation || $needsTarget ? collect() : $catalog->search($query);
                if ($candidates->isEmpty() && ! $needsGemini) {
                    return $response->present($query, [], 'catalog', clarify: $needsClarification);
                }

                $allowed = $candidates->keys()->all();
                $history = $prior['history'] ?? [];
                $generated = $provider->generate(
                    $query,
                    $candidates->map($catalog->facts(...))->values()->all(),
                    $request->validated('message'),
                    is_array($history) ? $history : [],
                );
                $selection = $generated['status'] === 'received'
                    ? $response->validate($generated['payload'], $allowed, requireAnswer: true)
                    : ['status' => $generated['status'], 'ids' => []];
                $source = in_array($selection['status'], ['selected', 'clarify', 'responded'], true) ? 'gemini' : 'catalog';
                $clarify = $selection['status'] === 'clarify';
                $clarify = $clarify || $needsTarget;
                $ids = $source === 'gemini' ? $selection['ids'] : ($allowed !== [] ? array_slice($allowed, 0, 3) : []);
                $cards = $catalog->cards($query, $ids);
                $answerText = $selection['answer'] ?? null;
                $conversation->remember(
                    $request,
                    $query,
                    array_column($cards, 'id'),
                    $request->validated('message'),
                    is_string($answerText) ? $answerText : '',
                );
                $presented = $response->present(
                    $query,
                    $cards,
                    $source,
                    $clarify,
                    $source === 'catalog' ? $selection['status'] : null,
                    is_string($answerText) ? $answerText : null,
                );

                return $presented;
            });
        } catch (Throwable $exception) {
            Log::error('Bino request failed', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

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
