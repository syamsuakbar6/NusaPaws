<?php

namespace App\Models;

use Database\Factories\PetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'name', 'species', 'breed', 'age_months', 'notes'])]
class Pet extends Model
{
    /** @use HasFactory<PetFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'age_months' => 'integer',
        ];
    }

    /**
     * Get the owner of the pet.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the daily notes for the pet.
     */
    public function dailyNotes(): HasMany
    {
        return $this->hasMany(PetDailyNote::class);
    }

    /**
     * Get the grooming bookings for the pet.
     */
    public function groomingBookings(): HasMany
    {
        return $this->hasMany(GroomingBooking::class);
    }
}
