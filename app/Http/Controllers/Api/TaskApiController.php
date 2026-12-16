<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskApiController extends Controller
{
    public function index(Student $student)
    {
        $this->authorize('view', $student);

        $tasks = $student->tasks()
            ->whereNull('parent_id')
            ->with('subtasks')
            ->orderBy('sort_order')
            ->get();

        return response()->json($tasks);
    }

    public function updateStatus(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', Task::STATUSES),
        ]);

        $this->authorizeCompletion($task, $validated['status']);

        $task->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'completed' ? now() : null,
            'progress' => $validated['status'] === 'completed' ? 100 : $task->progress,
        ]);

        return response()->json(['success' => true, 'task' => $task->fresh()]);
    }

    public function updateProgress(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'progress' => 'required|integer|min:0|max:100',
        ]);

        $task->update(['progress' => $validated['progress']]);

        return response()->json(['success' => true, 'task' => $task->fresh()]);
    }

    public function updateOrder(Request $request)
    {
        $validated = $request->validate([
            'tasks' => 'required|array',
            'tasks.*.id' => 'required|exists:tasks,id',
            'tasks.*.sort_order' => 'required|integer',
            'tasks.*.status' => ['nullable', Rule::in(Task::STATUSES)],
        ]);

        $tasks = Task::with('student')->findMany(array_column($validated['tasks'], 'id'))->keyBy('id');

        foreach ($validated['tasks'] as $taskData) {
            $task = $tasks->get($taskData['id']) ?? abort(404);
            $this->authorize('update', $task);
            $this->authorizeCompletion($task, $taskData['status'] ?? null);
        }

        foreach ($validated['tasks'] as $taskData) {
            $update = ['sort_order' => $taskData['sort_order']];
            if (isset($taskData['status'])) {
                $update['status'] = $taskData['status'];
            }
            $tasks->get($taskData['id'])->update($update);
        }

        return response()->json(['success' => true]);
    }

    public function ganttData(Student $student)
    {
        $this->authorize('view', $student);

        // Get all tasks for the student, including those without dates
        // The Task model's toGanttData() method handles default dates
        $tasks = $student->tasks()
            ->with('dependencies')
            ->orderBy('sort_order')
            ->get()
            ->map(fn(Task $task) => $task->toGanttData());

        return response()->json($tasks);
    }

    public function updateDates(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        // Auto-calculate duration if both dates are provided
        if (!empty($validated['start_date']) && !empty($validated['due_date'])) {
            $start = \Carbon\Carbon::parse($validated['start_date']);
            $end = \Carbon\Carbon::parse($validated['due_date']);
            $validated['duration_days'] = $start->diffInDays($end);
        }

        $task->update($validated);

        return response()->json(['success' => true, 'task' => $task->fresh()]);
    }
}
