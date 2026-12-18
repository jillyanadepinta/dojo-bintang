<?php

namespace App\Http\Requests;

use App\Enums\JenisKegiatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembayaranKegiatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $jenis = JenisKegiatan::dariSlug($this->segment(1));

        return [
            'siswa_id' => ['required', 'integer', Rule::exists('siswa', 'id')],
            'kegiatan_id' => ['required', 'integer', Rule::exists('kegiatan', 'id')->where('jenis', $jenis->value)],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
            'metode' => ['required', 'in:TRANSFER,TABUNGAN'],
            'referensi_transfer' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'siswa_id.required' => 'Pilih siswa.',
            'kegiatan_id.required' => 'Pilih kegiatan.',
            'required' => ':attribute wajib diisi.',
            'exists' => ':attribute tidak valid.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'before_or_equal' => 'Tanggal bayar tidak boleh melewati hari ini.',
            'in' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'siswa_id' => 'Siswa',
            'kegiatan_id' => 'Kegiatan',
            'tanggal_bayar' => 'Tanggal bayar',
            'metode' => 'Metode',
            'referensi_transfer' => 'Referensi transfer',
            'catatan' => 'Catatan',
        ];
    }
}