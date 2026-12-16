<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JourneyTemplate;
use App\Models\Programme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JourneyTemplateController extends Controller
{
    public function index()
    {
        $templates = JourneyTemplate::with('programme', 'stages.milestones')->orderBy('name')->get();

        return view('admin.journey-templates.index', compact('templates'));
    }

    public function create()
    {
        return $this->form(new JourneyTemplate(['is_active' => true]));
    }

    public function store(Request $request)
    {
        $this->save($request, new JourneyTemplate());

        return redirect()->route('admin.journey-templates.index')->with('success', 'Milestone template created.');
    }

    public function edit(JourneyTemplate $journeyTemplate)
    {
        return $this->form($journeyTemplate->load('stages.milestones'));
    }

    public function update(Request $request, JourneyTemplate $journeyTemplate)
    {
        $this->save($request, $journeyTemplate);

        return redirect()->route('admin.journey-templates.index')->with('success', 'Milestone template updated. Existing students keep their current milestones.');
    }

    public function destroy(JourneyTemplate $journeyTemplate)
    {
        $journeyTemplate->delete();

        return redirect()->route('admin.journey-templates.index')->with('success', 'Milestone template deleted.');
    }

    private function form(JourneyTemplate $template)
    {
        $stages = old('stages', $template->stages->map(fn ($stage) => [
            'name' => $stage->name,
            'milestones' => $stage->milestones->map->only(['name', 'week_offset'])->all(),
        ])->all());

        return view('admin.journey-templates.form', [
            'template' => $template,
            'stages' => $stages ?: [['name' => '', 'milestones' => [['name' => '', 'week_offset' => null]]]],
            'appliesTo' => [
                '' => 'Chosen by hand',
                ...collect(JourneyTemplate::CATEGORIES)->mapWithKeys(fn ($label, $key) => ["category:{$key}" => "All {$label} students"])->all(),
                ...Programme::where('is_active', true)->orderBy('name')->get()->mapWithKeys(fn ($programme) => ["programme:{$programme->id}" => $programme->name])->all(),
            ],
            'selected' => $template->programme_id ? "programme:{$template->programme_id}" : ($template->student_category ? "category:{$template->student_category}" : ''),
        ]);
    }

    private function save(Request $request, JourneyTemplate $template): void
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'applies_to' => ['nullable', 'regex:/^(category:(fyp|master|phd)|programme:\d+)$/'],
            'stages' => 'required|array|min:1',
            'stages.*.name' => 'required|string|max:255',
            'stages.*.milestones' => 'required|array|min:1',
            'stages.*.milestones.*.name' => 'required|string|max:255',
            'stages.*.milestones.*.week_offset' => 'nullable|integer|min:0|max:520',
        ], attributes: [
            'stages.*.name' => 'stage name',
            'stages.*.milestones' => 'milestones',
            'stages.*.milestones.*.name' => 'milestone name',
            'stages.*.milestones.*.week_offset' => 'week',
        ]);

        $appliesTo = $validated['applies_to'] ?? '';
        $programmeId = Str::startsWith($appliesTo, 'programme:') ? Programme::findOrFail(Str::after($appliesTo, ':'))->id : null;
        $category = Str::startsWith($appliesTo, 'category:') ? Str::after($appliesTo, ':') : null;

        DB::transaction(function () use ($validated, $request, $template, $programmeId, $category) {
            if ($programmeId || $category) {
                JourneyTemplate::where('programme_id', $programmeId)->where('student_category', $category)
                    ->where('id', '!=', $template->id)->update(['is_default' => false, 'programme_id' => null, 'student_category' => null]);
            }

            $template->fill([
                'name' => $validated['name'],
                'programme_id' => $programmeId,
                'student_category' => $category,
                'is_default' => $programmeId || $category,
                'is_active' => $request->boolean('is_active'),
            ])->save();

            $template->stages()->delete();

            foreach (array_values($validated['stages']) as $stageOrder => $stageData) {
                $stage = $template->stages()->create(['name' => $stageData['name'], 'sort_order' => $stageOrder]);

                foreach (array_values($stageData['milestones']) as $order => $milestone) {
                    $stage->milestones()->create([...$milestone, 'sort_order' => $order]);
                }
            }
        });
    }
}
