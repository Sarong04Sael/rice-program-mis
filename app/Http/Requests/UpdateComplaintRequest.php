<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        // Complaints recorded before the four-category form may hold a legacy
        // value (e.g. "Low Yield"). Allow it to be preserved unchanged while
        // still permitting every current option.
        $allowed = \App\Models\Complaint::CATEGORIES;
        $current = optional($this->route('complaint'))->category;

        // "Other"/"Others" both map to the "Others" option, so only genuinely
        // legacy values (e.g. "Low Yield") need to stay permitted verbatim.
        if ($current
            && ! in_array($current, $allowed, true)
            && ! \App\Models\Complaint::isOtherCategory($current)) {
            $allowed[] = $current;
        }

        return [
            'farmer_id' => ['nullable', 'exists:farmers,id'],
            'complainant_name' => ['nullable', 'string', 'max:150'],
            'complainant_rsbsa_number' => ['nullable', 'string', 'max:50'],
            'barangay_id' => ['nullable', 'exists:barangays,id'],
            'contact_number' => ['nullable', 'string', 'max:20'],
            'category' => ['required', 'in:'.implode(',', $allowed)],
            'category_other' => ['nullable', 'string', 'max:150', 'required_if:category,Others'],
            'description' => ['required', 'string', 'max:5000'],
            'remarks' => ['nullable', 'string', 'max:5000'],
            'reported_at' => ['required', 'date', 'before_or_equal:now'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'Please select a complaint category.',
            'category.in' => 'Select a valid complaint category.',
            'category_other.required_if' => 'Please specify the category when "Others" is selected.',
            'description.required' => 'A complaint description is required.',
            'reported_at.required' => 'The date and time reported is required.',
            'reported_at.before_or_equal' => 'The reported date/time cannot be in the future.',
        ];
    }

    public function attributes(): array
    {
        return [
            'category_other' => 'specified category',
        ];
    }
}
