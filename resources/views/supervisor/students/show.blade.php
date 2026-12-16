<x-layouts.app :title="$student->user->name">
    <x-slot:header>Student Overview</x-slot:header>

    @php
        $progress = (int) ($student->overall_progress ?? 0);
        $tasksForReview = $student->tasks->whereIn('status', ['waiting_review', 'submitted']);
        $upcomingMeetings = $student->meetings->where('scheduled_at', '>', now())->sortBy('scheduled_at')->take(3);
    @endphp

    <div class="space-y-8">
        <x-page-header :title="$student->user->name" :subtitle="collect([$student->user->matric_number, $student->programme->name ?? $student->programme_name])->filter()->implode(' · ')" :back="route('supervisor.students.index')" back-label="Students">
            <x-status-badge :status="$student->status" />
        </x-page-header>

        {{-- Workspace --}}
        <nav aria-label="Student workspace" class="panel grid grid-cols-3 sm:grid-cols-6">
            @foreach([
                ['Tasks', $student->tasks->count(), route('tasks.index', $student)],
                ['Reports', $student->progressReports->count(), route('reports.index', $student)],
                ['Meetings', $student->meetings()->count(), route('meetings.index', $student)],
                ['Milestones', $student->milestones()->count(), route('milestones.index', $student)],
                ['Files', $student->files()->where('is_latest', true)->count(), route('files.index', $student)],
                ['Publications', $student->publicationTracks->count(), route('publications.index', $student)],
            ] as [$label, $count, $href])
                <a href="{{ $href }}" class="relative px-4 sm:px-5 py-4 hover:bg-surface dark:hover:bg-dark-surface sm:px-5 {{ $loop->index >= 3 ? 'border-t border-border dark:border-dark-border sm:border-t-0' : '' }}">
                    @unless($loop->first)<span class="absolute inset-y-4 left-0 w-px bg-border dark:bg-dark-border {{ $loop->index === 3 ? 'hidden sm:block' : '' }}" aria-hidden="true"></span>@endunless
                    <span class="block text-xl font-semibold tabular-nums text-primary dark:text-dark-primary">{{ $count }}</span>
                    <span class="mt-0.5 block truncate text-[13px] leading-[18px] text-secondary dark:text-dark-secondary">{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        <div class="grid grid-cols-1 items-start gap-x-6 gap-y-8 lg:grid-cols-3">
            {{-- Main --}}
            <div class="min-w-0 space-y-8 lg:col-span-2">
                @if($risks->isNotEmpty())
                    <x-section title="Deadline risks" :count="$risks->count()">
                        <x-deadline-risks :student="$student" :risks="$risks" :heading="false" />
                    </x-section>
                @endif

                <section>
                    <div class="flex items-baseline justify-between">
                        <h2 class="section-label">Tasks awaiting review</h2>
                        <a href="{{ route('tasks.index', $student) }}" class="link">All tasks</a>
                    </div>
                    <div class="panel rows">
                        @forelse($tasksForReview->take(5) as $task)
                            <a href="{{ route('tasks.show', [$student, $task]) }}" class="row">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $task->title }}</p>
                                    @if($task->due_date)
                                        <p class="text-xs {{ $task->due_date->isPast() ? 'text-danger' : 'text-secondary dark:text-dark-secondary' }}">Due {{ $task->due_date->format('j M Y') }}</p>
                                    @endif
                                </div>
                                <x-status-badge :status="$task->status" size="sm" />
                                <x-chevron class="hidden sm:block" />
                            </a>
                        @empty
                            <p class="px-4 sm:px-5 py-4 text-sm text-secondary dark:text-dark-secondary">Nothing waiting for review.</p>
                        @endforelse
                        <a href="{{ route('tasks.create', $student) }}" class="flex items-center gap-2 px-4 sm:px-5 py-3 text-sm font-medium text-accent hover:bg-surface dark:hover:bg-dark-surface transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Assign task
                        </a>
                    </div>
                </section>

                <section>
                    <div class="flex items-baseline justify-between">
                        <h2 class="section-label">Recent progress reports</h2>
                        <a href="{{ route('reports.index', $student) }}" class="link">All reports</a>
                    </div>
                    <div class="panel rows">
                        @forelse($student->progressReports->sortByDesc('submitted_at')->take(5) as $report)
                            <a href="{{ route('reports.show', [$student, $report]) }}" class="row">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $report->title }}</p>
                                    <p class="text-xs text-secondary dark:text-dark-secondary">{{ $report->submitted_at?->format('j M Y') ?? 'Draft' }}</p>
                                </div>
                                @if($report->status === 'submitted')
                                    <x-badge variant="accent" size="sm" dot>To review</x-badge>
                                @else
                                    <x-status-badge :status="$report->status" size="sm" />
                                @endif
                                <x-chevron class="hidden sm:block" />
                            </a>
                        @empty
                            <p class="px-4 sm:px-5 py-4 text-sm text-secondary dark:text-dark-secondary">No reports submitted yet.</p>
                        @endforelse
                    </div>
                </section>

                <section>
                    <div class="flex items-baseline justify-between">
                        <h2 class="section-label">Publication track</h2>
                        <a href="{{ route('publications.index', $student) }}" class="link">Open tracker</a>
                    </div>
                    <div class="panel rows">
                        @forelse($student->publicationTracks->take(5) as $publication)
                            <a href="{{ route('publications.index', $student) }}" class="row">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $publication->title }}</p>
                                    <p class="text-xs text-secondary dark:text-dark-secondary truncate">{{ $publication->journal ?: '—' }}</p>
                                </div>
                                <x-badge variant="neutral" size="sm" dot>{{ $publication->stage_label }}</x-badge>
                                <x-chevron class="hidden sm:block" />
                            </a>
                        @empty
                            <p class="px-4 sm:px-5 py-4 text-sm text-secondary dark:text-dark-secondary">No publication records yet.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            {{-- Side --}}
            <div class="min-w-0 space-y-8">
                <section>
                    <h2 class="section-label">Details</h2>
                    <dl class="panel rows text-sm">
                        <div class="px-4 sm:px-5 py-3">
                            <dt class="flex items-baseline justify-between text-secondary dark:text-dark-secondary">Progress <span class="tabular-nums text-primary dark:text-dark-primary">{{ $progress }}%</span></dt>
                            <dd class="mt-2 h-1 overflow-hidden rounded-full bg-border dark:bg-dark-border" role="progressbar" aria-label="Overall progress" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100"><div class="h-full rounded-full bg-accent" style="width: {{ $progress }}%"></div></dd>
                        </div>
                        <div class="px-4 sm:px-5 py-3">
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
                            <div class="flex items-center justify-between gap-4 px-4 sm:px-5 py-3">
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
                    <div class="flex items-baseline justify-between">
                        <h2 class="section-label">Next milestones</h2>
                        <a href="{{ route('milestones.index', $student) }}" class="link">All milestones</a>
                    </div>
                    <div class="panel rows">
                        @forelse($nextMilestones as $milestone)
                            <div class="px-4 sm:px-5 py-3">
                                <p class="text-sm font-medium text-primary dark:text-dark-primary">{{ $milestone->name }}</p>
                                <p class="text-xs {{ $milestone->isOverdue() ? 'text-danger' : 'text-secondary dark:text-dark-secondary' }}">{{ $milestone->due_date ? ($milestone->isOverdue() ? 'Overdue since ' : 'Due ') . $milestone->due_date->format('j M Y') : 'No due date' }}</p>
                            </div>
                        @empty
                            <p class="px-4 sm:px-5 py-4 text-sm text-secondary dark:text-dark-secondary">{{ $student->journey ? 'All milestones are completed.' : 'No milestones set up yet.' }}</p>
                        @endforelse
                    </div>
                </section>

                <section>
                    <h2 class="section-label">Upcoming meetings</h2>
                    <div class="panel rows">
                        @forelse($upcomingMeetings as $meeting)
                            <a href="{{ route('meetings.show', [$student, $meeting]) }}" class="row">
                                <x-date-tile :date="$meeting->scheduled_at" />
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $meeting->title }}</p>
                                    <p class="text-xs text-secondary dark:text-dark-secondary">{{ $meeting->scheduled_at?->format('D, g:i A') }}</p>
                                </div>
                                <x-chevron class="hidden sm:block" />
                            </a>
                        @empty
                            <p class="px-4 sm:px-5 py-4 text-sm text-secondary dark:text-dark-secondary">Nothing scheduled.</p>
                        @endforelse
                        <a href="{{ route('meetings.create', $student) }}" class="flex items-center gap-2 px-4 sm:px-5 py-3 text-sm font-medium text-accent hover:bg-surface dark:hover:bg-dark-surface transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Schedule meeting
                        </a>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-layouts.app>
