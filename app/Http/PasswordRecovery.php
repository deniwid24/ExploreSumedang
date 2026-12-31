<?php

namespace App\Http;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Mail\Message;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use SensitiveParameter;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Throwable;

final class PasswordRecovery
{
    public const KEY_PATTERN = '/\A([1-9][0-9]{0,17})\.([a-f0-9]{64})\z/';

    private function eligible(?User $user): bool
    {
        return $user !== null && in_array($user->role, ['user', 'mitra'], true)
            && ! $user->isSuspendedPartner();
    }

    // Run after the same HTTP response for every valid address, without a queue worker.
    public function send(string $email): void
    {
        try {
            $key = 'recovery:'.hash_hmac('sha256', $email, (string) config('app.key'));
            if (RateLimiter::tooManyAttempts($key, 4)) {
                return;
            }
            RateLimiter::hit($key, 900);

            $base = rtrim((string) config('app.url'), '/');
            if (! filter_var($base, FILTER_VALIDATE_URL)
                || (! app()->environment('local', 'testing') && ! str_starts_with($base, 'https://'))) {
                throw new RuntimeException('URL aplikasi tidak sesuai.');
            }

            $mailer = clone Mail::mailer();
            $transport = $mailer->getSymfonyTransport();
            if (! ($transport instanceof SmtpTransport)
                && ! ($transport instanceof ArrayTransport && app()->environment('testing'))) {
                throw new RuntimeException('Pengiriman membutuhkan SMTP.');
            }
            $mailer->alwaysTo(null);

            $delivery = DB::transaction(function () use ($email): ?array {
                $user = User::query()->where('email', $email)->lockForUpdate()->first();
                if (! $this->eligible($user)) {
                    return null;
                }

                $broker = Password::broker('users');
                if ($broker->getRepository()->recentlyCreatedToken($user)) {
                    return null;
                }

                return [$user, $broker->createToken($user)];
            }, 3);
            if ($delivery === null) {
                return;
            }

            [$user, $token] = $delivery;
            // A URL fragment stays out of HTTP access logs. Only the final POST consumes it.
            $url = $base.route('password.reset', [], false).'#'.$user->getKey().'.'.$token;
            $minutes = (int) config('auth.passwords.users.expire');
            $body = "Halo,\n\nGunakan tautan berikut untuk mengatur ulang kata sandi ExploreSumedang.\n\n"
                .$url."\n\nTautan ini berlaku {$minutes} menit dan hanya dapat digunakan sekali. "
                ."Jangan bagikan tautan ini kepada siapa pun.\n\nJika Anda tidak meminta perubahan ini, abaikan email ini.";

            if ($mailer->raw($body, static function (Message $message) use ($user): void {
                $message->to($user->email)->subject('Atur ulang kata sandi ExploreSumedang');
            }) === null) {
                throw new RuntimeException('Pengiriman dibatalkan.');
            }
        } catch (Throwable) {
            Log::warning('Permintaan pemulihan kata sandi gagal diproses. Periksa SMTP dan konfigurasi aplikasi.');
            if (isset($user, $token)) {
                DB::transaction(function () use ($user, $token): void {
                    $current = User::query()->lockForUpdate()->find($user->getKey());
                    $broker = Password::broker('users');
                    if ($current && $broker->tokenExists($current, $token)) {
                        $broker->deleteToken($current);
                    }
                }, 3);
            }
        }
    }

    public function reset(#[SensitiveParameter] string $key, #[SensitiveParameter] string $password): bool
    {
        if (! preg_match(self::KEY_PATTERN, $key, $match)) {
            return false;
        }

        // Issuance, consumption and normal password changes lock the same account.
        $user = DB::transaction(function () use ($match, $password): ?User {
            $user = User::query()->lockForUpdate()->find($match[1]);
            $broker = Password::broker('users');
            if (! $this->eligible($user) || ! $broker->tokenExists($user, $match[2])) {
                return null;
            }

            $user->password = Hash::make($password);
            $user->revokeSessions();
            abort_unless($user->save(), 503);
            $broker->deleteToken($user);

            return $user;
        }, 3);

        if (! $user) {
            return false;
        }

        event(new PasswordReset($user));

        return true;
    }
}
