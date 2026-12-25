<?php

namespace Tests\Feature;

use App\Http\BinoQuery;
use App\Http\BinoUsage;
use App\Http\GeminiProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class GeminiDiagnosticsTest extends TestCase
{
    private const MODELS = 'https://generativelanguage.googleapis.com/v1beta/models';

    private const PRIVATE_KEY = 'diagnostic.fixture-key';

    private const LIVE = ['--live' => true, '--confirm-free-tier' => true];

    private const STRUCTURED = self::LIVE + ['--structured-only' => true];

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Storage::fake('local');
        config([
            'bino.enabled' => false,
            'bino.api_key' => 'runtime-key-not-used',
            'services.gemini.api_key' => 'runtime-key-not-used',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
            'services.gemini.fallback_model' => 'gemini-3.1-flash-lite',
        ]);
    }

    #[TestWith([[]])]
    #[TestWith([['--live' => true]])]
    #[TestWith([['--confirm-free-tier' => true]])]
    public function test_diagnostics_needs_both_live_approval_and_project_free_tier_confirmation(array $options): void
    {
        $this->artisan('bino:diagnose-gemini', $options)->assertExitCode(2);

        Http::assertNothingSent();
    }

    public function test_missing_private_key_never_falls_back_to_runtime_configuration(): void
    {
        config([
            'services.gemini.api_key' => null,
            'bino.api_key' => null,
        ]);
        $this->artisan('bino:diagnose-gemini', self::LIVE)
            ->expectsOutput('Isi GEMINI_API_KEY pada .env atau pada storage/app/private/.env.bino-live saat preview aktif.')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_provider_rejects_a_context_containing_its_configured_key_before_reserving_quota(): void
    {
        config(['bino.enabled' => true]);
        $result = app(GeminiProvider::class)->generate(BinoQuery::from('Wisata', null), [
            ['id' => 'wisata:1', 'name' => 'runtime-key-not-used'],
        ]);

        $this->assertSame(['status' => 'invalid', 'payload' => null], $result);
        $this->assertSame(0, app(BinoUsage::class)->used());
        Http::assertNothingSent();
    }

    public function test_malformed_private_key_is_rejected_before_any_request(): void
    {
        $this->setPrivateKey('Bearer '.self::PRIVATE_KEY);

        $this->artisan('bino:diagnose-gemini', self::LIVE)
            ->expectsOutput('{"stage":"configuration","status":"invalid-key-format"}')
            ->doesntExpectOutputToContain(self::PRIVATE_KEY)->assertFailed();

        Http::assertNothingSent();
    }

    #[TestWith([true, 'gemini-3.5-flash-lite'])]
    #[TestWith([false, 'gemini-3.1-flash-lite'])]
    public function test_one_list_and_one_synthetic_generation_use_only_the_separate_key(bool $primarySupportsGeneration, string $model): void
    {
        $this->setPrivateKey();
        Http::fake([
            self::MODELS.'?pageSize=1000' => Http::response(['models' => [
                ['name' => 'models/gemini-3.1-flash-lite', 'supportedGenerationMethods' => ['generateContent']],
                ['name' => 'models/gemini-3.5-flash-lite', 'supportedGenerationMethods' => [$primarySupportsGeneration ? 'generateContent' : 'embedContent']],
            ]]),
            self::MODELS.'/'.$model.':generateContent' => Http::response($this->selection('fixture-1')),
        ]);

        $this->artisan('bino:diagnose-gemini', self::LIVE)
            ->expectsOutput('{"stage":"generateContent","status":"verified","http_status":200,"model":"'.$model.'"}')
            ->doesntExpectOutputToContain(self::PRIVATE_KEY)->assertSuccessful();

        Http::assertSentInOrder([
            static fn (Request $request): bool => $request->method() === 'GET' && $request->url() === self::MODELS.'?pageSize=1000'
                && $request->hasHeader('x-goog-api-key', self::PRIVATE_KEY),
            function (Request $request) use ($model): bool {
                $body = $request->data();
                $this->assertArrayNotHasKey('tools', $body);
                $this->assertSame(['fixture-1'], $body['generationConfig']['responseJsonSchema']['properties']['ids']['items']['enum']);
                $this->assertStringNotContainsString(self::PRIVATE_KEY, $request->body());
                $this->assertStringNotContainsString('runtime-key-not-used', $request->body());

                return $request->method() === 'POST' && $request->url() === self::MODELS.'/'.$model.':generateContent'
                    && $request->hasHeader('x-goog-api-key', self::PRIVATE_KEY);
            },
        ]);
        Http::assertSentCount(2);
        $this->assertFalse(config('bino.enabled'));
        $this->assertSame('runtime-key-not-used', config('bino.api_key'));
        $this->assertSame(0, app(BinoUsage::class)->used());
    }

    #[TestWith([400, 'API_KEY_INVALID', 'credentials'])]
    #[TestWith([401, 'UNAUTHENTICATED', 'credentials'])]
    #[TestWith([403, 'PERMISSION_DENIED', 'credentials'])]
    #[TestWith([429, 'RESOURCE_EXHAUSTED', 'quota'])]
    #[TestWith([503, 'UNAVAILABLE', 'unavailable'])]
    public function test_failed_model_list_has_sanitized_status_and_never_retries(int $status, string $code, string $result): void
    {
        $this->setPrivateKey();
        Http::fake([self::MODELS.'?pageSize=1000' => Http::response(['error' => [
            'message' => 'PRIVATE_FAILURE '.self::PRIVATE_KEY,
            'status' => $status === 400 ? 'INVALID_ARGUMENT' : $code,
            'details' => [['reason' => 'PRIVATE_FAILURE'], ['reason' => $code]],
        ]], $status)]);

        $this->artisan('bino:diagnose-gemini', self::LIVE)
            ->expectsOutput('{"stage":"ListModels","status":"'.$result.'","http_status":'.$status.',"provider_code":"'.$code.'"}')
            ->doesntExpectOutputToContain('PRIVATE_FAILURE')
            ->doesntExpectOutputToContain(self::PRIVATE_KEY)->assertFailed();

        Http::assertSentCount(1);
    }

    #[TestWith([[], 'model-unavailable'])]
    #[TestWith([['nextPageToken' => 'private-page-token'], 'model-unverified'])]
    public function test_model_not_in_the_single_response_stops_before_generation(array $metadata, string $status): void
    {
        $this->setPrivateKey();
        Http::fake([self::MODELS.'?pageSize=1000' => Http::response($metadata + ['models' => [
            ['name' => 'models/unapproved-model', 'supportedGenerationMethods' => ['generateContent']],
        ]])]);

        $this->artisan('bino:diagnose-gemini', self::LIVE)
            ->expectsOutput('{"stage":"ListModels","status":"'.$status.'","http_status":200}')
            ->doesntExpectOutputToContain('private-page-token')->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_transport_failure_stops_without_retry(): void
    {
        $this->setPrivateKey();
        Http::fake([self::MODELS.'?pageSize=1000' => Http::failedConnection()]);

        $this->artisan('bino:diagnose-gemini', self::LIVE)
            ->expectsOutput('{"stage":"ListModels","status":"transport-error"}')->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_successful_list_with_invalid_json_never_triggers_generation(): void
    {
        $this->setPrivateKey();
        Http::fake([self::MODELS.'?pageSize=1000' => Http::response('private invalid JSON')]);

        $this->artisan('bino:diagnose-gemini', self::LIVE)
            ->expectsOutput('{"stage":"ListModels","status":"invalid-response","http_status":200}')
            ->doesntExpectOutputToContain('private invalid JSON')->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_generation_with_unknown_candidate_is_not_reported_as_verified(): void
    {
        $this->setPrivateKey();
        Http::fake([
            self::MODELS.'?pageSize=1000' => Http::response(['models' => [[
                'name' => 'models/gemini-3.5-flash-lite', 'supportedGenerationMethods' => ['generateContent'],
            ]]]),
            self::MODELS.'/gemini-3.5-flash-lite:generateContent' => Http::response($this->selection('forged-id')),
        ]);

        $this->artisan('bino:diagnose-gemini', self::LIVE)
            ->expectsOutput('{"stage":"generateContent","status":"invalid-response","http_status":200,"model":"gemini-3.5-flash-lite"}')
            ->doesntExpectOutputToContain('forged-id')->assertFailed();

        Http::assertSentCount(2);
    }

    public function test_generation_failure_reports_only_the_allowed_code_without_retry(): void
    {
        $this->setPrivateKey();
        Http::fake([
            self::MODELS.'?pageSize=1000' => Http::response(['models' => [[
                'name' => 'models/gemini-3.5-flash-lite', 'supportedGenerationMethods' => ['generateContent'],
            ]]]),
            self::MODELS.'/gemini-3.5-flash-lite:generateContent' => Http::response([
                'error' => ['message' => 'PRIVATE_FAILURE', 'status' => 'UNAVAILABLE'],
            ], 503),
        ]);

        $this->artisan('bino:diagnose-gemini', self::LIVE)
            ->expectsOutput('{"stage":"generateContent","status":"unavailable","http_status":503,"provider_code":"UNAVAILABLE","model":"gemini-3.5-flash-lite"}')
            ->doesntExpectOutputToContain('PRIVATE_FAILURE')->assertFailed();

        Http::assertSentCount(2);
    }

    public function test_structured_diagnosis_posts_once_to_the_verified_model_and_validates_the_fixture(): void
    {
        $this->setPrivateKey();
        config(['bino.model' => 'gemini-3.1-flash-lite']);
        $endpoint = self::MODELS.'/gemini-3.5-flash-lite:generateContent';
        $options = [];
        Http::fake([$endpoint => function (Request $request, array $requestOptions) use (&$options) {
            $options = $requestOptions;

            return Http::response($this->selection('fixture-1'));
        }]);

        $exitCode = Artisan::call('bino:diagnose-gemini', self::STRUCTURED);

        $output = Artisan::output();
        $report = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(0, $exitCode);
        $this->assertSame('verified', $report['status']);
        $this->assertSame(200, $report['http_status']);
        $this->assertSame('gemini-3.5-flash-lite', $report['model']);
        $this->assertGreaterThanOrEqual(0, $report['latency_ms']);
        $this->assertSame(['fixture-1'], $report['validated_ids']);
        $this->assertStringNotContainsString(self::PRIVATE_KEY, $output);

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($endpoint): bool {
            $data = $request->data();
            $config = $data['generationConfig'];
            $context = json_decode($data['contents'][0]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('application/json', $config['responseMimeType']);
            $this->assertSame('MINIMAL', $config['thinkingConfig']['thinkingLevel']);
            $this->assertSame(['fixture-1', 'fixture-2'], $config['responseJsonSchema']['properties']['ids']['items']['enum']);
            $this->assertSame(0, $context['maximum_rupiah']);
            $this->assertArrayNotHasKey('tools', $data);
            $this->assertStringNotContainsString(self::PRIVATE_KEY, $request->body());

            return $request->method() === 'POST' && $request->url() === $endpoint
                && $request->hasHeader('x-goog-api-key', self::PRIVATE_KEY);
        });
        $this->assertTrue($options['verify']);
        $this->assertFalse($options['allow_redirects']);
        $this->assertSame(2, $options['connect_timeout']);
        $this->assertSame(30.0, $options['timeout']);
        $this->assertFalse(config('bino.enabled'));
    }

    #[TestWith(['{"outcome":"select","ids":["forged-id"]}'])]
    #[TestWith(['{"outcome":"select","ids":["fixture-2"]}'])]
    #[TestWith(['{"outcome":"select","ids":{"0":"fixture-1"}}'])]
    #[TestWith(['{"outcome":"select","ids":["fixture-1"],"note":"private"}'])]
    #[TestWith(['invalid JSON'])]
    public function test_structured_diagnosis_rejects_invalid_or_irrelevant_answers_without_retry(string $text): void
    {
        $this->setPrivateKey();
        $payload = $this->selection('fixture-1');
        $payload['candidates'][0]['content']['parts'][0]['text'] = $text;
        Http::fake([self::MODELS.'/gemini-3.5-flash-lite:generateContent' => Http::response($payload)]);

        $this->artisan('bino:diagnose-gemini', self::STRUCTURED)
            ->expectsOutputToContain('"status":"invalid-response","http_status":200')
            ->doesntExpectOutputToContain('validated_ids')->doesntExpectOutputToContain($text)->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_structured_diagnosis_never_retries_a_transport_failure(): void
    {
        $this->setPrivateKey();
        Http::fake([self::MODELS.'/gemini-3.5-flash-lite:generateContent' => Http::failedConnection()]);

        $this->artisan('bino:diagnose-gemini', self::STRUCTURED)
            ->expectsOutputToContain('"status":"transport-error"')
            ->doesntExpectOutputToContain(self::PRIVATE_KEY)->assertFailed();

        Http::assertSentCount(1);
    }

    private function setPrivateKey(string $key = self::PRIVATE_KEY): void
    {
        Storage::disk('local')->put('.env.bino-live', 'GEMINI_API_KEY="'.$key.'"');
    }

    /** @return array<string, mixed> */
    private function selection(string $id): array
    {
        return ['candidates' => [[
            'finishReason' => 'STOP',
            'content' => ['parts' => [['text' => json_encode(['outcome' => 'select', 'ids' => [$id]], JSON_THROW_ON_ERROR)]]],
        ]]];
    }
}
