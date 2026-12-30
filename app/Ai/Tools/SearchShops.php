<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Services\BottinService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

final class SearchShops implements Tool
{
    public function __construct(private readonly BottinService $bottin) {}

    public function description(): string
    {
        return 'Search the bottin (directory) of shops, businesses, associations and services in Marche-en-Famenne. '
            .'Search by keywords (name, activity, street, locality, tag) and/or by a category id from ListShopCategories. '
            .'Returns up to 10 shops with their id, address and contact details. Use GetShop for opening hours and description.';
    }

    public function handle(Request $request): string
    {
        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer'],
        ]);

        if (blank($validated['query'] ?? null) && blank($validated['category_id'] ?? null)) {
            return 'Give keywords or a category id to search the bottin.';
        }

        try {
            $shops = $this->bottin->searchShops($validated['query'] ?? null, $validated['category_id'] ?? null);
        } catch (ConnectionException|RequestException) {
            return 'The bottin is unavailable right now.';
        }

        return $shops === [] ? 'No shop found.' : json_encode($shops, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Keywords, in French, e.g. "boulangerie", "coiffeur Aye", "vélo".'),
            'category_id' => $schema->integer()->description('A bottin category id, includes its sub-categories.'),
        ];
    }
}
