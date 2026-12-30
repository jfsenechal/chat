<?php

declare(strict_types=1);

use App\Enums\MarcheSite;
use App\Services\MarcheWebsiteService;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config()->set('marche.website_url', 'https://marche.test');
    Http::preventStrayRequests();
});

it('searches the root site for the citoyen section', function (): void {
    Http::fake([
        'marche.test/wp-json/wp/v2/posts?*' => Http::response([[
            'date' => '2022-07-27T11:29:52',
            'link' => 'https://marche.test/calendrier-des-collectes/',
            'title' => ['rendered' => 'Calendrier des collectes'],
            'excerpt' => ['rendered' => '<p>Restez à jour</p>'],
            'content' => ['rendered' => '<p>La collecte des déchets a lieu le lundi.</p>'],
        ]]),
        'marche.test/wp-json/wp/v2/media?*' => Http::response([[
            'date' => '2024-01-30T17:55:16',
            'title' => ['rendered' => 'Règlement collecte'],
            'source_url' => 'https://marche.test/files/reglement.pdf',
        ]]),
    ]);

    $results = app(MarcheWebsiteService::class)->search('collecte', MarcheSite::Citoyen);

    expect($results['pages'])->toBe([[
        'site' => 'citoyen',
        'title' => 'Calendrier des collectes',
        'url' => 'https://marche.test/calendrier-des-collectes/',
        'date' => '2022-07-27',
        'excerpt' => 'Restez à jour',
        'content' => 'La collecte des déchets a lieu le lundi.',
    ]])->and($results['documents'])->toBe([[
        'site' => 'citoyen',
        'title' => 'Règlement collecte',
        'url' => 'https://marche.test/files/reglement.pdf',
        'date' => '2024-01-30',
    ]]);
});

it('ignores a site that fails', function (): void {
    Http::fake([
        'marche.test/sante/wp-json/wp/v2/*' => Http::response('Too Many Requests', 429),
    ]);

    $results = app(MarcheWebsiteService::class)->search('vaccination', MarcheSite::Sante);

    expect($results)->toBe(['pages' => [], 'documents' => []]);
});
