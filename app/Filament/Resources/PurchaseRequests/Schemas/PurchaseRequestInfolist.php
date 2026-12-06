<?php

namespace App\Filament\Resources\PurchaseRequests\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PurchaseRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Purchase Request Information')
                ->columns(2)
                ->schema([
                    TextEntry::make('request_number')
                        ->label('Request Number')
                        ->weight('bold'),

                    TextEntry::make('status')
                        ->badge(),

                    TextEntry::make('requester.name')
                        ->label('Requested By'),

                    TextEntry::make('request_date')
                        ->label('Request Date')
                        ->date(),

                    TextEntry::make('required_by')
                        ->label('Required By')
                        ->date()
                        ->placeholder('Not specified'),

                    TextEntry::make('purpose')
                        ->label('Purpose')
                        ->columnSpanFull(),

                    TextEntry::make('notes')
                        ->label('Additional Notes')
                        ->placeholder('No additional notes')
                        ->columnSpanFull(),
                ]),

            Section::make('Requested Items')
                ->schema([
                    RepeatableEntry::make('items')
                        ->label('Items')
                        ->schema([
                            TextEntry::make('item_name')
                                ->label('Item'),

                            TextEntry::make('unit_name')
                                ->label('Unit'),

                            TextEntry::make('quantity')
                                ->label('Quantity')
                                ->numeric(decimalPlaces: 3),

                            TextEntry::make('estimated_unit_cost')
                                ->label('Estimated Unit Cost')
                                ->money('ETB'),

                            TextEntry::make('notes')
                                ->label('Item Notes')
                                ->placeholder('—')
                                ->columnSpanFull(),
                        ])
                        ->columns(2),
                ]),

            Section::make('Approval Information')
                ->columns(2)
                ->schema([
                    TextEntry::make('submitted_at')
                        ->label('Submitted At')
                        ->dateTime()
                        ->placeholder('Not submitted'),

                    TextEntry::make('approver.name')
                        ->label('Approved By')
                        ->placeholder('Not approved'),

                    TextEntry::make('approved_at')
                        ->label('Approved At')
                        ->dateTime()
                        ->placeholder('—'),

                    TextEntry::make('rejector.name')
                        ->label('Rejected By')
                        ->placeholder('Not rejected'),

                    TextEntry::make('rejected_at')
                        ->label('Rejected At')
                        ->dateTime()
                        ->placeholder('—'),

                    TextEntry::make('rejection_reason')
                        ->label('Rejection Reason')
                        ->placeholder('No rejection reason')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
