<?php

namespace App\Http\Requests\Akademik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KurikulumRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'program_studi_id' => ['required', 'exists:program_studi,id'],
            'kode' => ['required', 'string', 'max:20',
                Rule::unique('kurikulum', 'kode')
                    ->where('program_studi_id', $this->input('program_studi_id'))
                    ->ignore($this->route('kurikulum'))
                    ->withoutTrashed()],
            'nama' => ['required', 'string', 'max:255'],
            'tahun_mulai' => ['required', 'integer', 'min:2000', 'max:2100'],
            'sks_lulus' => ['required', 'integer', 'min:36', 'max:300'],
            'is_aktif' => ['boolean'],
        ];
    }
}
