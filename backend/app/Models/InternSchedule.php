<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternSchedule extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'intern_id',
        'start_am',
        'end_am',
        'start_pm',
        'end_pm',
    ];

    public function intern(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'intern_id');
    }
}

