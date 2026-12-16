<?php

namespace App\Observers;

use App\Models\ProgressReport;
use App\Notifications\SupervisionAlert;

class ProgressReportObserver
{
    public function created(ProgressReport $report): void
    {
        $this->statusChanged($report);
    }

    public function updated(ProgressReport $report): void
    {
        if ($report->wasChanged('status')) {
            $this->statusChanged($report);
        }
    }

    private function statusChanged(ProgressReport $report): void
    {
        $student = $report->student;
        $url = route('reports.show', [$student, $report]);

        if ($report->status === 'submitted') {
            $student->notifySupervisors(new SupervisionAlert(
                'reports',
                'Report to review',
                "{$student->user->name} submitted “{$report->title}”.",
                $url,
                actionLabel: 'Review report',
            ));
        }

        if (in_array($report->status, ['accepted', 'revision_needed'], true)) {
            $student->notifyStudent(new SupervisionAlert(
                'reports',
                $report->status === 'accepted' ? 'Report accepted' : 'Report needs revision',
                "Your supervisor reviewed “{$report->title}” and left feedback.",
                $url,
                actionLabel: 'Read feedback',
            ));
        }
    }
}
