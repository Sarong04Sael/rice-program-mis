<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreComplaintUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:finding,remark,action'],
            'notes' => ['required', 'string', 'max:5000'],
            'occurred_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Select the type of update.',
            'notes.required' => 'Enter the details of this update.',
            'occurred_at.before_or_equal' => 'The update date cannot be in the future.',
        ];
    }
}
