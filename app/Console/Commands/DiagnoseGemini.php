<?php

namespace App\Console\Commands;

use App\Http\BinoResponse;
use App\Http\GeminiProvider;
use Dotenv\Dotenv;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('bino:diagnose-gemini
    {--live : Izinkan satu ListModels dan satu generateContent jika model tersedia}
    {--confirm-free-tier : Proyek key ini sudah diverifikasi pada Free Tier dan billing tidak aktif}')]
#[Description('Periksa Gemini dengan key privat dan fixture sintetis di luar alur publik')]
class DiagnoseGemini extends Command
{
    public function handle(GeminiProvider $provider, BinoResponse $validator): int
    {
        if (! app()->environment(['local', 'testing']) || ! $this->option('live') || ! $this->option('confirm-free-tier')) {
            $this->error('Diagnosis memerlukan lingkungan lokal serta persetujuan --live dan --confirm-free-tier.');

            return self::INVALID;
        }

        try {
            $file = Storage::disk('local')->path('.env.bino-live');
            $values = Dotenv::createArrayBacked(dirname($file), basename($file))->safeLoad();
            $key = $values['GEMINI_API_KEY'] ?? '';
        } catch (Throwable) {
            $this->error('File credential diagnosis tidak dapat dibaca atau diproses.');

            return self::FAILURE;
        }

        if (trim($key) === '') {
            $this->error('Isi GEMINI_API_KEY pada storage/app/private/.env.bino-live.');

            return self::FAILURE;
        }

        try {
            $result = $provider->diagnose($key, $validator);
        } catch (Throwable) {
            $this->error('Diagnosis Gemini berhenti karena kesalahan lokal.');

            return self::FAILURE;
        }

        $this->line(json_encode($result, JSON_THROW_ON_ERROR));

        return $result['status'] === 'verified' ? self::SUCCESS : self::FAILURE;
    }
}
