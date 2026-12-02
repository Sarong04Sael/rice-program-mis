<?php

namespace App\Http\Requests;

use App\Support\ComplaintStatus;
use Illuminate\Foundation\Http\FormRequest;

class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'farmer_id' => ['nullable', 'exists:farmers,id'],
            'complainant_name' => ['nullable', 'required_without:farmer_id', 'string', 'max:150'],
            'complainant_rsbsa_number' => ['nullable', 'string', 'max:50'],
            'barangay_id' => ['nullable', 'exists:barangays,id'],
            'contact_number' => ['nullable', 'string', 'max:20'],
            'category' => ['required', 'in:Seeds,Fertilizer,Machinery,Others'],
            'category_other' => ['nullable', 'string', 'max:150', 'required_if:category,Others'],
            'description' => ['required', 'string', 'max:5000'],
            'remarks' => ['nullable', 'string', 'max:5000'],
            'reported_at' => ['required', 'date', 'before_or_equal:now'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            // Only non-terminal statuses may be chosen at registration time.
            'status' => ['required', 'in:Pending,Under Verification,Under Investigation'],
        ];
    }

    public function messages(): array
    {
        return [
            'complainant_name.required_without' => 'Select a registered farmer or enter the complainant details for a manual entry.',
            'category.required' => 'Please select a complaint category.',
            'category.in' => 'Select a valid complaint category.',
            'category_other.required_if' => 'Please specify the category when "Others" is selected.',
            'description.required' => 'A complaint description is required.',
            'reported_at.required' => 'The date and time reported is required.',
            'reported_at.before_or_equal' => 'The reported date/time cannot be in the future.',
            'status.required' => 'Please choose an initial case status.',
        ];
    }

    public function attributes(): array
    {
        return [
            'complainant_name' => 'complainant name',
            'complainant_rsbsa_number' => 'RSBSA number',
            'barangay_id' => 'barangay',
            'contact_number' => 'contact number',
            'category_other' => 'specified category',
            'reported_at' => 'date and time reported',
            'assigned_to' => 'assigned staff',
        ];
    }
}
