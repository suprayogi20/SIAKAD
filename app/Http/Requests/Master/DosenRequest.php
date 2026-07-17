<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DosenRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nidn' => ['nullable', 'digits:10',
                Rule::unique('dosen', 'nidn')->ignore($this->route('dosen'))->withoutTrashed()],
            'nidk' => ['nullable', 'digits:10',
                Rule::unique('dosen', 'nidk')->ignore($this->route('dosen'))->withoutTrashed()],
            'nuptk' => ['nullable', 'string', 'max:16'],
            'nip' => ['nullable', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:255'],
            'gelar_depan' => ['nullable', 'string', 'max:30'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'program_studi_id' => ['nullable', 'exists:program_studi,id'],
            'status_kepegawaian' => ['required', Rule::in(['tetap', 'tidak_tetap', 'kontrak'])],
            'jabatan_fungsional' => ['nullable', 'string', 'max:50'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:10'],
            'email' => ['nullable', 'email', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'is_aktif' => ['boolean'],
        ];
    }
}
