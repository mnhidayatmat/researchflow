<?php

namespace App\Notifications;

use App\Notifications\Channels\BrevoChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class SupervisionAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public const CATEGORIES = [
        'reports' => ['label' => 'Reports', 'description' => 'Reports submitted or reviewed'],
        'tasks' => ['label' => 'Tasks', 'description' => 'New tasks, tasks sent for review and review results'],
        'meetings' => ['label' => 'Meetings', 'description' => 'New, moved or cancelled meetings and notes to confirm'],
        'reminders' => ['label' => 'Reminders', 'description' => 'Upcoming deadlines, overdue work and missing reports'],
        'weekly_summary' => ['label' => 'Weekly summary', 'description' => 'Monday overview of your students', 'role' => 'supervisor'],
    ];

    public int $tries = 3;
    public array $backoff = [60, 300];

    public function __construct(
        public string $category,
        public string $title,
        public string $body,
        public string $url,
        public array $items = [],
        public string $actionLabel = 'Open in ResearchFlow',
        public ?string $key = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return array_keys(array_filter([
            'database' => true,
            BrevoChannel::class => $notifiable->wantsEmailAbout($this->category),
        ]));
    }

    /** In-app alerts are stored at once, so they work even when no queue worker is running. */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'category' => $this->category,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'key' => $this->key,
        ];
    }
}
