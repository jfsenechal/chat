<?php

declare(strict_types=1);

use App\Services\BottinService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function bottinShop(array $overrides = []): array
{
    return [
        'id' => 1,
        'company' => 'Boulangerie Dupont',
        'address' => ['street' => 'Rue du Commerce', 'number' => '5', 'postal_code' => 6900, 'city' => 'Marche-en-Famenne'],
        'phone' => '+32 84 00 00 00',
        'email' => 'info@dupont.be',
        'categories' => [['id' => 10, 'name' => 'Boulangerie - pâtisserie']],
        'tags' => [['id' => 3, 'name' => 'Centre ville']],
        'contact' => ['last_name' => 'Dupont', 'email' => 'prive@dupont.be'],
        'token' => 'secret-token',
        ...$overrides,
    ];
}

beforeEach(function (): void {
    config()->set('marche.bottin.url', 'https://bottin.test/api/v1');
    config()->set('marche.bottin.token');
    Http::preventStrayRequests();
});

it('loads every page of shops and ranks them by keywords', function (): void {
    Http::fake([
        'bottin.test/api/v1/shops?per_page=100&page=1' => Http::response([
            'data' => [bottinShop(['id' => 1, 'company' => 'Garage Martin', 'categories' => [], 'tags' => []])],
            'meta' => ['last_page' => 2],
        ]),
        'bottin.test/api/v1/shops?per_page=100&page=2' => Http::response([
            'data' => [bottinShop(['id' => 2])],
            'meta' => ['last_page' => 2],
        ]),
    ]);

    $shops = app(BottinService::class)->searchShops('boulangerie centre', null);

    expect($shops)->toBe([[
        'id' => 2,
        'name' => 'Boulangerie Dupont',
        'address' => 'Rue du Commerce 5, 6900 Marche-en-Famenne',
        'phone' => '+32 84 00 00 00',
        'email' => 'info@dupont.be',
        'categories' => ['Boulangerie - pâtisserie'],
        'tags' => ['Centre ville'],
    ]]);
});

it('matches keywords without accents or case', function (): void {
    Http::fake([
        'bottin.test/api/v1/shops?*' => Http::response(['data' => [bottinShop()], 'meta' => ['last_page' => 1]]),
    ]);

    $shops = app(BottinService::class)->searchShops('PATISSERIE', null);

    expect($shops)->toHaveCount(1);
});

it('filters shops by category through the api', function (): void {
    Http::fake([
        'bottin.test/api/v1/shops?category=10&per_page=100&page=1' => Http::response(['data' => [bottinShop()], 'meta' => ['last_page' => 1]]),
    ]);

    $shops = app(BottinService::class)->searchShops(null, 10);

    expect($shops)->toHaveCount(1)
        ->and($shops[0]['id'])->toBe(1);
});

it('returns no shops for an unknown category', function (): void {
    Http::fake([
        'bottin.test/api/v1/shops?category=999*' => Http::response(['message' => 'The selected category is invalid.'], 422),
    ]);

    expect(app(BottinService::class)->searchShops(null, 999))->toBe([]);
});

it('sends the bearer token when one is configured', function (): void {
    config()->set('marche.bottin.token', 'api-token');
    Http::fake([
        'bottin.test/api/v1/shops?*' => Http::response(['data' => [], 'meta' => ['last_page' => 1]]),
    ]);

    app(BottinService::class)->allShops();

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer api-token'));
});

it('returns shop details with opening hours and without private contact data', function (): void {
    Http::fake([
        'bottin.test/api/v1/shops/1' => Http::response(['data' => bottinShop([
            'comments' => ['comment1' => 'Pain au levain.', 'comment2' => null, 'comment3' => null, 'note' => 'note interne'],
            'schedules' => [
                ['day' => 1, 'is_closed' => false, 'morning_start' => '07:00:00', 'morning_end' => '12:30:00', 'noon_start' => '13:30:00', 'noon_end' => '18:00:00'],
                ['day' => 2, 'is_closed' => false, 'morning_start' => null, 'morning_end' => null, 'noon_start' => null, 'noon_end' => null, 'is_morning_by_appointment' => true],
                ['day' => 7, 'is_closed' => true],
            ],
        ])]),
    ]);

    $shop = app(BottinService::class)->shop(1);

    expect($shop)
        ->toHaveKey('description', 'Pain au levain.')
        ->toHaveKey('opening_hours', [
            'lundi' => '07:00 - 12:30, 13:30 - 18:00',
            'mardi' => 'sur rendez-vous',
            'dimanche' => 'fermé',
        ])
        ->not->toHaveKeys(['contact', 'token', 'comments']);
});

it('returns null for a shop that does not exist', function (): void {
    Http::fake([
        'bottin.test/api/v1/shops/404' => Http::response([], 404),
    ]);

    expect(app(BottinService::class)->shop(404))->toBeNull();
});

it('flattens the category tree with full paths', function (): void {
    Http::fake([
        'bottin.test/api/v1/categories' => Http::response(['data' => [
            ['id' => 1, 'name' => 'Commerces', 'children' => [
                ['id' => 2, 'name' => 'Alimentation', 'children' => [
                    ['id' => 3, 'name' => 'Boulangerie', 'children' => []],
                ]],
            ]],
        ]]),
    ]);

    $categories = app(BottinService::class)->categories('boulangerie');

    expect($categories)->toBe([['id' => 3, 'path' => 'Commerces > Alimentation > Boulangerie']]);
});
