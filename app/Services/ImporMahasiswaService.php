<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Impor mahasiswa dari CSV (format docs/templates/template-mahasiswa.csv).
 * Setiap baris divalidasi & diproses dalam transaksinya sendiri:
 * baris yang gagal dilaporkan, baris lain tetap masuk.
 */
class ImporMahasiswaService
{
    public function __construct(private MahasiswaService $mahasiswaService) {}

    /** @return array{berhasil: int, gagal: array<int, array{baris: int, pesan: array}>} */
    public function proses(string $path): array
    {
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);

        if (! $header || ! in_array('nama', $header, true)) {
            fclose($handle);

            return ['berhasil' => 0, 'gagal' => [['baris' => 1, 'pesan' => ['Header CSV tidak dikenali — gunakan template resmi.']]]];
        }

        $berhasil = 0;
        $gagal = [];
        $nomorBaris = 1;

        while (($kolom = fgetcsv($handle)) !== false) {
            $nomorBaris++;

            if (count($kolom) === 1 && trim((string) $kolom[0]) === '') {
                continue; // baris kosong
            }

            $baris = array_combine($header, array_pad(array_map(fn ($v) => trim((string) $v) ?: null, $kolom), count($header), null));

            try {
                DB::transaction(function () use ($baris, &$berhasil) {
                    $this->prosesBaris($baris);
                    $berhasil++;
                });
            } catch (BarisImporException $e) {
                $gagal[] = ['baris' => $nomorBaris, 'pesan' => $e->pesan];
            } catch (\Throwable $e) {
                $gagal[] = ['baris' => $nomorBaris, 'pesan' => ['Gagal menyimpan: '.$e->getMessage()]];
            }
        }

        fclose($handle);

        return ['berhasil' => $berhasil, 'gagal' => $gagal];
    }

    private function prosesBaris(array $baris): void
    {
        $prodi = ProgramStudi::where('kode_pddikti', $baris['kode_prodi'] ?? null)->first();
        if (! $prodi) {
            throw new BarisImporException(["Program studi dengan kode '{$baris['kode_prodi']}' tidak ditemukan."]);
        }

        $kurikulum = Kurikulum::where('program_studi_id', $prodi->id)
            ->where('kode', $baris['kode_kurikulum'] ?? null)
            ->first();
        if (! $kurikulum) {
            throw new BarisImporException(["Kurikulum '{$baris['kode_kurikulum']}' tidak ditemukan pada prodi {$prodi->nama}."]);
        }

        $dosenPa = null;
        if (! empty($baris['nidn_dosen_pa'])) {
            $dosenPa = Dosen::where('nidn', $baris['nidn_dosen_pa'])->first();
            if (! $dosenPa) {
                throw new BarisImporException(["Dosen PA dengan NIDN '{$baris['nidn_dosen_pa']}' tidak ditemukan."]);
            }
        }

        $data = [
            'nim' => $baris['nim'] ?: $this->mahasiswaService->generateNim($prodi, (int) $baris['angkatan']),
            'nama' => $baris['nama'],
            'nik' => $baris['nik'],
            'nisn' => $baris['nisn'],
            'jenis_kelamin' => $baris['jenis_kelamin'],
            'tempat_lahir' => $baris['tempat_lahir'],
            'tanggal_lahir' => $baris['tanggal_lahir'],
            'agama' => $baris['agama'],
            'nama_ibu' => $baris['nama_ibu'],
            'nama_ayah' => $baris['nama_ayah'],
            'alamat' => $baris['alamat'],
            'kelurahan' => $baris['kelurahan'],
            'kecamatan' => $baris['kecamatan'],
            'kota_kabupaten' => $baris['kota_kabupaten'],
            'provinsi' => $baris['provinsi'],
            'kode_pos' => $baris['kode_pos'],
            'email' => $baris['email'],
            'no_hp' => $baris['no_hp'],
            'asal_sekolah' => $baris['asal_sekolah'],
            'program_studi_id' => $prodi->id,
            'kurikulum_id' => $kurikulum->id,
            'dosen_pa_id' => $dosenPa?->id,
            'angkatan' => $baris['angkatan'],
            'jalur_masuk' => $baris['jalur_masuk'],
            'jenis_pendaftaran' => $baris['jenis_pendaftaran'] ?: 'baru',
            'tanggal_masuk' => $baris['tanggal_masuk'],
            'status' => $baris['status'] ?: 'aktif',
        ];

        $validator = Validator::make($data, [
            'nim' => ['required', 'max:20', 'unique:mahasiswa,nim'],
            'nama' => ['required', 'max:255'],
            'nik' => ['nullable', 'digits:16'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tanggal_lahir' => ['required', 'date'],
            'nama_ibu' => ['required', 'max:255'],
            'email' => ['nullable', 'email'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'jenis_pendaftaran' => ['required', 'in:baru,pindahan,alih_jenjang,rpl'],
            'tanggal_masuk' => ['required', 'date'],
            'status' => ['required', 'in:aktif,cuti,nonaktif,lulus,drop_out,undur_diri,pindah'],
        ], [], ['nim' => 'NIM', 'nama_ibu' => 'nama ibu']);

        if ($validator->fails()) {
            throw new BarisImporException($validator->errors()->all());
        }

        $this->mahasiswaService->buatDenganAkun($data);
    }
}
