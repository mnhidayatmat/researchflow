<?php

namespace App\Services;

use App\Models\JourneyTemplate;
use App\Models\ResearchJourney;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class JourneyService
{
    public function defaultTemplateFor(Student $student): ?JourneyTemplate
    {
        $defaults = JourneyTemplate::where('is_active', true)->where('is_default', true);

        return ($student->programme_id ? $defaults->clone()->where('programme_id', $student->programme_id)->first() : null)
            ?? ($student->student_category ? $defaults->clone()->whereNull('programme_id')->where('student_category', $student->student_category)->first() : null);
    }

    public function applyDefault(Student $student): ?ResearchJourney
    {
        $template = $this->defaultTemplateFor($student);

        return $template ? $this->apply($student, $template) : null;
    }

    public function apply(Student $student, JourneyTemplate $template): ResearchJourney
    {
        return DB::transaction(function () use ($student, $template) {
            $start = $student->start_date ?? today();
            $template->load('stages.milestones');
            $lastWeek = $template->stages->flatMap->milestones->max('week_offset');

            $journey = $student->journey()->create([
                'journey_template_id' => $template->id,
                'name' => $template->name,
                'start_date' => $start,
                'end_date' => $lastWeek ? $start->copy()->addWeeks($lastWeek) : null,
            ]);

            foreach ($template->stages as $templateStage) {
                $stage = $journey->stages()->create($templateStage->only(['name', 'description', 'sort_order']));

                foreach ($templateStage->milestones as $milestone) {
                    $stage->milestones()->create([
                        ...$milestone->only(['name', 'description', 'sort_order']),
                        'due_date' => $milestone->week_offset === null ? null : $start->copy()->addWeeks($milestone->week_offset),
                    ]);
                }
            }

            return $journey;
        });
    }

    public function refreshProgress(ResearchJourney $journey): void
    {
        $journey->load('stages.milestones', 'student');

        foreach ($journey->stages as $stage) {
            $stage->update($this->summarise($stage->milestones));
        }

        $summary = $this->summarise($journey->stages->flatMap->milestones);
        $journey->update($summary);
        $journey->student->update(['overall_progress' => $summary['progress']]);
    }

    private function summarise($milestones): array
    {
        $completed = $milestones->where('status', 'completed')->count();

        return [
            'progress' => $milestones->isEmpty() ? 0 : (int) round($completed / $milestones->count() * 100),
            'status' => match (true) {
                $milestones->isNotEmpty() && $completed === $milestones->count() => 'completed',
                $milestones->where('status', '!=', 'not_started')->isNotEmpty() => 'in_progress',
                default => 'not_started',
            },
        ];
    }
}
