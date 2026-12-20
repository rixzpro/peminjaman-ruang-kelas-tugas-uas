<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'capacity', 'floor', 'kind', 'facilities', 'is_active'])]
class Room extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'capacity' => 'integer',
            'floor' => 'integer',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(CourseSchedule::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function blackouts(): HasMany
    {
        return $this->hasMany(RoomBlackout::class);
    }

    public function label(): string
    {
        return $this->code.' '.$this->name;
    }
}