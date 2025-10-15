<?php

namespace App\Filament\Resources\Tickets\Tables;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class TicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('Ticket ID')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('priority')
                    ->badge()
                    ->sortable()
                    ->color(fn ($state) => match ($state) {
                        TicketPriority::Urgent => 'danger',
                        TicketPriority::High => 'warning',
                        TicketPriority::Normal => 'info',
                        TicketPriority::Low => 'gray',
                    })
                    ->summarize([
                        Count::make()->label('Tickets'),
                        Count::make()
                            ->label('Urgent')
                            ->query(fn (QueryBuilder $query) => $query->where('priority', TicketPriority::Urgent)),
                        Count::make()
                            ->label('High')
                            ->query(fn (QueryBuilder $query) => $query->where('priority', TicketPriority::High)),
                        Count::make()
                            ->label('Normal')
                            ->query(fn (QueryBuilder $query) => $query->where('priority', TicketPriority::Normal)),
                        Count::make()
                            ->label('Low')
                            ->query(fn (QueryBuilder $query) => $query->where('priority', TicketPriority::Low)),
                    ]),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('opened_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Opened'),
                TextColumn::make('first_response_at')
                    ->dateTime()
                    ->sortable()
                    ->label('First Response')
                    ->toggleable(),
                TextColumn::make('resolved_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Resolved')
                    ->toggleable(),
                TextColumn::make('first_response_mins')
                    ->label('First Response (mins)')
                    ->state(fn ($record) => $record->first_response_mins ?? '—')
                    ->summarize([
                        Summarizer::make()
                            ->label('Avg First Response (mins)')
                            ->using(function (QueryBuilder $query) {
                                $result = (clone $query)
                                    ->whereNotNull('first_response_at')
                                    ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, opened_at, first_response_at)) as avg_mins')
                                    ->first();

                                if (! $result || $result->avg_mins === null) {
                                    return 'N/A';
                                }

                                return round($result->avg_mins, 2).' mins';
                            }),
                        Summarizer::make()
                            ->label('First Response SLA %')
                            ->using(function (QueryBuilder $query): string {
                                $total = (clone $query)->whereNotNull('first_response_at')->count();

                                if ($total === 0) {
                                    return 'N/A';
                                }

                                $withinSla = (clone $query)
                                    ->whereNotNull('first_response_at')
                                    ->whereRaw('TIMESTAMPDIFF(MINUTE, opened_at, first_response_at) <= 60')
                                    ->count();

                                $percentage = ($withinSla / $total) * 100;

                                return round($percentage, 2).'%';
                            }),
                    ]),
                TextColumn::make('resolution_hours')
                    ->label('Resolution (hours)')
                    ->state(fn ($record) => $record->resolution_hours ?? '—')
                    ->summarize([
                        Summarizer::make()
                            ->label('Avg Resolution (hrs)')
                            ->using(function (QueryBuilder $query) {
                                $result = (clone $query)
                                    ->whereNotNull('resolved_at')
                                    ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, opened_at, resolved_at)) as avg_hours')
                                    ->first();

                                if (! $result || $result->avg_hours === null) {
                                    return 'N/A';
                                }

                                return round($result->avg_hours, 2).' hrs';
                            }),
                        Summarizer::make()
                            ->label('Resolution SLA %')
                            ->using(function (QueryBuilder $query): string {
                                $total = (clone $query)->whereNotNull('resolved_at')->count();

                                if ($total === 0) {
                                    return 'N/A';
                                }

                                $withinSla = (clone $query)
                                    ->whereNotNull('resolved_at')
                                    ->whereRaw('TIMESTAMPDIFF(HOUR, opened_at, resolved_at) <= 72')
                                    ->count();

                                $percentage = ($withinSla / $total) * 100;

                                return round($percentage, 2).'%';
                            }),
                    ]),
                TextColumn::make('vendor.display_name')
                    ->label('Vendor')
                    ->toggleable(),
                TextColumn::make('order_id')
                    ->label('Order ID')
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
                SelectFilter::make('priority')
                    ->options(TicketPriority::class),
                SelectFilter::make('status')
                    ->options(TicketStatus::class),
                Filter::make('breached_sla')
                    ->label('Breached SLA')
                    ->toggle()
                    ->query(function (Builder $query): Builder {
                        return $query->where(function (Builder $query) {
                            $query->whereNotNull('first_response_at')
                                ->whereRaw('TIMESTAMPDIFF(MINUTE, opened_at, first_response_at) > 60');
                        })->orWhere(function (Builder $query) {
                            $query->whereNotNull('resolved_at')
                                ->whereRaw('TIMESTAMPDIFF(HOUR, opened_at, resolved_at) > 72');
                        });
                    }),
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
            ->defaultSort('opened_at', 'desc');
    }
}
