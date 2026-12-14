<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterTechnicianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $doc = ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:1200'];

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'workshop_name' => ['required', 'string', 'max:150'],
            'workshop_address' => ['required', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'doc_ktp' => $doc,
            'doc_sertifikat' => $doc,
            'doc_foto_workshop' => $doc,
            'pdp_consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, + atau -, 8 sampai 20 karakter.',
            'pdp_consent.accepted' => 'Anda wajib menyetujui pemrosesan data pribadi sesuai UU PDP.',
        ];
    }
}
