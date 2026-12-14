<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\DeviceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeviceCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kelola-master-data') ?? false;
    }

    public function rules(): array
    {
        return [
            'device_type' => ['required', Rule::enum(DeviceType::class)],
            'damage_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'estimated_base_price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
