<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The email inviting someone to share an account.
 */
class AccountInvitationEmail extends Notification
{
    public function __construct(
        private string $inviterName,
        private string $inviterEmail,
        private bool $readonly,
        private string $acceptUrl,
    ) {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->inviterName} is inviting you to their On Top of the Bills account")
            ->view('account-invitation-email', [
                'inviterName' => $this->inviterName,
                'inviterEmail' => $this->inviterEmail,
                'readonly' => $this->readonly,
                'acceptUrl' => $this->acceptUrl,
            ]);
    }
}
