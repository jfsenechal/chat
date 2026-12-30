<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Services\EventService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

final class SearchEvents implements Tool
{
    public function __construct(private readonly EventService $events) {}

    public function description(): string
    {
        return 'Search the agenda of upcoming events in Marche-en-Famenne (concerts, exhibitions, shows, markets...). '
            .'Without keywords, returns the next events. Each event has its dates, place, description and contact.';
    }

    public function handle(Request $request): string
    {
        $validated = $request->validate(['query' => ['nullable', 'string', 'max:200']]);

        try {
            $events = $this->events->search($validated['query'] ?? null);
        } catch (ConnectionException|RequestException) {
            return 'The agenda is unavailable right now.';
        }

        return $events === [] ? 'No upcoming event found.' : json_encode($events, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Optional keywords in French, e.g. "exposition", "théâtre", "Noël".'),
        ];
    }
}
