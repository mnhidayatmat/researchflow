<?php

namespace App\Observers;

use App\Models\MeetingActionItem;
use App\Models\Task;
use App\Notifications\SupervisionAlert;

class TaskObserver
{
    public function created(Task $task): void
    {
        if ($task->assigned_by && $task->assigned_by !== $task->student->user_id) {
            $due = $task->due_date ? " It is due on {$task->due_date->format('j M Y')}." : '';

            $task->student->notifyStudent($this->alert($task, 'New task', "You were assigned “{$task->title}”.{$due}"));
        }
    }

    public function updated(Task $task): void
    {
        if (!$task->wasChanged('status')) {
            return;
        }

        $done = $task->status === 'completed';
        MeetingActionItem::where('task_id', $task->id)->update(['is_completed' => $done, 'completed_at' => $done ? now() : null]);

        $student = $task->student;

        match ($task->status) {
            'waiting_review' => $student->notifySupervisors($this->alert($task, 'Task to review', "{$student->user->name} sent “{$task->title}” for review.")),
            'revision' => $student->notifyStudent($this->alert($task, 'Task needs revision', "Your supervisor asked for changes to “{$task->title}”.")),
            'completed' => $student->notifyStudent($this->alert($task, 'Task completed', "“{$task->title}” was marked as completed.")),
            default => null,
        };
    }

    private function alert(Task $task, string $title, string $body): SupervisionAlert
    {
        return new SupervisionAlert('tasks', $title, $body, route('tasks.show', [$task->student_id, $task]), actionLabel: 'Open task');
    }
}
