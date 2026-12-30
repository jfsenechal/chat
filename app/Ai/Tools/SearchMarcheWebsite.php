<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Enums\MarcheSite;
use App\Services\MarcheWebsiteService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

final class SearchMarcheWebsite implements Tool
{
    public function __construct(private readonly MarcheWebsiteService $website) {}

    public function description(): string
    {
        return 'Search the official website of the city of Marche-en-Famenne (www.marche.be): pages about municipal services, '
            .'procedures, news, and downloadable documents (regulations, forms, PDF). '
            .'Returns matching pages with their content and URL, and matching documents with their URL.';
    }

    public function handle(Request $request): string
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'max:200'],
            'site' => ['nullable', Rule::enum(MarcheSite::class)],
        ]);

        $results = $this->website->search(
            $validated['query'],
            isset($validated['site']) ? MarcheSite::from($validated['site']) : null,
        );

        if ($results['pages'] === [] && $results['documents'] === []) {
            return 'Nothing found on www.marche.be.';
        }

        return json_encode($results, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('A few keywords in French, e.g. "permis de bâtir", "collecte déchets".')->required(),
            'site' => $schema->string()->enum(MarcheSite::values())->description('Optional section of the website. Leave empty to search all sections.'),
        ];
    }
}
