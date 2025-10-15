<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'vendor_id',
        'priority',
        'status',
        'opened_at',
        'first_response_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'opened_at' => 'datetime',
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    protected function firstResponseMins(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->first_response_at && $this->opened_at
                ? $this->opened_at->diffInMinutes($this->first_response_at)
                : null,
        );
    }

    protected function resolutionHours(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->resolved_at && $this->opened_at
                ? $this->opened_at->diffInHours($this->resolved_at)
                : null,
        );
    }
}
