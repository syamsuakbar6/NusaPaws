<?php

namespace App\Models;

use App\Models\Concerns\HasImageUrl;
use Database\Factories\GroomingServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'outlet_id',
    'name',
    'slug',
    'description',
    'price',
    'duration_minutes',
    'image_path',
    'is_active',
])]
class GroomingService extends Model
{
    /** @use HasFactory<GroomingServiceFactory> */
    use HasFactory, HasImageUrl, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the outlet that provides this grooming service.
     */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /**
     * Get the bookings for this grooming service.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(GroomingBooking::class);
    }

    /**
     * Get the reviews for this grooming service.
     */
    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }
}
