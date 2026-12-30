<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Accent and case insensitive keyword matching over plain text.
 */
final class TextSearchService
{
    /**
     * Count how many keywords of the query appear in the text.
     */
    public function score(string $text, string $query): int
    {
        $haystack = $this->normalize($text);

        return collect($this->keywords($query))
            ->filter(fn (string $keyword): bool => str_contains($haystack, $keyword))
            ->count();
    }

    /**
     * Keep the items that match at least one keyword, best matches first.
     *
     * @template TItem
     *
     * @param  iterable<TItem>  $items
     * @param  callable(TItem): string  $toText
     * @return list<TItem>
     */
    public function rank(iterable $items, string $query, callable $toText, int $limit): array
    {
        return collect($items)
            ->map(fn (mixed $item): array => ['item' => $item, 'score' => $this->score($toText($item), $query)])
            ->filter(fn (array $match): bool => $match['score'] > 0)
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('item')
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function keywords(string $query): array
    {
        return collect(preg_split('/[^a-z0-9]+/', $this->normalize($query)) ?: [])
            ->filter(fn (string $word): bool => mb_strlen($word) >= 3)
            ->unique()
            ->values()
            ->all();
    }

    public function normalize(string $text): string
    {
        return Str::of(html_entity_decode(strip_tags($text)))->ascii()->lower()->toString();
    }

    /**
     * Turn HTML into a single line of plain text, cut to the given length.
     */
    public function plain(?string $html, int $limit = 600): string
    {
        $text = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5)) ?? '';

        return Str::limit(mb_trim($text), $limit);
    }
}
