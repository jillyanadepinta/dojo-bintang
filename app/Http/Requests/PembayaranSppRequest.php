<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PembayaranSppRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tagihan' => ['required', 'array', 'min:1'],
            'tagihan.*' => ['integer', 'distinct'],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
            'metode' => ['required', 'in:TUNAI,TRANSFER'],
            'referensi_transfer' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'tagihan.required' => 'Pilih minimal satu tagihan.',
            'tagihan.min' => 'Pilih minimal satu tagihan.',
            'required' => ':attribute wajib diisi.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'before_or_equal' => 'Tanggal bayar tidak boleh melewati hari ini.',
            'in' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'tanggal_bayar' => 'Tanggal bayar',
            'metode' => 'Metode',
            'referensi_transfer' => 'Referensi transfer',
            'catatan' => 'Catatan',
        ];
    }
}