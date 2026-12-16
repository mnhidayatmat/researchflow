<x-layouts.app :title="$student->user->name">
    <x-slot:header>Student Overview</x-slot:header>

    @php
        $progress = (int) ($student->overall_progress ?? 0);
        $circumference = 2 * M_PI * 26;
        $tasksForReview = $student->tasks->whereIn('status', ['waiting_review', 'submitted']);
        $upcomingMeetings = $student->meetings->where('scheduled_at', '>', now())->sortBy('scheduled_at')->take(3);
        $chevron = '<svg class="w-4 h-4 shrink-0 text-tertiary/70 group-hover:text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>';
    @endphp

    <div class="space-y-8">
        <div>
            <a href="{{ route('supervisor.students.index') }}" class="inline-flex items-center gap-1 -ml-1 mb-4 text-[13px] font-medium text-accent hover:text-amber-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                My Students
            </a>

            {{-- Profile header --}}
            <header class="flex items-center gap-4">
                <x-avatar :name="$student->user->name" size="xl" />
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl sm:text-2xl font-semibold text-primary dark:text-dark-primary truncate">{{ $student->user->name }}</h2>
                        <x-status-badge :status="$student->status" size="sm" />
                    </div>
                    <p class="mt-0.5 text-sm text-secondary dark:text-dark-secondary truncate">
                        <span class="tabular-nums">{{ $student->user->matric_number ?? 'No matric' }}</span>
                        · {{ $student->programme->name ?? '—' }}
                    </p>
                </div>
                <div class="relative w-16 h-16 shrink-0" role="progressbar" aria-label="Overall progress" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                    <svg class="w-16 h-16 -rotate-90" viewBox="0 0 60 60">
                        <circle cx="30" cy="30" r="26" fill="none" stroke-width="5" class="stroke-border-light dark:stroke-dark-border"/>
                        <circle cx="30" cy="30" r="26" fill="none" stroke-width="5" stroke-linecap="round" class="stroke-accent"
                                stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $circumference * (1 - $progress / 100) }}"/>
                    </svg>
                    <span class="absolute inset-0 flex items-center justify-center text-sm font-semibold tabular-nums text-primary dark:text-dark-primary">{{ $progress }}%</span>
                </div>
            </header>
        </div>

        {{-- Workspace shortcuts --}}
        <nav aria-label="Student workspace" class="grid grid-cols-5 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-x divide-border-light dark:divide-dark-border">
            @foreach([
                ['label' => 'Tasks', 'count' => $student->tasks->count(), 'href' => route('tasks.index', $student), 'tint' => 'bg-info', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                ['label' => 'Reports', 'count' => $student->progressReports->count(), 'href' => route('reports.index', $student), 'tint' => 'bg-violet-500', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                ['label' => 'Meetings', 'count' => $student->meetings->count(), 'href' => route('meetings.index', $student), 'tint' => 'bg-success', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                ['label' => 'Files', 'count' => null, 'href' => route('files.index', $student), 'tint' => 'bg-accent', 'icon' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z'],
                ['label' => 'Papers', 'count' => $student->publicationTracks->count(), 'href' => route('publications.index', $student), 'tint' => 'bg-rose-500', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
            ] as $link)
                <a href="{{ $link['href'] }}" class="press group flex flex-col items-center gap-1.5 px-1 py-4 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface">
                    <span class="w-9 h-9 rounded-[10px] {{ $link['tint'] }} flex items-center justify-center shadow-sm">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $link['icon'] }}"/></svg>
                    </span>
                    <span class="text-xs font-medium text-primary dark:text-dark-primary">{{ $link['label'] }}</span>
                    <span class="-mt-1 text-[11px] tabular-nums text-tertiary">{{ $link['count'] ?? 'Open' }}</span>
                </a>
            @endforeach
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 lg:gap-6">
            {{-- Left column --}}
            <div class="space-y-8">
                <section>
                    <h3 class="section-label">Details</h3>
                    <dl class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border text-sm">
                        <div class="px-4 py-3">
                            <dt class="text-xs text-secondary dark:text-dark-secondary">Research title</dt>
                            <dd class="mt-0.5 text-primary dark:text-dark-primary leading-snug">{{ $student->research_title ?? '—' }}</dd>
                        </div>
                        @foreach([
                            'Email' => $student->user->email,
                            'Co-supervisor' => $student->cosupervisor?->name ?? '—',
                            'Intake' => $student->intake ?? '—',
                            'Started' => $student->start_date?->format('M Y') ?? '—',
                            'Expected end' => $student->expected_completion?->format('M Y') ?? '—',
                        ] as $label => $value)
                            <div class="flex items-center justify-between gap-4 px-4 py-3">
                                <dt class="text-secondary dark:text-dark-secondary shrink-0">{{ $label }}</dt>
                                <dd class="text-primary dark:text-dark-primary text-right truncate">
                                    @if($label === 'Email')
                                        <a href="mailto:{{ $value }}" class="text-accent hover:text-amber-700">{{ $value }}</a>
                                    @else
                                        {{ $value }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                <section>
                    <div class="flex items-center justify-between">
                        <h3 class="section-label">Next milestones</h3>
                        <a href="{{ route('milestones.index', $student) }}" class="mb-2 px-1 text-[13px] font-medium text-accent hover:text-amber-700">All milestones</a>
                    </div>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                        @forelse($nextMilestones as $milestone)
                            <div class="px-4 py-3">
                                <p class="text-sm font-medium text-primary dark:text-dark-primary">{{ $milestone->name }}</p>
                                <p class="text-xs {{ $milestone->isOverdue() ? 'text-danger' : 'text-secondary dark:text-dark-secondary' }}">{{ $milestone->due_date ? ($milestone->isOverdue() ? 'Overdue since ' : 'Due ') . $milestone->due_date->format('j M Y') : 'No due date' }}</p>
                            </div>
                        @empty
                            <p class="px-4 py-4 text-sm text-secondary dark:text-dark-secondary">{{ $student->journey ? 'All milestones are completed.' : 'No milestones set up yet.' }}</p>
                        @endforelse
                    </div>
                </section>

                <section>
                    <h3 class="section-label">Upcoming meetings</h3>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                        @forelse($upcomingMeetings as $meeting)
                            <a href="{{ route('meetings.show', [$student, $meeting]) }}" class="group flex items-center gap-3 px-4 py-3 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors">
                                <div class="w-10 shrink-0 text-center">
                                    <p class="text-[10px] font-semibold uppercase text-danger">{{ $meeting->scheduled_at?->format('M') }}</p>
                                    <p class="text-base font-semibold leading-none tabular-nums text-primary dark:text-dark-primary">{{ $meeting->scheduled_at?->format('j') }}</p>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $meeting->title }}</p>
                                    <p class="text-xs text-secondary dark:text-dark-secondary">{{ $meeting->scheduled_at?->format('D, g:i A') }}</p>
                                </div>
                                {!! $chevron !!}
                            </a>
                        @empty
                            <p class="px-4 py-4 text-sm text-secondary dark:text-dark-secondary">Nothing scheduled.</p>
                        @endforelse
                        <a href="{{ route('meetings.create', $student) }}" class="flex items-center gap-2 px-4 py-3 text-sm font-medium text-accent hover:bg-surface dark:hover:bg-dark-surface transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Schedule meeting
                        </a>
                    </div>
                </section>
            </div>

            {{-- Right column --}}
            <div class="lg:col-span-2 space-y-8">
                <x-deadline-risks :student="$student" :risks="$risks" />

                <section>
                    <div class="flex items-center justify-between">
                        <h3 class="section-label">Tasks awaiting review</h3>
                        <a href="{{ route('tasks.index', $student) }}" class="mb-2 px-1 text-[13px] font-medium text-accent hover:text-amber-700">All tasks</a>
                    </div>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                        @forelse($tasksForReview->take(5) as $task)
                            <a href="{{ route('tasks.show', [$student, $task]) }}" class="group flex items-center gap-3 px-4 py-3 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $task->title }}</p>
                                    @if($task->due_date)
                                        <p class="text-xs {{ $task->due_date->isPast() ? 'text-danger' : 'text-secondary dark:text-dark-secondary' }}">Due {{ $task->due_date->format('j M Y') }}</p>
                                    @endif
                                </div>
                                <x-status-badge :status="$task->status" size="sm" />
                                {!! $chevron !!}
                            </a>
                        @empty
                            <p class="px-4 py-4 text-sm text-secondary dark:text-dark-secondary">Nothing waiting for review.</p>
                        @endforelse
                        <a href="{{ route('tasks.create', $student) }}" class="flex items-center gap-2 px-4 py-3 text-sm font-medium text-accent hover:bg-surface dark:hover:bg-dark-surface transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Assign task
                        </a>
                    </div>
                </section>

                <section>
                    <div class="flex items-center justify-between">
                        <h3 class="section-label">Recent progress reports</h3>
                        <a href="{{ route('reports.index', $student) }}" class="mb-2 px-1 text-[13px] font-medium text-accent hover:text-amber-700">All reports</a>
                    </div>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                        @forelse($student->progressReports->sortByDesc('submitted_at')->take(5) as $report)
                            <a href="{{ route('reports.show', [$student, $report]) }}" class="group flex items-center gap-3 px-4 py-3 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $report->title }}</p>
                                    <p class="text-xs text-secondary dark:text-dark-secondary">{{ $report->submitted_at?->format('j M Y') ?? 'Draft' }}</p>
                                </div>
                                @if($report->status === 'submitted')
                                    <span class="px-3 py-1 rounded-full bg-accent text-white text-xs font-semibold">Review</span>
                                @else
                                    <x-status-badge :status="$report->status" size="sm" />
                                @endif
                                {!! $chevron !!}
                            </a>
                        @empty
                            <p class="px-4 py-4 text-sm text-secondary dark:text-dark-secondary">No reports submitted yet.</p>
                        @endforelse
                    </div>
                </section>

                <section>
                    <div class="flex items-center justify-between">
                        <h3 class="section-label">Publication track</h3>
                        <a href="{{ route('publications.index', $student) }}" class="mb-2 px-1 text-[13px] font-medium text-accent hover:text-amber-700">Open tracker</a>
                    </div>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                        @forelse($student->publicationTracks->take(5) as $publication)
                            <a href="{{ route('publications.index', $student) }}" class="group flex items-center gap-3 px-4 py-3 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $publication->title }}</p>
                                    <p class="text-xs text-secondary dark:text-dark-secondary truncate">{{ $publication->journal ?: '—' }}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-accent/10 px-2.5 py-0.5 text-[11px] font-medium text-accent">{{ $publication->stage_label }}</span>
                                {!! $chevron !!}
                            </a>
                        @empty
                            <p class="px-4 py-4 text-sm text-secondary dark:text-dark-secondary">No publication records yet.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-layouts.app>
