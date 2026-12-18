<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KoreksiTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['alasan' => ['required', 'string', 'max:200']];
    }

    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan koreksi wajib diisi.',
            'alasan.max' => 'Alasan koreksi maksimal 200 karakter.',
        ];
    }
}