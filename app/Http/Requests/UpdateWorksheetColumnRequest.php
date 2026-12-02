<?php

namespace App\Http\Requests;

use App\Models\WorksheetColumn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorksheetColumnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $column = $this->route('column');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('worksheet_columns', 'name')
                    ->where(fn ($query) => $query->where('worksheet_id', $column?->worksheet_id))
                    ->ignore($column?->id),
            ],
            'type' => ['sometimes', Rule::in(WorksheetColumn::TYPES)],
        ];
    }
}
