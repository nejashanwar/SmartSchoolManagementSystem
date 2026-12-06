<?php

namespace App\Filament\Resources\Stores\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StoreForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('name')
                ->label('Store / Warehouse Name')
                ->required()
                ->maxLength(150),

            TextInput::make('location')
                ->label('Location')
                ->maxLength(255)
                ->placeholder('e.g. Main Building, Ground Floor'),

            Textarea::make('address')
                ->label('Address')
                ->rows(3)
                ->columnSpanFull(),

            Select::make('manager_id')
                ->label('Store Manager')
                ->relationship('manager', 'name')
                ->searchable()
                ->preload()
                ->nullable(),

            Select::make('status')
                ->label('Status')
                ->options([
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                ])
                ->default('active')
                ->required(),

            Textarea::make('notes')
                ->label('Notes')
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }
}
