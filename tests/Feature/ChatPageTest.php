<?php

declare(strict_types=1);

use App\Ai\Agents\Assistant;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Converse\Facades\Converse;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

it('renders the chat with the payload of the assistant bot', function (): void {
    $user = User::factory()->create();

    $response = actingAs($user)->get(route('chat'));

    $response->assertOk()
        ->assertViewHas('chat', fn ($chat): bool => $chat->toArray()['endpoint'] === '/converse/assistant/web');
});

it('starts a new thread after the user asks for a new conversation', function (): void {
    $user = User::factory()->create();
    $firstThreadId = actingAs($user)->get(route('chat'))->viewData('chat')->threadId();

    $response = actingAs($user)->followingRedirects()->post(route('chat.new'));

    $response->assertOk();
    expect($response->viewData('chat')->threadId())->not->toBe($firstThreadId);
});

it('answers a message sent from the page with the assistant agent', function (): void {
    Assistant::fake(['Voici les boulangeries du centre-ville.']);
    $user = User::factory()->create();
    $threadId = actingAs($user)->get(route('chat'))->viewData('chat')->threadId();

    $response = actingAs($user)->postJson('/converse/assistant/web', [
        'threadId' => $threadId,
        'messages' => [[
            'id' => (string) Str::uuid7(),
            'role' => 'user',
            'content' => [['type' => 'text', 'text' => 'Où acheter du pain ?']],
        ]],
    ]);

    $response->assertAccepted();
    Assistant::assertPrompted('Où acheter du pain ?');
    expect(collect(Converse::chat('assistant')->toArray()['messages'])->pluck('content')->all())
        ->toContain('Voici les boulangeries du centre-ville.');
});

it('answers a guest and keeps the conversation private to their session', function (): void {
    Assistant::fake(['Voici les boulangeries du centre-ville.']);
    auth()->logout();
    $threadId = get(route('chat'))->assertOk()->viewData('chat')->threadId();

    $response = postJson('/converse/assistant/web', [
        'threadId' => $threadId,
        'messages' => [[
            'id' => (string) Str::uuid7(),
            'role' => 'user',
            'content' => [['type' => 'text', 'text' => 'Où acheter du pain ?']],
        ]],
    ]);

    $response->assertAccepted();
    expect(collect(Converse::chat('assistant')->toArray()['messages'])->pluck('content')->all())
        ->toContain('Voici les boulangeries du centre-ville.');

    $this->flushSession();
    app('auth')->forgetGuards();

    expect(get(route('chat'))->viewData('chat')->toArray()['messages'])->toBe([]);
});
