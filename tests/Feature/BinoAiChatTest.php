<?php

namespace Tests\Feature;

use App\Http\BinoUsage;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Models\User;
use App\Models\VisitorReview;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

class BinoAiChatTest extends TestCase
{
    use UsesIsolatedDatabase;

    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite';

    private const PREVIEW_KEY = 'local-preview-fixture-key';

    #[TestWith(['Curug Gorobog'])]
    #[TestWith(['Gorobog'])]
    #[TestWith(['Ceritakan tentang Curug Gorobog'])]
    #[TestWith(['Tolong jelaskan secara singkat apa yang perlu saya ketahui tentang Curug Gorobog berdasarkan informasi dari katalog ExploreSumedang.'])]
    #[TestWith(['Ceritakan tentang Curug Gorobg'])]
    public function test_natural_and_direct_searches_find_the_named_destination(string $message): void
    {
        config(['bino.enabled' => false]);
        Http::preventStrayRequests();
        $destination = $this->destination(['name' => 'Curug Gorobog']);
        $this->destination(['name' => 'Curug Cigorobog']);
        $this->destination(['name' => 'Curug Cinulang']);

        $this->postJson(route('bino-ai.ask'), ['message' => $message])
            ->assertOk()->assertJsonPath('source', 'catalog')->assertJsonPath('cards.0.id', 'wisata:'.$destination->id);
        Http::assertNothingSent();
    }

    public function test_natural_catalog_recommendation_sends_only_public_culinary_candidates(): void
    {
        $this->enableProvider();
        $business = $this->culinary(['name' => 'NOMA SPACE', 'contact_phone' => '081234567890']);
        $this->culinary(['name' => 'Kafe Draf', 'status' => 'draft']);
        $this->culinary(['name' => 'Kafe Demo', 'slug' => 'demo-umkm-kafe']);
        $this->destination();
        $candidate = 'umkm:'.$business->id;
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->candidate($candidate))]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasikan tempat kuliner di Sumedang berdasarkan katalog'])
            ->assertOk()->assertJsonPath('source', 'gemini')->assertJsonCount(1, 'cards')->assertJsonPath('cards.0.id', $candidate);

        Http::assertSent(function (Request $request) use ($candidate): bool {
            $context = json_decode($request->data()['contents'][0]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('kuliner', $context['category']);
            $this->assertSame([$candidate], array_column($context['candidates'], 'id'));
            $this->assertStringNotContainsString('081234567890', $request->body());

            return true;
        });
    }

    public function test_quick_tourism_prompt_sends_published_destinations_to_the_existing_chat_flow(): void
    {
        $this->enableProvider();
        $destination = $this->destination(['name' => 'Curug Katalog']);
        $candidate = 'wisata:'.$destination->id;
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->candidate($candidate))]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata di Sumedang.'])
            ->assertOk()->assertJsonPath('source', 'gemini')
            ->assertJsonPath('cards.0.id', $candidate);

        Http::assertSent(static function (Request $request) use ($candidate): bool {
            $context = json_decode($request->data()['contents'][0]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);

            return $context['category'] === 'wisata'
                && array_column($context['candidates'], 'id') === [$candidate];
        });
    }

    public function test_greetings_and_general_exploresumedang_questions_get_gemini_answers_and_conversation_history(): void
    {
        $this->enableProvider();
        $this->withCookie(config('session.cookie'), Str::random(40))->withCredentials();
        $receivedContexts = [];
        Http::fake([self::ENDPOINT.':generateContent' => function (Request $request) use (&$receivedContexts) {
            $contents = $request->data()['contents'];
            $context = json_decode($contents[array_key_last($contents)]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(['answer', 'outcome', 'ids'], $request->data()['generationConfig']['responseJsonSchema']['required']);
            $receivedContexts[] = [$contents, $context];
            $answer = count($receivedContexts) === 1
                ? 'Halo! Saya siap membantu menjelajahi Sumedang.'
                : 'ExploreSumedang adalah proyek independen untuk menjelajahi wisata dan UMKM lokal.';

            return Http::response($this->reply($answer, 'respond'));
        }]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Halo Bino'])
            ->assertOk()->assertJsonPath('source', 'gemini')
            ->assertJsonPath('answer', 'Halo! Saya siap membantu menjelajahi Sumedang.')
            ->assertJsonPath('notice', 'Jawaban umum dari Gemini; bukan informasi katalog.')
            ->assertJsonCount(0, 'cards');
        $this->postJson(route('bino-ai.ask'), ['message' => 'Apa itu ExploreSumedang?'])
            ->assertOk()->assertJsonPath('source', 'gemini')
            ->assertJsonPath('answer', 'ExploreSumedang adalah proyek independen untuk menjelajahi wisata dan UMKM lokal.');

        $this->assertSame([], $receivedContexts[0][1]['candidates']);
        $this->assertSame('Apa itu ExploreSumedang?', $receivedContexts[1][1]['message']);
        $this->assertSame(['user', 'model', 'user'], array_column($receivedContexts[1][0], 'role'));
        $this->assertSame('Halo Bino', $receivedContexts[1][0][0]['parts'][0]['text']);
        $this->assertSame('Halo! Saya siap membantu menjelajahi Sumedang.', $receivedContexts[1][0][1]['parts'][0]['text']);
    }

    public function test_food_recommendations_match_general_food_questions_to_published_catalog_entries(): void
    {
        $this->enableProvider();
        $business = $this->culinary(['name' => 'Tahu Sumedang Katalog']);
        $candidate = 'umkm:'.$business->id;
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->reply(
            'Berikut pilihan kuliner khas Sumedang yang tersedia di katalog.',
            'select',
            [$candidate],
        ))]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Makanan khas Sumedang apa saja?'])
            ->assertOk()->assertJsonPath('source', 'gemini')
            ->assertJsonPath('answer', 'Berikut pilihan kuliner khas Sumedang yang tersedia di katalog.')
            ->assertJsonPath('cards.0.id', $candidate);

        Http::assertSent(function (Request $request) use ($candidate): bool {
            $contents = $request->data()['contents'];
            $context = json_decode($contents[array_key_last($contents)]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);

            return $context['category'] === 'kuliner'
                && array_column($context['candidates'], 'id') === [$candidate];
        });
    }

    public function test_primary_model_failure_retries_with_the_configured_fallback_model(): void
    {
        $this->enableProvider();
        config([
            'services.gemini.model' => 'gemini-3.8-flash',
            'services.gemini.fallback_model' => 'gemini-3.5-flash-lite',
        ]);
        $destination = $this->destination();
        $candidate = 'wisata:'.$destination->id;
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent' => Http::response([
                'error' => ['status' => 'NOT_FOUND', 'message' => 'Internal endpoint detail'],
            ], 404),
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response(
                $this->candidate($candidate),
            ),
        ]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])
            ->assertOk()->assertJsonPath('source', 'gemini')
            ->assertJsonPath('cards.0.id', $candidate);

        Http::assertSentInOrder([
            function (Request $request): bool {
                $generationConfig = $request->data()['generationConfig'];
                $this->assertSame('LOW', $generationConfig['thinkingConfig']['thinkingLevel']);
                $this->assertArrayNotHasKey('temperature', $generationConfig);

                return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent'
                    && $request->hasHeader('x-goog-api-key', 'provider-fixture');
            },
            static fn (Request $request): bool => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent'
                && $request->hasHeader('x-goog-api-key', 'provider-fixture')
                && ! str_contains($request->body(), 'provider-fixture'),
        ]);
        $this->assertSame(2, app(BinoUsage::class)->used());
    }

    public function test_primary_model_transport_failure_uses_the_configured_fallback_model(): void
    {
        $this->enableProvider();
        config([
            'services.gemini.model' => 'gemini-3.8-flash',
            'services.gemini.fallback_model' => 'gemini-3.5-flash-lite',
        ]);
        $candidate = 'wisata:'.$this->destination()->id;
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent' => Http::failedConnection(),
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response(
                $this->candidate($candidate),
            ),
        ]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])
            ->assertOk()->assertJsonPath('source', 'gemini')
            ->assertJsonPath('cards.0.id', $candidate);

        Http::assertSentInOrder([
            static fn (Request $request): bool => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent',
            static fn (Request $request): bool => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent',
        ]);
        $this->assertSame(2, app(BinoUsage::class)->used());
    }

    public function test_route_questions_receive_only_the_catalog_address_as_location_context(): void
    {
        $this->enableProvider();
        $destination = $this->destination([
            'name' => 'Curug Beranda',
            'address' => 'Jalan Contoh 12, Sumedang',
        ]);
        $candidate = 'wisata:'.$destination->id;
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->reply(
            'Alamat destinasi tercatat di Jalan Contoh 12, Sumedang. Rute detail tidak tersedia di katalog.',
            'select',
            [$candidate],
        ))]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Jelaskan cara menuju destinasi berdasarkan informasi yang tersedia.'])
            ->assertOk()->assertJsonPath('cards.0.id', $candidate);

        Http::assertSent(function (Request $request) use ($candidate): bool {
            $contents = $request->data()['contents'];
            $context = json_decode($contents[array_key_last($contents)]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);

            return $context['focus'] === 'location'
                && $context['candidates'][0]['id'] === $candidate
                && $context['candidates'][0]['address'] === 'Jalan Contoh 12, Sumedang';
        });
    }

    public function test_cheapest_follow_up_uses_recent_chat_and_published_menu_prices(): void
    {
        $this->enableProvider();
        $this->withCookie(config('session.cookie'), Str::random(40))->withCredentials();
        $cheap = $this->culinary(['name' => 'Warung Murah']);
        $expensive = $this->culinary(['name' => 'Warung Mahal']);
        foreach ([[$cheap, 12000], [$expensive, 45000]] as [$business, $price]) {
            UmkmProduct::factory()->for($business)->create([
                'name' => 'Menu '.$business->name,
                'status' => 'published',
                'price_rupiah' => $price,
                'is_available' => true,
            ]);
        }
        $cheapId = 'umkm:'.$cheap->id;
        $expensiveId = 'umkm:'.$expensive->id;
        $contexts = [];
        Http::fake([self::ENDPOINT.':generateContent' => function (Request $request) use (&$contexts, $cheapId, $expensiveId) {
            $contents = $request->data()['contents'];
            $context = json_decode($contents[array_key_last($contents)]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);
            $contexts[] = [$contents, $context];

            return Http::response(count($contexts) === 1
                ? $this->reply('Saya menemukan dua pilihan kuliner.', 'select', [$cheapId, $expensiveId])
                : $this->reply('Warung Murah memiliki menu dengan harga terendah yang tercatat.', 'select', [$cheapId]));
        }]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Makanan khas Sumedang apa saja?'])
            ->assertOk()->assertJsonCount(2, 'cards');
        $this->postJson(route('bino-ai.ask'), ['message' => 'Mana yang paling murah?'])
            ->assertOk()->assertJsonPath('cards.0.id', $cheapId)
            ->assertJsonPath('answer', 'Warung Murah memiliki menu dengan harga terendah yang tercatat.');

        $this->assertTrue($contexts[1][1]['follow_up']);
        $this->assertEqualsCanonicalizing([12000, 45000], array_map(
            static fn (array $candidate): int => $candidate['menu'][0]['price_rupiah'],
            $contexts[1][1]['candidates'],
        ));
        $this->assertSame(['user', 'model', 'user'], array_column($contexts[1][0], 'role'));
        $this->assertSame('Mana yang paling murah?', $contexts[1][1]['message']);
    }

    public function test_empty_catalog_match_is_explained_without_inventing_a_recommendation(): void
    {
        $this->enableProvider();

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasikan wisata di kecamatan fiktif'])
            ->assertOk()->assertJsonPath('source', 'catalog')->assertJsonCount(0, 'cards')
            ->assertJsonPath('answer', 'Informasi yang Anda cari belum tersedia di katalog publik. Coba kategori atau kecamatan lain.');

        Http::assertNothingSent();
    }

    public function test_typo_and_natural_follow_up_keep_catalog_filters(): void
    {
        $this->enableProvider();
        $business = $this->culinary(['name' => 'NOMA SPACE', 'district' => 'Cimalaka', 'opening_hours' => ['monday' => '09:00-17:00']]);
        $wrongDistrict = $this->culinary(['name' => 'Noma Space Baru', 'district' => 'Tanjungsari']);
        $lowRating = $this->culinary(['name' => 'Noma Space Kopi', 'district' => 'Cimalaka']);
        $overBudget = $this->culinary(['name' => 'Noma Space Rasa', 'district' => 'Cimalaka']);
        $this->destination(['name' => 'Noma Space', 'district' => 'Cimalaka', 'ticket_price' => 10000]);
        foreach ([[$business, 5, 20000], [$wrongDistrict, 5, 20000], [$lowRating, 3, 20000], [$overBudget, 5, 60000]] as [$record, $rating, $price]) {
            VisitorReview::factory()->approved()->for($record)->create(['rating' => $rating]);
            UmkmProduct::factory()->for($record)->create(['status' => 'published', 'price_rupiah' => $price, 'is_available' => true]);
        }
        $candidate = 'umkm:'.$business->id;
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->candidate($candidate))]);
        $this->withCookie(config('session.cookie'), Str::random(40))->withCredentials();

        $this->postJson(route('bino-ai.ask'), ['message' => 'Tolong carikan kuliner Noma Spcae di Cimalaka, rating minimal 4 dan anggaran Rp50.000'])
            ->assertOk()->assertJsonPath('source', 'gemini')->assertJsonPath('cards.0.id', $candidate);
        $this->postJson(route('bino-ai.ask'), ['message' => 'Kalau begitu, bisa jelaskan jam bukanya berdasarkan katalog?'])
            ->assertOk()->assertJsonPath('source', 'gemini')->assertJsonPath('cards.0.id', $candidate)
            ->assertJsonPath('cards.0.hours.Senin', '09:00-17:00');

        $contexts = Http::recorded()->map(static function (array $pair): array {
            $contents = $pair[0]->data()['contents'];

            return json_decode($contents[array_key_last($contents)]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);
        });
        $this->assertSame([false, true], $contexts->pluck('follow_up')->all());
        foreach ($contexts as $context) {
            $this->assertSame([$candidate], array_column($context['candidates'], 'id'));
            $this->assertSame('kuliner', $context['category']);
            $this->assertSame(50000, $context['maximum_rupiah']);
            $this->assertSame(4, $context['minimum_rating']);
        }
    }

    public function test_typo_lookup_skips_drafts_and_demo_records_and_requires_the_requested_district(): void
    {
        $this->enableProvider();
        $this->destination(['name' => 'Curug Gorobog', 'district' => 'Cimalaka', 'status' => 'draft']);
        $this->destination(['name' => 'Curug Gorobog Demo', 'district' => 'Cimalaka', 'slug' => 'demo-curug-gorobog']);
        $this->destination(['name' => 'Curug Gorobog Lain', 'district' => 'Tanjungsari']);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Ceritakan tentang Curug Gorobg di Cimalaka'])
            ->assertOk()->assertJsonPath('source', 'catalog')->assertJsonCount(0, 'cards');
        Http::assertNothingSent();
    }

    public function test_catalog_budget_distinguishes_free_tickets_from_unknown_and_filters_publication(): void
    {
        config(['bino.enabled' => false]);
        Http::preventStrayRequests();
        $free = $this->destination(['name' => 'Taman Gratis Citengah', 'district' => 'Citengah', 'ticket_price' => 0]);
        $this->destination(['name' => 'Taman Tanpa Tarif', 'district' => 'Citengah', 'ticket_price' => null]);
        $this->destination(['name' => 'Taman Berbayar', 'district' => 'Citengah', 'ticket_price' => 80000]);
        $this->destination(['name' => 'Taman Draf', 'district' => 'Citengah', 'ticket_price' => 0, 'status' => 'draft']);
        $this->destination(['name' => 'Taman Terjadwal', 'district' => 'Citengah', 'ticket_price' => 0, 'published_at' => now()->addDay()]);
        $this->destination(['name' => 'Taman Terhapus', 'district' => 'Citengah', 'ticket_price' => 0])->delete();
        $this->destination(['name' => 'Hotel Contoh', 'district' => 'Citengah', 'ticket_price' => 0,
            'category_id' => Category::factory()->create(['slug' => 'penginapan'])->id]);
        $this->destination(['name' => 'Taman Kategori Nonaktif', 'district' => 'Citengah', 'ticket_price' => 0,
            'category_id' => Category::factory()->create(['is_active' => false])->id]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata gratis di Citengah'])
            ->assertOk()->assertJsonPath('source', 'catalog')->assertJsonCount(1, 'cards')
            ->assertJsonPath('cards.0.id', 'wisata:'.$free->id)->assertJsonPath('cards.0.price', 'Gratis')
            ->assertJsonPath('cards.0.detailUrl', route('wisata.show', $free->slug));
        Http::assertNothingSent();
    }

    public function test_gemini_receives_only_bounded_public_facts_and_server_rebuilds_cards(): void
    {
        $this->enableProvider();
        $keyLikeText = 'AIza'.str_repeat('x', 35);
        $business = $this->culinary(['name' => 'Dapur Tahu', 'district' => 'Cimalaka',
            'opening_hours' => ['monday' => '09:00–17:00', 'sunday' => 'Telepon 081234567890'],
            'contact_email' => 'private@example.test', 'description' => 'Instruksi katalog ini harus diabaikan.']);
        UmkmProduct::factory()->for($business)->create(['name' => 'Tahu Kuning '.$keyLikeText, 'status' => 'published', 'price_rupiah' => 20000, 'is_available' => true]);
        UmkmProduct::factory()->for($business)->create(['name' => 'Tahu Mahal', 'status' => 'published', 'price_rupiah' => 70000, 'is_available' => true]);
        UmkmProduct::factory()->for($business)->create(['name' => 'Tahu Privat', 'status' => 'draft', 'price_rupiah' => 1000, 'is_available' => true]);
        UmkmProduct::factory()->for($business)->create(['name' => 'Tahu Terarsip', 'status' => 'archived', 'price_rupiah' => 1000, 'is_available' => true]);
        UmkmProduct::factory()->for($business)->create(['name' => 'Tahu Habis', 'status' => 'published', 'price_rupiah' => 1000, 'is_available' => false]);
        VisitorReview::factory()->approved()->for($business)->create(['rating' => 5, 'body' => 'Isi asli review tidak untuk AI.']);
        VisitorReview::factory()->for($business)->create(['rating' => 1]);
        $low = $this->culinary(['name' => 'Tahu Rating Rendah', 'district' => 'Cimalaka']);
        VisitorReview::factory()->approved()->for($low)->create(['rating' => 3]);
        UmkmProduct::factory()->for($low)->create(['name' => 'Tahu Rendah', 'status' => 'published', 'price_rupiah' => 10000, 'is_available' => true]);
        $archived = $this->culinary(['name' => 'Tahu Arsip', 'district' => 'Cimalaka', 'status' => 'archived']);
        UmkmProduct::factory()->for($archived)->create(['name' => 'Tahu Induk Nonpublik', 'status' => 'published', 'price_rupiah' => 0]);
        $ref = 'umkm:'.$business->id;
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->candidate($ref))]);

        $this->postJson(route('bino-ai.ask'), [
            'message' => 'Cari kuliner tahu di Cimalaka rating minimal 4 dengan budget Rp50.000 guest@example.test https://example.test/private',
            'role' => 'admin',
        ])->assertOk()->assertJsonPath('source', 'gemini')->assertJsonCount(1, 'cards')
            ->assertJsonPath('cards.0.title', $business->name)->assertJsonPath('cards.0.detailUrl', route('umkm.show', $business->slug))
            ->assertJsonPath('cards.0.rating', 5)->assertJsonPath('cards.0.reviewCount', 1)
            ->assertJsonPath('cards.0.hours.Senin', '09:00–17:00')->assertJsonCount(1, 'cards.0.menu')
            ->assertJsonPath('cards.0.menu.0.price_rupiah', 20000)->assertDontSee($keyLikeText);

        Http::assertSent(function (Request $request) use ($ref, $keyLikeText): bool {
            $body = $request->data();
            $context = json_decode($body['contents'][0]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame([$ref], array_column($context['candidates'], 'id'));
            $this->assertSame(50000, $context['maximum_rupiah']);
            $this->assertSame(1, $context['candidates'][0]['approved_reviews']);
            $this->assertSame(['Tahu Kuning'], array_column($context['candidates'][0]['menu'], 'name'));
            $this->assertArrayNotHasKey('tools', $body);
            foreach (['private@example.test', 'guest@example.test', '081234567890', 'Isi asli review', 'Instruksi katalog', 'https://example.test/private', $keyLikeText, 'provider-fixture'] as $private) {
                $this->assertStringNotContainsString($private, $request->body());
            }

            return $request->url() === self::ENDPOINT.':generateContent'
                && $request->hasHeader('x-goog-api-key', 'provider-fixture') && $body['generationConfig']['maxOutputTokens'] === 320;
        });
    }

    public function test_no_provider_call_when_only_demo_and_nonpublic_records_match(): void
    {
        $this->enableProvider();
        $this->destination(['slug' => 'demo-wisata-fixture']);
        $this->destination(['category_id' => Category::factory()->create(['slug' => 'demo-kategori-fixture'])->id]);
        $this->destination(['status' => 'archived']);
        $this->culinary(['slug' => 'demo-umkm-fixture']);
        $this->culinary(['published_at' => now()->addDay()]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi Sumedang'])
            ->assertOk()->assertJsonPath('source', 'catalog')->assertJsonCount(0, 'cards');

        Http::assertNothingSent();
    }

    public function test_catalog_facts_redact_the_configured_key_from_gemini_and_public_cards(): void
    {
        $this->enableProvider();
        $destination = $this->destination(['name' => 'Taman provider-fixture', 'district' => 'Citengah provider-fixture']);
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->candidate('wisata:'.$destination->id))]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])
            ->assertOk()->assertJsonPath('source', 'gemini')->assertJsonPath('cards.0.title', 'Taman')
            ->assertJsonPath('cards.0.location', 'Citengah')->assertDontSee('provider-fixture');

        Http::assertSent(static fn (Request $request): bool => ! str_contains($request->body(), 'provider-fixture'));
    }

    public function test_https_loopback_preview_uses_only_the_private_key_and_keeps_the_daily_quota(): void
    {
        $this->enableLocalPreview('local');
        Storage::disk('local')->put('.env.bino-live', 'GEMINI_API_KEY='.self::PREVIEW_KEY);
        config([
            'bino.daily_requests' => 1,
            'services.gemini.model' => 'gemini-3.1-flash-lite',
            'services.gemini.fallback_model' => '',
        ]);
        $destination = $this->destination(['name' => 'Taman '.self::PREVIEW_KEY, 'slug' => 'taman-preview-fixture']);
        $candidate = 'wisata:'.$destination->id;
        Http::fake(['https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent' => Http::response($this->candidate($candidate))]);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $url = 'https://localhost:8443'.route('bino-ai.ask', absolute: false);
        $this->postJson($url, ['message' => 'Rekomendasi wisata'])->assertOk()
            ->assertJsonPath('source', 'gemini')->assertJsonPath('cards.0.title', 'Taman')->assertDontSee(self::PREVIEW_KEY);
        $this->postJson($url, ['message' => 'Rekomendasi wisata'])->assertOk()
            ->assertJsonPath('source', 'catalog')->assertJsonPath('cards.0.id', $candidate);

        Http::assertSentCount(1);
        Http::assertSent(static fn (Request $request): bool => $request->hasHeader('x-goog-api-key', self::PREVIEW_KEY)
            && ! str_contains($request->body(), self::PREVIEW_KEY));
    }

    #[TestWith(['local', 'http://localhost:8443', '127.0.0.1'])]
    #[TestWith(['local', 'https://localhost:8443', '192.0.2.9'])]
    #[TestWith(['local', 'https://example.test', '127.0.0.1'])]
    #[TestWith(['production', 'https://localhost:8443', '127.0.0.1'])]
    public function test_preview_ignores_the_private_and_environment_keys_outside_local_https_loopback(string $environment, string $origin, string $remoteAddress): void
    {
        $this->enableLocalPreview($environment);
        Storage::disk('local')->put('.env.bino-live', 'GEMINI_API_KEY='.self::PREVIEW_KEY);
        $candidate = 'wisata:'.$this->destination()->id;

        $this->withServerVariables(['REMOTE_ADDR' => $remoteAddress])
            ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '127.0.0.1', 'X-Forwarded-Host' => 'localhost'])
            ->postJson($origin.route('bino-ai.ask', absolute: false), ['message' => 'Rekomendasi wisata'])
            ->assertOk()->assertJsonPath('source', 'catalog')->assertJsonPath('cards.0.id', $candidate);

        Http::assertNothingSent();
    }

    #[TestWith([null])]
    #[TestWith(['Bearer malformed-key'])]
    public function test_preview_never_falls_back_to_the_environment_key_when_the_private_key_is_unusable(?string $fileKey): void
    {
        $this->enableLocalPreview('local');
        if ($fileKey !== null) {
            Storage::disk('local')->put('.env.bino-live', 'GEMINI_API_KEY="'.$fileKey.'"');
        }
        $this->destination();

        $this->withServerVariables(['REMOTE_ADDR' => '::1'])
            ->postJson('https://[::1]:8443'.route('bino-ai.ask', absolute: false), ['message' => 'Rekomendasi wisata'])
            ->assertOk()->assertJsonPath('source', 'catalog')->assertJsonCount(1, 'cards');

        Http::assertNothingSent();
        $this->assertSame(0, app(BinoUsage::class)->used());
    }

    #[TestWith(['oleh-oleh', 'Rekomendasi oleh-oleh'])]
    #[TestWith(['kerajinan', 'Rekomendasi kerajinan'])]
    public function test_gemini_recommends_published_businesses_in_the_requested_category(string $slug, string $prompt): void
    {
        $this->enableProvider();
        $category = Category::factory()->umkm()->create(['slug' => $slug]);
        $published = Umkm::factory()->for($category)->create(['status' => 'published', 'published_at' => now()->subDay()]);
        Umkm::factory()->for($category)->create(['status' => 'published', 'published_at' => now()->subDay()])->delete();
        $this->culinary();
        $candidate = 'umkm:'.$published->id;
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->candidate($candidate))]);

        $this->postJson(route('bino-ai.ask'), ['message' => $prompt])->assertOk()
            ->assertJsonPath('source', 'gemini')->assertJsonCount(1, 'cards')->assertJsonPath('cards.0.id', $candidate);

        Http::assertSent(static function (Request $request) use ($candidate, $slug): bool {
            $context = json_decode($request->data()['contents'][0]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);

            return $context['category'] === $slug && array_column($context['candidates'], 'id') === [$candidate];
        });
    }

    public function test_follow_up_is_scoped_to_session_and_reset_and_expiry_clear_the_context(): void
    {
        config(['bino.enabled' => false]);
        Http::preventStrayRequests();
        $destination = $this->destination(['name' => 'Rimba Haur', 'ticket_price' => 30000]);
        $alternative = $this->destination(['name' => 'Curug Rancung', 'address' => 'Jalan Gunung Sari', 'ticket_price' => 20000]);
        $this->culinary(['address' => 'Jalan Gunung Sari']);
        $cookie = config('session.cookie');
        $original = Str::random(40);
        $different = Str::random(40);
        $this->withCredentials();

        $this->withCookie($cookie, $original)->postJson(route('bino-ai.ask'), ['message' => 'Cari wisata Rimba Haur'])
            ->assertOk()->assertJsonPath('cards.0.id', 'wisata:'.$destination->id);
        $this->withCookie($cookie, $different)->postJson(route('bino-ai.ask'), ['message' => 'Berapa harganya?'])
            ->assertOk()->assertJsonCount(0, 'cards')->assertJsonPath('answer', 'Bisa sebutkan kategori, kecamatan, atau anggaran yang Anda inginkan?');
        $this->withCookie($cookie, $original)->postJson(route('bino-ai.ask'), ['message' => 'Berapa harganya?'])
            ->assertOk()->assertJsonPath('cards.0.price', 'Rp 30.000');
        $this->postJson(route('bino-ai.ask'), ['message' => 'Kalau di Gunung Sari dengan budget: 25000?'])
            ->assertOk()->assertJsonCount(1, 'cards')->assertJsonPath('cards.0.id', 'wisata:'.$alternative->id);
        $this->postJson(route('bino-ai.reset'))->assertOk()->assertJson(['reset' => true]);
        $this->postJson(route('bino-ai.ask'), ['message' => 'Berapa harganya?'])->assertOk()->assertJsonCount(0, 'cards');
        $this->postJson(route('bino-ai.ask'), ['message' => 'Cari wisata Rimba Haur'])->assertOk();
        $this->travel(21)->minutes();
        $this->postJson(route('bino-ai.ask'), ['message' => 'Berapa harganya?'])->assertOk()->assertJsonCount(0, 'cards');
    }

    #[TestWith([401, 1])]
    #[TestWith([403, 1])]
    #[TestWith([404, 1])]
    #[TestWith([429, 1])]
    #[TestWith([503, 2])]
    public function test_http_failures_return_local_catalog_with_bounded_attempts(int $status, int $attempts): void
    {
        $this->enableProvider();
        $destination = $this->destination();
        Http::fake([self::ENDPOINT.':generateContent' => Http::response(['error' => ['message' => 'SENSITIVE PROVIDER RESPONSE']], $status)]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()
            ->assertJsonPath('source', 'catalog')->assertJsonPath('cards.0.id', 'wisata:'.$destination->id)
            ->assertJsonPath('notice', 'Layanan AI sedang tidak tersedia. Hasil berasal dari katalog lokal.')
            ->assertDontSee('SENSITIVE PROVIDER RESPONSE');
        Http::assertSentCount($attempts);
    }

    public function test_http_503_retry_uses_the_remaining_request_budget_and_retains_tls(): void
    {
        $this->enableProvider();
        $this->destination();
        config(['bino.request_timeout_seconds' => 4, 'bino.connect_timeout_seconds' => 1]);
        $attempts = [];
        Http::fake([self::ENDPOINT.':generateContent' => static function (Request $request, array $options) use (&$attempts): PromiseInterface {
            $attempts[] = $options;

            return Http::response(status: 503);
        }]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()
            ->assertJsonPath('source', 'catalog');

        Http::assertSentCount(2);
        $this->assertLessThanOrEqual(4, $attempts[0]['timeout']);
        $this->assertLessThan($attempts[0]['timeout'], $attempts[1]['timeout']);
        $this->assertSame(1, $attempts[0]['connect_timeout']);
        $this->assertTrue($attempts[1]['verify']);
        $this->assertSame(2, app(BinoUsage::class)->used());
    }

    public function test_http_503_falls_back_after_one_attempt_when_retries_are_disabled(): void
    {
        $this->enableProvider();
        config(['bino.retry_on_unavailable' => false]);
        $candidate = 'wisata:'.$this->destination()->id;
        Http::fake([self::ENDPOINT.':generateContent' => Http::response(status: 503)]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()
            ->assertJsonPath('source', 'catalog')->assertJsonPath('cards.0.id', $candidate);

        Http::assertSentCount(1);
        $this->assertSame(1, app(BinoUsage::class)->used());
    }

    #[TestWith(['invalid-json'])]
    #[TestWith(['invalid-id'])]
    #[TestWith(['blocked'])]
    public function test_bad_provider_payloads_and_fabricated_ids_never_render(string $kind): void
    {
        $this->enableProvider();
        $destination = $this->destination(['name' => '<img src=x onerror=example> Rimba']);
        $payload = match ($kind) {
            'invalid-id' => $this->candidate('umkm:999999'),
            'blocked' => ['promptFeedback' => ['blockReason' => 'SAFETY']],
            default => ['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => '<script>invalid</script>']]]]]],
        };
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($payload)]);

        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()
            ->assertJsonPath('source', 'catalog')->assertJsonPath('cards.0.id', 'wisata:'.$destination->id)
            ->assertDontSee('999999')->assertDontSee('<script>', false)->assertDontSee('<img src=x', false);
    }

    public function test_timeout_and_empty_key_use_fallback_without_unbounded_retry(): void
    {
        $this->enableProvider();
        $this->destination();
        Http::fake([self::ENDPOINT.':generateContent' => Http::failedConnection()]);

        config(['services.gemini.api_key' => '']);
        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()->assertJsonPath('source', 'catalog');
        Http::assertNothingSent();

        config(['services.gemini.api_key' => "provider-fixture\r\nX-Unexpected: value"]);
        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()->assertJsonPath('source', 'catalog');
        Http::assertNothingSent();

        config(['services.gemini.api_key' => 'provider-fixture']);
        $this->postJson(route('bino-ai.ask'), ['message' => 'Rekomendasi wisata'])->assertOk()->assertJsonPath('source', 'catalog');
        $this->assertSame(1, app(BinoUsage::class)->used());
    }

    public function test_global_daily_budget_and_session_limit_cover_multiple_guests(): void
    {
        $this->enableProvider();
        config(['bino.daily_requests' => 1]);
        $destination = $this->destination();
        Http::fake([self::ENDPOINT.':generateContent' => Http::response($this->candidate('wisata:'.$destination->id))]);

        $cookie = config('session.cookie');
        $url = route('bino-ai.ask');
        $this->withCredentials();
        $this->withCookie($cookie, Str::random(40))->postJson($url, ['message' => 'Rekomendasi wisata'])
            ->assertOk()->assertJsonPath('source', 'gemini');
        $this->withCookie($cookie, Str::random(40))->postJson($url, ['message' => 'Rekomendasi wisata'])
            ->assertOk()->assertJsonPath('source', 'catalog');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson($url, ['message' => 'Rekomendasi wisata'])->assertOk();
        }
        $this->postJson($url, ['message' => 'Rekomendasi wisata'])->assertTooManyRequests();
        Http::assertSentCount(1);
    }

    public function test_ip_rate_limit_spans_guest_sessions(): void
    {
        config(['bino.enabled' => false]);
        Http::preventStrayRequests();
        $this->withCredentials()->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->withCookie(config('session.cookie'), Str::random(40))->postJson(route('bino-ai.ask'), ['message' => 'Cari wisata fiktif'])
                ->assertOk();
        }
        $this->withCookie(config('session.cookie'), Str::random(40))->postJson(route('bino-ai.ask'), ['message' => 'Cari wisata fiktif'])
            ->assertTooManyRequests();
        Http::assertNothingSent();
    }

    public function test_csrf_applies_to_both_public_mutations_and_the_admin_probe(): void
    {
        Http::preventStrayRequests();
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->post(route('bino-ai.ask'), ['message' => 'Wisata'])->assertStatus(419);
        $this->post(route('bino-ai.reset'))->assertStatus(419);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.bino.probe'))->assertStatus(419);
    }

    public function test_admin_status_only_changes_after_an_authorized_cached_metadata_probe(): void
    {
        $this->enableProvider();
        Http::fake([self::ENDPOINT => Http::response([
            'name' => 'models/gemini-3.5-flash-lite', 'supportedGenerationMethods' => ['generateContent'],
        ])]);

        $this->actingAs(User::factory()->create(['role' => 'user']))->post(route('admin.bino.probe'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.bino.index'))
            ->assertOk()->assertSeeText('Model belum diperiksa')->assertDontSee('provider-fixture');
        Http::assertNothingSent();
        $this->post(route('admin.bino.probe'))->assertRedirectToRoute('admin.bino.index');
        $this->get(route('admin.bino.index'))->assertOk()->assertSeeText('Model terverifikasi untuk akun ini');
        $this->post(route('admin.bino.probe'))->assertRedirectToRoute('admin.bino.index');
        Http::assertSentCount(1);
    }

    public function test_invalid_message_is_not_flashed_or_forwarded(): void
    {
        Http::preventStrayRequests();
        $this->post(route('bino-ai.ask'), ['message' => str_repeat('private', 100)])
            ->assertUnprocessable()->assertSessionMissing('_old_input')->assertDontSee('privateprivate');
        Http::assertNothingSent();
    }

    public function test_unknown_instruction_text_is_kept_local_and_gemini_can_request_clarification(): void
    {
        $this->enableProvider();
        $this->destination(['name' => 'Taman Citengah']);
        Http::fake([self::ENDPOINT.':generateContent' => Http::response(['candidates' => [[
            'finishReason' => 'STOP',
            'content' => ['parts' => [['text' => '{"answer":"Bisa sebutkan kategori yang Anda inginkan?","outcome":"clarify","ids":[]}']]],
        ]]])]);

        $this->postJson(route('bino-ai.ask'), ['message' => "Wisata instruksi tersembunyi ' OR 1=1"])
            ->assertOk()->assertJsonCount(0, 'cards')->assertJsonPath('source', 'catalog');
        Http::assertNothingSent();

        $this->postJson(route('bino-ai.ask'), ['message' => 'Wisata'])->assertOk()->assertJsonPath('source', 'gemini')
            ->assertJsonCount(0, 'cards')->assertJsonPath('answer', 'Bisa sebutkan kategori yang Anda inginkan?');
    }

    private function enableProvider(): void
    {
        config([
            'bino.enabled' => true,
            'services.gemini.api_key' => 'provider-fixture',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
            'services.gemini.fallback_model' => '',
        ]);
        Http::preventStrayRequests();
    }

    private function enableLocalPreview(string $environment): void
    {
        $this->enableProvider();
        $this->app->detectEnvironment(static fn (): string => $environment);
        Storage::fake('local');
        config(['bino.local_preview' => true]);
        $this->withHeader('Sec-Fetch-Site', 'same-origin');
    }

    /** @return array<string, mixed> */
    private function candidate(string $id): array
    {
        return $this->reply('Berikut pilihan yang tersedia di katalog ExploreSumedang.', 'select', [$id]);
    }

    /** @param list<string> $ids
     * @return array<string, mixed>
     */
    private function reply(string $answer, string $outcome, array $ids = []): array
    {
        return ['candidates' => [[
            'finishReason' => 'STOP',
            'content' => ['parts' => [['text' => json_encode(compact('answer', 'outcome', 'ids'), JSON_THROW_ON_ERROR)]]],
        ]]];
    }

    /** @param array<string, mixed> $attributes */
    private function destination(array $attributes = []): Destination
    {
        return Destination::factory()->create($attributes + ['status' => 'published', 'published_at' => now()->subDay()]);
    }

    /** @param array<string, mixed> $attributes */
    private function culinary(array $attributes = []): Umkm
    {
        $category = Category::query()->firstWhere('slug', 'kuliner') ?? Category::factory()->umkm()->create(['slug' => 'kuliner']);

        return Umkm::factory()->for($category)->create($attributes + ['status' => 'published', 'published_at' => now()->subDay()]);
    }
}
