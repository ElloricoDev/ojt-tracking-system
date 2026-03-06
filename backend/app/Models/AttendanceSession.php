<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'dtr_log_id',
        'date',
        'session_token',
        'geofence_valid',
        'anomaly_detected',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'geofence_valid' => 'boolean',
            'anomaly_detected' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function dtrLog(): BelongsTo
    {
        return $this->belongsTo(DtrLog::class);
    }
}
