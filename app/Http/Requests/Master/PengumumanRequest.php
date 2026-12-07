<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengumumanRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string', 'max:5000'],
            'target_role' => ['nullable', Rule::in(['mahasiswa', 'dosen', 'kaprodi', 'dekan'])],
            'program_studi_id' => ['nullable', 'exists:program_studi,id'],
            'berlaku_sampai' => ['nullable', 'date'],
            'is_aktif' => ['boolean'],
        ];
    }
}
