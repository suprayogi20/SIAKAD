<?php

namespace App\Http\Requests\Akademik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RpsPertemuanRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'pertemuan_ke' => ['required', 'integer', 'min:1', 'max:16',
                Rule::unique('rps_pertemuan', 'pertemuan_ke')
                    ->where('mata_kuliah_id', $this->route('mata_kuliah')?->id)
                    ->ignore($this->route('rps'))],
            'cpmk_id' => ['nullable', 'exists:cpmk,id'],
            'bahan_kajian' => ['required', 'string', 'max:2000'],
            'metode_pembelajaran' => ['nullable', 'string', 'max:150'],
            'pengalaman_belajar' => ['nullable', 'string', 'max:2000'],
            'indikator_penilaian' => ['nullable', 'string', 'max:2000'],
            'bobot_penilaian' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'referensi' => ['nullable', 'string', 'max:255'],
        ];
    }
}
