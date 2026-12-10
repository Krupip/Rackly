<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationOtpNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $code)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode verifikasi akun Rackly')
            ->greeting('Verifikasi email Anda')
            ->line('Masukkan kode berikut untuk menyelesaikan pendaftaran akun Rackly:')
            ->line('**'.$this->code.'**')
            ->line('Kode berlaku selama 10 menit. Jangan bagikan kode ini kepada siapa pun.');
    }
}
