<?php

namespace App\Http;

use JsonException;
use stdClass;

final class BinoResponse
{
    /** @param list<string> $allowed
     * @return array{status: string, ids: list<string>, answer?: string}
     */
    public function validate(?array $payload, array $allowed, bool $requireAnswer = false): array
    {
        $finish = data_get($payload, 'candidates.0.finishReason');
        if (data_get($payload, 'promptFeedback.blockReason')
            || in_array($finish, ['SAFETY', 'BLOCKLIST', 'PROHIBITED_CONTENT', 'SPII', 'RECITATION'], true)) {
            return ['status' => 'blocked', 'ids' => []];
        }
        $invalid = ['status' => 'invalid', 'ids' => []];
        $text = data_get($payload, 'candidates.0.content.parts.0.text');
        if ($finish !== 'STOP' || ! is_string($text) || strlen($text) > 2048) {
            return $invalid;
        }
        try {
            $answer = json_decode($text, false, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $invalid;
        }
        if (! $answer instanceof stdClass || ! is_array($answer->ids ?? null) || count($answer->ids) > 3) {
            return $invalid;
        }
        $fields = array_keys(get_object_vars($answer));
        $hasAnswer = in_array('answer', $fields, true);
        if (count($fields) !== ($hasAnswer ? 3 : 2) || array_diff($fields, ['outcome', 'ids', 'answer']) !== []
            || ($requireAnswer && ! $hasAnswer)) {
            return $invalid;
        }
        $answerText = $answer->answer ?? null;
        if ($hasAnswer && (! is_string($answerText) || trim($answerText) === '' || strlen($answerText) > 2048
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $answerText))) {
            return $invalid;
        }
        $outcome = $answer->outcome ?? null;
        if (in_array($outcome, ['clarify', 'respond'], true) && $answer->ids === []) {
            return array_filter([
                'status' => $outcome === 'clarify' ? 'clarify' : 'responded',
                'ids' => [],
                'answer' => is_string($answerText) ? trim($answerText) : null,
            ], static fn (mixed $value): bool => $value !== null);
        }
        if ($outcome !== 'select' || $answer->ids === []) {
            return $invalid;
        }
        foreach ($answer->ids as $id) {
            if (! is_string($id) || ! in_array($id, $allowed, true)) {
                return $invalid;
            }
        }

        return array_filter([
            'status' => 'selected',
            'ids' => array_values(array_unique($answer->ids)),
            'answer' => is_string($answerText) ? trim($answerText) : null,
        ], static fn (mixed $value): bool => $value !== null);
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'verified' => 'Model terverifikasi untuk akun ini',
            'disabled' => 'Belum aktif',
            'missing' => 'Konfigurasi belum lengkap',
            'credentials' => 'Akses provider ditolak',
            'model' => 'Model belum tersedia untuk akun ini',
            'invalid-model' => 'Konfigurasi model tidak valid',
            'quota' => 'Kuota atau laju provider tercapai',
            'limit' => 'Batas permintaan aplikasi tercapai',
            'timeout' => 'Provider melewati batas waktu',
            'busy' => 'Pemeriksaan sedang berjalan',
            default => 'Provider sedang tidak tersedia',
        };
    }

    /** @param list<array<string, mixed>> $cards
     * @return array<string, mixed>
     */
    public function present(
        BinoQuery $query,
        array $cards,
        string $source,
        bool $clarify = false,
        ?string $failure = null,
        ?string $generatedAnswer = null,
    ): array {
        $answer = $generatedAnswer ?? match (true) {
            $query->unsupported => 'Bino mencakup wisata, kuliner, oleh-oleh, dan kerajinan. Kategori yang Anda minta berada di luar katalog Bino.',
            $query->generalConversation && $failure === 'missing' => 'Atur GEMINI_API_KEY untuk mengaktifkan jawaban percakapan umum. Pencarian katalog lokal tetap tersedia.',
            $query->generalConversation && $failure === 'disabled' => 'Gemini belum diaktifkan untuk percakapan umum. Pencarian katalog lokal tetap tersedia.',
            $query->generalConversation => 'Gemini belum dapat menjawab percakapan umum saat ini. Pencarian katalog lokal tetap tersedia.',
            $clarify => 'Bisa sebutkan kategori, kecamatan, atau anggaran yang Anda inginkan?',
            $cards === [] => 'Informasi yang Anda cari belum tersedia di katalog publik. Coba kategori atau kecamatan lain.',
            $query->focus === 'unverified' => 'Katalog belum bisa memastikan fasilitas, waktu tempuh, atau apakah tempat sedang buka. Berikut rujukan yang bisa Anda cek.',
            $query->focus === 'hours' => 'Ini jadwal yang tercatat di katalog. Jika kosong, tanyakan pada pengelola melalui halaman detail.',
            $query->focus === 'price' => 'Ini harga tiket atau produk yang tercatat. Anggaran dihitung per tiket atau produk sesuai satuannya.',
            $query->focus === 'rating' => 'Ini rating dari ulasan yang sudah disetujui. Pilihan tanpa ulasan menampilkan status kosong.',
            $query->focus === 'location' => 'Ini kecamatan yang tercatat. Buka halaman detail untuk melihat informasi lokasi.',
            default => 'Sampurasun! Ini beberapa pilihan yang cocok dari katalog ExploreSumedang.',
        };

        return [
            'source' => $source,
            'answer' => $answer,
            'cards' => $cards,
            'followUps' => $cards === [] ? [] : ['Berapa harganya?', 'Bagaimana jam operasionalnya?'],
            'notice' => match ($failure) {
                null => match (true) {
                    $source === 'catalog' => 'Pencarian katalog lokal.',
                    $cards === [] => 'Jawaban umum dari Gemini; bukan informasi katalog.',
                    default => null,
                },
                'disabled' => 'Gemini dinonaktifkan. Hasil berasal dari katalog lokal.',
                'missing' => 'GEMINI_API_KEY belum dikonfigurasi. Hasil berasal dari katalog lokal.',
                'invalid-model' => 'Konfigurasi model Gemini tidak valid. Hasil berasal dari katalog lokal.',
                default => 'Layanan AI sedang tidak tersedia. Hasil berasal dari katalog lokal.',
            },
        ];
    }
}
