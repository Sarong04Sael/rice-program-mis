<?php

namespace App\Http\Requests;

use App\Support\ComplaintStatus;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Non-terminal status changes (Pending / Under Verification / Under
 * Investigation). Marking a case Resolved, Referred or Closed goes through the
 * dedicated resolution endpoint, which requires the corresponding details.
 */
class UpdateComplaintStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:Pending,Under Verification,Under Investigation'],
            'remarks' => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Please select the new case status.',
            'remarks.required' => 'A remark explaining the status change is required.',
        ];
    }
}
