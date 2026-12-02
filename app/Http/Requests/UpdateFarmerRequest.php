<?php

namespace App\Http\Requests;

use App\Models\Barangay;
use App\Models\Farmer;
use App\Rules\RsbsaNumber;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFarmerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('farmer_address') && ! $this->filled('barangay_id')) {
            $address = $this->input('farmer_address');
            if (is_numeric($address)) {
                $this->merge(['barangay_id' => (int) $address]);
            } elseif (is_string($address)) {
                $barangay = Barangay::where('name', trim($address))->first();
                if ($barangay) {
                    $this->merge(['barangay_id' => $barangay->id]);
                }
            }
        }

        if ($this->filled('farm_address') && ! $this->filled('farm_location')) {
            $this->merge(['farm_location' => $this->input('farm_address')]);
        }
    }

    public function rules(): array
    {
        $farmer = $this->route('farmer');
        $farmerId = $farmer?->id;

        $rsbsaRules = ['nullable', 'string'];

        // Legacy RSBSA numbers (stored before the manual format was introduced)
        // stay valid while other farmer details are edited. The new-format rule
        // is only enforced when the number itself is being changed.
        if (! $this->rsbsaNumberIsUnchanged($farmer)) {
            $rsbsaRules[] = new RsbsaNumber;
        }

        $rsbsaRules[] = 'unique:farmers,rsbsa_number,'.$farmerId;

        return [
            'rsbsa_number' => $rsbsaRules,
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'suffix' => ['nullable', 'string', 'max:10'],
            'sex' => ['nullable', 'in:Male,Female'],
            'birthdate' => ['nullable', 'date', 'before:today'],
            'contact_number' => ['nullable', 'string', 'max:20'],
            'barangay_id' => ['required', 'exists:barangays,id'],
            'farmer_address' => ['nullable'],
            'farm_location' => ['nullable', 'string', 'max:255'],
            'farm_address' => ['nullable', 'string', 'max:255'],
            'farm_area' => ['nullable', 'numeric', 'min:0'],
            'geotag' => ['nullable', 'string', 'max:255'],
            'fca' => ['nullable', 'string', 'max:255'],
            'is_4ps' => ['nullable', 'boolean'],
            'is_ip' => ['nullable', 'boolean'],
            'is_arb' => ['nullable', 'boolean'],
            'is_pwd' => ['nullable', 'boolean'],
            'is_sc' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'barangay_id.required' => 'Please select a farmer address (barangay).',
            'barangay_id.exists' => 'The selected farmer address is invalid.',
            'rsbsa_number.unique' => 'This RSBSA number already exists.',
            'birthdate.before' => 'Birthdate must be in the past.',
        ];
    }

    private function rsbsaNumberIsUnchanged(?Farmer $farmer): bool
    {
        if (! $farmer) {
            return false;
        }

        return (string) $this->input('rsbsa_number') === (string) $farmer->rsbsa_number;
    }
}
