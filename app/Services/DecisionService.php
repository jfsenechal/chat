<?php

declare(strict_types=1);

namespace App\Services;

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Reads the decisions of the municipal council of the town on deliberations.be.
 *
 * The site has no API: the listing HTML is parsed, 20 decisions per page. The scheduled
 * deliberations:refresh command crawls the whole archive and keeps it a week, so that a
 * question never waits for the crawl unless the cache is empty.
 */
final class DecisionService
{
    /** Guard in case the pagination never stops (about 60 pages in 2026). */
    private const int MAX_PAGES = 200;

    private const string CACHE_KEY = 'marche.decisions';

    private const array MONTHS = [
        'janvier' => 1, 'février' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6,
        'juillet' => 7, 'août' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'décembre' => 12,
    ];

    public function __construct(private readonly TextSearchService $textSearch) {}

    /**
     * The latest decisions, or those matching the keywords.
     *
     * @return list<array{title: string, date: ?string, session: ?string, point: ?int, matiere: ?string, state: ?string, url: string}>
     */
    public function search(?string $query = null, int $limit = 10): array
    {
        $decisions = $this->decisions();

        if ($query === null || mb_trim($query) === '') {
            return array_slice($decisions, 0, $limit);
        }

        return $this->textSearch->rank(
            $decisions,
            $query,
            fn (array $decision): string => implode(' ', [$decision['title'], $decision['matiere']]),
            $limit,
        );
    }

    /**
     * Crawls the whole archive and caches it for a week. An empty crawl more likely means the
     * HTML changed than that there is no decision, so the last list is kept.
     *
     * @return list<array{title: string, date: ?string, session: ?string, point: ?int, matiere: ?string, state: ?string, url: string}>
     */
    public function refresh(): array
    {
        $decisions = $this->fetchAll();

        if ($decisions !== []) {
            Cache::put(self::CACHE_KEY, $decisions, now()->addWeek());
        }

        return $decisions;
    }

    /**
     * @return list<array{title: string, date: ?string, session: ?string, point: ?int, matiere: ?string, state: ?string, url: string}>
     */
    private function decisions(): array
    {
        /** @var list<array{title: string, date: ?string, session: ?string, point: ?int, matiere: ?string, state: ?string, url: string}>|null $decisions */
        $decisions = Cache::get(self::CACHE_KEY);

        return $decisions ?? $this->refresh();
    }

    /**
     * @return list<array{title: string, date: ?string, session: ?string, point: ?int, matiere: ?string, state: ?string, url: string}>
     */
    private function fetchAll(): array
    {
        $decisions = [];

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            if ($page > 0) {
                usleep(config()->integer('marche.decisions.delay_ms') * 1000);
            }

            $html = Http::timeout(config()->integer('marche.timeout'))
                ->get(config()->string('marche.decisions.url').'/@@faceted_query', ['b_start:int' => $page * 20])
                ->throw()
                ->body();

            $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
            $cards = $this->parseCards($document);

            foreach ($cards as $card) {
                // A decision can move to the next page when a new one arrives during the crawl.
                $decisions[$card['url']] = $card;
            }

            if ($cards === [] || ! $this->hasNextPage($document)) {
                break;
            }
        }

        $decisions = array_values($decisions);
        usort($decisions, fn (array $a, array $b): int => [$b['date'] ?? '', $a['point'] ?? PHP_INT_MAX, $a['title']] <=> [$a['date'] ?? '', $b['point'] ?? PHP_INT_MAX, $b['title']]);

        return $decisions;
    }

    /**
     * @return list<array{title: string, date: ?string, session: ?string, point: ?int, matiere: ?string, state: ?string, url: string}>
     */
    private function parseCards(HTMLDocument $document): array
    {
        $decisions = [];

        foreach ($document->querySelectorAll('.item-card') as $card) {
            $url = $card->querySelector('a.filled-link')?->getAttribute('href');

            if ($url === null || $url === '') {
                continue;
            }

            $metadata = [];

            foreach ($card->querySelectorAll('.item-metadata-row') as $row) {
                $label = $this->text($row->querySelector('.item-metadata-label'));

                if ($label !== '') {
                    $metadata[$label] = $this->text($row->querySelector('span'));
                }
            }

            $session = ($metadata['Séance'] ?? '') ?: null;
            $point = $metadata['Numéro du point'] ?? '';

            $decisions[] = [
                'title' => $this->text($card->querySelector('.card-title')),
                'date' => $session === null ? null : $this->parseDate($session),
                'session' => $session,
                'point' => ctype_digit($point) ? (int) $point : null,
                'matiere' => ($metadata['Matière'] ?? '') ?: null,
                'state' => $this->text($card->querySelector('.state-badge')) ?: null,
                'url' => $url,
            ];
        }

        return $decisions;
    }

    /**
     * The pagination shows a "20 éléments suivants" link while pages remain.
     */
    private function hasNextPage(HTMLDocument $document): bool
    {
        foreach ($document->querySelectorAll('a.page-link') as $link) {
            if (str_contains($link->textContent, 'suivant')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parses a session label such as "14 décembre 2026 (19:00)".
     */
    private function parseDate(string $session): ?string
    {
        if (preg_match('/^(\d{1,2})\s+(\p{L}+)\s+(\d{4})/u', $session, $matches) !== 1) {
            return null;
        }

        $month = self::MONTHS[mb_strtolower($matches[2])] ?? null;

        if ($month === null || ! checkdate($month, (int) $matches[1], (int) $matches[3])) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $matches[3], $month, $matches[1]);
    }

    private function text(?Element $element): string
    {
        return $element instanceof Element ? mb_trim((string) preg_replace('/\s+/u', ' ', $element->textContent)) : '';
    }
}
