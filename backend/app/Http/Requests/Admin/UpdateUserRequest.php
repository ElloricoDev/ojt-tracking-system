<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        $userParam = $this->route('user');
        $userId = is_object($userParam) ? $userParam->id : (int) $userParam;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['sometimes', 'integer', 'exists:roles,id'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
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
        if (! $this->has('email')) {
            return;
        }

        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }
}
