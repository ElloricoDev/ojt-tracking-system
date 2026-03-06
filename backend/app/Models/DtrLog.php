<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class DtrLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'date',
        'time_in',
        'time_out',
        'total_hours',
        'location_lat',
        'location_lng',
        'remarks',
        'status',
        'is_late',
        'approved_by',
        'approved_at',
        'rejection_remarks',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'time_in' => 'datetime',
            'time_out' => 'datetime',
            'approved_at' => 'datetime',
            'is_late' => 'boolean',
            'total_hours' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Supervisor::class, 'approved_by');
    }

    public function getDurationInMinutesAttribute(): int
    {
        if (! $this->time_out instanceof Carbon || ! $this->time_in instanceof Carbon) {
            return 0;
        }

        return max(0, $this->time_in->diffInMinutes($this->time_out, false));
    }
}
