<?php

declare(strict_types=1);

use App\Filament\Resources\Conversations\ConversationResource;
use App\Filament\Resources\Conversations\Pages\ListConversations;
use App\Filament\Resources\Conversations\Pages\ViewConversation;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Str;
use Laravel\Converse\Models\Thread;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Livewire\livewire;

/**
 * Create a Converse web thread linked to the given conversation.
 */
function linkedThread(Conversation $conversation): Thread
{
    return Thread::query()->forceCreate([
        'bot' => 'assistant',
        'connection' => 'web',
        'external_id' => (string) Str::uuid(),
        'channel' => 'web',
        'agent_conversation_id' => $conversation->id,
    ]);
}

/**
 * Two conversations, each with messages and its own linked thread.
 *
 * @return array{a: Conversation, b: Conversation, threadA: Thread, threadB: Thread}
 */
function conversationsWithThreads(): array
{
    $a = Conversation::factory()->create();
    ConversationMessage::factory()->count(2)->for($a)->create();

    $b = Conversation::factory()->create();
    ConversationMessage::factory()->for($b)->create();

    return [
        'a' => $a,
        'b' => $b,
        'threadA' => linkedThread($a),
        'threadB' => linkedThread($b),
    ];
}

/**
 * Assert that conversation A and its messages are gone, its thread is unlinked, and B is untouched.
 *
 * @param  array{a: Conversation, b: Conversation, threadA: Thread, threadB: Thread}  $fixtures
 */
function assertOnlyFirstConversationDeleted(array $fixtures): void
{
    assertDatabaseMissing('agent_conversations', ['id' => $fixtures['a']->id]);
    assertDatabaseMissing('agent_conversation_messages', ['conversation_id' => $fixtures['a']->id]);
    assertDatabaseHas('converse_threads', ['id' => $fixtures['threadA']->id, 'agent_conversation_id' => null]);

    assertDatabaseHas('agent_conversations', ['id' => $fixtures['b']->id]);
    assertDatabaseHas('agent_conversation_messages', ['conversation_id' => $fixtures['b']->id]);
    assertDatabaseHas('converse_threads', ['id' => $fixtures['threadB']->id, 'agent_conversation_id' => $fixtures['b']->id]);
}

it('can render the index page', function () {
    livewire(ListConversations::class)
        ->assertOk();
});

it('can render the view page with the transcript', function () {
    $conversation = Conversation::factory()->create();
    ConversationMessage::factory()->for($conversation)->create(['content' => 'Où acheter du pain ?']);
    ConversationMessage::factory()->assistant()->for($conversation)->create(['content' => 'La boulangerie du centre.']);

    livewire(ViewConversation::class, ['record' => $conversation->id])
        ->assertOk()
        ->assertSee('Où acheter du pain ?')
        ->assertSee('La boulangerie du centre.');
});

it('has no create or edit page', function () {
    expect(ConversationResource::hasPage('create'))->toBeFalse()
        ->and(ConversationResource::hasPage('edit'))->toBeFalse();
});

it('has column', function (string $column) {
    livewire(ListConversations::class)
        ->assertTableColumnExists($column);
})->with(['title', 'messages_count', 'created_at', 'updated_at']);

it('can render column', function (string $column) {
    livewire(ListConversations::class)
        ->assertCanRenderTableColumn($column);
})->with(['title', 'messages_count', 'created_at', 'updated_at']);

it('lists the most recently active conversations first', function () {
    $old = Conversation::factory()->create(['updated_at' => now()->subDays(3)]);
    $recent = Conversation::factory()->create(['updated_at' => now()]);
    $yesterday = Conversation::factory()->create(['updated_at' => now()->subDay()]);

    livewire(ListConversations::class)
        ->loadTable()
        ->assertCanSeeTableRecords([$recent, $yesterday, $old], inOrder: true);
});

it('can search conversations by title', function () {
    $pool = Conversation::factory()->create(['title' => 'Horaires piscine']);
    $market = Conversation::factory()->create(['title' => 'Marché de Noël']);

    livewire(ListConversations::class)
        ->loadTable()
        ->searchTable('piscine')
        ->assertCanSeeTableRecords([$pool])
        ->assertCanNotSeeTableRecords([$market]);
});

it('shows the number of messages of each conversation', function () {
    $withMessages = Conversation::factory()->create();
    ConversationMessage::factory()->count(3)->for($withMessages)->create();
    $empty = Conversation::factory()->create();

    livewire(ListConversations::class)
        ->loadTable()
        ->assertTableColumnStateSet('messages_count', 3, $withMessages)
        ->assertTableColumnStateSet('messages_count', 0, $empty);
});

it('shows the transcript in chronological order', function () {
    $conversation = Conversation::factory()->create();
    $today = now()->startOfDay();
    ConversationMessage::factory()->for($conversation)->create(['content' => 'second message', 'created_at' => $today->copy()->setTime(10, 2)]);
    ConversationMessage::factory()->for($conversation)->create(['content' => 'first message', 'created_at' => $today->copy()->setTime(10, 0)]);
    ConversationMessage::factory()->for($conversation)->create(['content' => 'third message', 'created_at' => $today->copy()->setTime(10, 5)]);

    livewire(ViewConversation::class, ['record' => $conversation->id])
        ->assertSeeInOrder(['first message', 'second message', 'third message']);
});

it('deletes a conversation from the table row', function () {
    $fixtures = conversationsWithThreads();

    livewire(ListConversations::class)
        ->loadTable()
        ->callAction(TestAction::make(DeleteAction::class)->table($fixtures['a']))
        ->assertNotified();

    assertOnlyFirstConversationDeleted($fixtures);
});

it('deletes a conversation from the view page', function () {
    $fixtures = conversationsWithThreads();

    livewire(ViewConversation::class, ['record' => $fixtures['a']->id])
        ->callAction(DeleteAction::class)
        ->assertNotified()
        ->assertRedirect();

    assertOnlyFirstConversationDeleted($fixtures);
});

it('bulk deletes only the selected conversations', function () {
    $fixtures = conversationsWithThreads();

    livewire(ListConversations::class)
        ->loadTable()
        ->selectTableRecords([$fixtures['a']])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
        ->assertNotified();

    assertOnlyFirstConversationDeleted($fixtures);
});

it('bulk deletes several conversations with their messages', function () {
    $fixtures = conversationsWithThreads();

    livewire(ListConversations::class)
        ->loadTable()
        ->selectTableRecords([$fixtures['a'], $fixtures['b']])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
        ->assertNotified()
        ->assertCanNotSeeTableRecords([$fixtures['a'], $fixtures['b']]);

    expect(Conversation::query()->count())->toBe(0)
        ->and(ConversationMessage::query()->count())->toBe(0)
        ->and(Thread::query()->whereNotNull('agent_conversation_id')->count())->toBe(0);
});
