<?php

namespace App\Services;

use App\Models\Milestone;
use App\Models\Student;
use App\Models\Task;
use Illuminate\Support\Collection;

class DeadlineRiskService
{
    private const DAYS_AHEAD = 14;

    private const PROGRESS_GAP = 25;

    /**
     * Late and at-risk tasks and milestones, earliest deadline first.
     */
    public function for(Student $student): Collection
    {
        $until = today()->addDays(self::DAYS_AHEAD);

        $tasks = $student->tasks()
            ->whereNotIn('status', ['completed', 'waiting_review'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $until)
            ->get()
            ->map(fn (Task $task) => [
                'type' => 'Task',
                'title' => $task->title,
                'due' => $task->due_date,
                'late' => $task->due_date->lt(today()),
                'reason' => $this->taskReason($task),
                'url' => route('tasks.show', [$student, $task]),
            ]);

        $milestones = $student->milestones()
            ->where('status', '!=', 'completed')
            ->whereDate('due_date', '<=', $until)
            ->get()
            ->map(fn (Milestone $milestone) => [
                'type' => 'Milestone',
                'title' => $milestone->name,
                'due' => $milestone->due_date,
                'late' => $milestone->due_date->lt(today()),
                'reason' => match (true) {
                    $milestone->due_date->lt(today()) => $this->lateText($milestone->due_date),
                    $milestone->status !== 'in_progress' => 'not started',
                    default => null,
                },
                'url' => route('milestones.index', $student),
            ]);

        return $tasks->concat($milestones)->filter(fn (array $risk) => $risk['reason'])->sortBy('due')->values();
    }

    private function taskReason(Task $task): ?string
    {
        if ($task->due_date->lt(today())) {
            return $this->lateText($task->due_date);
        }

        $progress = (int) $task->progress;

        if ($task->start_date && $task->start_date->lt($task->due_date)) {
            $elapsed = max(0, $task->start_date->diffInDays(today(), false)) / $task->start_date->diffInDays($task->due_date) * 100;

            return $elapsed - $progress >= self::PROGRESS_GAP
                ? sprintf('%d%% done, %d%% of the time used', $progress, round($elapsed))
                : null;
        }

        return $progress === 0 ? 'not started' : null;
    }

    private function lateText(\DateTimeInterface $due): string
    {
        $days = (int) today()->diffInDays($due, true);

        return $days . ' ' . str('day')->plural($days) . ' late';
    }
}
