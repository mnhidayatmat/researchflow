<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request, Student $student)
    {
        $this->authorize('view', $student);

        $query = $student->tasks()
            ->whereNull('parent_id')
            ->with('subtasks');

        // Filter by status
        if ($request->filled('status') && $request->get('status') !== 'all') {
            $query->where('status', $request->get('status'));
        }

        // Search by title or description
        if ($request->filled('search')) {
            $searchTerm = $request->get('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', '%' . $searchTerm . '%')
                  ->orWhere('description', 'like', '%' . $searchTerm . '%');
            });
        }

        $sort = in_array($request->get('sort'), ['due_date', 'priority', 'created_at'], true) ? $request->get('sort') : 'sort_order';
        $order = $request->get('order') === 'desc' ? 'desc' : 'asc';

        if ($sort === 'priority') {
            $query->orderByRaw("case priority when 'urgent' then 4 when 'high' then 3 when 'medium' then 2 else 1 end {$order}");
        } else {
            $query->orderBy($sort, $order);
        }

        $tasks = $query->paginate(15)->withQueryString();

        $students = $this->effectiveStudentsQuery()->where('status', 'active')->with('user')->get()->sortBy('user.name');
        $milestones = $student->milestones()->get();

        return view('tasks.index', compact('student', 'tasks', 'students', 'milestones'));
    }

    public function kanban(Student $student)
    {
        $this->authorize('view', $student);
        return redirect()->route('tasks.index', ['student' => $student, 'tab' => 'kanban']);
    }

    public function gantt(Student $student)
    {
        $this->authorize('view', $student);
        return redirect()->route('tasks.index', ['student' => $student, 'tab' => 'gantt']);
    }

    public function timeline(?Student $student = null)
    {
        $student ??= $this->effectiveStudentsQuery()->where('status', 'active')->latest()->first();

        if (!$student) {
            return redirect('/')->with('warning', 'There are no active students to show yet.');
        }

        return $this->gantt($student);
    }

    public function create(Student $student)
    {
        $this->authorize('view', $student);

        $milestones = $student->milestones()->get();

        // Get parent tasks for subtask selection
        $parentTasks = $student->tasks()
            ->whereNull('parent_id')
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('tasks.create', compact('student', 'milestones', 'parentTasks'));
    }

    public function store(Request $request, Student $student)
    {
        $this->authorize('view', $student);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'milestone_id' => ['nullable', Rule::in($student->milestones()->pluck('id'))],
            'parent_id' => ['nullable', Rule::exists('tasks', 'id')->where('student_id', $student->id)],
            'priority' => 'required|in:low,medium,high,urgent',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'estimated_hours' => 'nullable|integer',
        ]);

        $student->tasks()->create([
            ...$validated,
            'assigned_by' => Auth::id(),
            'status' => 'planned',
        ]);

        return redirect()->route('tasks.index', $student)->with('success', 'Task created.');
    }

    public function show(Student $student, Task $task)
    {
        $this->authorize('view', $task);
        $task->load(['subtasks', 'milestone', 'assignedBy', 'dependencies', 'revisions.comments.user']);
        return view('tasks.show', compact('student', 'task'));
    }

    public function edit(Student $student, Task $task)
    {
        $this->authorize('update', $task);

        $milestones = $student->milestones()->get();

        // Get parent tasks for subtask selection
        $parentTasks = $student->tasks()
            ->whereNull('parent_id')
            ->where('id', '!=', $task->id)
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('tasks.edit', compact('student', 'task', 'milestones', 'parentTasks'));
    }

    public function update(Request $request, Student $student, Task $task)
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'milestone_id' => ['nullable', Rule::in($student->milestones()->pluck('id'))],
            'priority' => 'required|in:low,medium,high,urgent',
            'status' => 'required|in:' . implode(',', Task::STATUSES),
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'progress' => 'integer|min:0|max:100',
            'estimated_hours' => 'nullable|integer',
        ]);

        $this->authorizeCompletion($task, $validated['status']);

        if ($validated['status'] === 'completed') {
            $validated['completed_at'] = now();
            $validated['progress'] = 100;
        }

        $task->update($validated);

        return redirect()->route('tasks.show', [$student, $task])->with('success', 'Task updated.');
    }

    public function destroy(Student $student, Task $task)
    {
        $this->authorize('update', $task);
        $task->delete();
        return redirect()->route('tasks.index', $student)->with('success', 'Task deleted.');
    }
}
