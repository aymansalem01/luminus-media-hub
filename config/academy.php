<?php

return [
    /*
     * Live session times are stored in UTC and entered/shown in this timezone.
     */
    'timezone' => env('ACADEMY_TIMEZONE', 'Asia/Amman'),

    /*
     * City name shown next to session times ("Amman time"); translated in lang/ar.json.
     */
    'timezone_label' => env('ACADEMY_TIMEZONE_LABEL', 'Amman'),

    /*
     * How many minutes before a live session starts the "Join" button is highlighted.
     */
    'join_window_minutes' => 15,
];
