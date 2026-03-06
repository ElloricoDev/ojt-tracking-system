<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Student */
class StudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school' => $this->school,
            'course' => $this->course,
            'required_hours' => (float) $this->required_hours,
            'completed_hours' => (float) $this->completed_hours,
            'remaining_hours' => max(0, round((float) $this->required_hours - (float) $this->completed_hours, 2)),
            'internship_status' => $this->internship_status,
            'user' => new UserResource($this->whenLoaded('user')),
            'active_assignment' => $this->whenLoaded('activeAssignment', function () {
                return [
                    'id' => $this->activeAssignment?->id,
                    'company' => $this->activeAssignment?->company?->company_name,
                    'supervisor' => $this->activeAssignment?->supervisor?->user?->name,
                    'start_date' => $this->activeAssignment?->start_date,
                    'end_date' => $this->activeAssignment?->end_date,
                ];
            }),
        ];
    }
}
