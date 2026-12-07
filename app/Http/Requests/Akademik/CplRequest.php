<?php

namespace App\Http\Requests\Akademik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CplRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'kurikulum_id' => ['required', 'exists:kurikulum,id'],
            'kode' => ['required', 'string', 'max:10',
                Rule::unique('cpl', 'kode')
                    ->where('kurikulum_id', $this->input('kurikulum_id'))
                    ->ignore($this->route('cpl'))],
            'domain' => ['required', Rule::in(['sikap', 'pengetahuan', 'keterampilan_umum', 'keterampilan_khusus'])],
            'deskripsi' => ['required', 'string', 'max:2000'],
        ];
    }
}
