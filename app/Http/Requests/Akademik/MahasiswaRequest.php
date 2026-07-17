<?php

namespace App\Http\Requests\Akademik;

use App\Models\Kurikulum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MahasiswaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nim' => ['required', 'string', 'max:20',
                Rule::unique('mahasiswa', 'nim')->ignore($this->route('mahasiswa'))->withoutTrashed()],
            'nama' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'digits:16'],
            'nisn' => ['nullable', 'string', 'max:10'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'agama' => ['nullable', 'string', 'max:20'],
            'nama_ibu' => ['required', 'string', 'max:255'],
            'nama_ayah' => ['nullable', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kota_kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:5'],
            'email' => ['nullable', 'email', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'asal_sekolah' => ['nullable', 'string', 'max:255'],
            'program_studi_id' => ['required', 'exists:program_studi,id'],
            'kurikulum_id' => ['required', 'exists:kurikulum,id'],
            'dosen_pa_id' => ['nullable', 'exists:dosen,id'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'jalur_masuk' => ['nullable', 'string', 'max:50'],
            'jenis_pendaftaran' => ['required', Rule::in(['baru', 'pindahan', 'alih_jenjang', 'rpl'])],
            'tanggal_masuk' => ['required', 'date'],
            'sks_diakui' => ['nullable', 'integer', 'min:0', 'max:200'],
            'pt_asal' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $kurikulum = Kurikulum::find($this->input('kurikulum_id'));

            if ($kurikulum && (int) $kurikulum->program_studi_id !== (int) $this->input('program_studi_id')) {
                $validator->errors()->add('kurikulum_id', 'Kurikulum yang dipilih bukan milik program studi tersebut.');
            }
        });
    }
}
