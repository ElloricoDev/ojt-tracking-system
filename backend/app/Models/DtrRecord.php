<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DtrRecord extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'intern_id',
        'date',
        'am_in',
        'am_out',
        'pm_in',
        'pm_out',
        'total_hours',
        'overtime_hours',
        'remarks',
        'status',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_hours' => 'decimal:2',
            'overtime_hours' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function intern(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'intern_id');
    }
}

