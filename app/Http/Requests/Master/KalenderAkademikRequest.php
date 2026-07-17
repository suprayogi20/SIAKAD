<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KalenderAkademikRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'periode_id' => ['required', 'exists:periode,id'],
            'kegiatan' => ['required', Rule::in([
                'herregistrasi', 'krs', 'perubahan_krs', 'perkuliahan',
                'uts', 'uas', 'input_nilai', 'yudisium', 'wisuda', 'libur', 'lainnya',
            ])],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'mulai' => ['required', 'date'],
            'selesai' => ['required', 'date', 'after_or_equal:mulai'],
        ];
    }
}
