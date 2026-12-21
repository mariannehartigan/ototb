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
        private string $accountName,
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
            ->subject("{$this->inviterName} is inviting you to their {$this->accountName} account on On Top of the Bills")
            ->view('account-invitation-email', [
                'inviterName' => $this->inviterName,
                'inviterEmail' => $this->inviterEmail,
                'readonly' => $this->readonly,
                'accountName' => $this->accountName,
                'acceptUrl' => $this->acceptUrl,
            ]);
    }
}
