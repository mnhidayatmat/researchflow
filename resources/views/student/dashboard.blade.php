<x-layouts.app title="My Dashboard" :header="'Dashboard'">
    @php
        $progress = (int) ($student->overall_progress ?? 0);
        $ringCircumference = 2 * M_PI * 42;
        $ringOffset = $ringCircumference * (1 - min(max($progress, 0), 100) / 100);
        $ringColor = $progress >= 75 ? 'text-success dark:text-dark-success' : 'text-accent dark:text-dark-accent';
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
        $firstName = \Illuminate\Support\Str::before(auth()->user()->name, ' ') ?: auth()->user()->name;
        $statusTiles = [
            ['key' => 'planned', 'label' => 'Planned', 'dot' => 'bg-tertiary'],
            ['key' => 'in_progress', 'label' => 'In progress', 'dot' => 'bg-accent'],
            ['key' => 'waiting_review', 'label' => 'In review', 'dot' => 'bg-info'],
            ['key' => 'completed', 'label' => 'Done', 'dot' => 'bg-success'],
        ];
    @endphp

    <div class="max-w-6xl mx-auto space-y-6">
        {{-- Hero --}}
        <section class="bg-card dark:bg-dark-card rounded-3xl border border-border dark:border-dark-border p-5 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center gap-6">
                <div class="relative w-28 h-28 shrink-0 mx-auto sm:mx-0" role="img" aria-label="Overall progress {{ $progress }} percent">
                    <svg class="w-28 h-28 -rotate-90" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="42" fill="none" stroke-width="9" class="stroke-border-light dark:stroke-dark-border" stroke="currentColor"/>
                        <circle cx="50" cy="50" r="42" fill="none" stroke-width="9" stroke-linecap="round" stroke="currentColor"
                                class="{{ $ringColor }} transition-all duration-700"
                                stroke-dasharray="{{ $ringCircumference }}" stroke-dashoffset="{{ $ringOffset }}"/>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-2xl font-semibold text-primary dark:text-dark-primary tabular-nums">{{ $progress }}<span class="text-sm text-secondary dark:text-dark-secondary">%</span></span>
                        <span class="text-[11px] text-secondary dark:text-dark-secondary">complete</span>
                    </div>
                </div>

                <div class="flex-1 min-w-0 text-center sm:text-left">
                    <p class="text-xs text-tertiary dark:text-dark-tertiary">{{ now()->format('l, j F') }}</p>
                    <h1 class="text-2xl sm:text-3xl font-semibold text-primary dark:text-dark-primary mt-1">{{ $greeting }}, {{ $firstName }}</h1>
                    <p class="text-sm text-secondary dark:text-dark-secondary mt-2 line-clamp-2">{{ $student->research_title ?? 'Your research title hasn’t been set yet.' }}</p>
                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-x-4 gap-y-1 mt-3 text-xs text-secondary dark:text-dark-secondary">
                        <span>{{ $student->programme?->code ?? $student->programme_name ?? 'No programme' }}</span>
                        @if($student->supervisor)
                            <span class="inline-flex items-center gap-1.5"><x-avatar :name="$student->supervisor->name" size="xs" /> {{ $student->supervisor->name }}</span>
                        @else
                            <span>No supervisor assigned</span>
                        @endif
                        @if($student->cosupervisor)
                            <span>Co-supervisor: {{ $student->cosupervisor->name }}</span>
                        @endif
                        @if($student->start_date)
                            <span>Started {{ $student->start_date->format('M j, Y') }}</span>
                        @endif
                        @if($student->expected_completion)
                            <span>Finish by {{ $student->expected_completion->format('M j, Y') }}</span>
                        @endif
                        <span>{{ $tasks->count() }} {{ \Illuminate\Support\Str::plural('task', $tasks->count()) }}</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2 sm:gap-3 mt-6">
                <a href="{{ route('reports.create', $student) }}" class="press flex flex-col sm:flex-row items-center justify-center gap-1.5 sm:gap-2 min-h-[44px] px-3 py-3 rounded-2xl bg-accent text-white text-sm font-semibold hover:bg-amber-700 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12h6m-3-3v6m5 6H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>New report</span>
                </a>
                <a href="{{ route('tasks.create', $student) }}" class="press flex flex-col sm:flex-row items-center justify-center gap-1.5 sm:gap-2 min-h-[44px] px-3 py-3 rounded-2xl bg-surface dark:bg-dark-surface text-primary dark:text-dark-primary text-sm font-medium hover:bg-border-light dark:hover:bg-dark-border">
                    <svg class="w-5 h-5 text-accent dark:text-dark-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 4v16m8-8H4"/></svg>
                    <span>New task</span>
                </a>
                <a href="{{ route('meetings.create', $student) }}" class="press flex flex-col sm:flex-row items-center justify-center gap-1.5 sm:gap-2 min-h-[44px] px-3 py-3 rounded-2xl bg-surface dark:bg-dark-surface text-primary dark:text-dark-primary text-sm font-medium hover:bg-border-light dark:hover:bg-dark-border">
                    <svg class="w-5 h-5 text-accent dark:text-dark-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Meeting</span>
                </a>
            </div>
        </section>

        {{-- Task status --}}
        <section aria-label="Tasks by status" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach($statusTiles as $tile)
                <a href="{{ route('tasks.index', [$student, 'status' => $tile['key']]) }}"
                   class="press group bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-4 hover:border-accent/30 hover:shadow-soft">
                    <div class="flex items-center gap-2 text-xs text-secondary dark:text-dark-secondary">
                        <span class="w-2 h-2 rounded-full {{ $tile['dot'] }}"></span>
                        {{ $tile['label'] }}
                    </div>
                    <p class="text-2xl font-semibold text-primary dark:text-dark-primary mt-2 tabular-nums">{{ $tasksByStatus->get($tile['key'], collect())->count() }}</p>
                </a>
            @endforeach
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6 min-w-0">
                {{-- Up next --}}
                <section class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                    <header class="flex items-center justify-between px-5 sm:px-6 py-4">
                        <div>
                            <h2 class="text-base font-semibold text-primary dark:text-dark-primary">Up next</h2>
                            <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">Tasks with the nearest due dates</p>
                        </div>
                        <a href="{{ route('tasks.index', $student) }}" class="press text-sm font-medium text-accent dark:text-dark-accent hover:text-amber-700 px-2 py-2 -mr-2 rounded-lg">All tasks</a>
                    </header>
                    @if($upcomingTasks->isEmpty())
                        <div class="px-6 pb-10 pt-4 text-center">
                            <div class="w-14 h-14 rounded-2xl bg-success/10 dark:bg-dark-success-light flex items-center justify-center mx-auto mb-4">
                                <svg class="w-7 h-7 text-success dark:text-dark-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <p class="text-sm font-medium text-primary dark:text-dark-primary">Nothing due soon</p>
                            <p class="text-xs text-secondary dark:text-dark-secondary mt-1">Add a task with a due date and it will show up here.</p>
                        </div>
                    @else
                        <ul class="divide-y divide-border-light dark:divide-dark-border border-t border-border-light dark:border-dark-border">
                            @foreach($upcomingTasks as $task)
                                @php $daysLeft = (int) now()->startOfDay()->diffInDays($task->due_date->copy()->startOfDay(), false); @endphp
                                <li>
                                    <a href="{{ route('tasks.show', [$student, $task]) }}" class="flex items-center gap-4 px-5 sm:px-6 py-3.5 min-h-[56px] hover:bg-surface dark:hover:bg-dark-surface active:bg-surface group">
                                        <div class="w-12 text-center shrink-0">
                                            <p class="text-[11px] font-medium text-secondary dark:text-dark-secondary">{{ $task->due_date->format('M') }}</p>
                                            <p class="text-lg font-semibold leading-tight text-primary dark:text-dark-primary tabular-nums">{{ $task->due_date->format('j') }}</p>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-primary dark:text-dark-primary truncate group-hover:text-accent">{{ $task->title }}</p>
                                            <p class="text-xs mt-0.5 {{ $daysLeft <= 2 ? 'text-danger dark:text-dark-danger' : 'text-secondary dark:text-dark-secondary' }}">
                                                {{ $daysLeft === 0 ? 'Due today' : ($daysLeft === 1 ? 'Due tomorrow' : 'In ' . $daysLeft . ' days') }}
                                                @if($task->milestone)<span class="text-tertiary dark:text-dark-tertiary"> · {{ $task->milestone->name }}</span>@endif
                                            </p>
                                        </div>
                                        <x-status-badge :status="$task->status" size="sm" />
                                        <svg class="w-4 h-4 text-tertiary dark:text-dark-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Reports --}}
                <section class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                    <header class="flex items-center justify-between px-5 sm:px-6 py-4">
                        <div>
                            <h2 class="text-base font-semibold text-primary dark:text-dark-primary">Progress reports</h2>
                            <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">Your latest submissions and drafts</p>
                        </div>
                        <a href="{{ route('reports.index', $student) }}" class="press text-sm font-medium text-accent dark:text-dark-accent hover:text-amber-700 px-2 py-2 -mr-2 rounded-lg">All reports</a>
                    </header>
                    @if($recentReports->isEmpty())
                        <div class="px-6 pb-10 pt-4 text-center">
                            <p class="text-sm font-medium text-primary dark:text-dark-primary">No reports yet</p>
                            <p class="text-xs text-secondary dark:text-dark-secondary mt-1 mb-4">A short weekly report keeps your supervisor in the loop.</p>
                            <a href="{{ route('reports.create', $student) }}" class="press inline-flex items-center gap-2 min-h-[44px] px-5 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700">Write your first report</a>
                        </div>
                    @else
                        <ul class="divide-y divide-border-light dark:divide-dark-border border-t border-border-light dark:border-dark-border">
                            @foreach($recentReports as $report)
                                <li>
                                    <a href="{{ route('reports.show', [$student, $report]) }}" class="flex items-center gap-4 px-5 sm:px-6 py-3.5 min-h-[56px] hover:bg-surface dark:hover:bg-dark-surface active:bg-surface group">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-primary dark:text-dark-primary truncate group-hover:text-accent">{{ $report->title }}</p>
                                            <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">{{ $report->type_label }} · {{ $report->created_at->diffForHumans() }}</p>
                                        </div>
                                        <x-status-badge :status="$report->status" size="sm" />
                                        <svg class="w-4 h-4 text-tertiary dark:text-dark-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            <div class="space-y-6 min-w-0">
                <x-deadline-risks :student="$student" :risks="$risks" />

                {{-- Milestones --}}
                @if($student->journey)
                <section class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                    <header class="flex items-center justify-between px-5 py-4">
                        <h2 class="text-base font-semibold text-primary dark:text-dark-primary">Next milestones</h2>
                        <a href="{{ route('milestones.index', $student) }}" class="press text-sm font-medium text-accent dark:text-dark-accent hover:text-amber-700 px-2 py-2 -mr-2">See all</a>
                    </header>
                    <ul class="px-5 pb-5 space-y-3">
                        @forelse($nextMilestones as $milestone)
                            <li class="flex items-baseline justify-between gap-3">
                                <span class="text-sm text-primary dark:text-dark-primary">{{ $milestone->name }}</span>
                                <span class="shrink-0 text-xs {{ $milestone->isOverdue() ? 'text-danger' : 'text-secondary dark:text-dark-secondary' }}">{{ $milestone->due_date?->format('j M Y') ?? 'No date' }}</span>
                            </li>
                        @empty
                            <li class="text-sm text-secondary dark:text-dark-secondary">All milestones are completed.</li>
                        @endforelse
                    </ul>
                </section>
                @endif

                {{-- Meetings --}}
                <section class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                    <header class="flex items-center justify-between px-5 py-4">
                        <h2 class="text-base font-semibold text-primary dark:text-dark-primary">Meetings</h2>
                        <a href="{{ route('meetings.index', $student) }}" class="press text-sm font-medium text-accent dark:text-dark-accent hover:text-amber-700 px-2 py-2 -mr-2 rounded-lg">See all</a>
                    </header>
                    @if($upcomingMeetings->isEmpty())
                        <div class="px-5 pb-6 text-center">
                            <p class="text-sm text-secondary dark:text-dark-secondary mb-3">No meetings scheduled</p>
                            <a href="{{ route('meetings.create', $student) }}" class="press inline-flex items-center justify-center w-full min-h-[44px] rounded-xl text-sm font-medium bg-surface dark:bg-dark-surface text-primary dark:text-dark-primary hover:bg-border-light dark:hover:bg-dark-border">Schedule a meeting</a>
                        </div>
                    @else
                        <ul class="px-2 pb-2 space-y-1">
                            @foreach($upcomingMeetings as $meeting)
                                <li>
                                    <a href="{{ route('meetings.show', [$student, $meeting]) }}" class="flex items-center gap-3 p-3 rounded-xl hover:bg-surface dark:hover:bg-dark-surface active:bg-surface group">
                                        <div class="w-11 h-11 rounded-xl bg-accent/10 dark:bg-dark-accent-light flex flex-col items-center justify-center shrink-0">
                                            <span class="text-[10px] font-semibold text-accent dark:text-dark-accent leading-none">{{ $meeting->scheduled_at->format('M') }}</span>
                                            <span class="text-base font-semibold text-primary dark:text-dark-primary leading-tight tabular-nums">{{ $meeting->scheduled_at->format('j') }}</span>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-medium text-primary dark:text-dark-primary truncate group-hover:text-accent">{{ $meeting->title }}</p>
                                            <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">{{ $meeting->scheduled_at->format('D · g:i A') }}</p>
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Publications --}}
                <section class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                    <header class="flex items-center justify-between px-5 py-4">
                        <h2 class="text-base font-semibold text-primary dark:text-dark-primary">Publications</h2>
                        <a href="{{ route('publications.index', $student) }}" class="press text-sm font-medium text-accent dark:text-dark-accent hover:text-amber-700 px-2 py-2 -mr-2 rounded-lg">See all</a>
                    </header>
                    @if($recentPublications->isEmpty())
                        <p class="px-5 pb-6 text-sm text-secondary dark:text-dark-secondary">No publications tracked yet.</p>
                    @else
                        <ul class="px-2 pb-2 space-y-1">
                            @foreach($recentPublications as $publication)
                                <li>
                                    <a href="{{ route('publications.index', $student) }}" class="block p-3 rounded-xl hover:bg-surface dark:hover:bg-dark-surface active:bg-surface group">
                                        <p class="text-sm font-medium text-primary dark:text-dark-primary line-clamp-2 group-hover:text-accent">{{ $publication->title }}</p>
                                        <div class="flex items-center justify-between gap-2 mt-1">
                                            <p class="text-xs text-secondary dark:text-dark-secondary truncate">{{ $publication->journal }}</p>
                                            <span class="shrink-0 rounded-full bg-surface dark:bg-dark-surface px-2 py-0.5 text-[11px] font-medium text-secondary dark:text-dark-secondary">{{ $publication->stage_label }}</span>
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <a href="{{ route('ai.chat') }}" class="press flex items-center gap-3 p-4 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border hover:border-accent/30 hover:shadow-soft group">
                    <div class="w-10 h-10 rounded-xl bg-accent/10 dark:bg-dark-accent-light flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-accent dark:text-dark-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-primary dark:text-dark-primary">Ask the AI assistant</p>
                        <p class="text-xs text-secondary dark:text-dark-secondary">Planning, writing and methodology help</p>
                    </div>
                    <svg class="w-4 h-4 text-tertiary dark:text-dark-tertiary group-hover:text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </div>
</x-layouts.app>
