<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RuangRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'gedung_id' => ['required', 'exists:gedung,id'],
            'kode' => ['required', 'string', 'max:20',
                Rule::unique('ruang', 'kode')->ignore($this->route('ruang'))],
            'nama' => ['required', 'string', 'max:255'],
            'kapasitas' => ['required', 'integer', 'min:0', 'max:1000'],
            'jenis' => ['required', Rule::in(['kelas', 'laboratorium', 'aula', 'lainnya'])],
            'is_aktif' => ['boolean'],
        ];
    }
}
