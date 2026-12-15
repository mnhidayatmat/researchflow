@use('Illuminate\Support\Facades\URL')
<x-layouts.app title="Supervisor Dashboard" :header="'Dashboard'">
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
        $nameParts = preg_split('/\s+/', trim(auth()->user()->name));
        $nameParts = array_values(array_filter($nameParts, fn ($p) => ! preg_match('/^(dr|prof|assoc|associate|ir|ts|mr|mrs|ms|madam|puan|encik|professor)\.?$/i', $p)));
        $firstName = $nameParts[0] ?? auth()->user()->name;
        $attention = $stats['pending_reviews'] + $stats['tasks_waiting_review'] + $pendingApprovals->count();
    @endphp

    <div class="space-y-8">
        {{-- Large title --}}
        <header class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
            <div>
                <p class="text-xs font-medium text-tertiary dark:text-dark-tertiary">{{ now()->format('l, j F') }}</p>
                <h1 class="mt-1 text-2xl sm:text-[28px] font-semibold text-primary dark:text-dark-primary">{{ $greeting }}, {{ $firstName }}</h1>
                <p class="mt-1 text-sm text-secondary dark:text-dark-secondary">
                    @if($attention > 0)
                        {{ $attention }} {{ Str::plural('item', $attention) }} need your attention.
                    @else
                        You're all caught up.
                    @endif
                </p>
            </div>
        </header>

        {{-- Summary strip --}}
        <section aria-label="Summary">
            <div class="grid grid-cols-2 lg:grid-cols-4 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                @foreach([
                    ['label' => 'Students', 'value' => $stats['total_students'], 'href' => route('supervisor.students.index'), 'dot' => null],
                    ['label' => 'Active', 'value' => $stats['active_students'], 'href' => route('supervisor.students.index', ['status' => 'active']), 'dot' => 'bg-success'],
                    ['label' => 'Reports to review', 'value' => $stats['pending_reviews'], 'href' => '#reports', 'dot' => $stats['pending_reviews'] > 0 ? 'bg-warning' : null],
                    ['label' => 'Tasks to review', 'value' => $stats['tasks_waiting_review'], 'href' => '#tasks', 'dot' => $stats['tasks_waiting_review'] > 0 ? 'bg-info' : null],
                ] as $i => $stat)
                    <a href="{{ $stat['href'] }}"
                       class="press group block px-5 py-4 sm:px-6 sm:py-5 border-border dark:border-dark-border hover:bg-surface dark:hover:bg-dark-surface active:bg-surface {{ $i % 2 === 1 ? 'border-l' : '' }} {{ $i >= 2 ? 'border-t lg:border-t-0' : '' }} {{ $i === 2 ? 'lg:border-l' : '' }}">
                        <div class="flex items-center gap-1.5">
                            @if($stat['dot'])<span class="w-1.5 h-1.5 rounded-full {{ $stat['dot'] }}"></span>@endif
                            <p class="text-xs text-secondary dark:text-dark-secondary">{{ $stat['label'] }}</p>
                        </div>
                        <p class="mt-1 text-2xl font-semibold tabular-nums text-primary dark:text-dark-primary">{{ $stat['value'] }}</p>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Quick actions (mobile / tablet) --}}
        <nav class="flex gap-2 overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0 scrollbar-thin lg:hidden" aria-label="Quick actions">
            @foreach([
                ['label' => 'Students', 'href' => route('supervisor.students.index')],
                ['label' => 'Grants', 'href' => route('supervisor.grants.index')],
                ['label' => 'Publications', 'href' => route('supervisor.publications.index')],
                ['label' => 'Collaborators', 'href' => route('supervisor.collaborators.index')],
                ['label' => 'AI Assistant', 'href' => route('ai.chat')],
            ] as $action)
                <a href="{{ $action['href'] }}" class="chip press !py-2 !px-4 !text-[13px]">{{ $action['label'] }}</a>
            @endforeach
        </nav>

        {{-- Pending approvals --}}
        @if($pendingApprovals->count() > 0)
        <section>
            <div class="flex items-center justify-between">
                <h2 class="section-label">Awaiting your approval</h2>
                <span class="mb-2 inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-warning/10 text-warning text-[11px] font-semibold tabular-nums">{{ $pendingApprovals->count() }}</span>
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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 lg:gap-6">
            {{-- Students --}}
            <section class="lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="section-label">My students</h2>
                    @if($students->count() > 0)
                        <a href="{{ route('supervisor.students.index') }}" class="mb-2 px-1 text-[13px] font-medium text-accent hover:text-amber-700">See all</a>
                    @endif
                </div>
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                    @forelse($students as $s)
                        @php $progress = (int) ($s->overall_progress ?? 0); @endphp
                        <a href="{{ route('supervisor.students.show', $s) }}" class="group flex items-center gap-3 px-4 sm:px-5 py-3 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors">
                            <div class="relative shrink-0">
                                <x-avatar :name="$s->user->name" size="md" />
                                <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full ring-2 ring-card dark:ring-dark-card {{ $s->status === 'active' ? 'bg-success' : 'bg-tertiary' }}"></span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $s->user->name }}</p>
                                <p class="text-xs text-secondary dark:text-dark-secondary truncate">{{ $s->programme?->name ?? $s->programme_name ?? '—' }}</p>
                            </div>
                            <div class="hidden sm:block w-24 h-1 rounded-full bg-border-light dark:bg-dark-border overflow-hidden" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="h-full rounded-full bg-accent" style="width: {{ $progress }}%"></div>
                            </div>
                            <span class="w-9 text-right text-xs font-medium tabular-nums text-secondary dark:text-dark-secondary">{{ $progress }}%</span>
                            <svg class="w-4 h-4 text-tertiary/70 group-hover:text-tertiary transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @empty
                        <div class="px-6 py-12 text-center">
                            <p class="text-sm font-medium text-primary dark:text-dark-primary">No students yet</p>
                            <p class="mt-1 text-xs text-secondary dark:text-dark-secondary">Students appear here once they're assigned to you.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <div class="space-y-8">
                {{-- Reports to review --}}
                <section id="reports" class="scroll-mt-24">
                    <div class="flex items-center justify-between">
                        <h2 class="section-label">Reports to review</h2>
                        <span class="mb-2 px-1 text-[11px] font-medium tabular-nums text-tertiary">{{ $pendingReports->count() }}</span>
                    </div>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                        <div class="max-h-[320px] overflow-y-auto scrollbar-thin divide-y divide-border-light dark:divide-dark-border">
                            @forelse($pendingReports as $report)
                                <a href="{{ route('reports.show', [$report->student_id, $report]) }}" class="group flex items-center gap-3 px-4 py-3 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors">
                                    <span class="w-1.5 h-1.5 rounded-full bg-warning shrink-0"></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $report->title }}</p>
                                        <p class="text-xs text-secondary dark:text-dark-secondary truncate">{{ $report->student->user->name }} · {{ $report->submitted_at?->diffForHumans() ?? 'Recently' }}</p>
                                    </div>
                                    <svg class="w-4 h-4 text-tertiary/70 group-hover:text-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            @empty
                                <div class="px-4 py-8 text-center">
                                    <svg class="mx-auto w-6 h-6 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <p class="mt-2 text-xs text-secondary dark:text-dark-secondary">No reports waiting</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </section>

                {{-- Shortcuts (desktop) --}}
                <section class="hidden lg:block">
                    <h2 class="section-label">Shortcuts</h2>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                        @foreach([
                            ['label' => 'Grants', 'href' => route('supervisor.grants.index'), 'tint' => 'bg-info', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                            ['label' => 'Publications', 'href' => route('supervisor.publications.index'), 'tint' => 'bg-warning', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                            ['label' => 'Collaborators', 'href' => route('supervisor.collaborators.index'), 'tint' => 'bg-accent', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                            ['label' => 'AI Assistant', 'href' => route('ai.chat'), 'tint' => 'bg-success', 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
                        ] as $link)
                            <a href="{{ $link['href'] }}" class="group flex items-center gap-3 px-4 py-2.5 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors">
                                <span class="w-7 h-7 rounded-lg {{ $link['tint'] }} flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $link['icon'] }}"/></svg>
                                </span>
                                <span class="flex-1 text-sm text-primary dark:text-dark-primary">{{ $link['label'] }}</span>
                                <svg class="w-4 h-4 text-tertiary/70 group-hover:text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>

        {{-- Tasks waiting review --}}
        @if($tasksForReview->count() > 0)
        <section id="tasks" class="scroll-mt-24">
            <div class="flex items-center justify-between">
                <h2 class="section-label">Tasks waiting for review</h2>
                <span class="mb-2 px-1 text-[11px] font-medium tabular-nums text-tertiary">{{ $tasksForReview->count() }}</span>
            </div>
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                @foreach($tasksForReview as $task)
                    @php $overdue = $task->due_date && $task->due_date->isPast(); @endphp
                    <a href="{{ route('tasks.show', [$task->student_id, $task]) }}" class="group flex items-center gap-3 px-4 sm:px-5 py-3 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $task->title }}</p>
                            <p class="text-xs text-secondary dark:text-dark-secondary truncate">
                                {{ $task->student->user->name }}
                                @if($task->due_date)
                                    · <span class="{{ $overdue ? 'text-danger' : '' }}">Due {{ $task->due_date->format('j M') }}</span>
                                @endif
                            </p>
                        </div>
                        <x-status-badge :status="$task->status" size="sm" />
                        <svg class="w-4 h-4 text-tertiary/70 group-hover:text-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @endforeach
            </div>
        </section>
        @endif
    </div>
</x-layouts.app>
