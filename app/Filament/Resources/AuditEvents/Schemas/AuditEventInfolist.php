<?php

namespace App\Filament\Resources\AuditEvents\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AuditEventInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Activity Information')
                ->description('Overview of the recorded action.')
                ->columns(3)
                ->schema([
                    TextEntry::make('event')
                        ->label('Action')
                        ->badge(),

                    TextEntry::make('module')
                        ->label('Module')
                        ->badge(),

                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->color(fn (?string $state): string => match ($state) {
                            'success' => 'success',
                            'failed' => 'danger',
                            default => 'gray',
                        }),

                    TextEntry::make('causer.name')
                        ->label('Performed by')
                        ->placeholder('System / Unknown user'),

                    TextEntry::make('created_at')
                        ->label('Date & Time')
                        ->dateTime('M d, Y h:i:s A'),

                    TextEntry::make('ip_address')
                        ->label('IP Address')
                        ->placeholder('Not available'),
                ]),

            Section::make('Affected Record')
                ->columns(2)
                ->schema([
                    TextEntry::make('subject_type')
                        ->label('Record type')
                        ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '—')
                        ->placeholder('No related record'),

                    TextEntry::make('subject_id')
                        ->label('Record ID')
                        ->placeholder('—'),
                ]),

            Section::make('Additional Details')
                ->schema([
                    TextEntry::make('properties')
                        ->label('Event Properties')
                        ->formatStateUsing(fn ($state): string => json_encode($state ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}')
                        ->columnSpanFull(),

                    TextEntry::make('user_agent')
                        ->label('Device / Browser')
                        ->placeholder('Not available')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
