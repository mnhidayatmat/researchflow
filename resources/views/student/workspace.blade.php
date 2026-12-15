{{-- Student Workspace: Apple-style tabbed workspace --}}
<x-layouts.app title="My Workspace" :header="'My Workspace'">
    <div x-data="{ tab: new URLSearchParams(window.location.search).get('tab') || 'overview' }"
         x-init="$watch('tab', v => { const u = new URL(window.location); u.searchParams.set('tab', v); window.history.replaceState({}, '', u); })">

        {{-- Breadcrumb --}}
        <div class="flex items-center gap-2 text-xs text-secondary mb-5">
            <a href="{{ route('student.dashboard') }}" class="hover:text-primary">Dashboard</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <span class="text-primary">Workspace</span>
        </div>

        {{-- Apple-style segmented tabs --}}
        @php
            $tabs = [
                ['key' => 'overview', 'label' => 'Overview', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                ['key' => 'tasks', 'label' => 'Tasks', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                ['key' => 'timeline', 'label' => 'Timeline', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['key' => 'reports', 'label' => 'Reports', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                ['key' => 'meetings', 'label' => 'Meetings', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ];
        @endphp
        <div class="flex items-center gap-1 bg-surface dark:bg-dark-surface rounded-xl p-1 border border-border dark:border-dark-border overflow-x-auto">
            @foreach($tabs as $t)
                <button @click="tab = '{{ $t['key'] }}'" type="button"
                        :class="tab === '{{ $t['key'] }}'
                            ? 'bg-card dark:bg-dark-card text-primary dark:text-dark-primary shadow-sm'
                            : 'text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary'"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium transition-all whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $t['icon'] }}"/>
                    </svg>
                    {{ $t['label'] }}
                </button>
            @endforeach
        </div>

        {{-- OVERVIEW --}}
        <div x-show="tab === 'overview'" x-cloak x-transition.opacity.duration.200ms class="mt-6 grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-xs font-medium text-secondary uppercase tracking-wide">Overall Progress</p>
                            <p class="text-3xl font-bold text-primary dark:text-dark-primary tabular-nums mt-1">{{ $student->overall_progress }}%</p>
                        </div>
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-accent/25 to-accent/5 flex items-center justify-center">
                            <svg class="w-7 h-7 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2"/>
                            </svg>
                        </div>
                    </div>
                    <div class="w-full h-2 bg-border-light dark:bg-dark-border rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-accent to-amber-500 rounded-full transition-all duration-700" style="width: {{ $student->overall_progress }}%"></div>
                    </div>

                    <div class="grid grid-cols-3 gap-3 mt-5">
                        <div class="p-4 rounded-xl bg-surface dark:bg-dark-surface text-center">
                            <p class="text-xl font-bold text-primary dark:text-dark-primary tabular-nums">{{ $tasks->where('status', 'completed')->count() }}</p>
                            <p class="text-[10px] text-secondary uppercase tracking-wide mt-1">Done</p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface dark:bg-dark-surface text-center">
                            <p class="text-xl font-bold text-warning tabular-nums">{{ $tasks->where('status', 'in_progress')->count() }}</p>
                            <p class="text-[10px] text-secondary uppercase tracking-wide mt-1">Active</p>
                        </div>
                        <div class="p-4 rounded-xl bg-surface dark:bg-dark-surface text-center">
                            <p class="text-xl font-bold text-info tabular-nums">{{ $tasks->where('status', 'waiting_review')->count() }}</p>
                            <p class="text-[10px] text-secondary uppercase tracking-wide mt-1">Review</p>
                        </div>
                    </div>
                </div>

                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                    <div class="px-6 py-4 border-b border-border dark:border-dark-border">
                        <h2 class="text-sm font-semibold text-primary dark:text-dark-primary">Recent Activity</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        @forelse($recentActivity ?? [] as $activity)
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 @if($activity['type'] === 'task') bg-accent/10 text-accent @elseif($activity['type'] === 'report') bg-info/10 text-info @else bg-success/10 text-success @endif">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary">{{ $activity['title'] }}</p>
                                    <p class="text-xs text-secondary mt-0.5">{{ $activity['time'] }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-secondary text-center py-2">No activity yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-3">
                    <p class="px-3 pt-2 pb-1 text-xs font-medium text-secondary uppercase tracking-wide">Quick Actions</p>
                    <a href="{{ route('tasks.create', $student) }}" class="flex items-center gap-3 p-3 rounded-xl hover:bg-surface dark:hover:bg-dark-surface transition-all active:scale-[0.98] group">
                        <div class="w-10 h-10 rounded-xl bg-accent/10 group-hover:bg-accent/20 flex items-center justify-center transition-colors">
                            <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        </div>
                        <div class="flex-1"><p class="text-sm font-medium text-primary dark:text-dark-primary">Add Task</p><p class="text-xs text-tertiary">Plan your next step</p></div>
                    </a>
                    <a href="{{ route('reports.create', $student) }}" class="flex items-center gap-3 p-3 rounded-xl hover:bg-surface dark:hover:bg-dark-surface transition-all active:scale-[0.98] group">
                        <div class="w-10 h-10 rounded-xl bg-info/10 group-hover:bg-info/20 flex items-center justify-center transition-colors">
                            <svg class="w-5 h-5 text-info" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <div class="flex-1"><p class="text-sm font-medium text-primary dark:text-dark-primary">New Report</p><p class="text-xs text-tertiary">Log this week's work</p></div>
                    </a>
                    <a href="{{ route('meetings.create', $student) }}" class="flex items-center gap-3 p-3 rounded-xl hover:bg-surface dark:hover:bg-dark-surface transition-all active:scale-[0.98] group">
                        <div class="w-10 h-10 rounded-xl bg-success/10 group-hover:bg-success/20 flex items-center justify-center transition-colors">
                            <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <div class="flex-1"><p class="text-sm font-medium text-primary dark:text-dark-primary">Schedule Meeting</p><p class="text-xs text-tertiary">Book your supervisor</p></div>
                    </a>
                </div>

                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                    <div class="px-6 py-4 border-b border-border dark:border-dark-border">
                        <h2 class="text-sm font-semibold text-primary dark:text-dark-primary">Upcoming Deadlines</h2>
                    </div>
                    <div class="p-5 space-y-3">
                        @forelse($upcomingDeadlines ?? [] as $deadline)
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl bg-surface dark:bg-dark-surface flex flex-col items-center justify-center shrink-0">
                                    <p class="text-sm font-bold text-primary dark:text-dark-primary leading-none">{{ $deadline['day'] }}</p>
                                    <p class="text-[9px] text-secondary uppercase mt-0.5">{{ $deadline['month'] }}</p>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $deadline['title'] }}</p>
                                    <p class="text-xs text-secondary">{{ $deadline['type'] }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-secondary text-center py-2">No upcoming deadlines.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- TASKS --}}
        <div x-show="tab === 'tasks'" x-cloak x-transition.opacity.duration.200ms class="mt-6">
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-10 text-center">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-accent/20 to-accent/5 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
                <h3 class="text-base font-semibold text-primary dark:text-dark-primary mb-1">Open the Task Board</h3>
                <p class="text-sm text-secondary max-w-sm mx-auto mb-5">Full list, Kanban and Gantt views live on the dedicated tasks page.</p>
                <a href="{{ route('tasks.index', $student) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 shadow-sm active:scale-95 transition-all">
                    Go to Tasks
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </a>
            </div>
        </div>

        {{-- TIMELINE --}}
        <div x-show="tab === 'timeline'" x-cloak x-transition.opacity.duration.200ms class="mt-6">
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-10 text-center">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-info/20 to-info/5 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-info" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <h3 class="text-base font-semibold text-primary dark:text-dark-primary mb-1">Research Timeline</h3>
                <p class="text-sm text-secondary max-w-sm mx-auto mb-5">Drag tasks on the Gantt chart to adjust dates visually.</p>
                <a href="{{ route('tasks.gantt', $student) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold bg-info text-white hover:bg-blue-700 shadow-sm active:scale-95 transition-all">
                    Open Gantt
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </a>
            </div>
        </div>

        {{-- REPORTS --}}
        <div x-show="tab === 'reports'" x-cloak x-transition.opacity.duration.200ms class="mt-6">
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-10 text-center">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-info/20 to-info/5 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-info" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <h3 class="text-base font-semibold text-primary dark:text-dark-primary mb-1">Progress Reports</h3>
                <p class="text-sm text-secondary max-w-sm mx-auto mb-5">Submit a new report or review ones you've already sent.</p>
                <div class="flex items-center justify-center gap-3">
                    <a href="{{ route('reports.index', $student) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-medium text-secondary border border-border hover:bg-surface transition-all active:scale-95">All reports</a>
                    <a href="{{ route('reports.create', $student) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold bg-info text-white hover:bg-blue-700 shadow-sm active:scale-95 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        New Report
                    </a>
                </div>
            </div>
        </div>

        {{-- MEETINGS --}}
        <div x-show="tab === 'meetings'" x-cloak x-transition.opacity.duration.200ms class="mt-6">
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-10 text-center">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-success/20 to-success/5 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <h3 class="text-base font-semibold text-primary dark:text-dark-primary mb-1">Supervision Meetings</h3>
                <p class="text-sm text-secondary max-w-sm mx-auto mb-5">Schedule a new session or review past minutes.</p>
                <div class="flex items-center justify-center gap-3">
                    <a href="{{ route('meetings.index', $student) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-medium text-secondary border border-border hover:bg-surface transition-all active:scale-95">All meetings</a>
                    <a href="{{ route('meetings.create', $student) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold bg-success text-white hover:bg-emerald-700 shadow-sm active:scale-95 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Schedule
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
