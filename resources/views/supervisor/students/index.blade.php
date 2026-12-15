<x-layouts.app title="My Students">
    <x-slot:header>My Students</x-slot:header>

    @php
        $target = request('target');
        $targetLabel = match ($target) {
            'tasks' => 'tasks',
            'reports' => 'reports',
            'meetings' => 'meetings',
            'publications' => 'publications',
            default => null,
        };
        $pageTitle = match ($target) {
            'tasks' => 'Select Student for Tasks',
            'reports' => 'Select Student for Reports',
            'meetings' => 'Select Student for Meetings',
            'publications' => 'Select Student for Publications',
            default => 'My Students',
        };
        $targetMeta = match ($target) {
            'tasks' => [
                'verb' => 'Open task workspace',
                'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                'accent' => 'from-amber-50 to-orange-100 text-amber-700 border-amber-200',
                'button' => 'Open Tasks',
            ],
            'reports' => [
                'verb' => 'Review submitted reports',
                'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                'accent' => 'from-blue-50 to-sky-100 text-sky-700 border-sky-200',
                'button' => 'Open Reports',
            ],
            'meetings' => [
                'verb' => 'View and schedule meetings',
                'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                'accent' => 'from-emerald-50 to-teal-100 text-teal-700 border-teal-200',
                'button' => 'Open Meetings',
            ],
            'publications' => [
                'verb' => 'Track journal submissions and manuscript progress',
                'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                'accent' => 'from-violet-50 to-fuchsia-100 text-fuchsia-700 border-fuchsia-200',
                'button' => 'Open Publications',
            ],
            default => null,
        };
    @endphp

    @php
        $statusFilters = ['' => 'All', 'active' => 'Active', 'on_hold' => 'On Hold', 'completed' => 'Completed'];
        $programmes = $students->pluck('programme')->unique('id')->filter();
    @endphp

    <div class="space-y-6">
        <header class="flex flex-col gap-1">
            @if($targetLabel)
                <a href="{{ route('supervisor.students.index') }}" class="inline-flex items-center gap-1 -ml-1 text-[13px] font-medium text-accent hover:text-amber-700 w-fit">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    My Students
                </a>
            @endif
            <h2 class="text-xl font-semibold text-primary dark:text-dark-primary">{{ $pageTitle }}</h2>
            <p class="text-sm text-secondary dark:text-dark-secondary">
                @if($targetLabel)
                    Choose a student to {{ lcfirst($targetMeta['verb']) }}.
                @else
                    Students under your supervision.
                @endif
            </p>
        </header>

        {{-- Toolbar --}}
        <form method="GET" action="{{ route('supervisor.students.index') }}" x-data class="flex flex-col gap-3 lg:flex-row lg:items-center">
            @if($target)
                <input type="hidden" name="target" value="{{ $target }}">
            @endif
            <input type="hidden" name="status" value="{{ request('status') }}">
            <label class="search-field flex-1 min-w-0">
                <span class="sr-only">Search students</span>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ $targetLabel ? 'Search by name' : 'Search by name or research title' }}" enterkeyhint="search">
            </label>
            <div class="flex items-center gap-2 overflow-x-auto -mx-4 px-4 lg:mx-0 lg:px-0">
                <div class="seg shrink-0" role="tablist" aria-label="Filter by status">
                    @foreach($statusFilters as $value => $label)
                        <a href="{{ route('supervisor.students.index', array_filter(array_merge(request()->only(['search', 'programme_id', 'target']), ['status' => $value]))) }}"
                           role="tab" aria-selected="{{ (string) request('status', '') === (string) $value ? 'true' : 'false' }}">{{ $label }}</a>
                    @endforeach
                </div>
                @if($programmes->count() > 1)
                    <select name="programme_id" @change="$el.form.submit()" aria-label="Programme" class="field !w-auto !py-[7px] !text-[13px] shrink-0">
                        <option value="">All programmes</option>
                        @foreach($programmes as $programme)
                            <option value="{{ $programme->id }}" @selected(request('programme_id') == $programme->id)>{{ $programme->code }}</option>
                        @endforeach
                    </select>
                @endif
                @if(request()->hasAny(['search', 'programme_id', 'status']) && request()->anyFilled(['search', 'programme_id', 'status']))
                    <a href="{{ route('supervisor.students.index', array_filter(['target' => $target])) }}" class="shrink-0 px-2 text-[13px] font-medium text-accent hover:text-amber-700">Clear</a>
                @endif
            </div>
        </form>

        @if($pendingApprovals->count() > 0)
        <section>
            <div class="flex items-center justify-between">
                <h3 class="section-label">Awaiting your approval</h3>
                <span class="mb-2 px-2 py-0.5 rounded-full bg-warning/10 text-warning text-[11px] font-semibold tabular-nums">{{ $pendingApprovals->count() }}</span>
            </div>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                @foreach($pendingApprovals as $pending)
                @php
                    $isMainSv = $pending->supervisor_id === auth()->id();
                    $approveUrl = URL::temporarySignedRoute('supervisor.student.approve', now()->addDays(7), ['student' => $pending->id, 'role' => $isMainSv ? 'supervisor' : 'cosupervisor']);
                    $denyUrl    = URL::temporarySignedRoute('supervisor.student.deny',   now()->addDays(7), ['student' => $pending->id, 'role' => $isMainSv ? 'supervisor' : 'cosupervisor']);
                @endphp
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 px-4 sm:px-5 py-3.5">
                    <div class="flex items-center gap-3 flex-1 min-w-0">
                        <x-avatar :name="$pending->user->name" size="md" />
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $pending->user->name }}</p>
                            <p class="text-xs text-secondary dark:text-dark-secondary truncate">{{ $pending->programme_name ?? '—' }} · as {{ $isMainSv ? 'Supervisor' : 'Co-Supervisor' }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 sm:shrink-0">
                        <a href="{{ $denyUrl }}" class="press flex-1 sm:flex-none text-center px-4 py-1.5 rounded-full bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary text-[13px] font-medium hover:text-primary dark:hover:text-dark-primary">Decline</a>
                        <a href="{{ $approveUrl }}" class="press flex-1 sm:flex-none text-center px-4 py-1.5 rounded-full bg-success text-white text-[13px] font-semibold hover:bg-emerald-700">Approve</a>
                    </div>
                </div>
                @endforeach
            </div>
        </section>
        @endif

        @if($students->isEmpty())
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-6 py-16 text-center">
                <svg class="mx-auto h-8 w-8 text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                @if(request()->anyFilled(['search', 'programme_id', 'status']))
                    <p class="mt-3 text-sm font-medium text-primary dark:text-dark-primary">No matching students</p>
                    <p class="mt-1 text-xs text-secondary dark:text-dark-secondary">Try a different search or filter.</p>
                @else
                    <p class="mt-3 text-sm font-medium text-primary dark:text-dark-primary">No students yet</p>
                    <p class="mt-1 text-xs text-secondary dark:text-dark-secondary">Students appear here once they're assigned to you.</p>
                @endif
            </div>
        @else
            <section>
                <h3 class="section-label">{{ $students->total() }} {{ Str::plural('student', $students->total()) }}</h3>
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                    @foreach($students as $student)
                        @php
                            $studentRoute = match ($target) {
                                'tasks' => route('tasks.index', $student),
                                'reports' => route('reports.index', $student),
                                'meetings' => route('meetings.index', $student),
                                'publications' => route('publications.index', $student),
                                default => route('supervisor.students.show', $student),
                            };
                            $progress = (int) ($student->overall_progress ?? 0);
                        @endphp
                        <a href="{{ $studentRoute }}" class="group flex items-center gap-3 sm:gap-4 px-4 sm:px-5 py-3.5 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors">
                            <div class="relative shrink-0">
                                <x-avatar :name="$student->user->name" size="md" />
                                <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full ring-2 ring-card dark:ring-dark-card {{ $student->status === 'active' ? 'bg-success' : 'bg-tertiary' }}"></span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $student->user->name }}</p>
                                    @if($student->status !== 'active')
                                        <x-status-badge :status="$student->status" size="sm" />
                                    @endif
                                </div>
                                <p class="text-xs text-secondary dark:text-dark-secondary truncate">
                                    <span class="tabular-nums">{{ $student->user->matric_number ?? 'No matric' }}</span>
                                    · {{ $student->programme?->code ?? ($student->programme_name ?? 'No programme') }}
                                </p>
                                @if(! $targetLabel && $student->research_title)
                                    <p class="mt-0.5 text-xs text-tertiary dark:text-dark-tertiary line-clamp-1">{{ $student->research_title }}</p>
                                @endif
                            </div>
                            @if($targetLabel)
                                <span class="hidden sm:inline text-[13px] font-medium text-accent">{{ $targetMeta['button'] }}</span>
                            @else
                                <div class="hidden md:block text-right shrink-0">
                                    <div class="flex items-center gap-2">
                                        <div class="w-20 h-1 rounded-full bg-border-light dark:bg-dark-border overflow-hidden" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="h-full rounded-full bg-accent" style="width: {{ $progress }}%"></div>
                                        </div>
                                        <span class="w-9 text-xs font-medium tabular-nums text-secondary dark:text-dark-secondary">{{ $progress }}%</span>
                                    </div>
                                    <p class="mt-0.5 text-[11px] text-tertiary">Ends {{ $student->expected_completion?->format('M Y') ?? '—' }}</p>
                                </div>
                                <span class="md:hidden text-xs font-medium tabular-nums text-secondary dark:text-dark-secondary">{{ $progress }}%</span>
                            @endif
                            <svg class="h-4 w-4 shrink-0 text-tertiary/70 group-hover:text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @endforeach
                </div>
            </section>

            @if($students->hasPages())
                <div>{{ $students->withQueryString()->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
