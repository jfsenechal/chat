<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Bottin API
    |--------------------------------------------------------------------------
    |
    | The V1 API of the bottin application lists the shops and their categories.
    | The token is optional: without it the API only returns public data.
    |
    */

    'bottin' => [
        'url' => env('BOTTIN_API_URL', 'https://bottin.marche.be/api/v1'),
        'token' => env('BOTTIN_API_TOKEN'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Public Data Sources
    |--------------------------------------------------------------------------
    */

    'website_url' => env('MARCHE_WEBSITE_URL', 'https://www.marche.be'),

    'events_url' => env('MARCHE_EVENTS_URL', 'https://www.marche.be/wp-json/pivot/events'),

    'publications' => [
        'url' => env('MARCHE_PUBLICATIONS_URL', 'https://www.deliberations.be/marche-en-famenne/publications'),
        // Pause between two listing pages: the site is behind Cloudflare.
        'delay_ms' => env('MARCHE_PUBLICATIONS_DELAY_MS', 500),
    ],

    'decisions' => [
        'url' => env('MARCHE_DECISIONS_URL', 'https://www.deliberations.be/marche-en-famenne/decisions'),
        // Pause between two listing pages: the site is behind Cloudflare.
        'delay_ms' => env('MARCHE_DECISIONS_DELAY_MS', 500),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP and Cache
    |--------------------------------------------------------------------------
    |
    | Responses are cached for "cache_ttl" seconds so that each question does
    | not reload the whole bottin or event feed from the remote servers.
    |
    */

    'timeout' => env('MARCHE_HTTP_TIMEOUT', 15),

    /*
    |--------------------------------------------------------------------------
    | Error Email
    |--------------------------------------------------------------------------
    |
    | Address that receives the output of a failed scheduled refresh. Leave it
    | empty to send nothing.
    |
    */

    'error_email' => env('MARCHE_ERROR_EMAIL', env('MAIL_FROM_ADDRESS')),

    'cache_ttl' => env('MARCHE_CACHE_TTL', 3600),

];
