<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'report_date',
        'description',
        'tasks_completed',
        'attachments',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'attachments' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
