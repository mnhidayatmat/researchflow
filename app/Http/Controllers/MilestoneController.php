<?php

namespace App\Http\Controllers;

use App\Models\JourneyTemplate;
use App\Models\Milestone;
use App\Models\Stage;
use App\Models\Student;
use App\Services\JourneyService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class MilestoneController extends Controller
{
    public function __construct(private JourneyService $journeys)
    {
    }

    public function index(Request $request, Student $student)
    {
        $this->authorize('view', $student);

        $journey = $student->journey?->load('stages.milestones.tasks');
        $canManage = $request->user()->can('supervise', $student);
        $templates = $journey || !$canManage ? collect() : JourneyTemplate::where('is_active', true)->orderBy('name')->get();
        $suggested = $journey ? null : $this->journeys->defaultTemplateFor($student);

        return view('milestones.index', compact('student', 'journey', 'canManage', 'templates', 'suggested'));
    }

    public function apply(Request $request, Student $student)
    {
        $this->authorize('supervise', $student);

        if ($student->journey) {
            return back()->with('error', 'This student already has milestones.');
        }

        $validated = $request->validate([
            'template_id' => 'required|exists:journey_templates,id',
            'start_date' => 'required|date',
        ]);

        $student->start_date = $validated['start_date'];
        $student->save();
        $this->journeys->apply($student, JourneyTemplate::findOrFail($validated['template_id']));

        return redirect()->route('milestones.index', $student)->with('success', 'Milestones added.');
    }

    public function store(Request $request, Student $student, Stage $stage)
    {
        $this->authorize('supervise', $student);
        abort_unless($stage->journey->student_id === $student->id, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'due_date' => 'nullable|date',
        ]);

        $stage->milestones()->create([...$validated, 'sort_order' => $stage->milestones()->max('sort_order') + 1]);
        $this->journeys->refreshProgress($stage->journey);

        return back()->with('success', 'Milestone added.');
    }

    public function update(Request $request, Student $student, Milestone $milestone)
    {
        $this->authorize('update', $student);
        $this->ensureOwned($student, $milestone);

        $supervises = $request->user()->can('supervise', $student);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'due_date' => 'sometimes|nullable|date',
            'status' => 'required|in:not_started,in_progress,completed',
        ]);

        if (!$supervises) {
            abort_if($validated['status'] === 'completed' || $milestone->status === 'completed', 403, 'Only a supervisor can complete or reopen a milestone.');
            $validated = Arr::only($validated, 'status');
        }

        if ($validated['status'] !== $milestone->status) {
            $validated['completed_at'] = $validated['status'] === 'completed' ? now() : null;
            $validated['progress'] = $validated['status'] === 'completed' ? 100 : 0;
        }

        $milestone->update($validated);
        $this->journeys->refreshProgress($milestone->stage->journey);

        return back()->with('success', 'Milestone updated.');
    }

    public function destroy(Student $student, Milestone $milestone)
    {
        $this->authorize('supervise', $student);
        $this->ensureOwned($student, $milestone);

        $journey = $milestone->stage->journey;
        $milestone->delete();
        $this->journeys->refreshProgress($journey);

        return back()->with('success', 'Milestone removed.');
    }

    private function ensureOwned(Student $student, Milestone $milestone): void
    {
        abort_unless($milestone->stage->journey->student_id === $student->id, 404);
    }
}
