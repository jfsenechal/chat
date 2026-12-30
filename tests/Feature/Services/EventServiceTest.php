<?php

declare(strict_types=1);

use App\Services\EventService;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\travelTo;

/**
 * @return array<string, mixed>
 */
function pivotEvent(string $name, string $begin, string $end, string $description = '<p>Une soirée.</p>'): array
{
    return [
        'nom' => $name,
        'dates' => [[
            'dateBegin' => ['date' => $begin.' 00:00:00.000000'],
            'dateEnd' => ['date' => $end.' 00:00:00.000000'],
            'dateRange' => $begin.'-'.$end,
        ]],
        'adresse1' => ['rue' => 'Rue du Commerce', 'numero' => '17', 'cp' => '6900', 'localite' => [['lang' => 'fr', 'value' => 'Marche-en-Famenne']]],
        'communication' => ['mail1' => 'info@musee.be', 'phone1' => null],
        'description' => $description,
        'images' => [],
    ];
}

beforeEach(function (): void {
    config()->set('marche.events_url', 'https://events.test/pivot');
    Http::preventStrayRequests();
});

it('returns only upcoming events matching the keywords, soonest first', function (): void {
    travelTo('2026-12-30 10:00:00');
    Http::fake([
        'events.test/pivot' => Http::response(['data' => [
            pivotEvent('Exposition tardive', '2027-03-01', '2027-03-10'),
            pivotEvent('Exposition passée', '2026-11-01', '2026-11-10'),
            pivotEvent('Concert', '2027-01-05', '2027-01-05'),
            pivotEvent('Exposition proche', '2026-12-01', '2027-01-15', '<p>Une <strong>exposition</strong> de peintures.</p>'),
        ]]),
    ]);

    $events = app(EventService::class)->search('exposition');

    expect(array_column($events, 'name'))->toBe(['Exposition proche', 'Exposition tardive'])
        ->and($events[0])->toMatchArray([
            'place' => 'Rue du Commerce 17 6900 Marche-en-Famenne',
            'description' => 'Une exposition de peintures.',
            'contact' => ['email' => 'info@musee.be'],
        ]);
});
