<?php

namespace App\Filament\Resources\FeePayments\Schemas;

use App\Models\StudentFeeInvoice;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FeePaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('student_fee_invoice_id')
                ->label('Invoice')
                ->options(fn () => StudentFeeInvoice::query()
                    ->with('student')
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->get()
                    ->mapWithKeys(fn ($invoice) => [
                        $invoice->id => $invoice->student->full_name
                            .' | '.$invoice->billing_month->format('F Y')
                            .' | Due: ETB '.number_format((float) $invoice->payable_amount, 2),
                    ]))
                ->searchable()
                ->required(),

            TextInput::make('amount')
                ->label('Amount Received (ETB)')
                ->numeric()
                ->required()
                ->minValue(0.01)
                ->step('0.01')
                ->prefix('ETB'),

            Select::make('payment_method')
                ->label('Payment Method')
                ->options([
                    'cash' => 'Cash',
                    'bank_transfer' => 'Bank Transfer',
                    'mobile_money' => 'Mobile Money',
                    'card_other' => 'Card / Other',
                ])
                ->required(),

            TextInput::make('transaction_reference')
                ->label('Transaction Reference')
                ->maxLength(100),

            DateTimePicker::make('paid_at')
                ->label('Payment Date & Time')
                ->native(false)
                ->default(now())
                ->required(),

            Textarea::make('notes')
                ->label('Notes')
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }
}
