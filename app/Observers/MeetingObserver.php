<?php

namespace App\Observers;

use App\Models\Meeting;
use App\Notifications\SupervisionAlert;

class MeetingObserver
{
    public function created(Meeting $meeting): void
    {
        if ($meeting->scheduled_at->isFuture()) {
            $this->announce($meeting, 'Meeting scheduled', "“{$meeting->title}” is on {$this->time($meeting)}.");
        }
    }

    public function updated(Meeting $meeting): void
    {
        if ($meeting->wasChanged('status') && $meeting->status === 'cancelled') {
            $this->announce($meeting, 'Meeting cancelled', "“{$meeting->title}” on {$this->time($meeting)} was cancelled.");
        } elseif ($meeting->wasChanged('scheduled_at')) {
            $this->announce($meeting, 'Meeting moved', "“{$meeting->title}” is now on {$this->time($meeting)}.");
        } elseif ($meeting->wasChanged(['status', 'notes']) && $meeting->isReadyToConfirm()) {
            $this->announce($meeting, 'Meeting notes to confirm', "The notes of “{$meeting->title}” are ready. Please read and confirm them.");
        }
    }

    private function announce(Meeting $meeting, string $title, string $body): void
    {
        $alert = new SupervisionAlert('meetings', $title, $body, route('meetings.show', [$meeting->student_id, $meeting]), actionLabel: 'Open meeting');

        $meeting->student->notifyStudent($alert);
        $meeting->student->notifySupervisors($alert);
    }

    private function time(Meeting $meeting): string
    {
        return $meeting->scheduled_at->format('l, j M Y \a\t g:i A');
    }
}
