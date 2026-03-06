<?php

namespace App\Http\Requests\Dtr;

use Illuminate\Foundation\Http\FormRequest;

class RejectDtrRequest extends FormRequest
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
            'dtr_log_id' => ['required', 'integer', 'exists:dtr_logs,id'],
            'remarks' => ['required', 'string', 'max:1000'],
        ];
    }
}
