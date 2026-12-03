<?php

return [
    'enabled' => env('BINO_AI_ENABLED', false),
    'api_key' => env('GEMINI_API_KEY', ''),
    'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    'daily_requests' => (int) env('BINO_AI_DAILY_REQUESTS', 100),
];
