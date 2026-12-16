<?php

namespace App\Services;

use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SupervisionOverviewService
{
    public const REPORT_GAP_DAYS = 30;

    /** Active students with something for their supervisor to act on, most urgent first. */
    public function needingAttention(Builder $students): Collection
    {
        return $students->clone()
            ->where('status', 'active')
            ->with([
                'user', 'meetings', 'journey.stages.milestones',
                'tasks' => fn ($q) => $q->where('status', '!=', 'completed'),
                'progressReports' => fn ($q) => $q->where('status', 'submitted')->oldest('submitted_at'),
            ])
            ->withMax(['progressReports as last_report_at' => fn ($q) => $q->where('status', '!=', 'draft')], 'submitted_at')
            ->get()
            ->map(fn (Student $student) => ['student' => $student, 'signals' => $this->signals($student)])
            ->filter(fn (array $row) => $row['signals'] !== [])
            ->sortByDesc(fn (array $row) => array_sum(array_column($row['signals'], 'weight')))
            ->values();
    }

    public function daysWithoutReport(Student $student): int
    {
        $since = $student->last_report_at
            ?? $student->progressReports()->where('status', '!=', 'draft')->max('submitted_at')
            ?? $student->created_at;

        return (int) now()->parse($since)->startOfDay()->diffInDays(today());
    }

    private function signals(Student $student): array
    {
        $signals = [];

        foreach ($student->progressReports as $report) {
            $signals[] = $this->signal(3, 'warning', "Report to review: {$report->title}", route('reports.show', [$student, $report]), $report->submitted_at);
        }

        foreach ($student->tasks->where('status', 'waiting_review') as $task) {
            $signals[] = $this->signal(3, 'info', "Task to review: {$task->title}", route('tasks.show', [$student, $task]));
        }

        $overdue = $student->tasks->whereNotIn('status', ['waiting_review'])->filter(fn ($task) => $task->due_date?->lt(today()));
        if ($overdue->isNotEmpty()) {
            $signals[] = $this->signal(2, 'danger', $overdue->count() . ' overdue ' . Str::plural('task', $overdue->count()), route('tasks.index', [$student, 'sort' => 'due_date']), $overdue->min('due_date'));
        }

        foreach ($student->meetings as $meeting) {
            if ($meeting->isReadyToConfirm() && $meeting->supervisor_confirmed_at === null) {
                $signals[] = $this->signal(2, 'warning', "Notes to confirm: {$meeting->title}", route('meetings.show', [$student, $meeting]));
            }
        }

        foreach ($student->journey?->stages->flatMap->milestones ?? [] as $milestone) {
            if ($milestone->isOverdue()) {
                $signals[] = $this->signal(2, 'danger', "Milestone overdue: {$milestone->name}", route('milestones.index', $student), $milestone->due_date);
            }
        }

        $gap = $this->daysWithoutReport($student);
        if ($gap >= self::REPORT_GAP_DAYS) {
            $signals[] = $this->signal(1, 'danger', "No report for {$gap} days", route('reports.index', $student));
        }

        return $signals;
    }

    private function signal(int $weight, string $tone, string $label, string $url, ?CarbonInterface $since = null): array
    {
        return compact('weight', 'tone', 'label', 'url', 'since');
    }
}
