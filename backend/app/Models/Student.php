<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'school',
        'course',
        'required_hours',
        'completed_hours',
        'internship_status',
    ];

    protected function casts(): array
    {
        return [
            'required_hours' => 'decimal:2',
            'completed_hours' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(OjtAssignment::class);
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(OjtAssignment::class)->where('status', 'active');
    }

    public function dtrLogs(): HasMany
    {
        return $this->hasMany(DtrLog::class);
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(DailyReport::class);
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class, 'intern_id');
    }

    public function dtrRecords(): HasMany
    {
        return $this->hasMany(DtrRecord::class, 'intern_id');
    }

    public function internSchedule(): HasOne
    {
        return $this->hasOne(InternSchedule::class, 'intern_id');
    }
}
