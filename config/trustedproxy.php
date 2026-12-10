<?php

return [
    'proxies' => array_values(array_filter(
        array_map(trim(...), explode(',', (string) env('TRUSTED_PROXY_IPS', ''))),
        static fn (string $address): bool => filter_var($address, FILTER_VALIDATE_IP) !== false,
    )),
];
