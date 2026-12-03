<?php

namespace App\Http;

use JsonException;

final class BinoResponse
{
    /** @param list<string> $allowed
     * @return array{status: string, ids: list<string>}
     */
    public function validate(?array $payload, array $allowed): array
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
            $answer = json_decode($text, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $invalid;
        }
        if (! is_array($answer) || count($answer) !== 2 || ! is_array($answer['ids'] ?? null)
            || ! array_is_list($answer['ids']) || count($answer['ids']) > 3) {
            return $invalid;
        }
        if (($answer['outcome'] ?? null) === 'clarify' && $answer['ids'] === []) {
            return ['status' => 'clarify', 'ids' => []];
        }
        if (($answer['outcome'] ?? null) !== 'select' || $answer['ids'] === []) {
            return $invalid;
        }
        foreach ($answer['ids'] as $id) {
            if (! is_string($id) || ! in_array($id, $allowed, true)) {
                return $invalid;
            }
        }

        return ['status' => 'selected', 'ids' => array_values(array_unique($answer['ids']))];
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'verified' => 'Model terverifikasi untuk akun ini',
            'disabled' => 'Belum aktif',
            'missing' => 'Konfigurasi belum lengkap',
            'credentials' => 'Akses provider ditolak',
            'model' => 'Model belum tersedia untuk akun ini',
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
    public function present(BinoQuery $query, array $cards, string $source, bool $clarify = false, ?string $failure = null): array
    {
        $answer = match (true) {
            $query->unsupported => 'Bino mencakup wisata, kuliner, oleh-oleh, dan kerajinan. Kategori yang Anda minta berada di luar katalog Bino.',
            $clarify => 'Bisa sebutkan kategori, kecamatan, atau anggaran yang Anda inginkan?',
            $cards === [] => 'Saya belum menemukan pilihan yang sesuai di katalog publik. Coba kategori atau kecamatan lain, atau sesuaikan anggarannya.',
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
                null => $source === 'catalog' ? 'Pencarian katalog lokal.' : null,
                'disabled' => 'Layanan AI belum aktif. Hasil berasal dari katalog lokal.',
                default => 'Layanan AI sedang tidak tersedia. Hasil berasal dari katalog lokal.',
            },
        ];
    }
}
