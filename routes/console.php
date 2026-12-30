<?php

declare(strict_types=1);

use App\Console\Commands\RefreshDeliberations;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$refreshDeliberations = Schedule::command(RefreshDeliberations::class)
    ->description('Échec de la synchronisation des publications et décisions deliberations.be')
    ->weekly()
    ->withoutOverlapping();

if (filled(config('marche.error_email'))) {
    $refreshDeliberations->emailOutputOnFailure(config()->string('marche.error_email'));
}
