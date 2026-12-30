<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\DecisionService;
use App\Services\PublicationService;
use Closure;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

#[Signature('deliberations:refresh')]
#[Description('Crawl the publications and council decisions of deliberations.be and cache them for the assistant')]
final class RefreshDeliberations extends Command
{
    public function handle(PublicationService $publications, DecisionService $decisions): int
    {
        // Each source is refreshed even when the other one fails.
        $publicationsRefreshed = $this->refresh('publications', $publications->refresh(...));
        $decisionsRefreshed = $this->refresh('decisions', $decisions->refresh(...));

        return $publicationsRefreshed && $decisionsRefreshed ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Refreshes one source and reports the outcome.
     *
     * @param  Closure(): array<int, mixed>  $refresh
     */
    private function refresh(string $source, Closure $refresh): bool
    {
        try {
            $count = count($refresh());
        } catch (ConnectionException|RequestException $exception) {
            $this->error("deliberations.be is unavailable, the {$source} cache is left untouched: ".$exception->getMessage());

            return false;
        }

        if ($count === 0) {
            $this->error("No {$source} found, the cache is left untouched. Has the HTML of deliberations.be changed?");

            return false;
        }

        $this->info("{$count} {$source} cached.");

        return true;
    }
}
