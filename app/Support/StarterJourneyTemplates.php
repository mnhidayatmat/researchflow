<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class StarterJourneyTemplates
{
    /** category => [name, [stage => [milestone => week after the start date]]] */
    private const TEMPLATES = [
        'fyp' => ['Final year project', [
            'Proposal' => ['Topic confirmed' => 2, 'Literature review draft' => 6, 'Proposal submitted' => 10, 'Proposal presentation' => 14],
            'Project work' => ['Methodology and setup ready' => 17, 'Data collection complete' => 21, 'Results analysed' => 24],
            'Report' => ['Draft report to supervisor' => 26, 'Final report and presentation' => 28],
        ]],
        'master' => ['Master by research', [
            'Proposal' => ['Research title confirmed' => 8, 'Literature review complete' => 20, 'Proposal submitted' => 26, 'Proposal defence' => 30],
            'Research' => ['Methodology validated' => 42, 'Data collection complete' => 62, 'Results analysed' => 72, 'Manuscript submitted' => 78],
            'Thesis' => ['Full thesis draft' => 88, 'Thesis submitted' => 96, 'Viva' => 104],
        ]],
        'phd' => ['Doctor of Philosophy', [
            'Proposal' => ['Research title confirmed' => 12, 'Literature review complete' => 32, 'Proposal submitted' => 44, 'Proposal defence' => 52],
            'Research' => ['Methodology validated' => 68, 'First manuscript submitted' => 88, 'Data collection complete' => 104, 'Results analysed' => 116, 'Second manuscript submitted' => 124],
            'Thesis' => ['Full thesis draft' => 138, 'Thesis submitted' => 148, 'Viva' => 156],
        ]],
    ];

    public static function install(): void
    {
        if (DB::table('journey_templates')->exists()) {
            return;
        }

        $stamps = ['created_at' => now(), 'updated_at' => now()];

        foreach (self::TEMPLATES as $category => [$name, $stages]) {
            $templateId = DB::table('journey_templates')->insertGetId([
                'name' => $name, 'student_category' => $category, 'is_default' => true, 'is_active' => true, ...$stamps,
            ]);

            foreach (array_keys($stages) as $stageOrder => $stageName) {
                $stageId = DB::table('template_stages')->insertGetId([
                    'journey_template_id' => $templateId, 'name' => $stageName, 'sort_order' => $stageOrder, ...$stamps,
                ]);

                foreach (array_keys($stages[$stageName]) as $order => $milestone) {
                    DB::table('template_milestones')->insert([
                        'template_stage_id' => $stageId, 'name' => $milestone, 'sort_order' => $order,
                        'week_offset' => $stages[$stageName][$milestone], ...$stamps,
                    ]);
                }
            }
        }
    }
}
