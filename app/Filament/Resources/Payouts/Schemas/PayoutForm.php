<?php

namespace App\Filament\Resources\Payouts\Schemas;

use App\Enums\PayoutStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PayoutForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('vendor_id')
                    ->relationship('vendor', 'id')
                    ->required(),
                DatePicker::make('period_start_date')
                    ->required(),
                DatePicker::make('period_end_date')
                    ->required(),
                TextInput::make('gross_sales_cents')
                    ->required()
                    ->numeric(),
                TextInput::make('platform_fees_cents')
                    ->required()
                    ->numeric(),
                TextInput::make('refunds_cents')
                    ->required()
                    ->numeric(),
                TextInput::make('net_payout_cents')
                    ->required()
                    ->numeric(),
                Select::make('status')
                    ->options(PayoutStatus::class)
                    ->default('pending')
                    ->required(),
            ]);
    }
}
