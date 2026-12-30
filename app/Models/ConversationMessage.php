<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ConversationMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Ai\Models\ConversationMessage as AiConversationMessage;

/**
 * A message of an AI SDK conversation, as consulted from the admin panel.
 */
final class ConversationMessage extends AiConversationMessage
{
    /** @use HasFactory<ConversationMessageFactory> */
    use HasFactory;

    /**
     * Get the conversation that owns the message.
     *
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }
}
