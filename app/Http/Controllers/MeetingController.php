<?php

namespace App\Http\Controllers;

use App\Models\Meeting;
use App\Models\MeetingActionItem;
use App\Models\Student;
use App\Services\SupervisionLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MeetingController extends Controller
{
    public function index(Student $student)
    {
        $this->authorize('view', $student);
        $meetings = $student->meetings()->with('creator', 'actionItems')->latest('scheduled_at')->paginate(10);
        $confirmedCount = $student->meetings()->confirmed()->count();
        return view('meetings.index', compact('student', 'meetings', 'confirmedCount'));
    }

    public function create(Student $student)
    {
        $this->authorize('view', $student);
        return view('meetings.create', compact('student'));
    }

    public function store(Request $request, Student $student)
    {
        $this->authorize('update', $student);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'agenda' => 'nullable|string',
            'type' => 'required|in:supervision,progress_review,viva,other',
            'mode' => 'required|in:in_person,online,hybrid',
            'location' => 'nullable|string',
            'meeting_link' => 'nullable|url',
            'scheduled_at' => 'required|date|after:now',
            'duration_minutes' => 'nullable|integer|min:15',
        ]);

        $meeting = $student->meetings()->create([
            ...$validated,
            'created_by' => Auth::id(),
        ]);

        // Add attendees
        $attendeeIds = [$student->user_id];
        if ($student->supervisor_id) $attendeeIds[] = $student->supervisor_id;
        if ($student->cosupervisor_id) $attendeeIds[] = $student->cosupervisor_id;
        $meeting->attendees()->attach($attendeeIds);

        return redirect()->route('meetings.index', $student)->with('success', 'Meeting scheduled.');
    }

    public function show(Student $student, Meeting $meeting)
    {
        $this->authorize('view', $student);
        $meeting->load('attendees', 'actionItems.assignee', 'actionItems.task', 'supervisorConfirmer');
        $mayConfirm = $meeting->awaitsConfirmationFrom(Auth::user());

        return view('meetings.show', compact('student', 'meeting', 'mayConfirm'));
    }

    public function update(Request $request, Student $student, Meeting $meeting)
    {
        $this->authorize('update', $student);

        if ($meeting->isConfirmed()) {
            return back()->with('error', 'These notes are confirmed by both sides and can no longer be changed.');
        }

        $validated = $request->validate([
            'notes' => 'nullable|string',
            'status' => 'required|in:scheduled,in_progress,completed,cancelled',
            'action_items' => 'nullable|array',
            'action_items.*.description' => 'required|string',
            'action_items.*.assigned_to' => 'nullable|exists:users,id',
            'action_items.*.due_date' => 'nullable|date',
        ]);

        $meeting->fill([
            'notes' => $validated['notes'] ?? null,
            'status' => $validated['status'],
        ]);

        if ($meeting->isDirty(['notes', 'status']) || !empty($validated['action_items'])) {
            $meeting->fill(['student_confirmed_at' => null, 'supervisor_confirmed_at' => null, 'supervisor_confirmed_by' => null]);
        }

        foreach ($validated['action_items'] ?? [] as $item) {
            $meeting->actionItems()->create($item);
        }

        $meeting->save();

        return redirect()->route('meetings.show', [$student, $meeting])->with('success', 'Meeting updated.');
    }

    public function confirm(Request $request, Student $student, Meeting $meeting)
    {
        $this->authorize('view', $student);
        abort_unless($meeting->awaitsConfirmationFrom($request->user()), 403, 'There is nothing for you to confirm on this meeting.');

        if ($request->input('version') !== $meeting->notesVersion()) {
            return back()->with('error', 'The notes changed while you were reading. Please check them again before confirming.');
        }

        $meeting->update($request->user()->id === $student->user_id
            ? ['student_confirmed_at' => now()]
            : ['supervisor_confirmed_at' => now(), 'supervisor_confirmed_by' => $request->user()->id]);

        return back()->with('success', $meeting->isConfirmed() ? 'Confirmed by both sides. The meeting is now in the supervision log.' : 'Notes confirmed.');
    }

    public function toggleActionItem(Student $student, Meeting $meeting, MeetingActionItem $actionItem)
    {
        $this->authorize('update', $student);
        abort_unless($actionItem->meeting_id === $meeting->id, 404);

        if ($actionItem->task) {
            return back()->with('error', 'This action item follows its task. Update the task instead.');
        }

        $done = !$actionItem->is_completed;
        $actionItem->update(['is_completed' => $done, 'completed_at' => $done ? now() : null]);

        return back();
    }

    public function createTask(Request $request, Student $student, Meeting $meeting, MeetingActionItem $actionItem)
    {
        $this->authorize('update', $student);
        abort_unless($actionItem->meeting_id === $meeting->id, 404);

        if (!$actionItem->task) {
            $task = $student->tasks()->create([
                'title' => Str::limit(Str::squish($actionItem->description), 250),
                'description' => "{$actionItem->description}\n\nFrom the meeting “{$meeting->title}” on {$meeting->scheduled_at->format('j M Y')}.",
                'due_date' => $actionItem->due_date,
                'priority' => 'medium',
                'status' => $actionItem->is_completed ? 'completed' : 'planned',
                'assigned_by' => $request->user()->id,
            ]);
            $actionItem->update(['task_id' => $task->id]);
        }

        return back()->with('success', 'Task created.');
    }

    public function log(Student $student, SupervisionLogService $log)
    {
        $this->authorize('view', $student);

        return $log->download($student, $student->meetings()->confirmed()->oldest('scheduled_at')->get());
    }

    public function exportLog(Student $student, Meeting $meeting, SupervisionLogService $log)
    {
        $this->authorize('view', $student);
        abort_unless($meeting->isConfirmed(), 404, 'Both sides must confirm the notes first.');

        return $log->download($student, collect([$meeting]));
    }
}
