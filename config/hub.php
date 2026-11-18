<?php

return [

    'tools' => [
        // The Film Simulation web build (FilmSimulation-Web, served by its serve.py locally).
        'filmsim_url' => env('HUB_FILMSIM_URL', 'http://127.0.0.1:8900/?tier=desktop'),
    ],

    /*
    | Login for native and web-build apps (the Film Simulation today).
    | Same request/response and token format as the old OneAuth server, so the
    | Unreal build only needs its ServerUrl pointed at the hub.
    */
    'app_token' => [
        // Must equal the ServerUrl the app is configured with (it checks "iss").
        'issuer' => rtrim((string) env('HUB_APP_TOKEN_ISSUER', env('APP_URL', 'http://localhost')), '/'),
        // Other addresses of this same hub that may issue tokens, e.g. the old
        // OneAuth address (http://localhost:8300) a current build was made for.
        // Comma-separated; only an exact match of the request's own address counts.
        'extra_issuers' => array_values(array_filter(array_map(fn ($u) => rtrim(trim($u), '/'), explode(',', (string) env('HUB_APP_TOKEN_EXTRA_ISSUERS', ''))))),
        'key_path' => storage_path('app/private/app-token-ed25519.json'),
        'offline_grace_days' => 7,
        'refresh_max_age_days' => 90,
        // Browser origins allowed to call /api/app/* (the web build's host).
        'web_origins' => array_filter(array_map('trim', explode(',', (string) env('HUB_APP_WEB_ORIGINS', 'http://127.0.0.1:8900,http://localhost:8900')))),
    ],

];
