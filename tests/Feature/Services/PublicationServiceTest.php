<?php

declare(strict_types=1);

use App\Services\PublicationService;
use Illuminate\Support\Facades\Http;

/**
 * @param  list<array{slug: string, title: string, description: string, date: string, nature: string}>  $cards
 */
function publicationPage(array $cards, bool $hasNextPage): string
{
    $html = '';

    foreach ($cards as $card) {
        $html .= <<<HTML
        <div class="item-card">
          <a href="https://deliberations.test/publications/{$card['slug']}" class="filled-link"></a>
          <div id="title-row" class="row"><h3 class="card-title">{$card['title']}</h3></div>
          <div id="description-row" class="row"><p>{$card['description']}</p></div>
          <div class="item-metadata-row"><div class="item-metadata-label">Date de publication</div><span>{$card['date']}</span></div>
          <div class="item-metadata-row"><div class="item-metadata-label">Nature du document</div><span>{$card['nature']}</span></div>
          <div class="item-metadata-row"><div class="item-metadata-label">Matière</div></div>
        </div>
        HTML;
    }

    if ($hasNextPage) {
        $html .= '<a class="page-link" href="#">20 éléments suivants</a>';
    }

    return '<html><body>'.$html.'</body></html>';
}

beforeEach(function (): void {
    config()->set('marche.publications.url', 'https://deliberations.test/publications');
    config()->set('marche.publications.delay_ms', 0);
    Http::preventStrayRequests();

    $closure = ['slug' => 'fermeture-boulevard', 'title' => 'OP - Fermeture Boulevard du Midi', 'description' => 'Démontage de l’arche de Noël', 'date' => '28/12/2026', 'nature' => 'Ordonnance temporaire de circulation routière'];
    $tax = ['slug' => 'taxe-dechets', 'title' => 'Règlement taxe déchets', 'description' => 'Exercice 2027', 'date' => '15/12/2026', 'nature' => 'Règlement'];
    $market = ['slug' => 'marche-hebdomadaire', 'title' => 'OP - Marché hebdomadaire', 'description' => 'Déplacement du marché', 'date' => '30/12/2026', 'nature' => 'Ordonnance temporaire de circulation routière'];

    Http::fake([
        'deliberations.test/publications/@@faceted_query?b_start%3Aint=0' => Http::response(publicationPage([$closure, $tax], hasNextPage: true)),
        // The closure slid to page 2 while crawling: it must be kept once.
        'deliberations.test/publications/@@faceted_query?b_start%3Aint=20' => Http::response(publicationPage([$closure, $market], hasNextPage: false)),
    ]);
});

it('crawls every page and returns the latest publications first, without duplicates', function (): void {
    $publications = app(PublicationService::class)->search();

    expect($publications)->toHaveCount(3)
        ->and(array_column($publications, 'date'))->toBe(['2026-12-30', '2026-12-28', '2026-12-15'])
        ->and($publications[1])->toBe([
            'title' => 'OP - Fermeture Boulevard du Midi',
            'description' => 'Démontage de l’arche de Noël',
            'date' => '2026-12-28',
            'nature' => 'Ordonnance temporaire de circulation routière',
            'matiere' => null,
            'url' => 'https://deliberations.test/publications/fermeture-boulevard',
        ]);
    Http::assertSentCount(2);
});

it('returns the publications matching the keywords', function (): void {
    $publications = app(PublicationService::class)->search('dechets');

    expect(array_column($publications, 'title'))->toBe(['Règlement taxe déchets']);
});
