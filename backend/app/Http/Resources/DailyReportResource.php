<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin \App\Models\DailyReport */
class DailyReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'report_date' => $this->report_date?->toDateString(),
            'description' => $this->description,
            'tasks_completed' => $this->tasks_completed,
            'attachments' => collect($this->attachments ?? [])->map(fn (string $path) => [
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
            ]),
            'status' => $this->status,
            'student' => $this->whenLoaded('student', function () {
                return [
                    'id' => $this->student?->id,
                    'name' => $this->student?->user?->name,
                ];
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
