<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('programs', 'name')->whereNull('deleted_at')->ignore($this->route('program')?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
