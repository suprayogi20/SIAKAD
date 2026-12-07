<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MbkmKegiatanRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in([
                'pertukaran_pelajar', 'magang', 'asistensi_mengajar', 'penelitian',
                'proyek_kemanusiaan', 'wirausaha', 'studi_independen', 'membangun_desa', 'lainnya',
            ])],
            'judul' => ['required', 'string', 'max:255'],
            'mitra' => ['required', 'string', 'max:255'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'dosen_pembimbing_id' => ['nullable', 'exists:dosen,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'sks_diajukan' => ['required', 'integer', 'min:1', 'max:24'],
        ];
    }
}
