<?php

namespace App\Http\Requests\Akademik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MataKuliahRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing([
            'sks_tatap_muka' => 0,
            'sks_praktikum' => 0,
            'sks_praktik_lapangan' => 0,
            'sks_simulasi' => 0,
        ]);
    }

    public function rules(): array
    {
        return [
            'kurikulum_id' => ['required', 'exists:kurikulum,id'],
            'kode' => ['required', 'string', 'max:20',
                Rule::unique('mata_kuliah', 'kode')
                    ->where('kurikulum_id', $this->input('kurikulum_id'))
                    ->ignore($this->route('mata_kuliah'))
                    ->withoutTrashed()],
            'nama' => ['required', 'string', 'max:255'],
            'nama_en' => ['nullable', 'string', 'max:255'],
            'sks_total' => ['required', 'integer', 'min:1', 'max:24'],
            'sks_tatap_muka' => ['integer', 'min:0', 'max:24'],
            'sks_praktikum' => ['integer', 'min:0', 'max:24'],
            'sks_praktik_lapangan' => ['integer', 'min:0', 'max:24'],
            'sks_simulasi' => ['integer', 'min:0', 'max:24'],
            'semester_paket' => ['nullable', 'integer', 'min:1', 'max:14'],
            'jenis' => ['required', Rule::in(['wajib', 'pilihan', 'wajib_peminatan', 'tugas_akhir'])],
            'metode_penilaian' => ['required', Rule::in(['huruf', 'lulus_gagal'])],
            'is_aktif' => ['boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $rincian = (int) $this->input('sks_tatap_muka')
                + (int) $this->input('sks_praktikum')
                + (int) $this->input('sks_praktik_lapangan')
                + (int) $this->input('sks_simulasi');

            if ($rincian > 0 && $rincian !== (int) $this->input('sks_total')) {
                $validator->errors()->add('sks_total',
                    'Jumlah rincian SKS (tatap muka + praktikum + lapangan + simulasi) harus sama dengan SKS total.');
            }
        });
    }
}
