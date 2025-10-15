<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Helpers\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->sortable()
                    ->label('ID'),
                TextColumn::make('status')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->searchable()
                    ->sortable()
                    ->label('Customer')
                    ->summarize([
                        Count::make()->label('Orders'),
                    ]),
                TextColumn::make('vendor.display_name')
                    ->searchable()
                    ->sortable()
                    ->label('Vendor'),
                TextColumn::make('paid_at')
                    ->date()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('fulfilled_at')
                    ->date()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('subtotal_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Subtotal')
                    ->summarize([
                        Sum::make()->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('discount_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Discount')
                    ->summarize([
                        Sum::make()->label('Discounts Given')->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('platform_fee_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Platform Fee')
                    ->summarize([
                        Sum::make()->label('Platform Fees')->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('tax_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Tax')
                    ->toggleable()
                    ->summarize([
                        Sum::make()->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('shipping_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Shipping')
                    ->toggleable()
                    ->summarize([
                        Sum::make()->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('total_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Total')
                    ->summarize([
                        Sum::make()->label('Gross Revenue')->money('USD', divideBy: 100),
                        Average::make()->label('Avg Order Value')->money('USD', divideBy: 100),
                        Summarizer::make()
                            ->label('Net Revenue')
                            ->using(fn (QueryBuilder $query): string => Money::format(
                                $query->sum('total_cents')
                                - $query->sum('platform_fee_cents')
                                - $query->sum('discount_cents')
                                - $query->where('status', OrderStatus::Refunded)->sum('total_cents')
                            )),
                        Summarizer::make()
                            ->label('% Fulfilled')
                            ->using(function (QueryBuilder $query): string {
                                $paidCount = (clone $query)->whereNotNull('paid_at')->count();
                                $fulfilledCount = (clone $query)->whereNotNull('fulfilled_at')->count();

                                if ($paidCount === 0) {
                                    return 'N/A';
                                }

                                return round(($fulfilledCount / $paidCount) * 100, 2).'%';
                            }),
                    ]),
                TextColumn::make('coupon.code')
                    ->badge()
                    ->label('Coupon')
                    ->toggleable(),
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
                SelectFilter::make('status')
                    ->options(OrderStatus::class)
                    ->multiple(),
                Filter::make('paid_at')
                    ->form([
                        DatePicker::make('paid_from')
                            ->label('Paid From'),
                        DatePicker::make('paid_until')
                            ->label('Paid Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['paid_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('paid_at', '>=', $date),
                            )
                            ->when(
                                $data['paid_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('paid_at', '<=', $date),
                            );
                    }),
                SelectFilter::make('vendor_id')
                    ->label('Vendor')
                    ->relationship('vendor', 'display_name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('coupon_id')
                    ->label('Coupon')
                    ->relationship('coupon', 'code')
                    ->searchable()
                    ->preload(),
                Filter::make('refunded_only')
                    ->label('Refunded Only')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('status', OrderStatus::Refunded)),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
