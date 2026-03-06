<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'email_verified_at' => $this->email_verified_at,
            'role' => $this->whenLoaded('role', fn () => [
                'id' => $this->role?->id,
                'name' => $this->role?->name,
            ]),
            'student' => $this->whenLoaded('student', fn () => $this->student ? [
                'id' => $this->student->id,
                'school' => $this->student->school,
                'course' => $this->student->course,
                'required_hours' => (float) $this->student->required_hours,
                'completed_hours' => (float) $this->student->completed_hours,
                'internship_status' => $this->student->internship_status,
            ] : null),
            'supervisor' => $this->whenLoaded('supervisor', fn () => $this->supervisor ? [
                'id' => $this->supervisor->id,
                'company_id' => $this->supervisor->company_id,
                'company_name' => $this->supervisor->company?->company_name,
                'position' => $this->supervisor->position,
            ] : null),
        ];
    }
}
