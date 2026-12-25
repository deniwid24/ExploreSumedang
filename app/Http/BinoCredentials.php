<?php

namespace App\Http;

use Dotenv\Dotenv;
use Illuminate\Support\Facades\Storage;
use SensitiveParameter;
use Throwable;

final class BinoCredentials
{
    public function diagnosticKey(): string
    {
        $file = Storage::disk('local')->path('.env.bino-live');
        $values = Dotenv::createArrayBacked(dirname($file), basename($file))->safeLoad();

        return $values['GEMINI_API_KEY'] ?? '';
    }

    public function enabled(): bool
    {
        if (! config('bino.enabled')) {
            return false;
        }
        if (app()->runningInConsole() && app()->environment('testing')) {
            return true;
        }

        return ! config('bino.local_preview') || $this->allowsLocalPreview();
    }

    public function runtimeKey(): ?string
    {
        if (! config('bino.local_preview')) {
            return self::normalize(config('services.gemini.api_key') ?? config('bino.api_key'));
        }
        if (! app()->environment('testing') && ! $this->allowsLocalPreview()) {
            return null;
        }

        try {
            $rawDiagnosticKey = trim($this->diagnosticKey());
            if ($rawDiagnosticKey !== '') {
                return self::normalize($rawDiagnosticKey);
            }

        } catch (Throwable) {
            return null;
        }

        return null;
    }

    public static function normalize(#[SensitiveParameter] mixed $value): ?string
    {
        $key = is_string($value) ? trim($value, ' ') : '';

        return preg_match('/\A[A-Za-z0-9._~-]{1,512}\z/', $key) === 1 ? $key : null;
    }

    private function allowsLocalPreview(): bool
    {
        if (! app()->environment('local')) {
            return false;
        }

        $request = request();

        return in_array($request->server('HTTPS'), ['on', '1'], true)
            && $request->isSecure()
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]'], true);
    }
}
