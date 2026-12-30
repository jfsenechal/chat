<?php

declare(strict_types=1);

use App\Services\DecisionService;
use Illuminate\Support\Facades\Http;

/**
 * @param  list<array{slug: string, title: string, session: string, point: string, matiere: string, state: string}>  $cards
 */
function decisionPage(array $cards, bool $hasNextPage): string
{
    $html = '';

    foreach ($cards as $card) {
        $html .= <<<HTML
        <div class="item-card">
          <a href="https://deliberations.test/decisions/{$card['slug']}" class="filled-link"></a>
          <div id="state-row" class="row"><div class="badge state-badge">{$card['state']}</div></div>
          <div id="title-row" class="row"><h3 class="card-title"><span><p>{$card['title']}</p></span></h3></div>
          <div class="item-metadata-row"><div class="item-metadata-label">Séance</div>
            <a class="meeting-title-link" href="#"><span class="meeting-title">{$card['session']}</span></a></div>
          <div class="item-metadata-row"><div class="item-metadata-label">Numéro du point</div><span>{$card['point']}</span></div>
          <div class="item-metadata-row"><div class="item-metadata-label">Matière</div><span>{$card['matiere']}</span></div>
        </div>
        HTML;
    }

    if ($hasNextPage) {
        $html .= '<a class="page-link" href="#">20 éléments suivants</a>';
    }

    return '<html><body>'.$html.'</body></html>';
}

beforeEach(function (): void {
    config()->set('marche.decisions.url', 'https://deliberations.test/decisions');
    config()->set('marche.decisions.delay_ms', 0);
    Http::preventStrayRequests();

    $police = ['slug' => 'zone-de-police', 'title' => 'Zone de police - Dotation communale 2027', 'session' => '14 décembre 2026 (19:00)', 'point' => '3', 'matiere' => 'Finances', 'state' => 'Projet de décision'];
    $budget = ['slug' => 'budget-2027', 'title' => 'Budget 2027 Ville - Présentation', 'session' => '14 décembre 2026 (19:00)', 'point' => '1', 'matiere' => 'Finances', 'state' => 'Projet de décision'];
    $road = ['slug' => 'chemin-marmaye', 'title' => 'Travaux - Réfection du chemin de la Marmaye', 'session' => '03 avril 2023 (19:00)', 'point' => '12', 'matiere' => 'Travaux', 'state' => 'Décision'];

    Http::fake([
        'deliberations.test/decisions/@@faceted_query?b_start%3Aint=0' => Http::response(decisionPage([$police, $road], hasNextPage: true)),
        // The police item slid to page 2 while crawling: it must be kept once.
        'deliberations.test/decisions/@@faceted_query?b_start%3Aint=20' => Http::response(decisionPage([$police, $budget], hasNextPage: false)),
    ]);
});

it('crawls every page and returns the latest sessions first, by item number, without duplicates', function (): void {
    $decisions = app(DecisionService::class)->search();

    expect(array_column($decisions, 'title'))->toBe([
        'Budget 2027 Ville - Présentation',
        'Zone de police - Dotation communale 2027',
        'Travaux - Réfection du chemin de la Marmaye',
    ])
        ->and($decisions[2])->toBe([
            'title' => 'Travaux - Réfection du chemin de la Marmaye',
            'date' => '2023-04-03',
            'session' => '03 avril 2023 (19:00)',
            'point' => 12,
            'matiere' => 'Travaux',
            'state' => 'Décision',
            'url' => 'https://deliberations.test/decisions/chemin-marmaye',
        ])
        ->and($decisions[0]['date'])->toBe('2026-12-14');
    Http::assertSentCount(2);
});

it('returns the decisions matching the keywords', function (): void {
    $decisions = app(DecisionService::class)->search('marmaye');

    expect(array_column($decisions, 'title'))->toBe(['Travaux - Réfection du chemin de la Marmaye']);
});
