<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Services\BottinService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

final class GetShop implements Tool
{
    public function __construct(private readonly BottinService $bottin) {}

    public function description(): string
    {
        return 'Get the full details of one shop of the bottin: description, opening hours, social networks and location. '
            .'Use the id returned by SearchShops.';
    }

    public function handle(Request $request): string
    {
        $validated = $request->validate(['id' => ['required', 'integer']]);

        try {
            $shop = $this->bottin->shop((int) $validated['id']);
        } catch (ConnectionException|RequestException) {
            return 'The bottin is unavailable right now.';
        }

        return $shop === null ? 'No shop with this id.' : json_encode($shop, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The shop id.')->required(),
        ];
    }
}
