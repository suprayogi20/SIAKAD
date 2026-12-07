<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramStudiRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'fakultas_id' => ['required', 'exists:fakultas,id'],
            'kode_pddikti' => ['required', 'string', 'max:10',
                Rule::unique('program_studi', 'kode_pddikti')->ignore($this->route('program_studi'))->withoutTrashed()],
            'nama' => ['required', 'string', 'max:255'],
            'nama_en' => ['nullable', 'string', 'max:255'],
            'jenjang' => ['required', Rule::in(['D3', 'D4', 'S1', 'S2', 'S3', 'Profesi', 'Sp-1'])],
            'akreditasi' => ['nullable', 'string', 'max:30'],
            'akreditasi_berlaku_sampai' => ['nullable', 'date'],
            'gelar_lulusan' => ['nullable', 'string', 'max:50'],
            'visi' => ['nullable', 'string', 'max:2000'],
            'is_aktif' => ['boolean'],
        ];
    }
}
