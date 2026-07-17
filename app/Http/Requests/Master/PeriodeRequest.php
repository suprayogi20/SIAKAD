<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeriodeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'size:5', 'regex:/^\d{4}[123]$/',
                Rule::unique('periode', 'kode')->ignore($this->route('periode'))],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(['ganjil', 'genap', 'antara'])],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.regex' => 'Kode periode harus format PDDIKTI: 4 digit tahun + 1/2/3 (mis. 20261).',
            'tahun_ajaran.regex' => 'Tahun ajaran harus format 2026/2027.',
        ];
    }
}
