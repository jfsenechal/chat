<?php

declare(strict_types=1);

use function Pest\Laravel\get;

it('links the homepage to the chat and the login page', function (): void {
    $response = get('/');

    $response->assertOk()
        ->assertSee(route('chat'), false)
        ->assertSee(route('filament.admin.auth.login'), false);
});
