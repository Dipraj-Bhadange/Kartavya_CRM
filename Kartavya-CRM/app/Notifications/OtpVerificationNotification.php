<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OtpVerificationNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $code,
        private readonly int $expiryMinutes,
        private readonly string $purpose = 'verification',
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Kartavya CRM Verification Code')
            ->line("Your {$this->purpose} code is: {$this->code}")
            ->line("This code will expire in {$this->expiryMinutes} minutes.")
            ->line('If you did not request this code, please ignore this message.');
    }
}
