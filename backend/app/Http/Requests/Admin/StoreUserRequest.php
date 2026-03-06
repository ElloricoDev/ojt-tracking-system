<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
            'send_verification_email' => ['sometimes', 'boolean'],
            'mark_email_verified' => ['sometimes', 'boolean'],
            'student_profile' => ['sometimes', 'array'],
            'student_profile.school' => ['required_with:student_profile', 'string', 'max:255'],
            'student_profile.course' => ['required_with:student_profile', 'string', 'max:255'],
            'student_profile.required_hours' => ['required_with:student_profile', 'numeric', 'min:1'],
            'student_profile.completed_hours' => ['sometimes', 'numeric', 'min:0'],
            'student_profile.internship_status' => ['sometimes', Rule::in(['pending', 'active', 'completed', 'on_hold'])],
            'supervisor_profile' => ['sometimes', 'array'],
            'supervisor_profile.company_id' => ['required_with:supervisor_profile', 'integer', 'exists:companies,id'],
            'supervisor_profile.position' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }
}
