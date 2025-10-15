<?php

namespace App\Filament\Resources\Coupons\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->searchable()
                    ->badge()
                    ->sortable()
                    ->summarize([
                        Count::make()->label('Coupons'),
                    ]),
                TextColumn::make('discount_percent')
                    ->numeric()
                    ->sortable()
                    ->suffix('%')
                    ->label('Discount %')
                    ->summarize([
                        Average::make()->numeric(decimalPlaces: 2)->suffix('%'),
                        Summarizer::make()
                            ->label('Max Discount')
                            ->using(fn (QueryBuilder $query): string => $query->max('discount_percent').'%'),
                    ]),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
                TextColumn::make('max_redemptions')
                    ->numeric()
                    ->sortable()
                    ->label('Max Uses')
                    ->default('Unlimited'),
                TextColumn::make('redemptions_count')
                    ->label('Redemptions')
                    ->state(fn ($record) => $record->orders()->count())
                    ->summarize([
                        Summarizer::make()
                            ->label('Total Redemptions')
                            ->using(function (QueryBuilder $query): int {
                                $couponIds = (clone $query)->pluck('id');

                                return \App\Models\Order::whereIn('coupon_id', $couponIds)->count();
                            }),
                        Summarizer::make()
                            ->label('Redemption Rate %')
                            ->using(function (QueryBuilder $query): string {
                                $totalOrders = \App\Models\Order::count();
                                if ($totalOrders === 0) {
                                    return 'N/A';
                                }

                                $couponIds = (clone $query)->pluck('id');
                                $ordersWithCoupon = \App\Models\Order::whereIn('coupon_id', $couponIds)->count();

                                $rate = ($ordersWithCoupon / $totalOrders) * 100;

                                return round($rate, 2).'%';
                            }),
                    ]),
                TextColumn::make('expires_at')
                    ->date()
                    ->sortable()
                    ->label('Expires')
                    ->color(fn ($state) => $state && $state->isPast() ? 'danger' : null),
                TextColumn::make('description')
                    ->limit(30)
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
                TernaryFilter::make('is_active')
                    ->label('Active')
                    ->placeholder('All Coupons')
                    ->trueLabel('Active Only')
                    ->falseLabel('Inactive Only'),
                Filter::make('expired')
                    ->label('Expired')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('expires_at', '<', now())),
                Filter::make('near_expiry')
                    ->label('Near Expiry (<= 7 days)')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query
                        ->whereNotNull('expires_at')
                        ->where('expires_at', '>=', now())
                        ->where('expires_at', '<=', now()->addDays(7))),
                Filter::make('low_remaining')
                    ->label('Low Remaining Redemptions')
                    ->toggle()
                    ->query(function (Builder $query): Builder {
                        return $query->whereNotNull('max_redemptions')
                            ->whereRaw('(SELECT COUNT(*) FROM orders WHERE orders.coupon_id = coupons.id) >= max_redemptions * 0.8');
                    }),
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
