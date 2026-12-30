<?php

declare(strict_types=1);

use App\Console\Commands\RefreshPublications;
use App\Services\PublicationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\artisan;

const PUBLICATION_LISTING = 'deliberations.test/publications/@@faceted_query*';

function publicationCard(string $title): string
{
    return '<div class="item-card"><a class="filled-link" href="https://deliberations.test/publications/'.md5($title).'"></a>'
        .'<h3 class="card-title">'.$title.'</h3>'
        .'<div class="item-metadata-row"><div class="item-metadata-label">Date de publication</div><span>28/12/2026</span></div></div>';
}

beforeEach(function (): void {
    config()->set('marche.publications.url', 'https://deliberations.test/publications');
    config()->set('marche.publications.delay_ms', 0);
    Http::preventStrayRequests();
});

it('caches the crawled publications so that a search sends no request', function (): void {
    Http::fake([PUBLICATION_LISTING => Http::response(publicationCard('Fermeture rue Dupont'))]);

    artisan(RefreshPublications::class)
        ->expectsOutput('1 publications cached.')
        ->assertSuccessful();

    Http::fake([PUBLICATION_LISTING => Http::failedConnection()]);

    expect(app(PublicationService::class)->search('dupont'))->toHaveCount(1);
});

it('keeps the last publications when the crawl fails or finds nothing', function (callable $response): void {
    Cache::put('marche.publications', [['title' => 'Ancienne liste', 'description' => '', 'date' => null, 'nature' => null, 'matiere' => null, 'url' => 'https://deliberations.test/old']]);
    Http::fake([PUBLICATION_LISTING => $response]);

    artisan(RefreshPublications::class)->assertFailed();

    expect(array_column(app(PublicationService::class)->search(), 'title'))->toBe(['Ancienne liste']);
})->with([
    'site unavailable' => fn (): Closure => fn () => Http::failedConnection(),
    'server error' => fn (): Closure => fn () => Http::response('', 503),
    'markup changed' => fn (): Closure => fn () => Http::response('<html><body>Nouvelle page</body></html>'),
]);
