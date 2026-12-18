<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetoranTabunganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'nominal' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'before_or_equal' => 'Tanggal setoran tidak boleh melewati hari ini.',
            'integer' => ':attribute harus berupa angka bulat (rupiah).',
            'min' => ':attribute harus lebih dari nol.',
            'max' => ':attribute terlalu besar.',
        ];
    }

    public function attributes(): array
    {
        return ['tanggal' => 'Tanggal', 'nominal' => 'Nominal setoran', 'keterangan' => 'Keterangan'];
    }
}