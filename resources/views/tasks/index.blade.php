@php
    $statusLabels = [
        'planned' => 'Planned',
        'in_progress' => 'In Progress',
        'waiting_review' => 'For Review',
        'revision' => 'Revision',
        'completed' => 'Completed',
    ];
    $statusDots = [
        'planned' => 'bg-info',
        'in_progress' => 'bg-warning',
        'waiting_review' => 'bg-accent',
        'revision' => 'bg-purple-500',
        'completed' => 'bg-success',
        'backlog' => 'bg-tertiary',
    ];
    $priorityText = [
        'urgent' => 'text-danger',
        'high' => 'text-warning',
        'medium' => 'text-info',
        'low' => 'text-secondary dark:text-dark-secondary',
    ];
    $activeTab = request()->get('tab', 'list');
    $canComplete = auth()->user()->can('supervise', $student);
    $currentStatus = request()->get('status', 'all');
    $currentSort = request()->get('sort', 'sort_order') . ':' . request()->get('order', 'asc');
    $sortOptions = [
        'sort_order:asc' => 'Manual order',
        'due_date:asc' => 'Due soonest',
        'due_date:desc' => 'Due latest',
        'priority:desc' => 'Priority: high first',
        'priority:asc' => 'Priority: low first',
        'created_at:desc' => 'Newest first',
        'created_at:asc' => 'Oldest first',
    ];
@endphp

<x-layouts.app title="Tasks">
    <x-slot:header>Tasks</x-slot:header>

    <div x-data="{ activeTab: '{{ $activeTab }}' }"
         x-init="$watch('activeTab', t => { const u = new URL(window.location); if (t === 'list') u.searchParams.delete('tab'); else u.searchParams.set('tab', t); history.replaceState(null, '', u); })">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between mb-5">
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold text-primary dark:text-dark-primary">Tasks</h1>
            <p class="text-sm text-secondary dark:text-dark-secondary mt-1 truncate">
                {{ $student->user->name }} &middot; <span class="tabular-nums">{{ $tasks->total() }}</span> {{ \Illuminate\Support\Str::plural('task', $tasks->total()) }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <div class="seg" role="tablist" aria-label="Task views">
                <button type="button" role="tab" @click="activeTab = 'list'" :aria-selected="activeTab === 'list'" class="press min-h-[36px]">List</button>
                <button type="button" role="tab" @click="activeTab = 'kanban'" :aria-selected="activeTab === 'kanban'" class="press min-h-[36px]">Board</button>
                <button type="button" role="tab" @click="activeTab = 'gantt'" :aria-selected="activeTab === 'gantt'" class="press min-h-[36px]">Gantt</button>
            </div>
            <a href="{{ route('tasks.create', $student) }}"
               class="press inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-amber-700 shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span class="hidden sm:inline">New Task</span>
                <span class="sm:hidden">New</span>
            </a>
        </div>
    </div>

        {{-- List View --}}
        <div x-show="activeTab === 'list'" x-transition.opacity.duration.150ms>
            {{-- Search + sort --}}
            <form method="GET" action="{{ route('tasks.index', $student) }}" class="flex flex-col gap-2 sm:flex-row sm:items-center mb-3">
                @if($currentStatus !== 'all')
                    <input type="hidden" name="status" value="{{ $currentStatus }}">
                @endif
                <div class="relative flex-1">
                    <svg class="w-4 h-4 text-tertiary dark:text-dark-tertiary absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="{{ request()->get('search') }}" placeholder="Search tasks" aria-label="Search tasks"
                           class="field pl-10 min-h-[44px]">
                </div>
                <div class="flex items-center gap-2">
                    <label class="sr-only" for="task-sort">Sort</label>
                    <select id="task-sort" class="field min-h-[44px] sm:w-52"
                            @change="const [s, o] = $event.target.value.split(':'); $event.target.form.querySelector('[name=sort]').value = s; $event.target.form.querySelector('[name=order]').value = o; $event.target.form.submit()">
                        @foreach($sortOptions as $value => $label)
                            <option value="{{ $value }}" @selected($currentSort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="sort" value="{{ request()->get('sort', 'sort_order') }}">
                    <input type="hidden" name="order" value="{{ request()->get('order', 'asc') }}">
                </div>
            </form>

            {{-- Status chips --}}
            <div class="flex gap-2 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0 mb-4 scrollbar-thin" aria-label="Filter by status">
                @php $chipBase = 'press inline-flex items-center gap-1.5 shrink-0 min-h-[36px] px-3.5 rounded-full text-[13px] font-medium border'; @endphp
                <a href="{{ Request::fullUrlWithoutQuery(['status', 'page']) }}"
                   @if($currentStatus === 'all') aria-current="page" @endif
                   class="{{ $chipBase }} {{ $currentStatus === 'all' ? 'bg-primary text-white border-primary dark:bg-dark-primary dark:text-dark-bg dark:border-dark-primary' : 'bg-card dark:bg-dark-card text-secondary dark:text-dark-secondary border-border dark:border-dark-border hover:text-primary dark:hover:text-dark-primary' }}">
                    All
                </a>
                @foreach($statusLabels as $value => $label)
                    <a href="{{ Request::fullUrlWithQuery(['status' => $value, 'page' => null]) }}"
                       @if($currentStatus === $value) aria-current="page" @endif
                       class="{{ $chipBase }} {{ $currentStatus === $value ? 'bg-primary text-white border-primary dark:bg-dark-primary dark:text-dark-bg dark:border-dark-primary' : 'bg-card dark:bg-dark-card text-secondary dark:text-dark-secondary border-border dark:border-dark-border hover:text-primary dark:hover:text-dark-primary' }}">
                        <span class="w-2 h-2 rounded-full {{ $statusDots[$value] }}"></span>
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            @if(request()->filled('search'))
                <div class="flex items-center gap-2 mb-3 text-sm text-secondary dark:text-dark-secondary">
                    Results for <span class="font-medium text-primary dark:text-dark-primary">"{{ request()->get('search') }}"</span>
                    <a href="{{ Request::fullUrlWithoutQuery(['search', 'page']) }}" class="text-accent hover:text-amber-700 font-medium">Clear</a>
                </div>
            @endif

            {{-- Task rows --}}
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                <ul class="divide-y divide-border-light dark:divide-dark-border">
                    @forelse($tasks as $task)
                        @php
                            $overdue = $task->due_date && $task->due_date->isPast() && !$task->due_date->isToday() && $task->status !== 'completed';
                            $dueSoon = $task->due_date && !$overdue && $task->status !== 'completed' && $task->due_date->lte(now()->addDays(2)->endOfDay());
                        @endphp
                        <li x-data="taskRow({ id: {{ $task->id }}, status: @js($task->status), progress: {{ (int) $task->progress }} })"
                            class="group relative flex items-start gap-3 sm:gap-4 px-4 sm:px-5 py-3.5 hover:bg-surface/70 dark:hover:bg-dark-surface/60 transition-colors">

                            {{-- Done toggle --}}
                            <button type="button" @click="toggleDone()" :disabled="saving"
                                    :aria-pressed="status === 'completed'"
                                    :aria-label="isDone() ? 'Move back to in progress' : '{{ $canComplete ? 'Mark as done' : 'Send for review' }}'"
                                    title="{{ $canComplete ? 'Mark as done' : 'Send for review' }}"
                                    class="press -m-2 p-2 shrink-0 rounded-full disabled:opacity-60">
                                <span class="flex items-center justify-center w-6 h-6 rounded-full border-2 transition-colors"
                                      :class="status === 'completed' ? 'bg-success border-success text-white' : 'border-border dark:border-dark-border text-transparent group-hover:border-success/60'">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                </span>
                            </button>

                            {{-- Body --}}
                            <div class="flex-1 min-w-0">
                                <a href="{{ route('tasks.show', [$student, $task]) }}"
                                   class="block text-[15px] font-medium text-primary dark:text-dark-primary hover:text-accent transition-colors truncate"
                                   :class="status === 'completed' && 'line-through text-tertiary dark:text-dark-tertiary'">{{ $task->title }}</a>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-secondary dark:text-dark-secondary">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="statusDot()"></span>
                                        <span x-text="statusLabel()">{{ $statusLabels[$task->status] ?? ucfirst(str_replace('_', ' ', $task->status)) }}</span>
                                    </span>
                                    <span class="{{ $priorityText[$task->priority] ?? '' }} font-medium">{{ ucfirst($task->priority) }}</span>
                                    @if($task->due_date)
                                        <span class="{{ $overdue ? 'text-danger font-medium' : ($dueSoon ? 'text-warning font-medium' : '') }}">
                                            {{ $overdue ? 'Overdue · ' : 'Due ' }}{{ $task->due_date->isToday() ? 'today' : ($task->due_date->isTomorrow() ? 'tomorrow' : $task->due_date->format('j M')) }}
                                        </span>
                                    @endif
                                    @if($task->subtasks->count())
                                        <span>{{ $task->subtasks->where('status', 'completed')->count() }}/{{ $task->subtasks->count() }} subtasks</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Progress (tap to adjust) --}}
                            <div class="relative shrink-0" @click.outside="open = false">
                                <button type="button" @click="open = !open" :aria-expanded="open" aria-label="Update progress"
                                        class="press flex items-center gap-2 min-h-[44px] -my-1.5 px-2 rounded-xl hover:bg-surface dark:hover:bg-dark-surface">
                                    <span class="hidden sm:block w-20 h-1.5 rounded-full bg-border-light dark:bg-dark-border overflow-hidden">
                                        <span class="block h-full rounded-full transition-all duration-300"
                                              :class="progress >= 100 ? 'bg-success' : 'bg-accent'" :style="`width: ${progress}%`"></span>
                                    </span>
                                    <span class="text-xs font-semibold tabular-nums w-9 text-right"
                                          :class="progress >= 100 ? 'text-success' : 'text-primary dark:text-dark-primary'" x-text="progress + '%'">{{ (int) $task->progress }}%</span>
                                </button>
                                <div x-show="open" x-cloak x-transition.opacity.scale.origin.top.right.duration.150ms
                                     class="glass absolute right-0 top-full mt-1 z-30 rounded-2xl border border-border dark:border-dark-border shadow-xl p-2 w-56">
                                    <p class="px-1.5 pb-1.5 text-[11px] font-medium text-secondary dark:text-dark-secondary">Progress</p>
                                    <div class="grid grid-cols-5 gap-1">
                                        <template x-for="v in [0, 25, 50, 75, 100]" :key="v">
                                            <button type="button" @click="setProgress(v)"
                                                    class="press min-h-[36px] rounded-lg text-xs font-semibold tabular-nums"
                                                    :class="progress === v ? 'bg-accent text-white' : 'text-secondary dark:text-dark-secondary hover:bg-surface dark:hover:bg-dark-surface'"
                                                    x-text="v"></button>
                                        </template>
                                    </div>
                                    <div class="mt-2 pt-2 border-t border-border-light dark:border-dark-border grid gap-0.5">
                                        <a href="{{ route('tasks.show', [$student, $task]) }}" class="flex items-center min-h-[36px] px-2 rounded-lg text-sm text-primary dark:text-dark-primary hover:bg-surface dark:hover:bg-dark-surface">Open</a>
                                        <a href="{{ route('tasks.edit', [$student, $task]) }}" class="flex items-center min-h-[36px] px-2 rounded-lg text-sm text-primary dark:text-dark-primary hover:bg-surface dark:hover:bg-dark-surface">Edit</a>
                                        <form action="{{ route('tasks.destroy', [$student, $task]) }}" method="POST" onsubmit="return confirm('Delete this task? This cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-full flex items-center min-h-[36px] px-2 rounded-lg text-sm text-danger hover:bg-danger/5 text-left">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="flex flex-col items-center justify-center text-center py-14 px-6">
                            <div class="w-16 h-16 rounded-3xl bg-gradient-to-br from-accent/15 to-accent/5 flex items-center justify-center mb-5">
                                <svg class="w-8 h-8 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                </svg>
                            </div>
                            @if(request()->filled('search') || $currentStatus !== 'all')
                                <h3 class="text-base font-semibold text-primary dark:text-dark-primary mb-1">No matching tasks</h3>
                                <p class="text-sm text-secondary dark:text-dark-secondary max-w-xs mb-5">Try a different filter or search term.</p>
                                <a href="{{ route('tasks.index', $student) }}" class="press inline-flex items-center min-h-[40px] px-4 rounded-xl text-sm font-medium border border-border dark:border-dark-border text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary">Show all tasks</a>
                            @else
                                <h3 class="text-base font-semibold text-primary dark:text-dark-primary mb-1">No tasks yet</h3>
                                <p class="text-sm text-secondary dark:text-dark-secondary max-w-xs mb-5">Break your research into small tasks so you and your supervisor can track progress.</p>
                                <a href="{{ route('tasks.create', $student) }}" class="press inline-flex items-center gap-1.5 min-h-[40px] px-4 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-amber-700">Create your first task</a>
                            @endif
                        </li>
                    @endforelse
                </ul>

                @if($tasks->hasPages())
                    <div class="flex items-center justify-between gap-3 border-t border-border-light dark:border-dark-border px-4 sm:px-5 py-3">
                        <span class="text-xs text-secondary dark:text-dark-secondary tabular-nums">
                            {{ $tasks->firstItem() }}–{{ $tasks->lastItem() }} of {{ $tasks->total() }}
                        </span>
                        <div class="flex items-center gap-2">
                            @php $pgBtn = 'press inline-flex items-center min-h-[36px] px-3.5 rounded-xl text-sm font-medium border border-border dark:border-dark-border'; @endphp
                            @if($tasks->onFirstPage())
                                <span class="{{ $pgBtn }} text-tertiary dark:text-dark-tertiary">Previous</span>
                            @else
                                <a href="{{ $tasks->previousPageUrl() }}" class="{{ $pgBtn }} text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary hover:bg-surface dark:hover:bg-dark-surface">Previous</a>
                            @endif
                            @if($tasks->hasMorePages())
                                <a href="{{ $tasks->nextPageUrl() }}" class="{{ $pgBtn }} text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary hover:bg-surface dark:hover:bg-dark-surface">Next</a>
                            @else
                                <span class="{{ $pgBtn }} text-tertiary dark:text-dark-tertiary">Next</span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Kanban View -->
        <div x-show="activeTab === 'kanban'" x-transition.opacity.duration.150ms>
            @php
                $allTasks = $student->tasks()->whereNull('parent_id')->with('subtasks')->orderBy('sort_order')->get()->groupBy('status');
                $columns = [
                    'planned' => 'Planned',
                    'in_progress' => 'In Progress',
                    'waiting_review' => 'For Review',
                    'revision' => 'Revision',
                    'completed' => 'Completed',
                ];
                $columnColors = $statusDots;
                $nextStatus = [
                    'planned' => 'in_progress',
                    'in_progress' => 'waiting_review',
                    'waiting_review' => $canComplete ? 'completed' : null,
                    'revision' => 'waiting_review',
                    'completed' => null,
                ];
                $nextLabel = [
                    'in_progress' => 'Start',
                    'waiting_review' => 'Send for review',
                    'completed' => 'Mark complete',
                ];
            @endphp
            <p class="text-xs text-secondary dark:text-dark-secondary mb-3">Drag a card to another column, or use its button to move it forward.{{ $canComplete ? '' : ' Your supervisor marks tasks as completed.' }}</p>
            <div x-data="initKanbanBoard({ studentId: {{ $student->id }} })" x-init="init()" x-cloak
                 class="flex gap-3 sm:gap-4 overflow-x-auto pb-4 -mx-4 px-4 sm:mx-0 sm:px-0 snap-x snap-mandatory sm:snap-none scrollbar-thin">
                @foreach($columns as $status => $label)
                    <section class="flex-shrink-0 w-[82vw] max-w-[300px] sm:w-72 snap-start" aria-label="{{ $label }}">
                        <div class="flex items-center gap-2 px-1 mb-2">
                            <span class="w-2 h-2 rounded-full {{ $columnColors[$status] }}"></span>
                            <h3 class="text-sm font-semibold text-primary dark:text-dark-primary">{{ $label }}</h3>
                            <span class="column-count text-xs font-medium tabular-nums text-secondary dark:text-dark-secondary"
                                  x-text="columnCounts['{{ $status }}'] ?? {{ ($allTasks[$status] ?? collect())->count() }}">{{ ($allTasks[$status] ?? collect())->count() }}</span>
                        </div>
                        <div
                            data-kanban-column="{{ $status }}"
                            @if($status === 'completed' && !$canComplete) data-kanban-locked @endif
                            class="kanban-column space-y-2 min-h-[420px] p-2 rounded-2xl bg-border-light/60 dark:bg-dark-surface transition-colors"
                        >
                            @foreach(($allTasks[$status] ?? []) as $task)
                                <div
                                    class="kanban-card bg-card dark:bg-dark-card border border-border dark:border-dark-border rounded-xl p-3.5 shadow-soft dark:shadow-dark-soft hover:border-accent/30 transition-all cursor-grab active:cursor-grabbing"
                                    data-task-id="{{ $task->id }}"
                                    data-task-status="{{ $task->status }}"
                                >
                                    <a href="{{ route('tasks.show', [$student, $task]) }}" class="block text-sm font-medium text-primary dark:text-dark-primary hover:text-accent leading-snug">{{ $task->title }}</a>
                                    @if($task->description)
                                        <p class="text-xs text-secondary dark:text-dark-secondary mt-1 line-clamp-2">{{ \Illuminate\Support\Str::limit($task->description, 80) }}</p>
                                    @endif
                                    <div class="flex items-center gap-3 mt-2.5 text-xs">
                                        <span class="font-medium {{ $priorityText[$task->priority] ?? '' }}">{{ ucfirst($task->priority) }}</span>
                                        @if($task->due_date)
                                            @php $cardOverdue = $task->due_date->isPast() && !$task->due_date->isToday() && $task->status !== 'completed'; @endphp
                                            <span class="{{ $cardOverdue ? 'text-danger font-medium' : 'text-secondary dark:text-dark-secondary' }}">{{ $cardOverdue ? 'Overdue · ' : '' }}{{ $task->due_date->format('j M') }}</span>
                                        @endif
                                        <span class="ml-auto tabular-nums font-semibold {{ $task->progress >= 100 ? 'text-success' : 'text-secondary dark:text-dark-secondary' }}">{{ (int) $task->progress }}%</span>
                                    </div>
                                    <div class="mt-2 w-full h-1 rounded-full bg-border-light dark:bg-dark-border overflow-hidden">
                                        <div class="h-full rounded-full {{ $task->progress >= 100 ? 'bg-success' : 'bg-accent' }}" style="width: {{ (int) $task->progress }}%"></div>
                                    </div>
                                    @if($nextStatus[$status])
                                        <button
                                            type="button"
                                            @click="moveToNext({{ $task->id }}, '{{ $nextStatus[$status] }}')"
                                            :disabled="loading"
                                            class="press mt-3 w-full flex items-center justify-center gap-1.5 min-h-[40px] px-2 text-xs font-semibold rounded-xl bg-accent/10 text-accent hover:bg-accent/20 disabled:opacity-50 disabled:cursor-not-allowed"
                                        >
                                            <span>{{ $nextLabel[$nextStatus[$status]] ?? 'Move to ' . $columns[$nextStatus[$status]] }}</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            @push('styles')
            <style>
                /* Kanban drag and drop styles */
                .kanban-card {
                    user-select: none;
                    touch-action: none;
                }
                .kanban-ghost {
                    opacity: 0.35;
                    border-style: dashed;
                }
                .kanban-dragging {
                    cursor: grabbing !important;
                    box-shadow: 0 18px 40px -12px rgba(0, 0, 0, 0.25);
                    transform: scale(1.03);
                }
                .kanban-loading {
                    pointer-events: none;
                    opacity: 0.6;
                }
                .kanban-column.drag-over {
                    background: rgba(217, 119, 6, 0.08);
                    border-color: #D97706 !important;
                }
                @keyframes slideIn {
                    from { opacity: 0; transform: translateY(-10px); }
                    to { opacity: 1; transform: translateY(0); }
                }
                .kanban-card.animate-in {
                    animation: slideIn 0.2s ease-out;
                }
            </style>
            @endpush
        </div>

        <!-- Gantt Chart View -->
        <div x-show="activeTab === 'gantt'" class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
            <div x-data="ganttChartApp({{ $student->id }})" x-init="init()" x-cloak>
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-border dark:border-dark-border">
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="seg" role="tablist" aria-label="Gantt scale">
                            <button type="button" role="tab" @click="setView('Day')" :aria-selected="viewMode === 'Day'" class="press">Day</button>
                            <button type="button" role="tab" @click="setView('Week')" :aria-selected="viewMode === 'Week'" class="press">Week</button>
                            <button type="button" role="tab" @click="setView('Month')" :aria-selected="viewMode === 'Month'" class="press">Month</button>
                        </div>

                        <div class="hidden xl:flex items-center gap-3 text-xs text-secondary dark:text-dark-secondary">
                            <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full" style="background:#3B82F6"></span>Planned</span>
                            <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full" style="background:#F59E0B"></span>In Progress</span>
                            <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full" style="background:#F97316"></span>For Review</span>
                            <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full" style="background:#8B5CF6"></span>Revision</span>
                            <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full" style="background:#10B981"></span>Completed</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="openTaskModal()" class="press flex items-center gap-1.5 min-h-[36px] px-3.5 text-sm font-semibold rounded-xl bg-accent text-white hover:bg-amber-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            New Task
                        </button>
                        <button type="button" @click="refresh()" class="press p-2.5 text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary hover:bg-surface dark:hover:bg-dark-surface rounded-xl" title="Refresh" aria-label="Refresh">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div x-show="loading" class="flex flex-col items-center justify-center py-20">
                    <div class="relative">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-accent/20 to-accent/5 flex items-center justify-center">
                            <svg class="w-6 h-6 text-accent animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </div>
                    </div>
                    <p class="text-sm text-secondary dark:text-dark-secondary mt-4">Loading Gantt Chart...</p>
                </div>

                <div x-show="!loading" class="gantt-split-layout">
                    <div class="flex border-b border-border dark:border-dark-border bg-surface/60 dark:bg-dark-surface">
                        <div class="flex-shrink-0 w-[200px] sm:w-[260px] px-4 py-2.5 border-r border-border dark:border-dark-border">
                            <span class="text-xs font-medium text-secondary dark:text-dark-secondary">Task</span>
                        </div>
                        <div class="flex-1 px-4 py-2.5">
                            <span class="text-xs font-medium text-secondary dark:text-dark-secondary">Timeline</span>
                        </div>
                    </div>

                    <div class="flex" style="max-height: 560px;">
                        <div class="gantt-task-list flex-shrink-0 w-[200px] sm:w-[260px] border-r border-border dark:border-dark-border bg-card dark:bg-dark-card overflow-y-auto">
                            <template x-if="tasks.length === 0">
                                <div class="flex flex-col items-center justify-center py-16 text-center px-4">
                                    <h3 class="text-sm font-semibold text-primary dark:text-dark-primary mb-1">Nothing scheduled yet</h3>
                                    <p class="text-xs text-secondary dark:text-dark-secondary mb-4">Add a task with a start and due date to see it here.</p>
                                    <button type="button" @click="openTaskModal()" class="press inline-flex items-center gap-1.5 min-h-[36px] px-3.5 text-sm font-semibold rounded-xl bg-accent text-white hover:bg-amber-700">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        New Task
                                    </button>
                                </div>
                            </template>

                            <template x-for="task in tasks" :key="task.id">
                                <a :href="`/students/${studentId}/tasks/${task.task_id}`"
                                   class="gantt-task-row flex items-center gap-3 px-4 py-3 hover:bg-surface dark:hover:bg-dark-surface transition-colors border-b border-border-light dark:border-dark-border"
                                   style="min-height: 56px;">
                                    <span class="flex-shrink-0 w-2 h-2 rounded-full"
                                          :style="`background-color: ${statusColors[task.status] || '#9CA3AF'}`"></span>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-primary dark:text-dark-primary truncate" x-text="task.name"></p>
                                        <p class="text-xs text-secondary dark:text-dark-secondary" x-text="formatDateRange(task.start, task.end)"></p>
                                    </div>
                                    <span class="text-xs font-semibold tabular-nums text-secondary dark:text-dark-secondary" x-text="`${task.progress || 0}%`"></span>
                                </a>
                            </template>
                        </div>

                        <div class="gantt-timeline flex-1 overflow-auto bg-card dark:bg-dark-card">
                            <div id="gantt-chart-container" class="min-w-[1100px]" style="min-height: 400px; cursor: crosshair;" @click="handleTimelineClick"></div>
                        </div>
                    </div>
                </div>

                <div class="px-4 py-2.5 border-t border-border dark:border-dark-border text-xs text-secondary dark:text-dark-secondary">
                    Drag a bar's ends to change dates. Click an empty spot on the timeline to add a task there.
                </div>

            <!-- Task Creation Sheet -->
            <div x-show="showTaskModal" style="display: none;" x-cloak @keydown.escape.window="showTaskModal && closeTaskModal()">
                <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4">
                    <div x-show="showTaskModal" x-transition.opacity.duration.200ms class="absolute inset-0 bg-black/30" @click="closeTaskModal()"></div>

                    <div x-show="showTaskModal"
                         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
                         role="dialog" aria-modal="true" aria-labelledby="gantt-new-task-title"
                         class="relative bg-card dark:bg-dark-card rounded-t-3xl sm:rounded-2xl border border-border dark:border-dark-border shadow-2xl w-full sm:max-w-lg max-h-[92vh] overflow-y-auto">
                        <div class="sm:hidden flex justify-center pt-2.5"><span class="w-10 h-1.5 rounded-full bg-border dark:bg-dark-border"></span></div>
                        <div class="flex items-center justify-between px-5 sm:px-6 pt-3 sm:pt-5 pb-2">
                            <h3 id="gantt-new-task-title" class="text-lg font-semibold text-primary dark:text-dark-primary">New Task</h3>
                            <button type="button" @click="closeTaskModal()" aria-label="Close" class="press p-2 -mr-2 text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary hover:bg-surface dark:hover:bg-dark-surface rounded-full">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <form @submit.prevent="createTask()" class="px-5 sm:px-6 pb-6 space-y-5">
                            @csrf
                            <input type="hidden" name="student_id" :value="studentId">

                            <input type="text" name="title" x-model="newTask.title" required aria-label="Task title"
                                   placeholder="What needs to be done?"
                                   class="w-full bg-transparent border-0 border-b border-border dark:border-dark-border px-0 py-2 text-lg font-medium text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0 focus:border-accent">

                            <div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="gantt-start" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-1.5">Start</label>
                                        <input id="gantt-start" type="date" name="start_date" x-model="newTask.start_date" required class="field min-h-[44px]">
                                    </div>
                                    <div>
                                        <label for="gantt-due" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-1.5">Due</label>
                                        <input id="gantt-due" type="date" name="due_date" x-model="newTask.due_date" required class="field min-h-[44px]">
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    <template x-for="preset in datePresets" :key="preset.label">
                                        <button type="button" @click="applyDuePreset(preset)"
                                                class="press min-h-[32px] px-3 rounded-full text-xs font-medium border border-border dark:border-dark-border bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary hover:border-accent/40 hover:text-accent"
                                                x-text="preset.label"></button>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <span class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-1.5">Priority</span>
                                <div class="seg w-full grid grid-cols-4" role="radiogroup" aria-label="Priority">
                                    <template x-for="opt in priorityOptions" :key="opt.value">
                                        <button type="button" role="radio" @click="newTask.priority = opt.value"
                                                :aria-checked="newTask.priority === opt.value"
                                                class="press min-h-[36px] text-center"
                                                :class="newTask.priority === opt.value ? 'is-active ' + opt.text : ''"
                                                x-text="opt.label"></button>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <label for="gantt-desc" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-1.5">Notes <span class="text-tertiary dark:text-dark-tertiary font-normal">(optional)</span></label>
                                <textarea id="gantt-desc" name="description" x-model="newTask.description" rows="3" placeholder="Add details" class="field resize-none"></textarea>
                            </div>

                            @if(!empty($milestones) && count($milestones))
                                <div>
                                    <label for="gantt-milestone" class="block text-xs font-medium text-secondary dark:text-dark-secondary mb-1.5">Milestone <span class="text-tertiary dark:text-dark-tertiary font-normal">(optional)</span></label>
                                    <select id="gantt-milestone" name="milestone_id" x-model="newTask.milestone_id" class="field min-h-[44px]">
                                        <option value="">No milestone</option>
                                        @foreach($milestones as $milestone)
                                            <option value="{{ $milestone->id }}">{{ $milestone->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div x-show="taskError" x-cloak class="p-3 rounded-xl bg-danger/10 text-danger text-sm" role="alert">
                                <span x-text="taskError"></span>
                            </div>

                            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-1">
                                <button type="button" @click="closeTaskModal()" class="press min-h-[44px] px-5 text-sm font-medium text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary rounded-xl hover:bg-surface dark:hover:bg-dark-surface">
                                    Cancel
                                </button>
                                <button type="submit" :disabled="taskSubmitting || !newTask.title.trim()" class="press flex items-center justify-center gap-1.5 min-h-[44px] px-5 text-sm font-semibold rounded-xl bg-accent text-white hover:bg-amber-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                    <svg x-show="taskSubmitting" class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span x-text="taskSubmitting ? 'Adding…' : 'Add Task'">Add Task</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            </div>
        </div>

            @push('styles')
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/frappe-gantt@0.6.1/dist/frappe-gantt.min.css">
            <style>
                .gantt-task-list::-webkit-scrollbar { width: 6px; }
                .gantt-task-list::-webkit-scrollbar-track { background: transparent; }
                .gantt-task-list::-webkit-scrollbar-thumb { background-color: #E5E5E4; border-radius: 9999px; }
                .gantt-timeline::-webkit-scrollbar { width: 8px; height: 8px; }
                .gantt-timeline::-webkit-scrollbar-track { background: #FAFAF9; }
                .gantt-timeline::-webkit-scrollbar-thumb { background-color: #D6D3D1; border-radius: 9999px; }
                .gantt-task-row.active { background: rgba(217, 119, 6, 0.08); }
            </style>
            @endpush
        </div>

    @push('scripts')
    <script>
        const KANBAN_COLUMNS = {
            planned: { label: 'Planned', color: 'bg-info' },
            in_progress: { label: 'In Progress', color: 'bg-warning' },
            waiting_review: { label: 'For Review', color: 'bg-accent' },
            revision: { label: 'Revision', color: 'bg-purple-500' },
            completed: { label: 'Completed', color: 'bg-success' }
        };

        const DONE_STATUS = @js($canComplete ? 'completed' : 'waiting_review');

        document.addEventListener('alpine:init', () => {
            window.taskRow = function({ id, status, progress }) {
                const dots = { planned: 'bg-info', in_progress: 'bg-warning', waiting_review: 'bg-accent', revision: 'bg-purple-500', completed: 'bg-success', backlog: 'bg-tertiary' };
                return {
                    id, status, progress,
                    open: false,
                    saving: false,
                    statusLabel() { const s = this.status.replace(/_/g, ' '); return KANBAN_COLUMNS[this.status]?.label ?? (s.charAt(0).toUpperCase() + s.slice(1)); },
                    isDone() { return this.status === 'completed' || this.status === DONE_STATUS; },
                    statusDot() { return dots[this.status] ?? 'bg-tertiary'; },
                    async toggleDone() {
                        const prev = { status: this.status, progress: this.progress };
                        const next = this.isDone() ? 'in_progress' : DONE_STATUS;
                        this.status = next;
                        if (next === 'completed') this.progress = 100;
                        this.saving = true;
                        try {
                            const { data } = await axios.put('/api/tasks/' + this.id + '/status', { status: next });
                            if (data?.task) { this.status = data.task.status; this.progress = data.task.progress; }
                        } catch (e) {
                            Object.assign(this, prev);
                        } finally {
                            this.saving = false;
                        }
                    },
                    async setProgress(value) {
                        const prev = this.progress;
                        this.progress = value;
                        this.open = false;
                        this.saving = true;
                        try {
                            await axios.put('/api/tasks/' + this.id + '/progress', { progress: value });
                            if (value === 100 && !this.isDone()) {
                                const { data } = await axios.put('/api/tasks/' + this.id + '/status', { status: DONE_STATUS });
                                if (data?.task) this.status = data.task.status;
                            } else if (value > 0 && value < 100 && ['planned', 'backlog'].includes(this.status)) {
                                const { data } = await axios.put('/api/tasks/' + this.id + '/status', { status: 'in_progress' });
                                if (data?.task) this.status = data.task.status;
                            }
                        } catch (e) {
                            this.progress = prev;
                        } finally {
                            this.saving = false;
                        }
                    },
                };
            };

        // Gantt Chart Component for index page
            window.ganttChartApp = function(studentId) {
                return {
                    loading: true,
                    tasks: [],
                    ganttInstance: null,
                    studentId: studentId,
                    viewMode: 'Month',
                    taskStats: { total: 0, completed: 0, inProgress: 0 },
                    statusColors: {
                        'planned': '#3B82F6',
                        'in_progress': '#F59E0B',
                        'waiting_review': '#F97316',
                        'revision': '#8B5CF6',
                        'completed': '#10B981'
                    },
                    priorityOptions: [
                        { value: 'low',    label: 'Low',    text: '' },
                        { value: 'medium', label: 'Medium', text: '!text-info' },
                        { value: 'high',   label: 'High',   text: '!text-warning' },
                        { value: 'urgent', label: 'Urgent', text: '!text-danger' },
                    ],
                    datePresets: [
                        { label: 'Tomorrow',     days: 1 },
                        { label: 'Next week',    days: 7 },
                        { label: 'In 2 weeks',   days: 14 },
                        { label: 'In 1 month',   days: 30 },
                        { label: 'End of month', endOfMonth: true },
                    ],
                    showTaskModal: false,
                    taskSubmitting: false,
                    taskError: '',
                    newTask: {
                        title: '',
                        start_date: '',
                        due_date: '',
                        priority: 'medium',
                        status: 'planned',
                        description: '',
                        milestone_id: ''
                    },

                    init() {
                        this.loadGanttLibrary().then(() => {
                            return this.loadTasks();
                        }).then(() => {
                            this.loading = false;
                            this.$nextTick(() => {
                                this.renderGantt();
                            });
                        }).catch((error) => {
                            console.error('Gantt init failed:', error);
                            this.loading = false;
                        });
                    },

                    loadGanttLibrary() {
                        return new Promise((resolve, reject) => {
                            if (typeof Gantt !== 'undefined') {
                                resolve();
                                return;
                            }
                            const script = document.createElement('script');
                            script.src = 'https://cdn.jsdelivr.net/npm/frappe-gantt@0.6.1/dist/frappe-gantt.min.js';
                            script.onload = resolve;
                            script.onerror = reject;
                            document.head.appendChild(script);
                        });
                    },

                    async loadTasks() {
                        const response = await axios.get('/api/students/' + this.studentId + '/tasks/gantt');
                        this.tasks = response.data.sort((a, b) => {
                            if (a.start !== b.start) return new Date(a.start) - new Date(b.start);
                            return a.name.localeCompare(b.name);
                        });
                        this.taskStats = {
                            total: this.tasks.length,
                            completed: this.tasks.filter(t => t.progress === 100).length,
                            inProgress: this.tasks.filter(t => t.progress > 0 && t.progress < 100).length
                        };
                    },

                    renderGantt() {
                        const container = document.getElementById('gantt-chart-container');
                        if (!container) return;

                        container.innerHTML = '';

                        if (this.tasks.length === 0) return;

                        this.ganttInstance = new Gantt(container, this.tasks, {
                            view_mode: this.viewMode,
                            date_format: 'YYYY-MM-DD',
                            header_height: 48,
                            bar_height: 28,
                            bar_corner_radius: 4,
                            padding: 14,
                            on_date_change: (task, start, end) => this.handleDateChange(task, start, end),
                            on_progress_change: (task, progress) => this.handleProgressChange(task, progress),
                            on_click: (task) => {
                                const taskId = task.id ? task.id.replace('task-', '') : task.task_id;
                                if (taskId) {
                                    window.location.href = '/students/' + this.studentId + '/tasks/' + taskId;
                                }
                            }
                        });

                        this.applyCustomStyles();
                        this.$nextTick(() => this.initScrollSync());
                    },

                    handleDateChange(task, start, end) {
                        const startDate = start.toISOString().split('T')[0];
                        const dueDate = end.toISOString().split('T')[0];
                        const taskId = task.id.replace('task-', '');
                        axios.put('/api/tasks/' + taskId + '/dates', { start_date: startDate, due_date: dueDate })
                            .then(() => console.log('Dates updated'));
                    },

                    handleProgressChange(task, progress) {
                        const taskId = task.id.replace('task-', '');
                        axios.put('/api/tasks/' + taskId + '/progress', { progress })
                            .then(() => console.log('Progress updated'));
                    },

                    setView(mode) {
                        this.viewMode = mode;
                        if (this.ganttInstance) {
                            this.ganttInstance.change_view_mode(mode);
                        }
                    },

                    initScrollSync() {
                        const taskList = document.querySelector('.gantt-task-list');
                        const timeline = document.querySelector('.gantt-timeline');

                        if (!taskList || !timeline || taskList.dataset.scrollBound === 'true') {
                            return;
                        }

                        let syncing = false;

                        taskList.addEventListener('scroll', () => {
                            if (syncing) return;
                            syncing = true;
                            timeline.scrollTop = taskList.scrollTop;
                            requestAnimationFrame(() => { syncing = false; });
                        });

                        timeline.addEventListener('scroll', () => {
                            if (syncing) return;
                            syncing = true;
                            taskList.scrollTop = timeline.scrollTop;
                            requestAnimationFrame(() => { syncing = false; });
                        });

                        taskList.dataset.scrollBound = 'true';
                    },

                    applyCustomStyles() {
                        const styleId = 'gantt-custom-styles';
                        let styleEl = document.getElementById(styleId);

                        if (!styleEl) {
                            styleEl = document.createElement('style');
                            styleEl.id = styleId;
                            document.head.appendChild(styleEl);
                        }

                        styleEl.textContent =
                            '.gantt .bar { fill: #D97706; cursor: pointer; transition: fill 0.2s, filter 0.2s; }' +
                            '.gantt .bar:hover { filter: brightness(1.08); }' +
                            '.gantt-completed .bar { fill: #10B981; }' +
                            '.gantt-in-progress .bar { fill: #F59E0B; }' +
                            '.gantt-waiting-review .bar { fill: #F97316; }' +
                            '.gantt-revision .bar { fill: #8B5CF6; }' +
                            '.gantt-planned .bar { fill: #3B82F6; }' +
                            '.gantt .bar-label { display: none; }' +
                            '.gantt .grid-header { fill: #FAFAF9; stroke: #E5E5E4; }' +
                            '.gantt .grid-row { fill: transparent; }' +
                            '.gantt .grid-text { fill: #57534E; font-size: 11px; font-weight: 600; }' +
                            '.gantt .tick { stroke: #E7E5E4; }' +
                            '.dark .gantt .grid-header { fill: #1C1C1E; stroke: #2C2C2E; }' +
                            '.dark .gantt .grid-text, .dark .gantt .upper-text, .dark .gantt .lower-text { fill: #86868B; }' +
                            '.dark .gantt .tick, .dark .gantt .row-line { stroke: #2C2C2E; }' +
                            '.dark .gantt .today-highlight { fill: rgba(255,159,10,0.12); }';
                    },

                    formatDateRange(start, end) {
                        const startDate = new Date(start);
                        const endDate = new Date(end);

                        if (startDate.getMonth() === endDate.getMonth() && startDate.getFullYear() === endDate.getFullYear()) {
                            return startDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) + ' - ' + endDate.getDate();
                        }

                        return startDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) + ' - ' +
                            endDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                    },

                    refresh() {
                        this.loadTasks().then(() => this.$nextTick(() => this.renderGantt()));
                    },

                    applyDuePreset(preset) {
                        const fmt = (x) => x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0');
                        const now = new Date();
                        const target = preset.endOfMonth
                            ? new Date(now.getFullYear(), now.getMonth() + 1, 0)
                            : new Date(now.getFullYear(), now.getMonth(), now.getDate() + (preset.days || 0));
                        if (!this.newTask.start_date) this.newTask.start_date = fmt(now);
                        this.newTask.due_date = fmt(target);
                    },

                    // Task Modal Functions
                    openTaskModal(preselectedDate = null) {
                        this.showTaskModal = true;
                        this.taskError = '';

                        if (preselectedDate) {
                            this.newTask.start_date = preselectedDate;
                            this.newTask.due_date = preselectedDate;
                        } else {
                            // Default to today and 7 days from now
                            const today = new Date().toISOString().split('T')[0];
                            const nextWeek = new Date();
                            nextWeek.setDate(nextWeek.getDate() + 7);
                            this.newTask.start_date = today;
                            this.newTask.due_date = nextWeek.toISOString().split('T')[0];
                        }

                        // Focus on name field after modal opens
                        this.$nextTick(() => {
                            document.querySelector('input[name="title"]')?.focus();
                        });
                    },

                    closeTaskModal() {
                        this.showTaskModal = false;
                        this.taskError = '';
                        this.resetTaskForm();
                    },

                    resetTaskForm() {
                        this.newTask = {
                            title: '',
                            start_date: '',
                            due_date: '',
                            priority: 'medium',
                            status: 'planned',
                            description: '',
                            milestone_id: ''
                        };
                    },

                    async createTask() {
                        this.taskSubmitting = true;
                        this.taskError = '';

                        try {
                            const response = await axios.post('/students/' + this.studentId + '/tasks', this.newTask);

                            // Show notification
                            const notification = document.createElement('div');
                            notification.className = 'fixed bottom-4 right-4 px-4 py-3 rounded-xl shadow-lg text-sm font-medium z-50 flex items-center gap-2 bg-success text-white';
                            notification.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Task created successfully!';
                            document.body.appendChild(notification);
                            setTimeout(() => notification.remove(), 3000);

                            this.closeTaskModal();

                            // Reload tasks and re-render
                            await this.loadTasks();
                            this.renderGantt();
                        } catch (error) {
                            console.error('Task creation failed:', error);
                            this.taskError = error.response?.data?.message || 'Failed to create task. Please try again.';
                        } finally {
                            this.taskSubmitting = false;
                        }
                    },

                    // Handle click on timeline to create task
                    handleTimelineClick(event) {
                        // Check if click was on a task bar or empty space
                        const target = event.target;
                        if (target.closest('.bar-wrapper') || target.closest('.bar')) {
                            return; // Don't trigger if clicking on a task
                        }

                        // Get the clicked date from the Gantt chart
                        const container = document.getElementById('gantt-chart-container');
                        if (!container || !this.ganttInstance) return;

                        // Calculate the date from click position
                        const rect = container.getBoundingClientRect();
                        const clickX = event.clientX - rect.left + document.querySelector('.gantt-timeline')?.scrollLeft || 0;

                        // Estimate date from position (this is approximate)
                        const daysInView = this.getDaysInView();
                        const startDate = new Date(this.ganttInstance.gantt_start);
                        const dayWidth = rect.width / daysInView;
                        const dayOffset = Math.floor(clickX / dayWidth);

                        const clickedDate = new Date(startDate);
                        clickedDate.setDate(startDate.getDate() + dayOffset);

                        const dateStr = clickedDate.toISOString().split('T')[0];

                        // Open modal with pre-selected date
                        this.openTaskModal(dateStr);
                    },

                    getDaysInView() {
                        const start = new Date(this.ganttInstance.gantt_start);
                        const end = new Date(this.ganttInstance.gantt_end);
                        const diffTime = Math.abs(end - start);
                        return Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                    }
                };
            };
        });
    </script>
    @endpush
</x-layouts.app>
