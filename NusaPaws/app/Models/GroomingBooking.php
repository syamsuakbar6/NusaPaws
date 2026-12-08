<?php

namespace App\Models;

use App\Enums\GroomingStatus;
use Database\Factories\GroomingBookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[Fillable([
    'booking_code',
    'user_id',
    'pet_id',
    'outlet_id',
    'grooming_service_id',
    'service_name',
    'total_amount',
    'scheduled_date',
    'scheduled_time',
    'notes',
    'status',
    'paid_at',
    'completed_at',
])]
class GroomingBooking extends Model
{
    /** @use HasFactory<GroomingBookingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'scheduled_date' => 'date',
            'status' => GroomingStatus::class,
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Get the customer who placed the booking.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the pet scheduled for grooming.
     */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * Get the outlet for the booking.
     */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /**
     * Get the grooming service for the booking, including soft-deleted services.
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(GroomingService::class, 'grooming_service_id')->withTrashed();
    }

    /**
     * Get the payment for this grooming booking.
     */
    public function payment(): MorphOne
    {
        return $this->morphOne(Payment::class, 'payable');
    }

    /**
     * Get the review written for this grooming booking.
     */
    public function review(): MorphOne
    {
        return $this->morphOne(Review::class, 'source');
    }

    /**
     * Determine whether the customer can submit a review for this booking.
     */
    public function canBeReviewed(): bool
    {
        return $this->status->canBeReviewed() && $this->review === null;
    }

    /**
     * Determine whether a receipt can be printed for this booking.
     */
    public function canPrintReceipt(): bool
    {
        return $this->status->canPrintReceipt();
    }
}
