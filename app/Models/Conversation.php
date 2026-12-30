<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Ai\Models\Conversation as AiConversation;
use Laravel\Converse\ConverseManager;

/**
 * An AI SDK conversation, as consulted from the admin panel.
 */
final class Conversation extends AiConversation
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    /**
     * Get the messages of the conversation, in chronological order.
     *
     * @return HasMany<ConversationMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class, 'conversation_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * Delete the conversation, its messages and its Converse thread link in one transaction.
     */
    public function delete(): ?bool
    {
        return $this->getConnection()->transaction(fn (): ?bool => parent::delete());
    }

    /**
     * Remove the messages and unlink the Converse threads before the conversation is deleted,
     * so the next chat turn starts a new conversation instead of writing orphan messages.
     */
    protected static function booted(): void
    {
        self::deleting(function (Conversation $conversation): void {
            $conversation->messages()->delete();

            ConverseManager::threadModel()::query()
                ->where('agent_conversation_id', $conversation->getKey())
                ->update(['agent_conversation_id' => null]);
        });
    }
}
