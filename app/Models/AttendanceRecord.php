<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class AttendanceRecord extends Model
{
    use Auditable;

    public const STATUSES = ['PRESENT', 'ABSENT', 'LEAVE', 'HOLIDAY', 'REST DAY'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'regular_hours' => 'decimal:2',
            'overtime_hours' => 'decimal:2',
            'clock_in_face_distance' => 'decimal:4',
            'clock_in_latitude' => 'decimal:7',
            'clock_in_longitude' => 'decimal:7',
            'clock_in_accuracy_meters' => 'decimal:2',
            'clock_in_distance_meters' => 'decimal:2',
            'clock_out_face_distance' => 'decimal:4',
            'clock_out_latitude' => 'decimal:7',
            'clock_out_longitude' => 'decimal:7',
            'clock_out_accuracy_meters' => 'decimal:2',
            'clock_out_distance_meters' => 'decimal:2',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
