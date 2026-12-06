<?php

namespace App\Filament\Resources\AuditEvents\Tables;

use App\Models\AuditEvent;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('event')
                    ->label('Action')
                    ->formatStateUsing(fn (?string $state): string => str($state ?? 'unknown')->replace('.', ' ')->replace('_', ' ')->title()->toString())
                    ->badge()
                    ->color(fn (?string $state): string => match (true) {
                        str_contains(strtolower($state ?? ''), 'failed'),
                        str_contains(strtolower($state ?? ''), 'rejected'),
                        str_contains(strtolower($state ?? ''), 'deleted') => 'danger',
                        str_contains(strtolower($state ?? ''), 'published'),
                        str_contains(strtolower($state ?? ''), 'approved'),
                        str_contains(strtolower($state ?? ''), 'completed') => 'success',
                        default => 'info',
                    })
                    ->searchable(),

                TextColumn::make('module')
                    ->label('Module')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'success' => 'success',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'success' => 'Success',
                        'failed' => 'Failed',
                        default => 'Historical / Unclassified',
                    })
                    ->sortable(),

                TextColumn::make('causer.name')
                    ->label('Performed by')
                    ->placeholder('System / Unknown user')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('ip_address')
                    ->label('IP Address')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('subject_type')
                    ->label('Record type')
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '—')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('subject_id')
                    ->label('Record ID')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('user_agent')
                    ->label('Device / Browser')
                    ->limit(35)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Date & Time')
                    ->dateTime('M d, Y h:i:s A')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('module')
                    ->label('Module')
                    ->options(fn (): array => AuditEvent::query()
                        ->whereNotNull('module')
                        ->distinct()
                        ->orderBy('module')
                        ->pluck('module', 'module')
                        ->all())
                    ->searchable(),

                SelectFilter::make('event')
                    ->label('Action')
                    ->options(fn (): array => AuditEvent::query()
                        ->distinct()
                        ->orderBy('event')
                        ->pluck('event', 'event')
                        ->all())
                    ->searchable(),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'success' => 'Success',
                        'failed' => 'Failed',
                        'historical' => 'Historical / Unclassified',
                    ])
                    ->query(fn ($query, array $data) => $query
                        ->when($data['value'] ?? null, function ($query, $status) {
                            if ($status === 'historical') {
                                $query->whereNull('status');
                            } else {
                                $query->where('status', $status);
                            }
                        })),

                SelectFilter::make('causer_id')
                    ->label('Performed by')
                    ->relationship('causer', 'name')
                    ->searchable()
                    ->preload(),

                Filter::make('created_at')
                    ->label('Date range')
                    ->schema([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(fn ($query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make()->label('Details'),
            ])
            ->toolbarActions([]);
    }
}