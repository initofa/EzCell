<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('tangani-komplain') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['in_review', 'resolved', 'rejected'])],
            'resolution_note' => ['required_unless:status,in_review', 'nullable', 'string', 'max:2000'],
        ];
    }
}
