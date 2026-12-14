<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEstimationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('input-diagnosis-biaya') ?? false;
    }

    public function rules(): array
    {
        return [
            'diagnosis_note' => ['required', 'string', 'min:10', 'max:3000'],
            // Integer Rupiah: tanpa desimal
            'service_fee' => ['required', 'integer', 'min:0', 'max:50000000'],
            'sparepart_fee' => ['required', 'integer', 'min:0', 'max:50000000'],
        ];
    }
}
