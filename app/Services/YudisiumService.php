<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\Pengaturan;
use App\Models\Periode;
use App\Models\Tagihan;
use App\Models\TugasAkhir;
use App\Models\Yudisium;
use Illuminate\Support\Facades\DB;

class YudisiumService
{
    /**
     * Cek kelayakan yudisium — mengembalikan daftar syarat + terpenuhi/tidak.
     *
     * @return array{layak: bool, syarat: array<int, array{label: string, terpenuhi: bool, keterangan: string}>}
     */
    public function cekKelayakan(Mahasiswa $mahasiswa): array
    {
        $akm = $mahasiswa->semester()->orderByDesc('periode_id')->first();
        $sksLulus = (int) ($akm?->sks_total ?? 0);
        $ipk = (float) ($akm?->ipk ?? 0);
        $sksWajib = (int) $mahasiswa->kurikulum->sks_lulus;

        $ipkMinimal = (float) (Pengaturan::nilai('ipk_minimal_lulus', [])[$mahasiswa->programStudi->jenjang] ?? 2.00);

        $ta = TugasAkhir::where('mahasiswa_id', $mahasiswa->id)->where('status', 'selesai')->first();

        $menunggak = Tagihan::where('mahasiswa_id', $mahasiswa->id)
            ->whereIn('status', ['belum_bayar', 'sebagian'])
            ->exists();

        $syarat = [
            [
                'label' => 'Total SKS lulus',
                'terpenuhi' => $sksLulus >= $sksWajib,
                'keterangan' => "{$sksLulus} / {$sksWajib} SKS",
            ],
            [
                'label' => 'IPK minimal',
                'terpenuhi' => $ipk >= $ipkMinimal,
                'keterangan' => number_format($ipk, 2).' (minimal '.number_format($ipkMinimal, 2).')',
            ],
            [
                'label' => 'Tugas akhir selesai',
                'terpenuhi' => (bool) $ta,
                'keterangan' => $ta ? 'Nilai sidang '.$ta->nilai_huruf : 'Belum selesai sidang',
            ],
            [
                'label' => 'Bebas tanggungan keuangan',
                'terpenuhi' => ! $menunggak,
                'keterangan' => $menunggak ? 'Masih ada tagihan belum lunas' : 'Lunas',
            ],
            [
                'label' => 'Status mahasiswa aktif',
                'terpenuhi' => $mahasiswa->status === 'aktif',
                'keterangan' => ucfirst($mahasiswa->status),
            ],
        ];

        return [
            'layak' => collect($syarat)->every(fn ($s) => $s['terpenuhi']),
            'syarat' => $syarat,
        ];
    }

    public function usulkan(Mahasiswa $mahasiswa, Periode $periode): Yudisium
    {
        $cek = $this->cekKelayakan($mahasiswa);
        if (! $cek['layak']) {
            $gagal = collect($cek['syarat'])->where('terpenuhi', false)->pluck('label')->implode(', ');
            throw new YudisiumException("Belum layak yudisium — syarat belum terpenuhi: {$gagal}.");
        }

        $akm = $mahasiswa->semester()->orderByDesc('periode_id')->first();

        return Yudisium::firstOrCreate(
            ['mahasiswa_id' => $mahasiswa->id],
            [
                'periode_id' => $periode->id,
                'status' => 'diusulkan',
                'ipk_final' => $akm->ipk,
                'total_sks' => $akm->sks_total,
                'predikat' => $this->predikat((float) $akm->ipk),
            ]
        );
    }

    public function tetapkan(Yudisium $yudisium, string $nomorSk, string $tanggal): void
    {
        if ($yudisium->status === 'ditetapkan') {
            throw new YudisiumException('Yudisium sudah ditetapkan.');
        }

        DB::transaction(function () use ($yudisium, $nomorSk, $tanggal) {
            $yudisium->update([
                'status' => 'ditetapkan',
                'nomor_sk' => $nomorSk,
                'tanggal_yudisium' => $tanggal,
            ]);

            $mahasiswa = $yudisium->mahasiswa;
            $mahasiswa->statusLog()->create([
                'periode_id' => $yudisium->periode_id,
                'status_lama' => $mahasiswa->status,
                'status_baru' => 'lulus',
                'nomor_sk' => $nomorSk,
                'tanggal_sk' => $tanggal,
                'keterangan' => 'Yudisium — predikat '.$yudisium->predikat,
                'diubah_oleh' => auth()->id(),
            ]);
            $mahasiswa->update(['status' => 'lulus']);
        });
    }

    /** Predikat kelulusan berdasarkan IPK (SN-Dikti umum). */
    public function predikat(float $ipk): string
    {
        return match (true) {
            $ipk >= 3.51 => 'Dengan Pujian',
            $ipk >= 3.01 => 'Sangat Memuaskan',
            default => 'Memuaskan',
        };
    }
}
