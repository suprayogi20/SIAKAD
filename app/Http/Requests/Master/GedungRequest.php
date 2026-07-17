<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GedungRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:10',
                Rule::unique('gedung', 'kode')->ignore($this->route('gedung'))],
            'nama' => ['required', 'string', 'max:255'],
            'lokasi' => ['nullable', 'string', 'max:255'],
        ];
    }
}
