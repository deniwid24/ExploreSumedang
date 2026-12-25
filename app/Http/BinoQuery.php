<?php

namespace App\Http;

final readonly class BinoQuery
{
    private const CATEGORIES = [
        'wisata' => '/\b(?:wisata|destinasi)\b/u',
        'kuliner' => '/\b(?:kuliner|makanan|minuman|tempat makan|makan)\b/u',
        'oleh-oleh' => '/\b(?:oleh[\s-]oleh|suvenir|souvenir|buah tangan)\b/u',
        'kerajinan' => '/\b(?:kerajinan|kriya|kerajinan tangan)\b/u',
    ];

    private const STOP_WORDS = [
        'ada', 'aku', 'anda', 'apa', 'apakah', 'atau', 'bagaimana', 'bagus', 'bantu', 'berapa', 'bino',
        'bisa', 'cari', 'carikan', 'contoh', 'dan', 'dari', 'dekat', 'dengan', 'di', 'dong', 'ga', 'halo', 'hai',
        'itu', 'juga', 'kalau', 'kamu', 'ke', 'kira', 'lagi', 'lain', 'mana', 'mau', 'minta', 'paling',
        'pilihan', 'rekomendasi', 'rekomendasikan', 'saja', 'saya', 'sekitar', 'sesuai', 'sih',
        'sumedang', 'lokal', 'tadi', 'tempat', 'tentang', 'tersebut', 'tolong', 'untuk', 'yang', 'ya',
        'anggaran', 'budget', 'maks', 'maksimal', 'terjangkau', 'murah', 'lebih', 'dibawah', 'bawah',
        'kurang', 'sampai', 'hingga', 'minimal', 'gratis', 'rp', 'ribu', 'rb', 'juta', 'jt', 'rupiah',
        'harga', 'tarif', 'tiket', 'biaya', 'masuk', 'lokasi', 'alamat', 'kecamatan', 'arah', 'rute',
        'jam', 'operasional', 'operasionalnya', 'buka', 'bukanya', 'tutup', 'hari', 'rating', 'ratingnya', 'bintang', 'ulasan', 'fasilitas', 'estimasi',
        'khas', 'populer', 'cara', 'menuju', 'jelaskan', 'secara', 'singkat', 'perlu', 'ketahui',
        'harganya', 'tiketnya', 'lokasinya', 'alamatnya', 'menu', 'menunya',
        'sekarang', 'hari', 'ini', 'besok', 'berapa', 'lama', 'perjalanan',
        'berdasarkan', 'berikan', 'beritahu', 'begitu', 'bisakah', 'cerita', 'ceritakan', 'data', 'detail', 'exploresumedang',
        'info', 'informasi', 'informasinya', 'ingin', 'jelaskan', 'katalog', 'ketahui', 'mengenai', 'menurut', 'perlu', 'secara',
        'sebutkan', 'singkat', 'tercatat', 'tersedia',
    ];

    /** @param list<string> $terms
     * @param  list<string>  $previousIds
     * @param  list<string>  $typoTerms
     */
    public function __construct(
        public ?string $category,
        public ?int $budget,
        public ?float $rating,
        public string $focus,
        public array $terms,
        public array $previousIds,
        public bool $unsupported,
        public bool $followUp,
        public bool $generalConversation = false,
        public array $typoTerms = [],
    ) {}

    /** @param array{category: ?string, budget: ?int, rating: ?float, ids: list<string>}|null $previous */
    public static function from(string $message, ?array $previous): self
    {
        $text = preg_replace('~https?://\S+|\S+@\S+~u', ' ', mb_strtolower($message));
        $unsupported = preg_match('/\b(?:penginapan|hotel|resor|jasa lokal)\b/u', $text) === 1;
        $focus = match (true) {
            preg_match('/\b(?:fasilitas|berapa lama|estimasi|status buka|buka sekarang|buka hari ini|masih buka)\b/u', $text) === 1 => 'unverified',
            preg_match('/\b(?:jam|operasional(?:nya)?|buka(?:nya)?|tutup)\b/u', $text) === 1 => 'hours',
            preg_match('/\b(?:harga(?:nya)?|tiket(?:nya)?|biaya|gratis|budget|anggaran|menu(?:nya)?)\b/u', $text) === 1 => 'price',
            preg_match('/\b(?:lokasi(?:nya)?|alamat(?:nya)?|kecamatan|rute|menuju)\b/u', $text) === 1 => 'location',
            preg_match('/\b(?:rating(?:nya)?|bintang|ulasan)\b/u', $text) === 1 => 'rating',
            default => 'recommend',
        };
        $category = null;
        foreach (self::CATEGORIES as $key => $pattern) {
            if (preg_match($pattern, $text)) {
                $category ??= $key;
                $text = preg_replace($pattern, ' ', $text);
            }
        }

        $budget = self::budget($text);
        $rating = null;
        if (preg_match('/\b(?:rating|bintang)\s*(?:minimal\s*)?([1-5](?:[.,][0-9])?)(?![\d.,])/u', $text, $found)
            || preg_match('/\b([1-5](?:[.,][0-9])?)\s*bintang\b/u', $text, $found)) {
            $rating = min(5.0, (float) str_replace(',', '.', $found[1]));
        }
        $words = preg_split('/[^\pL]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $terms = array_slice(array_values(array_unique(array_filter($words, static fn (string $word): bool => mb_strlen($word) >= 2 && mb_strlen($word) <= 40 && ! in_array($word, self::STOP_WORDS, true)))), 0, 6);
        $namePart = preg_split('/\b(?:di|dekat|sekitar|kecamatan)\b/u', $text, 2)[0];
        $nameWords = preg_split('/[^\pL]+/u', $namePart, -1, PREG_SPLIT_NO_EMPTY);
        $typoTerms = array_values(array_filter($terms, static fn (string $term): bool => preg_match('/\A[a-z]{4,40}\z/', $term) === 1
            && in_array($term, $nameWords, true)));
        $reuse = $previous !== null && $category === null
            && ($terms === [] || preg_match('/\A\s*(?:yang|kalau|di|dekat|sekitar)\b/u', $text) === 1);
        $sameCandidates = $reuse && $terms === [] && $budget === null && $rating === null && ! preg_match('/\blain\b/u', $text);
        $resolvedCategory = $category ?? ($reuse ? $previous['category'] : null);
        $generalConversation = ! $unsupported
            && $category === null
            && $budget === null
            && $rating === null
            && ($terms === []
                ? (preg_match('/\b(?:halo|hai|sampurasun)\b/u', $text) === 1
                    || preg_match('/\b(?:apa itu|exploresumedang)\b/u', $text) === 1
                    || preg_match('/\A\s*(?:apa|bagaimana|siapa|kabar|terima kasih)\b/u', $text) === 1)
                : preg_match('/\A\s*(?:apa|bagaimana|siapa|kabar|terima kasih)\b/u', $text) === 1);

        return new self(
            $resolvedCategory,
            $budget ?? ($reuse ? $previous['budget'] : null),
            $rating ?? ($reuse ? $previous['rating'] : null),
            $focus, $terms, $sameCandidates ? $previous['ids'] : [], $unsupported, $reuse,
            $generalConversation, $typoTerms,
        );
    }

    private static function budget(string $text): ?int
    {
        if (preg_match('/\bgratis\b/u', $text)) {
            return 0;
        }
        $amount = '(\d{1,12}(?:[.,]\d{1,3}){0,3})';
        if (! preg_match('/\b(?:anggaran|budget|maks(?:imal)?|di\s*bawah|kurang dari|hingga|sampai)\s*:?\s*(?:sekitar\s+)?(?:rp\s*)?'.$amount.'\s*(ribu|rb|juta|jt|k)?\b/u', $text, $found)
            && ! preg_match('/\brp\s*'.$amount.'\s*(ribu|rb|juta|jt|k)?\b/u', $text, $found)
            && ! preg_match('/\b'.$amount.'\s*(ribu|rb|juta|jt|k)\b/u', $text, $found)) {
            return null;
        }
        $factor = match ($found[2] ?? '') {
            'rb', 'ribu', 'k' => 1_000,
            'jt', 'juta' => 1_000_000,
            default => 1,
        };
        $number = preg_match('/^\d{1,3}(?:[.,]\d{3})+$/', $found[1])
            ? str_replace(['.', ','], '', $found[1])
            : str_replace(',', '.', $found[1]);

        return (int) min(1_000_000_000, (float) $number * $factor);
    }
}
