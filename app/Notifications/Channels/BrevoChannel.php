<?php

namespace App\Notifications\Channels;

use App\Notifications\SupervisionAlert;
use App\Services\BrevoTransactionalEmailService;

class BrevoChannel
{
    public function __construct(private BrevoTransactionalEmailService $brevo)
    {
    }

    public function send(object $notifiable, SupervisionAlert $notification): void
    {
        $this->brevo->sendAlert($notifiable->email, $notifiable->name, $notification);
    }
}
