<?php

namespace App\Http;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Mail\Message;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Mail\Transport\LogTransport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use SensitiveParameter;
use stdClass;
use Symfony\Component\Mailer\Transport\NullTransport;
use Symfony\Component\Mailer\Transport\RoundRobinTransport;
use Throwable;

class PartnerEmailVerification
{
    public const DELIVERY_FAILED = 'Kode belum dapat dikirim. Silakan coba kirim ulang nanti.';

    private const DELIVERY_SENT = 'Kode verifikasi telah dikirim ke email akun Anda.';

    private const EXPIRY_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN = 60;

    /** @return array{canVerify: bool, resendAfter: int} */
    public function state(User $user): array
    {
        $challenge = $this->challengeFor($user)->first();
        $now = now()->timestamp;

        return [
            'canVerify' => $this->isActive($challenge, $user, $now),
            'resendAfter' => max(0, ($challenge?->resend_available_at ?? 0) - $now),
        ];
    }

    public function issue(User $user, ?string $ipAddress, bool $replace): ?string
    {
        $delivery = DB::transaction(function () use ($user, $ipAddress, $replace): ?array {
            $user = $this->lockApplicant($user);
            $query = $this->challengeFor($user);
            $previous = $query->first();

            if ($user->hasVerifiedEmail() || (! $replace && $previous !== null)) {
                return null;
            }

            $now = now()->timestamp;
            $wait = ($previous?->resend_available_at ?? 0) - $now;
            abort_if($wait > 0, 429, '', ['Retry-After' => (string) $wait]);
            $this->countAttempts([
                'partner-otp-send:user:'.$user->getKey() => 5,
                'partner-otp-send:ip:'.$ipAddress => 20,
            ], 15 * 60);

            do {
                $code = $this->generateCode();
            } while ($previous !== null && hash_equals(
                $previous->verifier,
                $this->verifier($user, $previous->email, $previous->nonce, $code),
            ));

            $nonce = bin2hex(random_bytes(16));
            $query->upsert([[
                'user_id' => $user->getKey(),
                'email' => $user->email,
                'nonce' => $nonce,
                'verifier' => $this->verifier($user, $user->email, $nonce, $code),
                'attempts' => 0,
                'expires_at' => $now + self::EXPIRY_MINUTES * 60,
                'resend_available_at' => $now + self::RESEND_COOLDOWN,
            ]], ['user_id']);

            return ['email' => $user->email, 'nonce' => $nonce, 'code' => $code];
        }, 3);

        if ($delivery === null) {
            return null;
        }

        return $this->send($user, $delivery['email'], $delivery['nonce'], $delivery['code'])
            ? self::DELIVERY_SENT
            : self::DELIVERY_FAILED;
    }

    public function countVerificationAttempt(User $user, ?string $ipAddress): void
    {
        $this->countAttempts([
            'partner-otp-verify:user:'.$user->getKey() => 10,
            'partner-otp-verify:ip:'.$ipAddress => 40,
        ], 60);
    }

    public function verify(User $user, #[SensitiveParameter] string $code): bool
    {
        return DB::transaction(function () use ($user, $code): bool {
            $user = $this->lockApplicant($user);
            $query = $this->challengeFor($user);
            $challenge = $query->lockForUpdate()->first();
            $now = now();

            if ($user->hasVerifiedEmail() || ! $this->isActive($challenge, $user, $now->timestamp)) {
                return false;
            }

            if (! hash_equals($challenge->verifier, $this->verifier($user, $user->email, $challenge->nonce, $code))) {
                $query->increment('attempts');

                return false;
            }

            $updated = User::query()->whereKey($user->getKey())->whereNull('email_verified_at')
                ->update(['email_verified_at' => $now]);
            abort_unless($updated === 1 && $query->delete() === 1, 503);

            return true;
        }, 3);
    }

    protected function generateCode(): string
    {
        return sprintf('%06d', random_int(0, 999999));
    }

    private function challengeFor(User $user): Builder
    {
        return DB::table('partner_email_challenges')->where('user_id', $user->getKey())->useWritePdo();
    }

    private function isActive(?stdClass $challenge, User $user, int $now): bool
    {
        return $challenge !== null && $challenge->email === $user->email
            && $challenge->expires_at > $now && $challenge->attempts < self::MAX_ATTEMPTS;
    }

    private function lockApplicant(User $user): User
    {
        $user = User::query()->lockForUpdate()->findOrFail($user->getKey());
        abort_unless($user->hasPendingPartnerApplication(), 403);

        return $user;
    }

    private function verifier(User $user, string $email, string $nonce, #[SensitiveParameter] string $code): string
    {
        $key = config('app.key');
        if (! is_string($key) || $key === '') {
            throw new RuntimeException('The application key is required for email verification.');
        }

        $challenge = implode('|', ['partner-email-otp:v1', $user->getKey(), $nonce, $email, $code]);

        return hash_hmac('sha256', $challenge, $key);
    }

    /** @param array<string, int> $limits */
    private function countAttempts(array $limits, int $decaySeconds): void
    {
        foreach ($limits as $key => $limit) {
            $retryAfter = RateLimiter::availableIn($key);
            abort_if($retryAfter > 0 && RateLimiter::remaining($key, $limit) === 0, 429, '', [
                'Retry-After' => (string) $retryAfter,
            ]);
        }

        $cache = Cache::store(config('cache.limiter'));
        foreach ($limits as $key => $limit) {
            $cache->lock('partner-otp-rate:'.$key, 10)->block(2, function () use ($key, $limit, $decaySeconds): void {
                $attempts = RateLimiter::tooManyAttempts($key, $limit) ? $limit + 1 : RateLimiter::hit($key, $decaySeconds);
                abort_if($attempts < 1, 503);
                abort_if($attempts > $limit, 429, '', ['Retry-After' => (string) RateLimiter::availableIn($key)]);
            });
        }
    }

    private function send(User $user, string $email, string $nonce, #[SensitiveParameter] string $code): bool
    {
        try {
            $mailer = clone Mail::mailer();
            $transport = $mailer->getSymfonyTransport();

            if ($transport instanceof LogTransport || $transport instanceof RoundRobinTransport
                || $transport instanceof NullTransport
                || ($transport instanceof ArrayTransport && ! app()->environment('testing'))) {
                throw new RuntimeException('The mailer is unsuitable for verification codes.');
            }

            $mailer->alwaysTo(null);
            $current = $this->challengeFor($user)
                ->join('users', 'users.id', '=', 'partner_email_challenges.user_id')
                ->where('partner_email_challenges.nonce', $nonce)
                ->where('partner_email_challenges.expires_at', '>', now()->timestamp)
                ->where('partner_email_challenges.attempts', '<', self::MAX_ATTEMPTS)
                ->whereNull('users.email_verified_at')
                ->first(['users.email']);

            if ($current?->email !== $email) {
                return false;
            }

            $minutes = self::EXPIRY_MINUTES;
            $body = "ExploreSumedang\n\nKode verifikasi email Anda adalah {$code}.\n"
                ."Kode berlaku selama {$minutes} menit. Jika Anda tidak meminta kode ini, abaikan email ini.";

            if ($mailer->raw($body, static function (Message $message) use ($email): void {
                $message->to($email)->subject('Kode verifikasi email ExploreSumedang');
            }) !== null) {
                return true;
            }
        } catch (Throwable) {
            // Transport errors can contain message data.
        }

        Log::warning('Pengiriman kode verifikasi email mitra gagal.');

        return false;
    }
}
