<?php

declare(strict_types=1);

return [
    'enabled' => env('JOURNEY_TRACKER_ENABLED', true),

    'app-token' => env('JOURNEY_TRACKER_TOKEN'),

    'dont-track' => [
        'static/map/{latlng}',
        '/horizon/*',
        '/cs-adm',
        '/cs-adm/*',
        '/cs-adm-new',
        '/cs-adm-new/*',
        'fallback',
        '/nova*',
        '/passkit/*',
        '/ads.txt',
        '/blog/feed',
        '/feed',
        '/recipe/feed',
        '/sitemap.xml',
    ],

    'track-query-strings' => [
        'page',
        'cursor',
        'features',
        'meals',
        'freeFrom',
        'filter',
        'sort',
        'categories',
        'venueTypes',
        'q',
        'blogs',
        'recipes',
        'eateries',
        'shop',
        'reviewFilter',
        'term',
    ],

    'event-endpoint' => 'api/event',

    'heartbeat-endpoint' => 'api/heartbeat',

    'confirm-endpoint' => 'api/confirm',

    'visit-threshold-minutes' => 15,

    'queue' => env('JOURNEY_TRACKER_QUEUE', null),
];
