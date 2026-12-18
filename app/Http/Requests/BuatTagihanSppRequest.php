<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class BuatTagihanSppRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'nominal' => ['required', 'integer', 'min:1', 'max:100000000'],
            'jatuh_tempo' => [
                'required', 'date',
                function (string $atribut, mixed $nilai, Closure $gagal) {
                    $periode = $this->input('periode');

                    if (is_string($periode) && preg_match('/^\d{4}-\d{2}$/', $periode)
                        && is_string($nilai) && $nilai < $periode.'-01') {
                        $gagal('Jatuh tempo tidak boleh sebelum bulan periode tagihan.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'regex' => ':attribute tidak valid.',
            'integer' => ':attribute harus berupa angka bulat (rupiah).',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
            'date' => ':attribute harus berupa tanggal yang valid.',
        ];
    }

    public function attributes(): array
    {
        return ['periode' => 'Periode', 'nominal' => 'Nominal SPP', 'jatuh_tempo' => 'Jatuh tempo'];
    }
}