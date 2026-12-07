<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;

class EdomPertanyaanRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'teks' => ['required', 'string', 'max:1000'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:100'],
            'is_aktif' => ['boolean'],
        ];
    }
}
