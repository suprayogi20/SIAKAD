<?php

namespace App\Notifications;

use App\Models\Pengumuman;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class PengumumanBaru extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private Pengumuman $pengumuman) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengumuman: '.$this->pengumuman->judul)
            ->greeting('Pengumuman Baru')
            ->line($this->pengumuman->judul)
            ->line($this->pengumuman->isi)
            ->action('Buka SIAKAD', route('dashboard'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'judul' => $this->pengumuman->judul,
            'pesan' => Str::limit($this->pengumuman->isi, 140),
            'url' => route('dashboard'),
        ];
    }
}
