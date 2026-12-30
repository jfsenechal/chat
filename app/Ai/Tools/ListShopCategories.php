<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Services\BottinService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

final class ListShopCategories implements Tool
{
    public function __construct(private readonly BottinService $bottin) {}

    public function description(): string
    {
        return 'List the categories of the bottin with their id and full path (e.g. "Commerces > Alimentation > Boulangeries"). '
            .'Filter by keywords to find the category id to pass to SearchShops.';
    }

    public function handle(Request $request): string
    {
        $validated = $request->validate(['query' => ['nullable', 'string', 'max:200']]);

        try {
            $categories = $this->bottin->categories($validated['query'] ?? null);
        } catch (ConnectionException|RequestException) {
            return 'The bottin is unavailable right now.';
        }

        if ($categories === []) {
            return 'No category found.';
        }

        return collect($categories)
            ->map(fn (array $category): string => $category['id'].': '.$category['path'])
            ->implode("\n");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Optional keywords to filter the categories, in French.'),
        ];
    }
}
