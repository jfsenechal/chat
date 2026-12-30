<?php

declare(strict_types=1);

namespace App\Filament\Resources\Conversations\Schemas;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Laravel\Ai\Enums\MessageStatus;

final class ConversationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Conversation')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('title')
                            ->label('Title')
                            ->columnSpanFull(),
                        TextEntry::make('created_at')
                            ->label('Started')
                            ->dateTime(),
                        TextEntry::make('updated_at')
                            ->label('Last activity')
                            ->dateTime(),
                        TextEntry::make('messages_count')
                            ->label('Messages')
                            ->state(fn (Conversation $record): int => $record->messages()->count()),
                    ]),
                Section::make('Transcript')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('messages')
                            ->hiddenLabel()
                            ->columns(3)
                            ->placeholder('No messages')
                            ->schema([
                                TextEntry::make('role')
                                    ->hiddenLabel()
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                                    ->color(fn (string $state): string => match ($state) {
                                        'user' => 'info',
                                        'assistant' => 'success',
                                        default => 'gray',
                                    }),
                                TextEntry::make('status')
                                    ->hiddenLabel()
                                    ->badge()
                                    ->formatStateUsing(fn (MessageStatus $state): string => ucfirst($state->value))
                                    ->color(fn (MessageStatus $state): string => match ($state) {
                                        MessageStatus::Completed => 'success',
                                        MessageStatus::Failed => 'danger',
                                        MessageStatus::Paused => 'warning',
                                    }),
                                TextEntry::make('created_at')
                                    ->hiddenLabel()
                                    ->dateTime()
                                    ->alignEnd(),
                                TextEntry::make('content')
                                    ->hiddenLabel()
                                    ->markdown()
                                    ->columnSpanFull(),
                                TextEntry::make('tools')
                                    ->label('Tools')
                                    ->state(fn (ConversationMessage $record): ?string => collect($record->tool_calls)->pluck('name')->filter()->unique()->implode(', ') ?: null)
                                    ->placeholder('—')
                                    ->visible(fn (ConversationMessage $record): bool => $record->role === 'assistant'),
                                TextEntry::make('usage.input_tokens')
                                    ->label('Input tokens')
                                    ->numeric()
                                    ->placeholder('—')
                                    ->visible(fn (ConversationMessage $record): bool => $record->role === 'assistant'),
                                TextEntry::make('usage.output_tokens')
                                    ->label('Output tokens')
                                    ->numeric()
                                    ->placeholder('—')
                                    ->visible(fn (ConversationMessage $record): bool => $record->role === 'assistant'),
                            ]),
                    ]),
            ]);
    }
}
