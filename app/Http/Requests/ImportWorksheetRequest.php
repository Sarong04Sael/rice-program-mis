<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportWorksheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'spreadsheet' => [
                'required',
                'file',
                'mimes:csv,txt,xlsx',
                'max:20480',
            ],
        ];
    }
}
