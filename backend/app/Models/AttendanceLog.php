<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'intern_id',
        'log_time',
        'log_type',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'log_time' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function intern(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'intern_id');
    }
}

