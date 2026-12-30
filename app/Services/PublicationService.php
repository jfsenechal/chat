<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Reads the legal publications (police orders, regulations...) of the town on deliberations.be.
 *
 * The site has no API: the listing HTML is parsed, 20 publications per page. The scheduled
 * deliberations:refresh command crawls the whole archive and keeps it a week, so that a
 * question never waits for the crawl unless the cache is empty.
 */
final class PublicationService
{
    /** Guard in case the pagination never stops. */
    private const int MAX_PAGES = 100;

    private const string CACHE_KEY = 'marche.publications';

    public function __construct(private readonly TextSearchService $textSearch) {}

    /**
     * The latest publications, or those matching the keywords.
     *
     * @return list<array{title: string, description: string, date: ?string, nature: ?string, matiere: ?string, url: string}>
     */
    public function search(?string $query = null, int $limit = 10): array
    {
        $publications = $this->publications();

        if ($query === null || mb_trim($query) === '') {
            return array_slice($publications, 0, $limit);
        }

        return $this->textSearch->rank(
            $publications,
            $query,
            fn (array $publication): string => implode(' ', [$publication['title'], $publication['description'], $publication['nature'], $publication['matiere']]),
            $limit,
        );
    }

    /**
     * Crawls the whole archive and caches it for a week. An empty crawl more likely means the
     * HTML changed than that there is no publication, so the last list is kept.
     *
     * @return list<array{title: string, description: string, date: ?string, nature: ?string, matiere: ?string, url: string}>
     */
    public function refresh(): array
    {
        $publications = $this->fetchAll();

        if ($publications !== []) {
            Cache::put(self::CACHE_KEY, $publications, now()->addWeek());
        }

        return $publications;
    }

    /**
     * @return list<array{title: string, description: string, date: ?string, nature: ?string, matiere: ?string, url: string}>
     */
    private function publications(): array
    {
        /** @var list<array{title: string, description: string, date: ?string, nature: ?string, matiere: ?string, url: string}>|null $publications */
        $publications = Cache::get(self::CACHE_KEY);

        return $publications ?? $this->refresh();
    }

    /**
     * @return list<array{title: string, description: string, date: ?string, nature: ?string, matiere: ?string, url: string}>
     */
    private function fetchAll(): array
    {
        $publications = [];

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            if ($page > 0) {
                usleep(config()->integer('marche.publications.delay_ms') * 1000);
            }

            $html = Http::timeout(config()->integer('marche.timeout'))
                ->get(config()->string('marche.publications.url').'/@@faceted_query', ['b_start:int' => $page * 20])
                ->throw()
                ->body();

            $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
            $cards = $this->parseCards($document);

            foreach ($cards as $card) {
                // A publication can move to the next page when a new one arrives during the crawl.
                $publications[$card['url']] = $card;
            }

            if ($cards === [] || ! $this->hasNextPage($document)) {
                break;
            }
        }

        $publications = array_values($publications);
        usort($publications, fn (array $a, array $b): int => [$b['date'] ?? '', $a['title']] <=> [$a['date'] ?? '', $b['title']]);

        return $publications;
    }

    /**
     * @return list<array{title: string, description: string, date: ?string, nature: ?string, matiere: ?string, url: string}>
     */
    private function parseCards(HTMLDocument $document): array
    {
        $publications = [];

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

            $publications[] = [
                'title' => $this->text($card->querySelector('.card-title')),
                'description' => $this->text($card->querySelector('#description-row')),
                'date' => $this->parseDate($metadata['Date de publication'] ?? ''),
                'nature' => ($metadata['Nature du document'] ?? '') ?: null,
                'matiere' => ($metadata['Matière'] ?? '') ?: null,
                'url' => $url,
            ];
        }

        return $publications;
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

    private function parseDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!d/m/Y', mb_trim($value));

        return $date === false ? null : $date->format('Y-m-d');
    }

    private function text(?Element $element): string
    {
        return $element instanceof Element ? mb_trim((string) preg_replace('/\s+/u', ' ', $element->textContent)) : '';
    }
}
