<?php

namespace App\Notifications;

use App\Models\KalenderAkademik;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PengingatKrs extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private KalenderAkademik $kalender) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengingat: Batas Waktu Pengisian KRS')
            ->greeting('Pengingat KRS')
            ->line('Anda belum mengisi/mengajukan KRS untuk periode berjalan.')
            ->line('Batas waktu pengisian KRS: '.$this->kalender->selesai->translatedFormat('l, j F Y H:i').' WIB.')
            ->action('Isi KRS Sekarang', route('krs.index'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'judul' => 'Pengingat: Batas Waktu KRS Segera Berakhir',
            'pesan' => 'Isi/ajukan KRS sebelum '.$this->kalender->selesai->translatedFormat('j F Y H:i').' WIB.',
            'url' => route('krs.index'),
            'kalender_akademik_id' => $this->kalender->id,
        ];
    }
}
