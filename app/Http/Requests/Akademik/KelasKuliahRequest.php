<?php

namespace App\Http\Requests\Akademik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KelasKuliahRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'periode_id' => ['required', 'exists:periode,id'],
            'mata_kuliah_id' => ['required', 'exists:mata_kuliah,id'],
            'program_studi_id' => ['required', 'exists:program_studi,id'],
            'nama' => ['required', 'string', 'max:20',
                Rule::unique('kelas_kuliah', 'nama')
                    ->where('periode_id', $this->input('periode_id'))
                    ->where('mata_kuliah_id', $this->input('mata_kuliah_id'))
                    ->ignore($this->route('kelas'))
                    ->withoutTrashed()],
            'kuota' => ['required', 'integer', 'min:1', 'max:500'],
            'jumlah_pertemuan_rencana' => ['nullable', 'integer', 'min:1', 'max:32'],
            'mode_kuliah' => ['required', Rule::in(['offline', 'online', 'campuran'])],
        ];
    }
}
