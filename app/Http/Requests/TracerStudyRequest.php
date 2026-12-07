<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TracerStudyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tahun_survei' => ['required', 'integer', 'min:2000', 'max:'.(now()->year)],
            'status_kerja' => ['required', Rule::in([
                'bekerja_penuh_waktu', 'bekerja_paruh_waktu', 'wiraswasta',
                'melanjutkan_studi', 'belum_bekerja_mencari', 'belum_bekerja_tidak_mencari',
            ])],
            'nama_instansi' => ['nullable', 'string', 'max:255'],
            'bidang_instansi' => ['nullable', 'string', 'max:255'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'kesesuaian_bidang' => ['nullable', Rule::in([
                'sangat_sesuai', 'sesuai', 'cukup_sesuai', 'kurang_sesuai', 'tidak_sesuai',
            ])],
            'waktu_tunggu_bulan' => ['nullable', 'integer', 'min:0', 'max:120'],
            'gaji_pertama' => ['nullable', 'integer', 'min:0'],
            'tanggal_mulai_kerja' => ['nullable', 'date'],
            'email_kontak' => ['nullable', 'email', 'max:255'],
            'hp_kontak' => ['nullable', 'string', 'max:20'],
            'saran_almamater' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
