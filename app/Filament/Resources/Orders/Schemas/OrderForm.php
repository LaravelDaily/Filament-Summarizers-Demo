<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->required(),
                Select::make('vendor_id')
                    ->relationship('vendor', 'id')
                    ->required(),
                Select::make('status')
                    ->options(OrderStatus::class)
                    ->default('pending')
                    ->required(),
                TextInput::make('subtotal_cents')
                    ->required()
                    ->numeric(),
                TextInput::make('discount_cents')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('platform_fee_cents')
                    ->required()
                    ->numeric(),
                TextInput::make('tax_cents')
                    ->required()
                    ->numeric(),
                TextInput::make('shipping_cents')
                    ->required()
                    ->numeric(),
                TextInput::make('total_cents')
                    ->required()
                    ->numeric(),
                Select::make('coupon_id')
                    ->relationship('coupon', 'id'),
                DateTimePicker::make('paid_at'),
                DateTimePicker::make('fulfilled_at'),
                DateTimePicker::make('refunded_at'),
            ]);
    }
}
