<?php

declare(strict_types=1);

use App\Console\Commands\RefreshPublications;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$refreshPublications = Schedule::command(RefreshPublications::class)
    ->description('Échec de la synchronisation des publications deliberations.be')
    ->everySixHours()
    ->withoutOverlapping();

if (filled(config('marche.error_email'))) {
    $refreshPublications->emailOutputOnFailure(config()->string('marche.error_email'));
}
