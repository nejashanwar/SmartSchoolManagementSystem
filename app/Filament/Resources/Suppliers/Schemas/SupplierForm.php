<?php

namespace App\Filament\Resources\Suppliers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SupplierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Supplier Information')
                ->description('Enter the supplier or company details. Supplier code is generated automatically.')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Supplier / Company Name')
                        ->required()
                        ->maxLength(180),

                    TextInput::make('contact_person')
                        ->label('Contact Person')
                        ->maxLength(150),

                    TextInput::make('phone')
                        ->label('Primary Phone')
                        ->tel()
                        ->maxLength(30),

                    TextInput::make('alternate_phone')
                        ->label('Alternative Phone')
                        ->tel()
                        ->maxLength(30),

                    TextInput::make('email')
                        ->label('Email Address')
                        ->email()
                        ->maxLength(180),

                    TextInput::make('tax_number')
                        ->label('TIN / Tax Number')
                        ->maxLength(60)
                        ->unique(ignoreRecord: true)
                        ->helperText('Optional. If entered, this tax number must be unique.'),

                    TextInput::make('payment_terms_days')
                        ->label('Payment Terms (Days)')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(365)
                        ->default(0)
                        ->required()
                        ->helperText('0 means payment is due immediately.'),

                    Select::make('status')
                        ->label('Supplier Status')
                        ->options([
                            'active' => 'Active',
                            'inactive' => 'Inactive',
                        ])
                        ->default('active')
                        ->required()
                        ->native(false),
                ]),

            Section::make('Address and Notes')
                ->columns(1)
                ->schema([
                    Textarea::make('address')
                        ->label('Supplier Address')
                        ->rows(3)
                        ->maxLength(5000),

                    Textarea::make('notes')
                        ->label('Notes')
                        ->rows(3)
                        ->maxLength(5000),
                ]),
        ]);
    }
}
