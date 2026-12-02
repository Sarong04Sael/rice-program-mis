<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorksheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $worksheet = $this->route('worksheet');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
                Rule::unique('worksheets', 'name')
                    ->where(fn ($query) => $query->where('program_id', $worksheet?->program_id))
                    ->ignore($worksheet?->id),
            ],
            'document_title' => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:150'],
            'municipality' => ['nullable', 'string', 'max:150'],
            'document_date' => ['nullable', 'date'],
            'revision_number' => ['nullable', 'string', 'max:100'],
            'prepared_by' => ['nullable', 'string', 'max:150'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
