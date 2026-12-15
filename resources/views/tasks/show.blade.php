<x-layouts.app title="{{ $task->title }}">
    <x-slot:header>Task Detail</x-slot:header>

    <div class="max-w-3xl"
         x-data="taskShow({
             taskId: {{ $task->id }},
             initialProgress: {{ (int) $task->progress }},
             initialStatus: '{{ $task->status }}',
         })">
        {{-- Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between mb-5 sm:mb-6">
            <div class="min-w-0">
                <h2 class="text-base sm:text-lg font-semibold text-primary dark:text-dark-primary">{{ $task->title }}</h2>
                <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">Created {{ $task->created_at->diffForHumans() }} @if($task->assignedBy) by {{ $task->assignedBy->name }} @endif</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <x-button href="{{ route('tasks.edit', [$student, $task]) }}" variant="secondary" size="sm" class="flex-1 justify-center sm:flex-none">Edit</x-button>
                <form method="POST" action="{{ route('tasks.destroy', [$student, $task]) }}" onsubmit="return confirm('Delete this task?')" class="flex-1 sm:flex-none">
                    @csrf @method('DELETE')
                    <x-button type="submit" variant="ghost" size="sm" class="text-red-500 hover:text-red-700 w-full justify-center sm:w-auto">Delete</x-button>
                </form>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-4 sm:gap-6">
            <div class="lg:col-span-2 space-y-4 sm:space-y-5">
                {{-- Apple-style progress card (inline edit) --}}
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide">Progress</p>
                            <div class="flex items-baseline gap-2 mt-1">
                                <span class="text-3xl sm:text-4xl font-bold text-primary dark:text-dark-primary tabular-nums" x-text="progress + '%'"></span>
                                <span x-show="saving" x-cloak class="text-xs text-tertiary animate-pulse">Saving…</span>
                                <span x-show="justSaved" x-cloak x-transition.opacity.duration.500ms class="text-xs text-success inline-flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                    Saved
                                </span>
                            </div>
                        </div>
                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center shrink-0 transition-colors duration-300"
                             :class="progress === 100 ? 'bg-gradient-to-br from-success/25 to-success/10' : (progress >= 50 ? 'bg-gradient-to-br from-accent/25 to-accent/10' : 'bg-gradient-to-br from-info/20 to-info/5')">
                            <svg class="w-7 h-7 transition-colors duration-300"
                                 :class="progress === 100 ? 'text-success' : (progress >= 50 ? 'text-accent' : 'text-info')"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                      :d="progress === 100 ? 'M5 13l4 4L19 7' : 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'"/>
                            </svg>
                        </div>
                    </div>

                    {{-- iOS-style slider --}}
                    <input type="range" min="0" max="100" step="5" x-model.number="progress"
                           @input="onSlide()" @change="commit()"
                           class="apple-slider w-full"
                           :style="`--pct: ${progress}%`">

                    {{-- Quick chips --}}
                    <div class="mt-4 grid grid-cols-5 gap-2">
                        <template x-for="step in [0, 25, 50, 75, 100]" :key="step">
                            <button @click="setProgress(step)" type="button"
                                    class="py-2 rounded-xl text-xs font-semibold border transition-all active:scale-95"
                                    :class="progress === step
                                        ? 'bg-primary text-white border-primary dark:bg-dark-primary dark:text-dark-card dark:border-dark-primary'
                                        : 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary border-border dark:border-dark-border hover:border-accent/40 hover:text-accent'"
                                    x-text="step + '%'"></button>
                        </template>
                    </div>

                    {{-- Status segmented control + Mark Done --}}
                    <div class="mt-5 pt-5 border-t border-border dark:border-dark-border">
                        <p class="text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-2">Status</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <template x-for="opt in statusOptions" :key="opt.value">
                                <button @click="setStatus(opt.value)" type="button"
                                        class="px-3 py-1.5 rounded-full text-xs font-medium border transition-all active:scale-95 inline-flex items-center gap-1.5"
                                        :class="status === opt.value
                                            ? opt.active
                                            : 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary border-border dark:border-dark-border hover:text-primary dark:hover:text-dark-primary'">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="opt.dot"></span>
                                    <span x-text="opt.label"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <x-card title="Description">
                    <div class="text-sm text-secondary dark:text-dark-secondary leading-relaxed">
                        {!! nl2br(e($task->description ?? 'No description.')) !!}
                    </div>
                </x-card>

                @if($task->subtasks->count())
                    <x-card title="Subtasks">
                        @foreach($task->subtasks as $sub)
                            <div class="flex items-center justify-between gap-3 py-2.5 {{ !$loop->last ? 'border-b border-border dark:border-dark-border' : '' }}">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-2 h-2 rounded-full shrink-0 {{ $sub->status === 'completed' ? 'bg-green-500' : 'bg-gray-300 dark:bg-dark-border' }}"></div>
                                    <span class="text-sm truncate {{ $sub->status === 'completed' ? 'line-through text-secondary dark:text-dark-secondary' : 'text-primary dark:text-dark-primary' }}">{{ $sub->title }}</span>
                                </div>
                                <x-status-badge :status="$sub->status" size="sm" />
                            </div>
                        @endforeach
                    </x-card>
                @endif

                @if($task->revisions->count())
                    <x-card title="Revisions">
                        @foreach($task->revisions as $rev)
                            <div class="py-3 {{ !$loop->last ? 'border-b border-border dark:border-dark-border' : '' }}">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $rev->requestedBy->name }}</p>
                                    <x-status-badge :status="$rev->status" size="sm" />
                                </div>
                                <p class="text-sm text-secondary dark:text-dark-secondary">{{ $rev->description }}</p>
                                @foreach($rev->comments as $comment)
                                    <div class="ml-3 sm:ml-4 mt-2 pl-3 border-l-2 border-border dark:border-dark-border">
                                        <p class="text-xs text-secondary dark:text-dark-secondary"><strong>{{ $comment->user->name }}</strong> · {{ $comment->created_at->diffForHumans() }}</p>
                                        <p class="text-sm text-primary dark:text-dark-primary">{{ $comment->content }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </x-card>
                @endif
            </div>

            {{-- Sidebar --}}
            <div class="space-y-4">
                <x-card>
                    <div class="space-y-3">
                        <div>
                            <p class="text-xs text-secondary dark:text-dark-secondary uppercase tracking-wide">Priority</p>
                            <x-badge :color="match($task->priority) { 'urgent' => 'red', 'high' => 'orange', 'medium' => 'yellow', default => 'gray' }">{{ ucfirst($task->priority) }}</x-badge>
                        </div>
                        @if($task->milestone)
                            <div>
                                <p class="text-xs text-secondary dark:text-dark-secondary uppercase tracking-wide">Milestone</p>
                                <p class="text-sm text-primary dark:text-dark-primary">{{ $task->milestone->name }}</p>
                            </div>
                        @endif
                        @if($task->start_date)
                            <div>
                                <p class="text-xs text-secondary dark:text-dark-secondary uppercase tracking-wide">Start</p>
                                <p class="text-sm text-primary dark:text-dark-primary">{{ $task->start_date->format('d M Y') }}</p>
                            </div>
                        @endif
                        @if($task->due_date)
                            <div>
                                <p class="text-xs text-secondary dark:text-dark-secondary uppercase tracking-wide">Due</p>
                                <p class="text-sm text-primary dark:text-dark-primary">{{ $task->due_date->format('d M Y') }}</p>
                            </div>
                        @endif
                        @if($task->dependencies->count())
                            <div>
                                <p class="text-xs text-secondary dark:text-dark-secondary uppercase tracking-wide">Dependencies</p>
                                @foreach($task->dependencies as $dep)
                                    <a href="{{ route('tasks.show', [$student, $dep]) }}" class="text-xs text-accent hover:underline block">{{ $dep->title }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-card>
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
            window.taskShow = function ({ taskId, initialProgress, initialStatus }) {
                return {
                    taskId,
                    progress: initialProgress,
                    status: initialStatus,
                    saving: false,
                    justSaved: false,
                    debounceTimer: null,
                    savedTimer: null,
                    statusOptions: [
                        { value: 'planned', label: 'Planned', dot: 'bg-info', active: 'bg-info/15 text-info border-info/30' },
                        { value: 'in_progress', label: 'In Progress', dot: 'bg-warning', active: 'bg-warning/15 text-warning border-warning/30' },
                        { value: 'waiting_review', label: 'For Review', dot: 'bg-accent', active: 'bg-accent/15 text-accent border-accent/30' },
                        { value: 'revision', label: 'Revision', dot: 'bg-purple-500', active: 'bg-purple-500/15 text-purple-500 border-purple-500/30' },
                        { value: 'completed', label: 'Completed', dot: 'bg-success', active: 'bg-success/15 text-success border-success/30' },
                    ],

                    onSlide() {
                        clearTimeout(this.debounceTimer);
                        this.debounceTimer = setTimeout(() => this.commit(), 350);
                    },

                    setProgress(value) {
                        this.progress = value;
                        this.commit();
                        if (value === 100 && this.status !== 'completed') {
                            this.setStatus('completed', { skipProgress: true });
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
