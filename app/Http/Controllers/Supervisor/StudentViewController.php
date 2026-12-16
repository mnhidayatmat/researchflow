<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Programme;
use App\Models\Student;
use App\Services\DeadlineRiskService;
use Illuminate\Http\Request;

class StudentViewController extends Controller
{
    public function index(Request $request)
    {
        $programmes = Programme::whereIn('id', $this->effectiveSupervisedStudentsQuery()->select('programme_id'))->orderBy('code')->get();

        $students = $this->effectiveSupervisedStudentsQuery()
            ->with(['user', 'programme'])
            ->when(trim((string) $request->query('search')), fn ($query, $search) => $query->where(
                fn ($q) => $q->where('research_title', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
            ))
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('programme_id'), fn ($query, $id) => $query->where('programme_id', $id))
            ->paginate(15)
            ->withQueryString();

        $user = \Illuminate\Support\Facades\Auth::user();
        $pendingApprovals = Student::with('user')
            ->where('status', 'pending')
            ->where(function ($q) use ($user) {
                $q->where(function ($q2) use ($user) {
                    $q2->where('supervisor_id', $user->id)
                       ->whereNull('supervisor_approved_at');
                })->orWhere(function ($q2) use ($user) {
                    $q2->where('cosupervisor_id', $user->id)
                       ->whereNull('cosupervisor_approved_at');
                });
            })
            ->get();

        return view('supervisor.students.index', compact('students', 'programmes', 'pendingApprovals'));
    }

    public function show(Student $student, DeadlineRiskService $deadlines)
    {
        $this->authorize('view', $student);
        $student->load([
            'user', 'programme', 'supervisor', 'cosupervisor',
            'tasks' => fn($q) => $q->whereNull('parent_id')->orderBy('sort_order'),
            'progressReports' => fn($q) => $q->latest(),
            'meetings' => fn($q) => $q->latest('scheduled_at')->take(5),
            'publicationTracks' => fn($q) => $q->latest('submission_date')->latest(),
        ]);

        $nextMilestones = $student->milestones()->where('status', '!=', 'completed')->take(3)->get();

        $risks = $deadlines->for($student);

        return view('supervisor.students.show', compact('student', 'nextMilestones', 'risks'));
    }
}
