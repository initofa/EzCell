<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyTechnicianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('verifikasi-teknisi') ?? false;
    }

    public function rules(): array
    {
        return [
            'verification_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
