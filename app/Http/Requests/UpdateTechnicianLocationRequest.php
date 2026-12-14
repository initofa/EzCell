<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTechnicianLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeknisi() ?? false;
    }

    public function rules(): array
    {
        $doc = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:1200'];

        return [
            'workshop_name' => ['required', 'string', 'max:150'],
            'workshop_address' => ['required', 'string', 'max:500'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'doc_ktp' => $doc,
            'doc_sertifikat' => $doc,
            'doc_foto_workshop' => $doc,
        ];
    }
}
