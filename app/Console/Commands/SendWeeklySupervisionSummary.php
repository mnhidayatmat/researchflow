<?php

namespace App\Console\Commands;

use App\Models\Meeting;
use App\Models\User;
use App\Notifications\SupervisionAlert;
use App\Services\SupervisionOverviewService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SendWeeklySupervisionSummary extends Command
{
    protected $signature = 'supervision:weekly-summary';

    protected $description = 'Send each supervisor an overview of students who need attention and the week\'s meetings';

    public function handle(SupervisionOverviewService $overview): int
    {
        $sent = 0;

        foreach (User::whereIn('role', ['supervisor', 'cosupervisor'])->where('status', 'active')->get() as $supervisor) {
            $attention = $overview->needingAttention($supervisor->allStudents());
            $meetings = Meeting::with('student.user')
                ->whereIn('student_id', $supervisor->allStudents()->select('id'))
                ->where('status', 'scheduled')
                ->whereBetween('scheduled_at', [now(), now()->addWeek()])
                ->orderBy('scheduled_at')
                ->get();

            if ($attention->isEmpty() && $meetings->isEmpty()) {
                continue;
            }

            $items = $attention
                ->map(fn ($row) => $row['student']->user->name . ': ' . implode('; ', array_column($row['signals'], 'label')))
                ->concat($meetings->map(fn ($meeting) => "Meeting with {$meeting->student->user->name}: {$meeting->title}, {$meeting->scheduled_at->format('l, j M, g:i A')}"))
                ->all();

            $supervisor->notify(new SupervisionAlert(
                'weekly_summary',
                'Your supervision week',
                "{$attention->count()} " . Str::plural('student', $attention->count()) . ' ' . ($attention->count() === 1 ? 'needs' : 'need') . " your attention and you have {$meetings->count()} " . Str::plural('meeting', $meetings->count()) . ' this week.',
                route('supervisor.dashboard'),
                $items,
                'Open dashboard',
            ));

            $sent++;
        }

        $this->info("{$sent} summaries sent.");

        return self::SUCCESS;
    }
}
