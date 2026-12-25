<?php

namespace App\Console\Commands;

use App\Http\BinoCredentials;
use App\Http\BinoResponse;
use App\Http\GeminiProvider;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('bino:diagnose-gemini
    {--live : Izinkan pemeriksaan Gemini pada proyek Free Tier}
    {--structured-only : Kirim satu generateContent ke Gemini 3.5 Flash-Lite dengan fixture sintetis}
    {--confirm-free-tier : Proyek key ini sudah diverifikasi pada Free Tier dan billing tidak aktif}')]
#[Description('Periksa Gemini dengan key privat dan fixture sintetis di luar alur publik')]
class DiagnoseGemini extends Command
{
    public function handle(GeminiProvider $provider, BinoResponse $validator, BinoCredentials $credentials): int
    {
        if (! app()->environment(['local', 'testing']) || ! $this->option('live') || ! $this->option('confirm-free-tier')) {
            $this->error('Diagnosis memerlukan lingkungan lokal serta persetujuan --live dan --confirm-free-tier.');

            return self::INVALID;
        }

        try {
            $privateKey = trim($credentials->diagnosticKey());
            $key = $privateKey !== ''
                ? $privateKey
                : (string) $credentials->runtimeKey();
        } catch (Throwable) {
            $this->error('File credential diagnosis tidak dapat dibaca atau diproses.');

            return self::FAILURE;
        }

        if (trim($key) === '') {
            $this->error('Isi GEMINI_API_KEY pada .env atau pada storage/app/private/.env.bino-live saat preview aktif.');

            return self::FAILURE;
        }

        try {
            $result = $this->option('structured-only')
                ? $provider->diagnoseStructured($key, $validator)
                : $provider->diagnose($key, $validator);
        } catch (Throwable) {
            $this->error('Diagnosis Gemini berhenti karena kesalahan lokal.');

            return self::FAILURE;
        }

        $this->line(json_encode($result, JSON_THROW_ON_ERROR));

        return $result['status'] === 'verified' ? self::SUCCESS : self::FAILURE;
    }
}
