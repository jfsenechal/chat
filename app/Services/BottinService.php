<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Reads shops and categories from the bottin V1 API.
 */
final class BottinService
{
    private const int PER_PAGE = 100;

    private const array DAYS = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'];

    public function __construct(private readonly TextSearchService $textSearch) {}

    /**
     * Find active shops by keywords and/or category (the category includes its descendants).
     *
     * @return list<array<string, mixed>>
     */
    public function searchShops(?string $query, ?int $categoryId, int $limit = 10): array
    {
        $shops = $categoryId === null ? $this->allShops() : $this->shopsInCategory($categoryId);

        if ($query === null || mb_trim($query) === '') {
            return array_slice(array_map($this->summarize(...), $shops), 0, $limit);
        }

        $matches = $this->textSearch->rank($shops, $query, $this->searchableText(...), $limit);

        return array_map($this->summarize(...), $matches);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function shop(int $id): ?array
    {
        $response = $this->client()->get('shops/'.$id);

        if ($response->notFound()) {
            return null;
        }

        return $this->details($response->throw()->json('data'));
    }

    /**
     * The category tree flattened to one line per category, with its full path.
     *
     * @return list<array{id: int, path: string}>
     */
    public function categories(?string $query = null): array
    {
        $categories = Cache::remember('marche.bottin.categories', $this->cacheTtl(), function (): array {
            $flattened = [];
            $this->flattenCategories($this->client()->get('categories')->throw()->json('data'), [], $flattened);

            return $flattened;
        });

        if ($query === null || mb_trim($query) === '') {
            return $categories;
        }

        return $this->textSearch->rank($categories, $query, fn (array $category): string => $category['path'], 50);
    }

    /**
     * Every active shop, loaded page by page and cached.
     *
     * @return list<array<string, mixed>>
     */
    public function allShops(): array
    {
        return Cache::remember('marche.bottin.shops', $this->cacheTtl(), fn (): array => $this->fetchShops([]));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function shopsInCategory(int $categoryId): array
    {
        return Cache::remember(
            'marche.bottin.category.'.$categoryId,
            $this->cacheTtl(),
            fn (): array => $this->fetchShops(['category' => $categoryId]),
        );
    }

    /**
     * Load every page of the shop listing, the remaining pages in parallel.
     *
     * @param  array<string, int>  $filters
     * @return list<array<string, mixed>>
     */
    private function fetchShops(array $filters): array
    {
        $firstPage = $this->client()->get('shops', [...$filters, 'per_page' => self::PER_PAGE, 'page' => 1]);

        if ($firstPage->unprocessableEntity()) {
            return [];
        }

        $shops = $firstPage->throw()->json('data');
        $lastPage = (int) $firstPage->json('meta.last_page', 1);

        if ($lastPage < 2) {
            return $shops;
        }

        $responses = Http::pool(fn (Pool $pool): array => array_map(
            fn (int $page): mixed => $this->configure($pool->as((string) $page))
                ->get('shops', [...$filters, 'per_page' => self::PER_PAGE, 'page' => $page]),
            range(2, $lastPage),
        ));

        foreach ($responses as $response) {
            if (! $response instanceof Response) {
                throw $response;
            }

            $shops = [...$shops, ...$response->throw()->json('data')];
        }

        return $shops;
    }

    /**
     * @param  array<string, mixed>  $shop
     */
    private function searchableText(array $shop): string
    {
        return implode(' ', [
            $shop['company'] ?? '',
            $shop['address']['street'] ?? '',
            $shop['address']['city'] ?? '',
            ...array_column($shop['categories'] ?? [], 'name'),
            ...array_column($shop['tags'] ?? [], 'name'),
            ...array_values($shop['comments'] ?? []),
        ]);
    }

    /**
     * Keep only the public fields the assistant needs to present a shop.
     *
     * @param  array<string, mixed>  $shop
     * @return array<string, mixed>
     */
    private function summarize(array $shop): array
    {
        return array_filter([
            'id' => $shop['id'],
            'name' => $shop['company'],
            'address' => $this->address($shop['address'] ?? []),
            'phone' => $shop['phone'] ?? null,
            'mobile' => $shop['mobile'] ?? null,
            'email' => $shop['email'] ?? null,
            'website' => $shop['website'] ?? null,
            'categories' => array_column($shop['categories'] ?? [], 'name'),
            'tags' => array_column($shop['tags'] ?? [], 'name'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $shop
     * @return array<string, mixed>
     */
    private function details(array $shop): array
    {
        $comments = $shop['comments'] ?? [];

        return array_filter([
            ...$this->summarize($shop),
            'phone_other' => $shop['phone_other'] ?? null,
            'social' => array_filter($shop['social'] ?? []),
            'description' => implode("\n", array_filter([$comments['comment1'] ?? null, $comments['comment2'] ?? null, $comments['comment3'] ?? null])),
            'opening_hours' => $this->openingHours($shop['schedules'] ?? []),
            'latitude' => $shop['address']['latitude'] ?? null,
            'longitude' => $shop['address']['longitude'] ?? null,
            'image' => collect($shop['images'] ?? [])->sortByDesc('is_main')->first()['url'] ?? null,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $schedules
     * @return array<string, string>
     */
    private function openingHours(array $schedules): array
    {
        $hours = [];

        foreach ($schedules as $schedule) {
            $day = self::DAYS[$schedule['day'] ?? 0] ?? null;

            if ($day === null) {
                continue;
            }

            if ($schedule['is_closed'] ?? false) {
                $hours[$day] = 'fermé';

                continue;
            }

            $slots = array_filter([
                $this->slot($schedule['morning_start'] ?? null, $schedule['morning_end'] ?? null, (bool) ($schedule['is_morning_by_appointment'] ?? false)),
                $this->slot($schedule['noon_start'] ?? null, $schedule['noon_end'] ?? null, (bool) ($schedule['is_noon_by_appointment'] ?? false)),
            ]);

            if ($slots !== []) {
                $hours[$day] = implode(', ', $slots);
            }
        }

        return $hours;
    }

    private function slot(?string $start, ?string $end, bool $isByAppointment): ?string
    {
        if ($isByAppointment) {
            return 'sur rendez-vous';
        }

        if ($start === null && $end === null) {
            return null;
        }

        return ($start === null ? '?' : mb_substr($start, 0, 5)).' - '.($end === null ? '?' : mb_substr($end, 0, 5));
    }

    /**
     * @param  array<string, mixed>  $address
     */
    private function address(array $address): string
    {
        $street = mb_trim(($address['street'] ?? '').' '.($address['number'] ?? ''));
        $city = mb_trim(($address['postal_code'] ?? '').' '.($address['city'] ?? ''));

        return implode(', ', array_filter([$street, $city]));
    }

    /**
     * @param  list<array<string, mixed>>  $categories
     * @param  list<string>  $parents
     * @param  list<array{id: int, path: string}>  $flattened
     */
    private function flattenCategories(array $categories, array $parents, array &$flattened): void
    {
        foreach ($categories as $category) {
            $path = [...$parents, (string) $category['name']];
            $flattened[] = ['id' => (int) $category['id'], 'path' => implode(' > ', $path)];
            $this->flattenCategories($category['children'] ?? [], $path, $flattened);
        }
    }

    private function client(): PendingRequest
    {
        return $this->configure(Http::createPendingRequest());
    }

    private function configure(PendingRequest $request): PendingRequest
    {
        $request = $request
            ->baseUrl(mb_rtrim(config()->string('marche.bottin.url'), '/').'/')
            ->acceptJson()
            ->timeout(config()->integer('marche.timeout'));

        $token = config('marche.bottin.token');

        return is_string($token) && $token !== '' ? $request->withToken($token) : $request;
    }

    private function cacheTtl(): int
    {
        return config()->integer('marche.cache_ttl');
    }
}
