<?php

namespace App\Http\Requests;

use App\Models\WorksheetColumn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorksheetColumnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $worksheetId = $this->route('worksheet')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('worksheet_columns', 'name')
                    ->where(fn ($query) => $query->where('worksheet_id', $worksheetId)),
            ],
            'type' => ['required', Rule::in(WorksheetColumn::TYPES)],
        ];
    }
}
