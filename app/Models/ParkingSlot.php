<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'area', 'price_per_hour', 'is_active'])]
class ParkingSlot extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'price_per_hour' => 'integer',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
