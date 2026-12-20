<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['room_id', 'course_code', 'course_name', 'lecturer', 'day_of_week',
    'start_time', 'end_time', 'semester', 'source'])]
class CourseSchedule extends Model
{
    protected function casts(): array
    {
        return ['day_of_week' => 'integer'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}