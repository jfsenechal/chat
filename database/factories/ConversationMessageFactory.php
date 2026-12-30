<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Ai\Agents\Assistant;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Laravel\Ai\Enums\MessageStatus;

/**
 * @extends Factory<ConversationMessage>
 */
final class ConversationMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid7(),
            'conversation_id' => Conversation::factory(),
            'participant_type' => null,
            'participant_id' => null,
            'agent' => Assistant::class,
            'role' => 'user',
            'content' => fake()->sentence(),
            'attachments' => [],
            'steps' => [],
            'usage' => [],
            'meta' => [],
            'status' => MessageStatus::Completed,
        ];
    }

    /**
     * Indicate that the message is an assistant reply.
     */
    public function assistant(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'assistant',
            'usage' => ['input_tokens' => 1200, 'output_tokens' => 150],
            'meta' => ['provider' => 'openai', 'model' => 'gpt-6.2-sol'],
        ]);
    }
}
