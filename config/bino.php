<?php

return [
    'enabled' => (bool) env('BINO_AI_ENABLED', false),
    'local_preview' => (bool) env('BINO_AI_LOCAL_PREVIEW', false),
    'api_key' => env('GEMINI_API_KEY', ''),
    'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    'fallback_model' => env('GEMINI_FALLBACK_MODEL', ''),
    'daily_requests' => (int) env('BINO_AI_DAILY_REQUESTS', 100),
    'connect_timeout_seconds' => (int) env('BINO_AI_CONNECT_TIMEOUT_SECONDS', 2),
    'request_timeout_seconds' => (int) env('BINO_AI_REQUEST_TIMEOUT_SECONDS', 15),
    'retry_on_unavailable' => env('BINO_AI_RETRY_ON_UNAVAILABLE', true),
];
