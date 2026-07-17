<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FakultasRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:10',
                Rule::unique('fakultas', 'kode')->ignore($this->route('fakultas'))->withoutTrashed()],
            'nama' => ['required', 'string', 'max:255'],
            'nama_en' => ['nullable', 'string', 'max:255'],
            'is_aktif' => ['boolean'],
        ];
    }
}
