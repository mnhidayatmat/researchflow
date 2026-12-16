<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\ProgressReport;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class WorkController extends Controller
{
    public const TASK_FILTERS = ['' => 'Open', 'review' => 'To review', 'overdue' => 'Overdue', 'completed' => 'Completed'];

    public const REPORT_FILTERS = ['' => 'All', 'review' => 'To review', 'revision' => 'In revision', 'accepted' => 'Accepted'];

    public const MEETING_FILTERS = ['' => 'Upcoming', 'past' => 'Past'];

    public function tasks(Request $request): View
    {
        $students = $this->students();

        $query = Task::with('student.user')->whereIn('student_id', $this->studentIds($request, $students));
        $this->search($query, $request);

        match ($request->query('filter')) {
            'review' => $query->where('status', 'waiting_review'),
            'overdue' => $query->whereNotIn('status', ['completed', 'waiting_review'])->whereDate('due_date', '<', today()),
            'completed' => $query->where('status', 'completed'),
            default => $query->where('status', '!=', 'completed'),
        };

        $tasks = $query
            ->orderByRaw("CASE WHEN status = 'waiting_review' THEN 0 ELSE 1 END")
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('supervisor.work.tasks', ['tasks' => $tasks, 'students' => $students, 'filters' => self::TASK_FILTERS]);
    }

    public function reports(Request $request): View
    {
        $students = $this->students();

        $query = ProgressReport::with('student.user')->whereIn('student_id', $this->studentIds($request, $students));
        $this->search($query, $request);

        match ($request->query('filter')) {
            'review' => $query->where('status', 'submitted'),
            'revision' => $query->where('status', 'revision_needed'),
            'accepted' => $query->whereIn('status', ['reviewed', 'accepted']),
            default => $query,
        };

        $reports = $query
            ->orderByRaw("CASE WHEN status = 'submitted' THEN 0 ELSE 1 END")
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('supervisor.work.reports', ['reports' => $reports, 'students' => $students, 'filters' => self::REPORT_FILTERS]);
    }

    public function meetings(Request $request): View
    {
        $students = $this->students();

        $query = Meeting::with('student.user')->whereIn('student_id', $this->studentIds($request, $students));
        $this->search($query, $request);

        $upcoming = fn (Builder $q) => $q->where('scheduled_at', '>=', now())->whereIn('status', ['scheduled', 'in_progress']);

        $request->query('filter') === 'past'
            ? $query->whereNot($upcoming)->latest('scheduled_at')
            : $query->where($upcoming)->oldest('scheduled_at');

        $meetings = $query->paginate(25)->withQueryString();

        return view('supervisor.work.meetings', ['meetings' => $meetings, 'students' => $students, 'filters' => self::MEETING_FILTERS]);
    }

    private function students(): Collection
    {
        return $this->effectiveSupervisedStudentsQuery()->with('user')->get()->sortBy('user.name')->values();
    }

    private function studentIds(Request $request, Collection $students): Collection
    {
        $ids = $students->pluck('id');

        return $request->filled('student') ? $ids->intersect([$request->integer('student')]) : $ids;
    }

    private function search(Builder $query, Request $request): void
    {
        if ($search = trim((string) $request->query('search'))) {
            $query->where('title', 'like', "%{$search}%");
        }
    }
}
