<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MarcheSite;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Searches the pages and documents (PDF, ...) of the www.marche.be WordPress sites.
 */
final class MarcheWebsiteService
{
    public function __construct(private readonly TextSearchService $textSearch) {}

    /**
     * Search posts and documents on one site, or on every site when none is given.
     *
     * @return array{pages: list<array<string, mixed>>, documents: list<array<string, mixed>>}
     */
    public function search(string $query, ?MarcheSite $site = null, int $limit = 8): array
    {
        $sites = $site === null ? MarcheSite::cases() : [$site];
        $key = 'marche.website.'.md5($query.'|'.($site instanceof MarcheSite ? $site->value : '*'));

        return Cache::remember($key, config()->integer('marche.cache_ttl'), function () use ($query, $sites, $limit): array {
            $websiteUrl = config()->string('marche.website_url');
            $timeout = config()->integer('marche.timeout');

            $responses = Http::pool(function (Pool $pool) use ($sites, $query, $websiteUrl, $timeout): array {
                $requests = [];

                foreach ($sites as $site) {
                    $requests[] = $pool->as('posts:'.$site->value)->timeout($timeout)->acceptJson()
                        ->get($site->apiUrl($websiteUrl).'/posts', [
                            'search' => $query,
                            'per_page' => 5,
                            '_fields' => 'id,date,link,title,excerpt,content',
                        ]);
                    $requests[] = $pool->as('media:'.$site->value)->timeout($timeout)->acceptJson()
                        ->get($site->apiUrl($websiteUrl).'/media', [
                            'search' => $query,
                            'media_type' => 'application',
                            'per_page' => 5,
                            '_fields' => 'id,date,title,source_url',
                        ]);
                }

                return $requests;
            }, concurrency: 6);

            $pages = [];
            $documents = [];

            foreach ($responses as $name => $response) {
                if (! $response instanceof Response || ! $response->successful() || ! is_array($response->json())) {
                    continue;
                }

                [$type, $siteName] = explode(':', (string) $name, 2);

                foreach ($response->json() as $item) {
                    if ($type === 'posts') {
                        $pages[] = [
                            'site' => $siteName,
                            'title' => $this->textSearch->plain($item['title']['rendered'] ?? '', 200),
                            'url' => $item['link'] ?? null,
                            'date' => mb_substr((string) ($item['date'] ?? ''), 0, 10),
                            'excerpt' => $this->textSearch->plain($item['excerpt']['rendered'] ?? '', 300),
                            'content' => $this->textSearch->plain($item['content']['rendered'] ?? '', 1500),
                        ];
                    } else {
                        $documents[] = [
                            'site' => $siteName,
                            'title' => $this->textSearch->plain($item['title']['rendered'] ?? '', 200),
                            'url' => $item['source_url'] ?? null,
                            'date' => mb_substr((string) ($item['date'] ?? ''), 0, 10),
                        ];
                    }
                }
            }

            return [
                'pages' => $this->textSearch->rank($pages, $query, fn (array $page): string => $page['title'].' '.$page['content'], $limit) ?: array_slice($pages, 0, $limit),
                'documents' => array_slice($documents, 0, $limit),
            ];
        });
    }
}
