<?php

namespace App\Http\Requests;

use App\Enums\JenisKegiatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KegiatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $jenis = JenisKegiatan::dariSlug($this->segment(1));
        $kegiatan = $this->route('kegiatan'); // null saat tambah, model saat ubah
        $periode = is_string($this->input('periode')) ? $this->input('periode') : '';

        return [
            'nama' => [
                'required', 'string', 'max:150',
                Rule::unique('kegiatan', 'nama')
                    ->where('jenis', $jenis->value)
                    ->where('periode', $periode)
                    ->ignore($kegiatan?->id),
            ],
            'periode' => ['required', 'string', 'max:50'],
            'biaya' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute terlalu panjang atau terlalu besar.',
            'integer' => ':attribute harus berupa angka bulat (rupiah).',
            'min' => ':attribute harus lebih dari nol.',
            'nama.unique' => 'Kegiatan dengan nama dan periode yang sama sudah ada.',
        ];
    }

    public function attributes(): array
    {
        return ['nama' => 'Nama kegiatan', 'periode' => 'Periode', 'biaya' => 'Biaya'];
    }
}