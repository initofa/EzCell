<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadQcRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update-progres-qc') ?? false;
    }

    public function rules(): array
    {
        return [
            'qc_photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
