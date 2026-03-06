<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\DtrLog */
class DtrLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'date' => $this->date?->toDateString(),
            'time_in' => $this->time_in?->toIso8601String(),
            'time_out' => $this->time_out?->toIso8601String(),
            'total_hours' => (float) $this->total_hours,
            'location_lat' => $this->location_lat,
            'location_lng' => $this->location_lng,
            'remarks' => $this->remarks,
            'status' => $this->status,
            'is_late' => $this->is_late,
            'rejection_remarks' => $this->rejection_remarks,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'approved_by' => $this->whenLoaded('approver', function () {
                return [
                    'id' => $this->approver?->id,
                    'name' => $this->approver?->user?->name,
                ];
            }),
            'student' => $this->whenLoaded('student', function () {
                return [
                    'id' => $this->student?->id,
                    'name' => $this->student?->user?->name,
                ];
            }),
        ];
    }
}
