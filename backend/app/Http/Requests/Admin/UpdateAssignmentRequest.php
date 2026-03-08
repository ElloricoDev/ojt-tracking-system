<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['sometimes', 'integer', 'exists:students,id'],
            'supervisor_id' => ['sometimes', 'integer', 'exists:supervisors,id'],
            'company_id' => ['sometimes', 'nullable', 'integer', 'exists:companies,id'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['nullable', 'date'],
            'status' => ['sometimes', 'in:active,completed,cancelled'],
        ];
    }
}
