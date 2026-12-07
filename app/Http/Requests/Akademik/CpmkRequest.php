<?php

namespace App\Http\Requests\Akademik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CpmkRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:10',
                Rule::unique('cpmk', 'kode')
                    ->where('mata_kuliah_id', $this->route('mata_kuliah')?->id)
                    ->ignore($this->route('cpmk'))],
            'deskripsi' => ['required', 'string', 'max:2000'],
        ];
    }
}
