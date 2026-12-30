<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Services\DecisionService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

final class SearchDecisions implements Tool
{
    public function __construct(private readonly DecisionService $decisions) {}

    public function description(): string
    {
        return 'Search the decisions of the municipal council (conseil communal) of Marche-en-Famenne on deliberations.be: budgets, public works and contracts, '
            .'grants, regulations, appointments, agreements with intermunicipal bodies. Each result gives the session date, item number and subject. '
            .'"Projet de décision" means the item is on the agenda of a session and not yet decided. Nothing before April 2023. Without keywords, returns the latest ones.';
    }

    public function handle(Request $request): string
    {
        $validated = $request->validate(['query' => ['nullable', 'string', 'max:200']]);

        try {
            $decisions = $this->decisions->search($validated['query'] ?? null);
        } catch (ConnectionException|RequestException) {
            return 'The council decisions are unavailable right now.';
        }

        return $decisions === [] ? 'No decision found.' : json_encode($decisions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Optional keywords in French, e.g. "budget 2027", "réfection voirie", "zone de police dotation".'),
        ];
    }
}
