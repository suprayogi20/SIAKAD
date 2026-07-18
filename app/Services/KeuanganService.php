<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Periode;
use App\Models\Tagihan;
use App\Models\Tarif;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class KeuanganService
{
    /**
     * Generate tagihan massal untuk mahasiswa aktif (yang belum punya
     * tagihan pada periode itu). Tarif dipilih yang paling spesifik:
     * prodi+angkatan > prodi > angkatan > umum.
     *
     * @return array{dibuat: int, dilewati: int}
     */
    public function generateTagihan(
        Periode $periode,
        string $jatuhTempo,
        ?int $programStudiId = null,
        ?int $angkatan = null,
    ): array {
        $mahasiswa = Mahasiswa::where('status', 'aktif')
            ->when($programStudiId, fn ($q) => $q->where('program_studi_id', $programStudiId))
            ->when($angkatan, fn ($q) => $q->where('angkatan', $angkatan))
            ->whereDoesntHave('tagihan', fn ($q) => $q->where('periode_id', $periode->id))
            ->get();

        $semuaTarif = Tarif::with('jenisBiaya')
            ->whereHas('jenisBiaya', fn ($q) => $q->where('is_aktif', true))
            ->get();

        $dibuat = 0;
        $dilewati = 0;

        foreach ($mahasiswa as $m) {
            $rincian = $this->rincianTarif($semuaTarif, $m);

            if ($rincian->isEmpty()) {
                $dilewati++;

                continue;
            }

            DB::transaction(function () use ($m, $periode, $jatuhTempo, $rincian) {
                $tagihan = Tagihan::create([
                    'nomor' => "TGH-{$periode->kode}-{$m->nim}",
                    'mahasiswa_id' => $m->id,
                    'periode_id' => $periode->id,
                    'total' => $rincian->sum('nominal'),
                    'status' => 'belum_bayar',
                    'jatuh_tempo' => $jatuhTempo,
                ]);

                foreach ($rincian as $r) {
                    $tagihan->detail()->create([
                        'jenis_biaya_id' => $r['jenis_biaya_id'],
                        'nama' => $r['nama'],
                        'nominal' => $r['nominal'],
                    ]);
                }
            });
            $dibuat++;
        }

        return ['dibuat' => $dibuat, 'dilewati' => $dilewati];
    }

    /** Pilih tarif paling spesifik per jenis biaya untuk seorang mahasiswa. */
    private function rincianTarif($semuaTarif, Mahasiswa $m)
    {
        return $semuaTarif
            ->filter(fn ($t) => ($t->program_studi_id === null || $t->program_studi_id === $m->program_studi_id)
                && ($t->angkatan === null || (int) $t->angkatan === (int) $m->angkatan))
            ->groupBy('jenis_biaya_id')
            ->map(function ($kandidat) {
                $terbaik = $kandidat->sortByDesc(fn ($t) => ($t->program_studi_id ? 2 : 0) + ($t->angkatan ? 1 : 0))->first();

                return [
                    'jenis_biaya_id' => $terbaik->jenis_biaya_id,
                    'nama' => $terbaik->jenisBiaya->nama,
                    'nominal' => (int) $terbaik->nominal,
                ];
            })
            ->values();
    }

    /** Catat pembayaran manual dan perbarui status tagihan. */
    public function catatPembayaran(
        Tagihan $tagihan,
        int $nominal,
        string $metode,
        string $tanggal,
        User $pencatat,
        ?string $referensi = null,
        ?string $keterangan = null,
    ): Pembayaran {
        if ($tagihan->status === 'dibatalkan') {
            throw new KeuanganException('Tagihan sudah dibatalkan.');
        }
        if ($nominal < 1) {
            throw new KeuanganException('Nominal pembayaran tidak valid.');
        }
        if ($nominal > $tagihan->sisa()) {
            throw new KeuanganException('Nominal melebihi sisa tagihan (Rp '.number_format($tagihan->sisa(), 0, ',', '.').').');
        }

        return DB::transaction(function () use ($tagihan, $nominal, $metode, $tanggal, $pencatat, $referensi, $keterangan) {
            $pembayaran = $tagihan->pembayaran()->create([
                'nominal' => $nominal,
                'metode' => $metode,
                'tanggal' => $tanggal,
                'referensi' => $referensi,
                'dicatat_oleh' => $pencatat->id,
                'keterangan' => $keterangan,
            ]);

            $tagihan->update([
                'status' => $tagihan->sisa() <= 0 ? 'lunas' : 'sebagian',
            ]);

            return $pembayaran;
        });
    }

    /** Tambahkan potongan (beasiswa/dispensasi) ke tagihan. */
    public function tambahPotongan(Tagihan $tagihan, string $nama, int $nominal): void
    {
        if ($tagihan->status === 'lunas' || $tagihan->status === 'dibatalkan') {
            throw new KeuanganException('Tagihan sudah lunas/dibatalkan.');
        }
        if ($nominal < 1 || $nominal > $tagihan->sisa()) {
            throw new KeuanganException('Nominal potongan tidak valid atau melebihi sisa tagihan.');
        }

        DB::transaction(function () use ($tagihan, $nama, $nominal) {
            $tagihan->detail()->create(['nama' => $nama, 'nominal' => -$nominal]);
            $tagihan->update(['total' => (int) $tagihan->total - $nominal]);
            $tagihan->update(['status' => $tagihan->sisa() <= 0 ? 'lunas' : $tagihan->status]);
        });
    }
}
