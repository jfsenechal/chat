<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\PublicationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

#[Signature('publications:refresh')]
#[Description('Crawl the publications of deliberations.be and cache them for the assistant')]
final class RefreshPublications extends Command
{
    public function handle(PublicationService $publications): int
    {
        try {
            $count = count($publications->refresh());
        } catch (ConnectionException|RequestException $exception) {
            $this->error('deliberations.be is unavailable, the cache is left untouched: '.$exception->getMessage());

            return self::FAILURE;
        }

        if ($count === 0) {
            $this->error('No publication found, the cache is left untouched. Has the HTML of deliberations.be changed?');

            return self::FAILURE;
        }

        $this->info("{$count} publications cached.");

        return self::SUCCESS;
    }
}
