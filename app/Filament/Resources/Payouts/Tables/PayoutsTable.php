<?php

namespace App\Filament\Resources\Payouts\Tables;

use App\Enums\PayoutStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PayoutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('vendor.display_name')
                    ->searchable()
                    ->sortable()
                    ->label('Vendor')
                    ->summarize([
                        Count::make()->label('Payout Records'),
                    ]),
                TextColumn::make('period')
                    ->label('Period')
                    ->state(fn ($record) => $record->period_start_date->format('M d').' → '.$record->period_end_date->format('M d, Y'))
                    ->sortable(['period_start_date']),
                TextColumn::make('gross_sales_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Gross Sales')
                    ->summarize([
                        Sum::make()->label('Gross Sales (Period)')->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('platform_fees_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Platform Fees')
                    ->summarize([
                        Sum::make()->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('refunds_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Refunds')
                    ->summarize([
                        Sum::make()->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('net_payout_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Net Payout')
                    ->summarize([
                        Sum::make()->label('Total Payouts')->money('USD', divideBy: 100),
                        Average::make()->label('Avg Payout')->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('period')
                    ->form([
                        DatePicker::make('period_from')
                            ->label('Period From'),
                        DatePicker::make('period_until')
                            ->label('Period Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['period_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('period_start_date', '>=', $date),
                            )
                            ->when(
                                $data['period_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('period_end_date', '<=', $date),
                            );
                    }),
                SelectFilter::make('status')
                    ->options(PayoutStatus::class),
                SelectFilter::make('vendor_id')
                    ->label('Vendor')
                    ->relationship('vendor', 'display_name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('period_start_date', 'desc');
    }
}
