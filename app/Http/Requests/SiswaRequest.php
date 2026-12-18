<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'nama_orang_tua' => ['required', 'string', 'max:100'],
            'no_telepon' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'tanggal_bergabung' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'before_or_equal' => 'Tanggal bergabung tidak boleh melewati hari ini.',
            'regex' => 'No. telepon hanya boleh berisi angka, spasi, tanda + dan -.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'Nama',
            'nama_orang_tua' => 'Nama orang tua',
            'no_telepon' => 'No. telepon',
            'alamat' => 'Alamat',
            'tanggal_bergabung' => 'Tanggal bergabung',
        ];
    }
}