<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Reads the agenda of events (Pivot feed published on www.marche.be).
 */
final class EventService
{
    private const array CONTACT_FIELDS = [
        'mail1' => 'email',
        'phone1' => 'phone',
        'mobile1' => 'mobile',
        'website' => 'website',
        'facebook' => 'facebook',
    ];

    public function __construct(private readonly TextSearchService $textSearch) {}

    /**
     * Upcoming events, optionally filtered by keywords, soonest first.
     *
     * @return list<array<string, mixed>>
     */
    public function search(?string $query = null, int $limit = 10): array
    {
        $events = collect($this->events())
            ->filter(fn (array $event): bool => $event['ends_at'] === null || $event['ends_at'] >= now()->toDateString())
            ->sortBy('starts_at')
            ->values();

        if ($query !== null && mb_trim($query) !== '') {
            return $this->textSearch->rank($events, $query, fn (array $event): string => $event['name'].' '.$event['place'].' '.$event['description'], $limit);
        }

        return $events->take($limit)->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function events(): array
    {
        return Cache::remember('marche.events', config()->integer('marche.cache_ttl'), function (): array {
            $events = Http::timeout(config()->integer('marche.timeout'))
                ->acceptJson()
                ->get(config()->string('marche.events_url'))
                ->throw()
                ->json('data') ?? [];

            return array_map($this->normalizeEvent(...), $events);
        });
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<string, mixed>
     */
    private function normalizeEvent(array $event): array
    {
        $dates = collect($event['dates'] ?? []);
        $address = $event['adresse1'] ?? [];
        $communication = $event['communication'] ?? [];

        $contact = [];

        foreach (self::CONTACT_FIELDS as $field => $label) {
            if (! empty($communication[$field])) {
                $contact[$label] = $communication[$field];
            }
        }

        return [
            'name' => (string) ($event['nom'] ?? ''),
            'starts_at' => $this->date($dates->min(fn (array $date): ?string => $date['dateBegin']['date'] ?? null)),
            'ends_at' => $this->date($dates->max(fn (array $date): ?string => $date['dateEnd']['date'] ?? null)),
            'dates' => $dates->map(fn (array $date): string => mb_trim(implode(' ', array_filter([
                $date['dateRange'] ?? null,
                $date['ouvertureHeure1'] ?? null,
                $date['ouvertureDetails'] ?? null,
            ]))))->filter()->values()->all(),
            'place' => mb_trim(implode(' ', array_filter([
                $address['rue'] ?? null,
                $address['numero'] ?? null,
                $address['cp'] ?? null,
                $address['localite'][0]['value'] ?? null,
            ]))),
            'description' => $this->textSearch->plain($event['description'] ?? '', 800),
            'contact' => $contact,
            'image' => $event['images'][0] ?? null,
        ];
    }

    private function date(?string $value): ?string
    {
        return $value === null ? null : CarbonImmutable::parse($value)->toDateString();
    }
}
