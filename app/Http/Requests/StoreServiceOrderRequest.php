<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\HandoverMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('buat-order-service') ?? false;
    }

    public function rules(): array
    {
        return [
            'device_category_id' => ['required', 'integer', Rule::exists('device_categories', 'id')->where('is_active', true)],
            'device_brand_model' => ['required', 'string', 'max:150'],
            'complaint_description' => ['required', 'string', 'min:10', 'max:2000'],
            'handover_method' => ['required', Rule::enum(HandoverMethod::class)],
            'pickup_address' => ['required', 'string', 'max:500'],
            'pickup_lat' => ['required', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['required', 'numeric', 'between:-180,180'],
            'problem_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
