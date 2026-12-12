<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token, public string $peran) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'peran' => $this->peran,
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $broker = $this->peran === 'admin' ? 'admins' : 'penggunas';
        $menit = config("auth.passwords.$broker.expire", 60);

        return (new MailMessage)
            ->subject('Atur ulang password Melawan Hoax')
            ->greeting('Halo, '.$notifiable->nama.'!')
            ->line('Kami menerima permintaan untuk mengatur ulang password akun Anda.')
            ->action('Atur ulang password', $url)
            ->line("Link ini berlaku selama $menit menit.")
            ->line('Jika Anda tidak merasa meminta ini, abaikan saja email ini. Password Anda tidak berubah.')
            ->salutation('Terima Kasih, du_z4');
    }
}
