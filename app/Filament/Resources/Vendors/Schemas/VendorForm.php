<?php

namespace App\Filament\Resources\Vendors\Schemas;

use App\Enums\VendorStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class VendorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('display_name')
                    ->required(),
                Select::make('status')
                    ->options(VendorStatus::class)
                    ->default('active')
                    ->required(),
                DateTimePicker::make('onboarding_completed_at'),
            ]);
    }
}
