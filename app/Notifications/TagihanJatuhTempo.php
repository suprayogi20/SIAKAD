<?php

namespace App\Notifications;

use App\Models\Tagihan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TagihanJatuhTempo extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private Tagihan $tagihan) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    private function statusWaktu(): string
    {
        return $this->tagihan->jatuh_tempo->isPast()
            ? 'telah melewati jatuh tempo ('.$this->tagihan->jatuh_tempo->translatedFormat('j F Y').')'
            : 'jatuh tempo pada '.$this->tagihan->jatuh_tempo->translatedFormat('j F Y');
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengingat Tagihan: '.$this->tagihan->nomor)
            ->greeting('Pengingat Tagihan')
            ->line('Tagihan '.$this->tagihan->nomor.' sebesar Rp'.number_format($this->tagihan->total, 0, ',', '.').' '.$this->statusWaktu().'.')
            ->action('Lihat Tagihan', route('tagihan-saya.index'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'judul' => 'Tagihan '.$this->tagihan->nomor,
            'pesan' => 'Rp'.number_format($this->tagihan->total, 0, ',', '.').' '.$this->statusWaktu().'.',
            'url' => route('tagihan-saya.index'),
            'tagihan_id' => $this->tagihan->id,
        ];
    }
}
