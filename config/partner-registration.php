<?php

$categorySlugs = static function (string $key): array {
    $slugs = array_map(trim(...), explode(',', (string) env($key, '')));

    return array_values(array_filter($slugs, static fn (string $slug): bool => $slug !== ''));
};

return [
    'enabled' => filter_var(env('PARTNER_REGISTRATION_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'terms_version' => env('PARTNER_TERMS_VERSION'),
    'terms_url' => env('PARTNER_TERMS_URL'),
    'category_slugs' => [
        'umkm' => $categorySlugs('PARTNER_UMKM_CATEGORY_SLUGS'),
        'destination' => $categorySlugs('PARTNER_DESTINATION_CATEGORY_SLUGS'),
    ],
];
