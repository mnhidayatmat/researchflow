<x-layouts.app title="{{ $task->title }}">
    <x-slot:header>Task Detail</x-slot:header>

    @php
        $priorityTone = match ($task->priority) {
            'urgent' => 'text-danger dark:text-dark-danger',
            'high' => 'text-warning dark:text-dark-warning',
            'medium' => 'text-info dark:text-dark-info',
            default => 'text-secondary dark:text-dark-secondary',
        };
        $isOverdue = $task->due_date && $task->status !== 'completed' && $task->due_date->isPast() && ! $task->due_date->isToday();
    @endphp

    <div class="max-w-5xl mx-auto"
         x-data="taskShow({
             taskId: {{ $task->id }},
             initialProgress: {{ (int) $task->progress }},
             initialStatus: '{{ $task->status }}',
             canComplete: @js(auth()->user()->can('review', $task)),
         })">
        <a href="{{ route('tasks.index', $student) }}" class="press inline-flex items-center gap-1 text-sm text-accent dark:text-dark-accent hover:text-amber-700 -ml-1 px-1 py-1 rounded-lg">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Tasks
        </a>

        <div class="flex items-start justify-between gap-4 mt-3 mb-6">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold text-primary dark:text-dark-primary break-words">{{ $task->title }}</h1>
                <p class="text-sm text-secondary dark:text-dark-secondary mt-1">
                    {{ $student->user->name }} · Created {{ $task->created_at->diffForHumans() }}@if($task->assignedBy) by {{ $task->assignedBy->name }}@endif
                </p>
            </div>
            <a href="{{ route('tasks.edit', [$student, $task]) }}" class="press shrink-0 inline-flex items-center px-4 py-2 rounded-full text-sm font-medium bg-surface dark:bg-dark-surface text-primary dark:text-dark-primary border border-border dark:border-dark-border hover:bg-border-light dark:hover:bg-dark-border">Edit</a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <div class="lg:col-span-2 space-y-6 min-w-0">
                <section>
                    <h2 class="section-label">Progress</h2>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                        <div class="flex items-baseline gap-2">
                            <span class="text-4xl font-semibold text-primary dark:text-dark-primary tabular-nums" x-text="progress + '%'"></span>
                            <span x-show="saving" x-cloak class="text-xs text-tertiary">Saving…</span>
                            <span x-show="justSaved" x-cloak x-transition.opacity.duration.500ms class="text-xs text-success inline-flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                Saved
                            </span>
                        </div>

                        <input type="range" min="0" max="100" step="5" x-model.number="progress"
                               @input="onSlide()" @change="commit()"
                               aria-label="Progress"
                               class="apple-slider w-full mt-5"
                               :style="`--pct: ${progress}%`">

                        <div class="seg w-full mt-4">
                            <template x-for="step in [0, 25, 50, 75, 100]" :key="step">
                                <button @click="setProgress(step)" type="button" class="flex-1 tabular-nums"
                                        :aria-selected="progress === step ? 'true' : 'false'"
                                        x-text="step + '%'"></button>
                            </template>
                        </div>
                    </div>
                </section>

                <section>
                    <h2 class="section-label">Status</h2>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="opt in statusOptions" :key="opt.value">
                            <button @click="setStatus(opt.value)" type="button"
                                    class="press chip"
                                    :class="status === opt.value ? 'is-active' : ''"
                                    :aria-pressed="status === opt.value ? 'true' : 'false'">
                                <span class="w-1.5 h-1.5 rounded-full" :class="opt.dot"></span>
                                <span x-text="opt.label"></span>
                            </button>
                        </template>
                    </div>
                </section>

                <section>
                    <h2 class="section-label">Description</h2>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                        @if(filled($task->description))
                            <div class="text-[15px] leading-7 text-primary dark:text-dark-primary whitespace-pre-wrap break-words">{{ $task->description }}</div>
                        @else
                            <p class="text-sm text-tertiary dark:text-dark-tertiary">No description. <a href="{{ route('tasks.edit', [$student, $task]) }}" class="text-accent dark:text-dark-accent hover:text-amber-700">Add one</a></p>
                        @endif
                    </div>
                </section>

                @if($task->subtasks->count())
                    <section>
                        <div class="flex items-baseline justify-between">
                            <h2 class="section-label">Subtasks</h2>
                            <span class="text-xs text-tertiary dark:text-dark-tertiary tabular-nums px-1 mb-2">{{ $task->subtasks->where('status', 'completed')->count() }} of {{ $task->subtasks->count() }}</span>
                        </div>
                        <ul class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border divide-y divide-border-light dark:divide-dark-border overflow-hidden">
                            @foreach($task->subtasks as $sub)
                                <li>
                                    <a href="{{ route('tasks.show', [$student, $sub]) }}" class="flex items-center gap-3 px-5 py-3.5 min-h-[52px] hover:bg-surface dark:hover:bg-dark-surface group">
                                        @if($sub->status === 'completed')
                                            <span class="w-5 h-5 rounded-full bg-success flex items-center justify-center shrink-0"><svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg></span>
                                        @else
                                            <span class="w-5 h-5 rounded-full border-2 border-border dark:border-dark-border shrink-0"></span>
                                        @endif
                                        <span class="flex-1 min-w-0 text-sm truncate {{ $sub->status === 'completed' ? 'line-through text-tertiary dark:text-dark-tertiary' : 'text-primary dark:text-dark-primary' }}">{{ $sub->title }}</span>
                                        <x-status-badge :status="$sub->status" size="sm" />
                                        <svg class="w-4 h-4 text-tertiary dark:text-dark-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if($task->revisions->count())
                    <section>
                        <h2 class="section-label">Revisions</h2>
                        <ul class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border divide-y divide-border-light dark:divide-dark-border">
                            @foreach($task->revisions as $rev)
                                <li class="px-5 py-4">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $rev->requestedBy->name }}</p>
                                        <x-status-badge :status="$rev->status" size="sm" />
                                    </div>
                                    <p class="text-sm text-secondary dark:text-dark-secondary mt-1">{{ $rev->description }}</p>
                                    @foreach($rev->comments as $comment)
                                        <div class="mt-3 pl-3 border-l-2 border-border-light dark:border-dark-border">
                                            <p class="text-xs text-tertiary dark:text-dark-tertiary"><span class="font-medium text-secondary dark:text-dark-secondary">{{ $comment->user->name }}</span> · {{ $comment->created_at->diffForHumans() }}</p>
                                            <p class="text-sm text-primary dark:text-dark-primary mt-0.5">{{ $comment->content }}</p>
                                        </div>
                                    @endforeach
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <div class="space-y-6 min-w-0">
                <section>
                    <h2 class="section-label">Details</h2>
                    <dl class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border divide-y divide-border-light dark:divide-dark-border text-sm">
                        <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                            <dt class="text-secondary dark:text-dark-secondary">Priority</dt>
                            <dd class="font-medium {{ $priorityTone }}">{{ ucfirst($task->priority ?? 'medium') }}</dd>
                        </div>
                        @if($task->milestone)
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                                <dt class="text-secondary dark:text-dark-secondary">Milestone</dt>
                                <dd class="text-primary dark:text-dark-primary text-right truncate">{{ $task->milestone->name }}</dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                            <dt class="text-secondary dark:text-dark-secondary">Start</dt>
                            <dd class="text-primary dark:text-dark-primary tabular-nums">{{ $task->start_date?->format('j M Y') ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                            <dt class="text-secondary dark:text-dark-secondary">Due</dt>
                            <dd class="tabular-nums text-right {{ $isOverdue ? 'text-danger dark:text-dark-danger font-medium' : 'text-primary dark:text-dark-primary' }}">
                                {{ $task->due_date?->format('j M Y') ?? '—' }}
                                @if($isOverdue)<span class="block text-xs font-normal">Overdue</span>@endif
                            </dd>
                        </div>
                        @if($task->estimated_hours)
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                                <dt class="text-secondary dark:text-dark-secondary">Estimate</dt>
                                <dd class="text-primary dark:text-dark-primary tabular-nums">{{ rtrim(rtrim(number_format($task->estimated_hours, 1), '0'), '.') }} h</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                @if($task->dependencies->count())
                    <section>
                        <h2 class="section-label">Depends on</h2>
                        <ul class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border divide-y divide-border-light dark:divide-dark-border overflow-hidden">
                            @foreach($task->dependencies as $dep)
                                <li>
                                    <a href="{{ route('tasks.show', [$student, $dep]) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-surface dark:hover:bg-dark-surface">
                                        <span class="flex-1 min-w-0 text-sm text-primary dark:text-dark-primary truncate">{{ $dep->title }}</span>
                                        <svg class="w-4 h-4 text-tertiary dark:text-dark-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <form method="POST" action="{{ route('tasks.destroy', [$student, $task]) }}" onsubmit="return confirm('Delete this task? This cannot be undone.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="press w-full px-5 py-3 rounded-2xl text-sm font-medium text-danger dark:text-dark-danger bg-card dark:bg-dark-card border border-border dark:border-dark-border hover:bg-danger/5">Delete Task</button>
                </form>
            </div>
        </div>
    </div>

    @push('styles')
    <style>
        /* Apple-style slider */
        .apple-slider {
            -webkit-appearance: none;
            appearance: none;
            height: 8px;
            border-radius: 9999px;
            background: linear-gradient(to right,
                #D97706 0%, #D97706 var(--pct, 0%),
                #E5E5E4 var(--pct, 0%), #E5E5E4 100%);
            outline: none;
            transition: background 150ms ease;
        }
        .dark .apple-slider {
            background: linear-gradient(to right,
                #FF9F0A 0%, #FF9F0A var(--pct, 0%),
                #2C2C2E var(--pct, 0%), #2C2C2E 100%);
        }
        .apple-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 28px;
            height: 28px;
            border-radius: 9999px;
            background: #ffffff;
            border: 1px solid rgba(0,0,0,0.08);
            box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 3px 8px rgba(0,0,0,0.06);
            cursor: grab;
            transition: transform 120ms ease, box-shadow 120ms ease;
        }
        .apple-slider::-webkit-slider-thumb:active {
            transform: scale(1.12);
            cursor: grabbing;
            box-shadow: 0 2px 6px rgba(0,0,0,0.18), 0 6px 14px rgba(0,0,0,0.10);
        }
        .apple-slider::-moz-range-thumb {
            width: 28px;
            height: 28px;
            border-radius: 9999px;
            background: #ffffff;
            border: 1px solid rgba(0,0,0,0.08);
            box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 3px 8px rgba(0,0,0,0.06);
            cursor: grab;
        }
        .dark .apple-slider::-webkit-slider-thumb,
        .dark .apple-slider::-moz-range-thumb {
            background: #F5F5F7;
            border-color: rgba(0,0,0,0.3);
        }
    </style>
    @endpush

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            window.taskShow = function ({ taskId, initialProgress, initialStatus, canComplete }) {
                return {
                    taskId,
                    progress: initialProgress,
                    status: initialStatus,
                    saving: false,
                    justSaved: false,
                    debounceTimer: null,
                    savedTimer: null,
                    statusOptions: [
                        { value: 'backlog', label: 'Backlog', dot: 'bg-tertiary', active: '' },
                        { value: 'planned', label: 'Planned', dot: 'bg-info', active: 'bg-info/15 text-info border-info/30' },
                        { value: 'in_progress', label: 'In Progress', dot: 'bg-warning', active: 'bg-warning/15 text-warning border-warning/30' },
                        { value: 'waiting_review', label: 'For Review', dot: 'bg-accent', active: 'bg-accent/15 text-accent border-accent/30' },
                        { value: 'revision', label: 'Revision', dot: 'bg-purple-500', active: 'bg-purple-500/15 text-purple-500 border-purple-500/30' },
                        { value: 'completed', label: 'Completed', dot: 'bg-success', active: 'bg-success/15 text-success border-success/30' },
                    ].filter(opt => opt.value !== 'completed' || canComplete || initialStatus === 'completed'),

                    onSlide() {
                        clearTimeout(this.debounceTimer);
                        this.debounceTimer = setTimeout(() => this.commit(), 350);
                    },

                    setProgress(value) {
                        this.progress = value;
                        this.commit();
                        const doneStatus = canComplete ? 'completed' : 'waiting_review';
                        if (value === 100 && !['completed', doneStatus].includes(this.status)) {
                            this.setStatus(doneStatus, { skipProgress: true });
                        }
                    },

                    async commit() {
                        clearTimeout(this.debounceTimer);
                        this.saving = true;
                        this.justSaved = false;
                        try {
                            await axios.put('/api/tasks/' + this.taskId + '/progress', { progress: this.progress });
                            this.flashSaved();
                        } catch (e) {
                            console.error('Failed to update progress', e);
                        } finally {
                            this.saving = false;
                        }
                    },

                    async setStatus(value, opts = {}) {
                        const prev = this.status;
                        this.status = value;
                        this.saving = true;
                        this.justSaved = false;
                        try {
                            const res = await axios.put('/api/tasks/' + this.taskId + '/status', { status: value });
                            if (res.data?.task && !opts.skipProgress) {
                                this.progress = res.data.task.progress;
                            }
                            this.flashSaved();
                        } catch (e) {
                            console.error('Failed to update status', e);
                            this.status = prev;
                        } finally {
                            this.saving = false;
                        }
                    },

                    flashSaved() {
                        clearTimeout(this.savedTimer);
                        this.justSaved = true;
                        this.savedTimer = setTimeout(() => this.justSaved = false, 1600);
                    },
                };
            };
        });
    </script>
    @endpush
</x-layouts.app>
