<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->summarize([
                        Count::make()->label('Products Listed'),
                    ]),
                TextColumn::make('vendor.display_name')
                    ->searchable()
                    ->sortable()
                    ->label('Vendor'),
                TextColumn::make('category.name')
                    ->searchable()
                    ->sortable()
                    ->label('Category'),
                TextColumn::make('price_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Price')
                    ->summarize([
                        Average::make()->money('USD', divideBy: 100),
                        Sum::make()->money('USD', divideBy: 100)->label('Total Value'),
                    ]),
                TextColumn::make('cost_cents')
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->label('Cost')
                    ->toggleable(),
                TextColumn::make('margin')
                    ->label('Gross Margin %')
                    ->state(function ($record) {
                        if ($record->price_cents === 0) {
                            return 'N/A';
                        }

                        return round((($record->price_cents - $record->cost_cents) / $record->price_cents) * 100, 2).'%';
                    })
                    ->summarize([
                        Summarizer::make()
                            ->label('Avg Margin %')
                            ->using(function (QueryBuilder $query): string {
                                $products = $query->where('price_cents', '>', 0)->get();

                                if ($products->count() === 0) {
                                    return 'N/A';
                                }

                                $avgMargin = $products->avg(function ($product) {
                                    return (($product->price_cents - $product->cost_cents) / $product->price_cents) * 100;
                                });

                                return round($avgMargin, 2).'%';
                            }),
                    ]),
                TextColumn::make('stock')
                    ->numeric()
                    ->sortable()
                    ->summarize([
                        Sum::make()->label('Units In Stock'),
                    ]),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active')
                    ->summarize([
                        Summarizer::make()
                            ->label('% Active In Stock')
                            ->using(function (QueryBuilder $query): string {
                                $activeProducts = (clone $query)->where('is_active', true)->count();
                                $activeInStock = (clone $query)->where('is_active', true)->where('stock', '>', 0)->count();

                                if ($activeProducts === 0) {
                                    return 'N/A';
                                }

                                return round(($activeInStock / $activeProducts) * 100, 2).'%';
                            }),
                    ]),
                TextColumn::make('rating')
                    ->numeric(decimalPlaces: 2)
                    ->sortable()
                    ->default('—'),
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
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
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('vendor_id')
                    ->label('Vendor')
                    ->relationship('vendor', 'display_name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label('Active Only')
                    ->placeholder('All Products')
                    ->trueLabel('Active Only')
                    ->falseLabel('Inactive Only'),
                Filter::make('low_stock')
                    ->label('Low Stock (< 10)')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('stock', '<', 10)),
                Filter::make('unrated')
                    ->label('Unrated')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereNull('rating')),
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
