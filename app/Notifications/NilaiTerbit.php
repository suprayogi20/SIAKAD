<?php

namespace App\Notifications;

use App\Models\KelasKuliah;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NilaiTerbit extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private KelasKuliah $kelas) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nilai Terbit: '.$this->kelas->mataKuliah->nama)
            ->greeting('Nilai Telah Terbit')
            ->line('Nilai untuk mata kuliah '.$this->kelas->mataKuliah->nama.' ('.$this->kelas->nama.') sudah dipublikasikan.')
            ->action('Lihat KHS', route('khs.index'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'judul' => 'Nilai Terbit: '.$this->kelas->mataKuliah->nama,
            'pesan' => 'Nilai kelas '.$this->kelas->nama.' sudah dipublikasikan, cek KHS Anda.',
            'url' => route('khs.index'),
            'kelas_kuliah_id' => $this->kelas->id,
        ];
    }
}
