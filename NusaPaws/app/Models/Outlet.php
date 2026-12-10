<?php

namespace App\Models;

use App\Models\Concerns\HasImageUrl;
use Database\Factories\OutletFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'address', 'operating_hours', 'phone', 'image_path', 'is_active'])]
class Outlet extends Model
{
    /** @use HasFactory<OutletFactory> */
    use HasFactory, HasImageUrl;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the grooming services offered by this outlet.
     */
    public function groomingServices(): HasMany
    {
        return $this->hasMany(GroomingService::class);
    }

    /**
     * Get the grooming bookings at this outlet.
     */
    public function groomingBookings(): HasMany
    {
        return $this->hasMany(GroomingBooking::class);
    }
}
