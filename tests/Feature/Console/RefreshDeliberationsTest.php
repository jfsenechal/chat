<?php

declare(strict_types=1);

use App\Console\Commands\RefreshDeliberations;
use App\Services\DecisionService;
use App\Services\PublicationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\artisan;

const PUBLICATION_LISTING = 'deliberations.test/publications/@@faceted_query*';
const DECISION_LISTING = 'deliberations.test/decisions/@@faceted_query*';

function publicationCard(string $title): string
{
    return '<div class="item-card"><a class="filled-link" href="https://deliberations.test/publications/'.md5($title).'"></a>'
        .'<h3 class="card-title">'.$title.'</h3>'
        .'<div class="item-metadata-row"><div class="item-metadata-label">Date de publication</div><span>28/12/2026</span></div></div>';
}

function decisionCard(string $title): string
{
    return '<div class="item-card"><a class="filled-link" href="https://deliberations.test/decisions/'.md5($title).'"></a>'
        .'<h3 class="card-title">'.$title.'</h3>'
        .'<div class="item-metadata-row"><div class="item-metadata-label">Séance</div><a><span>14 décembre 2026 (19:00)</span></a></div></div>';
}

beforeEach(function (): void {
    config()->set('marche.publications.url', 'https://deliberations.test/publications');
    config()->set('marche.publications.delay_ms', 0);
    config()->set('marche.decisions.url', 'https://deliberations.test/decisions');
    config()->set('marche.decisions.delay_ms', 0);
    Http::preventStrayRequests();
});

it('caches the crawled publications and decisions so that a search sends no request', function (): void {
    Http::fake([
        PUBLICATION_LISTING => Http::response(publicationCard('Fermeture rue Dupont')),
        DECISION_LISTING => Http::response(decisionCard('Budget 2027 Ville')),
    ]);

    artisan(RefreshDeliberations::class)
        ->expectsOutput('1 publications cached.')
        ->expectsOutput('1 decisions cached.')
        ->assertSuccessful();

    Http::fake([
        PUBLICATION_LISTING => Http::failedConnection(),
        DECISION_LISTING => Http::failedConnection(),
    ]);

    expect(app(PublicationService::class)->search('dupont'))->toHaveCount(1)
        ->and(app(DecisionService::class)->search('budget'))->toHaveCount(1);
});

it('keeps the last publications when their crawl fails or finds nothing, and still refreshes the decisions', function (callable $response): void {
    Cache::put('marche.publications', [['title' => 'Ancienne liste', 'description' => '', 'date' => null, 'nature' => null, 'matiere' => null, 'url' => 'https://deliberations.test/old']]);
    Http::fake([
        PUBLICATION_LISTING => $response,
        DECISION_LISTING => Http::response(decisionCard('Budget 2027 Ville')),
    ]);

    artisan(RefreshDeliberations::class)
        ->expectsOutput('1 decisions cached.')
        ->assertFailed();

    expect(array_column(app(PublicationService::class)->search(), 'title'))->toBe(['Ancienne liste'])
        ->and(array_column(app(DecisionService::class)->search(), 'title'))->toBe(['Budget 2027 Ville']);
})->with([
    'site unavailable' => fn (): Closure => fn () => Http::failedConnection(),
    'server error' => fn (): Closure => fn () => Http::response('', 503),
    'markup changed' => fn (): Closure => fn () => Http::response('<html><body>Nouvelle page</body></html>'),
]);

it('keeps the last decisions when their crawl fails or finds nothing, and still refreshes the publications', function (callable $response): void {
    Cache::put('marche.decisions', [['title' => 'Ancienne liste', 'date' => null, 'session' => null, 'point' => null, 'matiere' => null, 'state' => null, 'url' => 'https://deliberations.test/old']]);
    Http::fake([
        PUBLICATION_LISTING => Http::response(publicationCard('Fermeture rue Dupont')),
        DECISION_LISTING => $response,
    ]);

    artisan(RefreshDeliberations::class)
        ->expectsOutput('1 publications cached.')
        ->assertFailed();

    expect(array_column(app(DecisionService::class)->search(), 'title'))->toBe(['Ancienne liste'])
        ->and(array_column(app(PublicationService::class)->search(), 'title'))->toBe(['Fermeture rue Dupont']);
})->with([
    'site unavailable' => fn (): Closure => fn () => Http::failedConnection(),
    'server error' => fn (): Closure => fn () => Http::response('', 503),
    'markup changed' => fn (): Closure => fn () => Http::response('<html><body>Nouvelle page</body></html>'),
]);
