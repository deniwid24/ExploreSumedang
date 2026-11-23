<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PromoteAdmin extends Command
{
    protected $signature = 'app:promote-admin {email : Alamat email akun yang sudah terdaftar}';

    protected $description = 'Promosikan akun terdaftar menjadi admin dengan konfirmasi interaktif';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255'])->fails()) {
            $this->error('Masukkan alamat email yang valid.');

            return self::INVALID;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Jalankan perintah secara interaktif untuk mengonfirmasi promosi.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error('Akun belum terdaftar.');

            return self::FAILURE;
        }

        if ($user->role === 'admin') {
            $this->info('Akun sudah memiliki role admin.');

            return self::SUCCESS;
        }

        $database = $user->getConnection()->getDatabaseName();

        if (! $this->confirm("Promosikan {$email} dari {$user->role} menjadi admin pada database {$database}?")) {
            $this->warn('Promosi dibatalkan.');

            return self::FAILURE;
        }

        $updated = User::query()->whereKey($user->id)->where('email', $email)->where('role', $user->role)
            ->update(['role' => 'admin']);

        if ($updated !== 1) {
            $this->error('Akun berubah selama konfirmasi. Periksa akun sebelum mengulang perintah.');

            return self::FAILURE;
        }

        $this->info('Role admin berhasil ditetapkan.');

        return self::SUCCESS;
    }
}
