<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class KodeVerifikasi extends Notification
{
    public function __construct(public string $kode) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Kode Verifikasi NESATECH')
            ->view('emails.nesatech', ['nama' => $notifiable->nama, 'kode' => $this->kode]);
    }
}
