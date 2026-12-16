<?php

namespace App\Console\Commands;

use App\Models\Milestone;
use App\Models\Student;
use App\Notifications\SupervisionAlert;
use App\Services\SupervisionOverviewService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SendSupervisionReminders extends Command
{
    protected $signature = 'supervision:reminders';

    protected $description = 'Remind students about deadlines, overdue tasks, meetings and missing reports';

    public function handle(SupervisionOverviewService $overview): int
    {
        $sent = 0;

        Student::where('status', 'active')
            ->with(['user', 'supervisor', 'cosupervisor'])
            ->chunkById(100, function (Collection $students) use ($overview, &$sent) {
                foreach ($students as $student) {
                    $sent += $this->remindAboutTasks($student);
                    $sent += $this->remindAboutMeetings($student);
                    $sent += $this->remindAboutReports($student, $overview->daysWithoutReport($student));
                }
            });

        $this->info("{$sent} reminders sent.");

        return self::SUCCESS;
    }

    private function remindAboutTasks(Student $student): int
    {
        $tasks = $student->tasks()->whereNotIn('status', ['completed', 'waiting_review'])->whereNotNull('due_date')->get()->toBase()
            ->merge($student->milestones()->where('status', '!=', 'completed')->whereNotNull('due_date')->get())
            ->sortBy('due_date');

        $dueSoon = $tasks->filter(fn ($task) => in_array((int) today()->diffInDays($task->due_date), [1, 3], true));
        $overdue = $tasks->filter(function ($task) {
            $days = (int) $task->due_date->diffInDays(today());

            return $days === 1 || ($days > 0 && $days % 7 === 0);
        });

        $sent = 0;

        foreach ([['due-soon', $dueSoon, 'due soon'], ['overdue', $overdue, 'overdue']] as [$key, $group, $label]) {
            if ($group->isEmpty()) {
                continue;
            }

            $count = $group->count() . ' ' . Str::plural($group->contains(fn ($item) => $item instanceof Milestone) ? 'deadline' : 'task', $group->count());
            $items = $group->map(fn ($task) => ($task instanceof Milestone ? "Milestone: {$task->name}" : $task->title) . " (due {$task->due_date->format('j M Y')})")->values()->all();

            $sent += $this->send($student, 'student', new SupervisionAlert(
                'reminders',
                Str::ucfirst("{$count} {$label}"),
                count($items) === 1 ? $items[0] . '.' : "You have {$count} {$label}.",
                route('tasks.index', [$student, 'sort' => 'due_date']),
                count($items) === 1 ? [] : $items,
                'View tasks',
                "tasks-{$key}-{$student->id}-" . today()->toDateString(),
            ));
        }

        return $sent;
    }

    private function remindAboutMeetings(Student $student): int
    {
        $sent = 0;

        foreach ($student->meetings()->where('status', 'scheduled')->whereDate('scheduled_at', today()->addDay())->get() as $meeting) {
            $alert = new SupervisionAlert(
                'reminders',
                'Meeting tomorrow',
                "“{$meeting->title}” is at {$meeting->scheduled_at->format('g:i A')} tomorrow.",
                route('meetings.show', [$student, $meeting]),
                actionLabel: 'Open meeting',
                key: "meeting-{$meeting->id}-" . $meeting->scheduled_at->toDateString(),
            );

            $sent += $this->send($student, 'student', $alert) + $this->send($student, 'supervisors', $alert);
        }

        return $sent;
    }

    private function remindAboutReports(Student $student, int $days): int
    {
        $overLimit = $days - SupervisionOverviewService::REPORT_GAP_DAYS;

        if ($overLimit < 0 || $overLimit % 14 !== 0) {
            return 0;
        }

        $key = "report-gap-{$student->id}-" . today()->toDateString();

        return $this->send($student, 'student', new SupervisionAlert(
            'reminders',
            'Time for a progress report',
            "You have not submitted a report for {$days} days.",
            route('reports.create', $student),
            actionLabel: 'Write report',
            key: $key,
        )) + $this->send($student, 'supervisors', new SupervisionAlert(
            'reminders',
            "No report from {$student->user->name}",
            "{$student->user->name} has not submitted a report for {$days} days.",
            route('reports.index', $student),
            actionLabel: 'View reports',
            key: $key,
        ));
    }

    private function send(Student $student, string $to, SupervisionAlert $alert): int
    {
        $recipients = $to === 'student' ? collect([$student->user])->filter() : $student->supervisors();

        $alreadySent = $recipients->contains(fn ($user) => $user->notifications()->where('data', 'like', '%"key":"' . $alert->key . '"%')->exists());

        if ($recipients->isEmpty() || $alreadySent) {
            return 0;
        }

        $to === 'student' ? $student->notifyStudent($alert) : $student->notifySupervisors($alert);

        return $recipients->count();
    }
}
