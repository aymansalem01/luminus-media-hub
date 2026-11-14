<?php

/*
| Laravel's built-in CORS is switched off for every path. The only cross-origin
| endpoints are /api/app/*, and AppApiCors allows just the origins listed in
| HUB_APP_WEB_ORIGINS. Never use a "*" origin here.
*/

return [
    'paths' => [],
    'allowed_methods' => [],
    'allowed_origins' => [],
    'allowed_origins_patterns' => [],
    'allowed_headers' => [],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
