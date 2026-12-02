<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ResolveComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:Resolved,Referred,Closed'],
            'resolution' => ['nullable', 'string', 'max:5000'],
            'resolution_date' => ['nullable', 'date', 'before_or_equal:today'],
            'resolution_remarks' => ['nullable', 'string', 'max:5000'],
            'referral_destination' => ['nullable', 'string', 'max:150'],
            'referral_reason' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Requirement: resolution/referral details must be present before a case
     * can be marked Resolved, Referred or Closed.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $status = (string) $this->input('status');

            if (in_array($status, ['Resolved', 'Referred'], true)
                && trim((string) $this->input('resolution')) === '') {
                $validator->errors()->add(
                    'resolution',
                    'Investigation findings / resolution details are required.'
                );
            }

            if ($status === 'Resolved' && ! $this->filled('resolution_date')) {
                $validator->errors()->add(
                    'resolution_date',
                    'A resolution date is required when marking a case Resolved.'
                );
            }

            if ($status === 'Referred') {
                if (trim((string) $this->input('referral_destination')) === '') {
                    $validator->errors()->add(
                        'referral_destination',
                        'A referral destination is required for referred cases.'
                    );
                }
                if (trim((string) $this->input('referral_reason')) === '') {
                    $validator->errors()->add(
                        'referral_reason',
                        'A referral reason is required for referred cases.'
                    );
                }
            }
        });
    }
}
