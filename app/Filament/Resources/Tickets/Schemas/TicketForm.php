<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class TicketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('order_id')
                    ->relationship('order', 'id'),
                Select::make('vendor_id')
                    ->relationship('vendor', 'id'),
                Select::make('priority')
                    ->options(TicketPriority::class)
                    ->default('normal')
                    ->required(),
                Select::make('status')
                    ->options(TicketStatus::class)
                    ->default('open')
                    ->required(),
                DateTimePicker::make('opened_at')
                    ->required(),
                DateTimePicker::make('first_response_at'),
                DateTimePicker::make('resolved_at'),
            ]);
    }
}
