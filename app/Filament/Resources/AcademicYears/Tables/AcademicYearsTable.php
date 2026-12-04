<?php

namespace App\Filament\Resources\AcademicYears\Tables;

use App\Models\AcademicYear;
use App\Models\User;
use App\Services\ProcessAcademicYearResults;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AcademicYearsTable
{


    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('starts_on', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('starts_on')->date()->sortable(),
                TextColumn::make('ends_on')->date()->sortable(),
                TextColumn::make('admission_opens_at')->label('Registration opens')->dateTime(),
                TextColumn::make('admission_closes_at')->label('Registration closes')->dateTime(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options(['1' => 'Active', '0' => 'Inactive']),
            ])
            ->recordActions([
                Action::make('processAnnualResults')
                    ->label('Process promotion & graduation')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->color('success')
                    ->visible(fn (AcademicYear $record): bool =>
                        (auth()->user()?->can('Process:AcademicYearResults') ?? false)
                        && $record->ends_on !== null
                        && $record->ends_on->copy()->endOfDay()->isPast()
                    )
                    ->authorize(fn (): bool => auth()->user()?->can('Process:AcademicYearResults') ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Process annual results')
                    ->modalDescription('This will determine pass/fail outcomes, promote eligible students, and graduate students who pass Grade 8. Continue only after all annual results have been published.')
                    ->action(function (AcademicYear $record): void {
                        $actor = auth()->user();
                        abort_unless($actor instanceof User, 403);

                        try {
                            $count = app(ProcessAcademicYearResults::class)->process($record, $actor);
                            Notification::make()
                                ->success()
                                ->title('Annual results processed')
                                ->body("Processed outcomes for {$count} student enrollments.")
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->warning()
                                ->title('Annual results could not be processed')
                                ->body(collect($exception->errors())->flatten()->implode(' '))
                                ->persistent()
                                ->send();
                        }
                    }),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
