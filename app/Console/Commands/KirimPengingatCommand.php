<?php

namespace App\Console\Commands;

use App\Models\KalenderAkademik;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\Tagihan;
use App\Models\User;
use App\Notifications\PengingatKrs;
use App\Notifications\TagihanJatuhTempo;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Pengingat harian: batas waktu KRS yang segera berakhir (H-1, belum
 * diajukan) & tagihan yang jatuh tempo/menunggak (H-3 s.d. terlambat).
 * Dijadwalkan sekali sehari lewat routes/console.php.
 */
class KirimPengingatCommand extends Command
{
    protected $signature = 'siakad:kirim-pengingat';

    protected $description = 'Kirim notifikasi pengingat KRS yang segera ditutup & tagihan jatuh tempo';

    public function handle(): int
    {
        $jumlahKrs = $this->pengingatKrs();
        $jumlahTagihan = $this->pengingatTagihan();

        $this->info("Pengingat KRS terkirim ke {$jumlahKrs} mahasiswa, pengingat tagihan ke {$jumlahTagihan} mahasiswa.");

        return self::SUCCESS;
    }

    /** KRS yang jendelanya tutup dalam 24 jam ke depan, kirim ke yang belum ajukan/setujui. */
    private function pengingatKrs(): int
    {
        $periode = Periode::aktifSaatIni();
        if (! $periode) {
            return 0;
        }

        $jumlah = 0;

        $kalenderKrs = KalenderAkademik::where('periode_id', $periode->id)
            ->where('kegiatan', 'krs')
            ->where('selesai', '>=', now())
            ->where('selesai', '<=', now()->addDay())
            ->get();

        $sudahMengajukan = Krs::where('periode_id', $periode->id)
            ->whereIn('status', ['diajukan', 'disetujui'])
            ->pluck('mahasiswa_id');

        foreach ($kalenderKrs as $kalender) {
            $penerima = Mahasiswa::where('status', 'aktif')
                ->whereNotIn('id', $sudahMengajukan)
                ->with('user')
                ->get()
                ->pluck('user')
                ->filter()
                ->reject(fn (User $u) => $this->sudahDikirim($u, PengingatKrs::class, 'kalender_akademik_id', $kalender->id));

            if ($penerima->isNotEmpty()) {
                Notification::send($penerima, new PengingatKrs($kalender));
                $jumlah += $penerima->count();
            }
        }

        return $jumlah;
    }

    /** Tagihan belum lunas yang jatuh tempo ≤ 3 hari lagi atau sudah menunggak. */
    private function pengingatTagihan(): int
    {
        $jumlah = 0;

        Tagihan::whereIn('status', ['belum_bayar', 'sebagian'])
            ->where('jatuh_tempo', '<=', now()->addDays(3))
            ->with('mahasiswa.user')
            ->chunkById(200, function ($tagihanList) use (&$jumlah) {
                foreach ($tagihanList as $tagihan) {
                    $user = $tagihan->mahasiswa?->user;
                    if (! $user || $this->sudahDikirim($user, TagihanJatuhTempo::class, 'tagihan_id', $tagihan->id)) {
                        continue;
                    }
                    $user->notify(new TagihanJatuhTempo($tagihan));
                    $jumlah++;
                }
            });

        return $jumlah;
    }

    /** Cegah kirim berulang: cek notifikasi jenis+kunci yang sama sudah pernah ada untuk pengguna ini. */
    private function sudahDikirim(User $user, string $tipe, string $kunciData, int $nilai): bool
    {
        return DatabaseNotification::where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->where('type', $tipe)
            ->where('data->'.$kunciData, $nilai)
            ->exists();
    }
}
