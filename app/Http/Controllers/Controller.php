<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;
    use \Illuminate\Foundation\Validation\ValidatesRequests;

    protected function authorizeCompletion(Task $task, ?string $newStatus): void
    {
        if ($newStatus === 'completed' && $task->status !== 'completed') {
            $this->authorize('review', $task);
        }
    }

    /**
     * Get the effective student for the current context.
     * Returns the selected student when admin is viewing as a student,
     * otherwise returns the authenticated user's student relationship.
     */
    protected function effectiveStudent(): ?Student
    {
        $user = Auth::user();

        // If admin is viewing as a student, use the session student ID
        if ($user->role === 'admin' && session()->has('admin_view_as_student_id')) {
            return Student::with([
                'programme', 'supervisor', 'cosupervisor', 'user',
            ])->find(session()->get('admin_view_as_student_id'));
        }

        // Otherwise, use the user's student relationship
        return $user->student?->load([
            'programme', 'supervisor', 'cosupervisor', 'user',
        ]);
    }

    /**
     * Get the effective student ID for the current context.
     */
    protected function effectiveStudentId(): ?int
    {
        $user = Auth::user();

        if ($user->role === 'admin' && session()->has('admin_view_as_student_id')) {
            return (int) session()->get('admin_view_as_student_id');
        }

        return $user->student?->id;
    }

    /**
     * Get the effective supervised students query for the current context.
     * When an admin is role-switched as supervisor/co-supervisor, scope to the selected student.
     */
    protected function effectiveSupervisedStudentsQuery(): Builder
    {
        $user = Auth::user();
        $effectiveRole = session()->get('admin_role_switch');

        if (
            $user->role === 'admin'
            && in_array($effectiveRole, ['supervisor', 'cosupervisor'], true)
            && session()->has('admin_view_as_student_id')
        ) {
            return Student::query()->whereKey(session()->get('admin_view_as_student_id'));
        }

        return $user->allStudents();
    }

    protected function effectiveStudentsQuery(): Builder
    {
        $user = Auth::user();
        $effectiveRole = $user->role === 'admin' ? session()->get('admin_role_switch', 'admin') : $user->role;

        return match ($effectiveRole) {
            'admin' => Student::query(),
            'student' => Student::query()->whereKey($this->effectiveStudentId()),
            default => $this->effectiveSupervisedStudentsQuery(),
        };
    }
}
