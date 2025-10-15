<?php

namespace App\Filament\Resources\Vendors\Tables;

use App\Enums\VendorStatus;
use App\Helpers\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class VendorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')
                    ->searchable()
                    ->sortable()
                    ->label('Display Name')
                    ->summarize([
                        Count::make()->label('Vendors'),
                    ]),
                TextColumn::make('status')
                    ->badge()
                    ->sortable()
                    ->summarize([
                        Summarizer::make()
                            ->label('% Active Vendors')
                            ->using(function (QueryBuilder $query): string {
                                $totalVendors = (clone $query)->count();
                                $activeVendors = (clone $query)->where('status', VendorStatus::Active)->count();

                                if ($totalVendors === 0) {
                                    return 'N/A';
                                }

                                return round(($activeVendors / $totalVendors) * 100, 2).'%';
                            }),
                    ]),
                TextColumn::make('onboarding_completed_at')
                    ->label('Onboarding')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Ready' : 'Incomplete')
                    ->color(fn ($state) => $state ? 'success' : 'warning')
                    ->sortable(),
                TextColumn::make('sales_last_30_days')
                    ->label('Sales Last 30d')
                    ->state(function ($record) {
                        $sales = $record->orders()
                            ->where('created_at', '>=', now()->subDays(30))
                            ->sum('total_cents');

                        return Money::format($sales);
                    })
                    ->summarize([
                        Summarizer::make()
                            ->label('Sales Last 30d (Total)')
                            ->using(function (QueryBuilder $query): string {
                                $vendorIds = (clone $query)->pluck('id');
                                $totalSales = \App\Models\Order::whereIn('vendor_id', $vendorIds)
                                    ->where('created_at', '>=', now()->subDays(30))
                                    ->sum('total_cents');

                                return Money::format($totalSales);
                            }),
                    ]),
                TextColumn::make('last_payout_status')
                    ->label('Last Payout Status')
                    ->badge()
                    ->state(function ($record) {
                        $lastPayout = $record->payouts()->latest()->first();

                        return $lastPayout?->status?->value ?? 'N/A';
                    }),
                TextColumn::make('user.name')
                    ->searchable()
                    ->toggleable()
                    ->label('Owner'),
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
                    ->options(VendorStatus::class),
                TernaryFilter::make('onboarding_completed')
                    ->label('Onboarding Completed')
                    ->placeholder('All Vendors')
                    ->trueLabel('Completed')
                    ->falseLabel('Incomplete')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('onboarding_completed_at'),
                        false: fn (Builder $query) => $query->whereNull('onboarding_completed_at'),
                    ),
                Filter::make('has_sales_past_30_days')
                    ->label('Has Sales Past 30 Days')
                    ->toggle()
                    ->query(function (Builder $query): Builder {
                        return $query->whereHas('orders', function (Builder $query) {
                            $query->where('created_at', '>=', now()->subDays(30));
                        });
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
