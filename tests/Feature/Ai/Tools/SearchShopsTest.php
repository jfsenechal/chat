<?php

declare(strict_types=1);

use App\Ai\Tools\SearchShops;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Tools\Request;

beforeEach(function (): void {
    config()->set('marche.bottin.url', 'https://bottin.test/api/v1');
    Http::preventStrayRequests();
});

it('asks for keywords or a category when both are missing', function (): void {
    $result = app(SearchShops::class)->handle(new Request([]));

    expect((string) $result)->toBe('Give keywords or a category id to search the bottin.');
});

it('reports the bottin as unavailable when the api fails', function (): void {
    Http::fake([
        'bottin.test/api/v1/shops?*' => Http::response('Server Error', 500),
    ]);

    $result = app(SearchShops::class)->handle(new Request(['query' => 'boulangerie']));

    expect((string) $result)->toBe('The bottin is unavailable right now.');
});
