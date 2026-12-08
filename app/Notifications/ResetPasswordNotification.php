<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public readonly string $token) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject(__('site.auth.reset_mail_subject'))
            ->greeting(__('site.auth.reset_mail_greeting'))
            ->line(__('site.auth.reset_mail_line1'))
            ->action(__('site.auth.reset_mail_action'), $url)
            ->line(__('site.auth.reset_mail_line2'))
            ->line(__('site.auth.reset_mail_line3'));
    }
}
