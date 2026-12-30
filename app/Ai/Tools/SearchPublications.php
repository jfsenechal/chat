<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Services\PublicationService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

final class SearchPublications implements Tool
{
    public function __construct(private readonly PublicationService $publications) {}

    public function description(): string
    {
        return 'Search the legal publications of Marche-en-Famenne on deliberations.be: police orders and road closures, '
            .'traffic regulations, tax and fee regulations, administrative regulations, grants, public inquiries. Nothing before July 2025. Without keywords, returns the latest ones.';
    }

    public function handle(Request $request): string
    {
        $validated = $request->validate(['query' => ['nullable', 'string', 'max:200']]);

        try {
            $publications = $this->publications->search($validated['query'] ?? null);
        } catch (ConnectionException|RequestException) {
            return 'The publications are unavailable right now.';
        }

        return $publications === [] ? 'No publication found.' : json_encode($publications, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Optional keywords in French, e.g. "fermeture boulevard", "règlement taxe déchets".'),
        ];
    }
}
