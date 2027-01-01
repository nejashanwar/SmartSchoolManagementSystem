<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\Tables;

use App\Models\HrmSalaryStructure;
use App\Models\HrmSalaryStructureVersion;
use App\Services\HrmPayrollService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HrmSalaryStructuresTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Structure')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('salaryGrade.name')
                    ->label('Salary Grade')
                    ->placeholder('Not assigned'),

                TextColumn::make('currency')
                    ->badge(),

                TextColumn::make('payment_frequency')
                    ->badge()
                    ->formatStateUsing(fn ($state) => ucfirst($state)),

                TextColumn::make('versions_count')
                    ->counts('versions')
                    ->label('Versions'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'draft' => 'warning',
                        'inactive' => 'gray',
                        'archived' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('creator.name')
                    ->label('Prepared By')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'archived' => 'Archived',
                    ]),
                SelectFilter::make('payment_frequency')
                    ->options([
                        'monthly' => 'Monthly',
                        'weekly' => 'Weekly',
                        'daily' => 'Daily',
                    ]),
            ])
            ->recordActions([
                Action::make('addVersionComponent')
                    ->label('Add Version / Component')
                    ->icon('heroicon-o-plus-circle')
                    ->color('info')
                    ->visible(fn (HrmSalaryStructure $record): bool =>
                        auth()->user()?->can('Update:HrmSalaryStructure')
                        && in_array($record->status, ['draft', 'active'], true)
                    )
                    ->schema([
                        Select::make('salary_structure_version_id')
                            ->label('Existing Draft Version (optional)')
                            ->options(fn (HrmSalaryStructure $record) =>
                                $record->versions()
                                    ->where('status', 'draft')
                                    ->pluck('version_number', 'id')
                                    ->mapWithKeys(fn ($number, $id) => [
                                        $id => "Version {$number}",
                                    ])
                                    ->all()
                            )
                            ->nullable()
                            ->searchable()
                            ->placeholder('Select an existing draft version, or leave empty to create a new one')
                            ->helperText('Choose an existing draft version if you want to add the component to it.'),

                        TextInput::make('basic_salary')
                            ->label('Basic Salary (new version only)')
                            ->numeric()
                            ->minValue(0.01)
                            ->prefix('ETB')
                            ->placeholder('Enter basic salary')
                            ->helperText('Enter the basic salary when creating a new version. Leave empty when adding to an existing draft version.')
                            ->validationMessages([
                                'numeric' => 'Basic salary must be a valid number.',
                                'min' => 'Basic salary must be greater than zero.',
                            ]),

                        DatePicker::make('effective_from')
                            ->label('Effective From (new version only)')
                            ->placeholder('Select start date')
                            ->helperText('Start date for a newly created version.')
                            ->native(false),

                        DatePicker::make('effective_until')
                            ->label('Effective Until')
                            ->native(false)
                            ->placeholder('Select end date (optional)')
                            ->helperText('Optional end date; must not be earlier than the start date.')
                            ->validationMessages(['after_or_equal' => 'The end date must be on or after the start date.'])
                            ->afterOrEqual('effective_from'),

                        TextInput::make('change_summary')
                            ->label('Version Change Summary')
                            ->placeholder('Summarize what changed in this version')
                            ->helperText('Optional summary to help reviewers understand the version changes.')
                            ->maxLength(500),

                        Select::make('salary_component_id')
                            ->label('Salary Component')
                            ->options(\App\Models\HrmSalaryComponent::query()
                                ->where('status', 'active')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all()
                            )
                            ->searchable()
                            ->placeholder('Choose an active salary component')
                            ->helperText('Select the component to include in this salary structure version.')
                            ->required()
                            ->validationMessages(['required' => 'Please select a salary component.']),

                        TextInput::make('amount')
                            ->label('Fixed Amount')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->placeholder('Enter fixed amount')
                            ->helperText('Enter the fixed amount if applicable. Use the component calculation configuration as appropriate.')
                            ->validationMessages([
                                'numeric' => 'Fixed amount must be a valid number.',
                                'min' => 'Fixed amount cannot be negative.',
                            ]),

                        TextInput::make('percentage_rate')
                            ->label('Percentage Rate')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->placeholder('Enter percentage (optional)')
                            ->helperText('Optional percentage rate for percentage-based components.')
                            ->validationMessages([
                                'numeric' => 'Percentage rate must be a valid number.',
                                'min' => 'Percentage rate cannot be negative.',
                                'max' => 'Percentage rate cannot exceed 100%.',
                            ])
                            ->nullable(),

                        TextInput::make('calculation_basis')
                            ->label('Calculation Basis')
                            ->maxLength(100)
                            ->placeholder('e.g. basic_salary or gross_salary')
                            ->helperText('Optional salary base used for percentage calculations.')
                            ->nullable(),

                        \Filament\Forms\Components\Toggle::make('is_mandatory')
                            ->helperText('Enable if this component must be included in this salary structure version.')
                            ->default(false),
                    ])
                    ->action(function (HrmSalaryStructure $record, array $data): void {
                        app(HrmPayrollService::class)->addStructureComponent($record, $data);

                        Notification::make()
                            ->title('Salary structure version/component saved')
                            ->success()
                            ->send();
                    }),

                Action::make('submitVersion')
                    ->label('Submit Salary Version')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('info')
                    ->schema([
                        Select::make('salary_structure_version_id')
                            ->label('Draft Version')
                            ->options(fn (HrmSalaryStructure $record) =>
                                $record->versions()
                                    ->where('status', 'draft')
                                    ->orderByDesc('version_number')
                                    ->get()
                                    ->mapWithKeys(fn ($version) => [
                                        $version->id => "Version {$version->version_number}",
                                    ])
                                    ->all()
                            )
                            ->required()
                            ->searchable()
                            ->placeholder('Choose a draft version')
                            ->helperText('Select the draft version to submit for approval.')
                            ->validationMessages(['required' => 'Please select a draft version.']),
                    ])
                    ->visible(fn (HrmSalaryStructure $record): bool =>
                        (auth()->user()?->can('Submit:HrmSalaryStructureVersion') ?? false)
                        && $record->versions()->where('status', 'draft')->exists()
                    )
                    ->action(function (HrmSalaryStructure $record, array $data): void {
                        $version = $record->versions()
                            ->whereKey($data['salary_structure_version_id'])
                            ->firstOrFail();

                        app(HrmPayrollService::class)->submitSalaryStructureVersion($version);

                        Notification::make()
                            ->title('Salary structure version submitted for approval')
                            ->success()
                            ->send();
                    }),

                Action::make('approveVersion')
                    ->label('Approve Salary Version')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->schema([
                        Select::make('salary_structure_version_id')
                            ->label('Submitted Version')
                            ->options(fn (HrmSalaryStructure $record) =>
                                $record->versions()
                                    ->where('status', 'submitted')
                                    ->orderByDesc('version_number')
                                    ->get()
                                    ->mapWithKeys(fn ($version) => [
                                        $version->id => "Version {$version->version_number}",
                                    ])
                                    ->all()
                            )
                            ->required()
                            ->searchable()
                            ->placeholder('Choose a submitted version')
                            ->helperText('Select the submitted version to approve.')
                            ->validationMessages(['required' => 'Please select a submitted version.']),
                    ])
                    ->visible(fn (HrmSalaryStructure $record): bool =>
                        (auth()->user()?->can('Approve:HrmSalaryStructureVersion') ?? false)
                        && $record->versions()->where('status', 'submitted')->exists()
                    )
                    ->action(function (HrmSalaryStructure $record, array $data): void {
                        $version = $record->versions()
                            ->whereKey($data['salary_structure_version_id'])
                            ->firstOrFail();

                        app(HrmPayrollService::class)->approveSalaryStructureVersion($version);

                        Notification::make()
                            ->title('Salary structure version approved')
                            ->success()
                            ->send();
                    }),

                Action::make('rejectVersion')
                    ->label('Reject Salary Version')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Salary Structure Version')
                    ->schema([
                        Select::make('salary_structure_version_id')
                            ->label('Submitted Version')
                            ->options(fn (HrmSalaryStructure $record) =>
                                $record->versions()
                                    ->where('status', 'submitted')
                                    ->orderByDesc('version_number')
                                    ->get()
                                    ->mapWithKeys(fn ($version) => [
                                        $version->id => "Version {$version->version_number}",
                                    ])
                                    ->all()
                            )
                            ->required()
                            ->searchable()
                            ->placeholder('Choose a submitted version')
                            ->helperText('Select the submitted version to reject.')
                            ->validationMessages(['required' => 'Please select a submitted version.']),
                    ])
                    ->visible(fn (HrmSalaryStructure $record): bool =>
                        (auth()->user()?->can('Reject:HrmSalaryStructureVersion') ?? false)
                        && $record->versions()->where('status', 'submitted')->exists()
                    )
                    ->action(function (HrmSalaryStructure $record, array $data): void {
                        $version = $record->versions()
                            ->whereKey($data['salary_structure_version_id'])
                            ->firstOrFail();

                        app(HrmPayrollService::class)->rejectSalaryStructureVersion($version);

                        Notification::make()
                            ->title('Salary structure version rejected')
                            ->warning()
                            ->send();
                    }),

                Action::make('activate')
                    ->label('Approve & Activate')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Salary Structure')
                    ->modalDescription('This activates the salary structure. The preparer cannot approve their own structure.')
                    ->visible(fn (HrmSalaryStructure $record): bool =>
                        $record->status === 'draft'
                        && (auth()->user()?->can('Approve:HrmSalaryStructure') ?? false)
                    )
                    ->action(function (HrmSalaryStructure $record): void {
                        app(HrmPayrollService::class)->approveStructure($record);

                        Notification::make()
                            ->title('Salary structure activated')
                            ->success()
                            ->send();
                    }),

                EditAction::make()
                    ->visible(fn (HrmSalaryStructure $record): bool =>
                        $record->status === 'draft'
                        && (auth()->user()?->can('Update:HrmSalaryStructure') ?? false)
                    ),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->paginated([10, 25, 50]);
    }
}
