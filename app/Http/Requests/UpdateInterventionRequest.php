<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInterventionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $category = $this->input('type');

        return [
            'farmer_id' => ['nullable', 'exists:farmers,id'],
            'agency_id' => ['required', 'exists:agencies,id'],
            'type' => ['required', 'in:Seeds,Fertilizer,Machinery,Training'],
            'intervention_item' => [
                'required',
                'string',
                'max:255',
                Rule::exists('intervention_items', 'name')->where(function ($q) use ($category) {
                    $q->where('category', $category)->where('is_active', true);
                }),
            ],
            'funding_source' => ['required', 'in:National,Provincial,Local'],
            'description' => ['nullable', 'string', 'max:255'],
            'distribution_date' => ['required', 'date'],
            'season' => ['nullable', 'string', 'max:50'],
            'cropping_season' => ['required', 'in:Dry Season,Wet Season,All Seasons'],
            'cropping_year' => ['required', 'integer', 'digits:4', 'min:1900', 'max:2100'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'farmer_id.required' => 'Please select a farmer.',
            'agency_id.required' => 'Please select an agency.',
            'type.required' => 'Please select intervention type.',
            'intervention_item.required' => 'Please select an intervention item.',
            'intervention_item.exists' => 'The selected intervention item is invalid for the chosen type.',
            'funding_source.required' => 'Please select a funding source.',
            'distribution_date.required' => 'Distribution date is required.',
            'cropping_season.required' => 'Please select a cropping season.',
            'cropping_season.in' => 'Cropping season must be Dry Season, Wet Season, or All Seasons.',
            'cropping_year.required' => 'Cropping year is required.',
            'cropping_year.integer' => 'Cropping year must be a valid year.',
            'cropping_year.digits' => 'Cropping year must be 4 digits.',
        ];
    }
}
