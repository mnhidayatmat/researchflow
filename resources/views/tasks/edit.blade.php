<x-layouts.app title="Edit Task">
    <x-slot:header>Edit Task</x-slot:header>

    <div class="max-w-2xl mx-auto"
         x-data="taskForm({
             priority: '{{ old('priority', $task->priority) }}',
             status: '{{ old('status', $task->status) }}',
             canComplete: @js(auth()->user()->can('review', $task)),
             startDate: '{{ old('start_date', $task->start_date?->format('Y-m-d')) }}',
             dueDate: '{{ old('due_date', $task->due_date?->format('Y-m-d')) }}',
             progress: {{ (int) old('progress', $task->progress) }},
         })">
        <form method="POST" action="{{ route('tasks.update', [$student, $task]) }}" class="space-y-5">
            @csrf @method('PUT')

            {{-- Title card --}}
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                <label for="title" class="block text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-2">Task Title</label>
                <input type="text" name="title" id="title" required
                       value="{{ old('title', $task->title) }}"
                       class="w-full bg-transparent border-0 px-0 py-1 text-xl sm:text-2xl font-semibold text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0">
                @error('title')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror

                <div class="mt-4">
                    <textarea name="description" rows="4"
                              placeholder="Add a description…"
                              class="w-full bg-transparent border-0 px-0 py-0 text-sm text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0 resize-none">{{ old('description', $task->description) }}</textarea>
                </div>
            </div>

            {{-- Status segmented control --}}
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                <label class="block text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-3">Status</label>
                <input type="hidden" name="status" :value="status">
                <div class="flex flex-wrap gap-2">
                    <template x-for="opt in statusOptions" :key="opt.value">
                        <button type="button" @click="status = opt.value"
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

            {{-- Priority segmented control --}}
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                <label class="block text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-3">Priority</label>
                <input type="hidden" name="priority" :value="priority">
                <div class="grid grid-cols-4 gap-1 bg-surface dark:bg-dark-surface border border-border dark:border-dark-border rounded-xl p-1">
                    <template x-for="opt in priorityOptions" :key="opt.value">
                        <button type="button" @click="priority = opt.value"
                                class="px-2 py-2 rounded-lg text-xs font-semibold transition-all active:scale-95"
                                :class="priority === opt.value
                                    ? opt.active + ' shadow-sm'
                                    : 'text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary'">
                            <span x-text="opt.label"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Progress slider --}}
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                <div class="flex items-center justify-between mb-3">
                    <label class="text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide">Progress</label>
                    <span class="text-2xl font-bold text-primary dark:text-dark-primary tabular-nums" x-text="progress + '%'"></span>
                </div>
                <input type="hidden" name="progress" :value="progress">
                <input type="range" min="0" max="100" step="5" x-model.number="progress"
                       class="apple-slider w-full"
                       :style="`--pct: ${progress}%`">
                <div class="mt-3 grid grid-cols-5 gap-2">
                    <template x-for="step in [0, 25, 50, 75, 100]" :key="step">
                        <button type="button" @click="progress = step"
                                class="py-2 rounded-xl text-xs font-semibold border transition-all active:scale-95"
                                :class="progress === step
                                    ? 'bg-primary text-white border-primary dark:bg-dark-primary dark:text-dark-card dark:border-dark-primary'
                                    : 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary border-border dark:border-dark-border hover:border-accent/40 hover:text-accent'"
                                x-text="step + '%'"></button>
                    </template>
                </div>
            </div>

            {{-- Dates with presets --}}
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                <label class="block text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-3">Timeline</label>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="start_date" class="block text-xs text-secondary dark:text-dark-secondary mb-1.5">Start</label>
                        <input type="date" name="start_date" id="start_date" x-model="startDate"
                               class="w-full px-3 py-2.5 text-sm bg-surface dark:bg-dark-surface border border-border dark:border-dark-border rounded-xl text-primary dark:text-dark-primary focus:border-accent focus:ring-1 focus:ring-accent/20 outline-none">
                    </div>
                    <div>
                        <label for="due_date" class="block text-xs text-secondary dark:text-dark-secondary mb-1.5">Due</label>
                        <input type="date" name="due_date" id="due_date" x-model="dueDate"
                               class="w-full px-3 py-2.5 text-sm bg-surface dark:bg-dark-surface border border-border dark:border-dark-border rounded-xl text-primary dark:text-dark-primary focus:border-accent focus:ring-1 focus:ring-accent/20 outline-none">
                    </div>
                </div>

                <p class="text-[10px] text-tertiary mt-3 mb-2 uppercase tracking-wide">Due date presets</p>
                <div class="flex flex-wrap gap-2">
                    <template x-for="preset in datePresets" :key="preset.label">
                        <button type="button" @click="applyPreset(preset)"
                                class="px-3 py-1.5 rounded-full text-xs font-medium border border-border dark:border-dark-border bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary hover:border-accent/40 hover:text-accent transition-all active:scale-95"
                                x-text="preset.label"></button>
                    </template>
                </div>
            </div>

            {{-- Milestone + hours --}}
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="milestone_id" class="block text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-2">Milestone</label>
                        <select name="milestone_id" id="milestone_id"
                                class="w-full px-3 py-2.5 text-sm bg-surface dark:bg-dark-surface border border-border dark:border-dark-border rounded-xl text-primary dark:text-dark-primary focus:border-accent focus:ring-1 focus:ring-accent/20 outline-none">
                            <option value="">No milestone</option>
                            @foreach($milestones as $milestone)
                                <option value="{{ $milestone->id }}" @selected(old('milestone_id', $task->milestone_id) == $milestone->id)>{{ $milestone->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="estimated_hours" class="block text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-2">Estimated hours</label>
                        <input type="number" name="estimated_hours" id="estimated_hours" min="0" step="0.5"
                               value="{{ old('estimated_hours', $task->estimated_hours) }}"
                               class="w-full px-3 py-2.5 text-sm bg-surface dark:bg-dark-surface border border-border dark:border-dark-border rounded-xl text-primary dark:text-dark-primary focus:border-accent focus:ring-1 focus:ring-accent/20 outline-none">
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-end gap-3 pt-1">
                <x-button href="{{ route('tasks.show', [$student, $task]) }}" variant="secondary" class="w-full justify-center sm:w-auto">Cancel</x-button>
                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 shadow-sm active:scale-95 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    @push('styles')
    <style>
        .apple-slider {
            -webkit-appearance: none;
            appearance: none;
            height: 8px;
            border-radius: 9999px;
            background: linear-gradient(to right,
                #D97706 0%, #D97706 var(--pct, 0%),
                #E5E5E4 var(--pct, 0%), #E5E5E4 100%);
            outline: none;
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
            transition: transform 120ms ease;
        }
        .apple-slider::-webkit-slider-thumb:active { transform: scale(1.12); cursor: grabbing; }
        .apple-slider::-moz-range-thumb {
            width: 28px; height: 28px; border-radius: 9999px;
            background: #ffffff; border: 1px solid rgba(0,0,0,0.08);
            box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 3px 8px rgba(0,0,0,0.06);
        }
        .dark .apple-slider::-webkit-slider-thumb,
        .dark .apple-slider::-moz-range-thumb { background: #F5F5F7; border-color: rgba(0,0,0,0.3); }
    </style>
    @endpush

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            window.taskForm = function (init) {
                return {
                    priority: init.priority,
                    status: init.status || 'planned',
                    startDate: init.startDate || '',
                    dueDate: init.dueDate || '',
                    progress: init.progress ?? 0,
                    priorityOptions: [
                        { value: 'low',    label: 'Low',    active: 'bg-card dark:bg-dark-card text-secondary' },
                        { value: 'medium', label: 'Medium', active: 'bg-card dark:bg-dark-card text-info' },
                        { value: 'high',   label: 'High',   active: 'bg-card dark:bg-dark-card text-warning' },
                        { value: 'urgent', label: 'Urgent', active: 'bg-card dark:bg-dark-card text-danger' },
                    ],
                    statusOptions: [
                        { value: 'backlog',        label: 'Backlog',     dot: 'bg-tertiary',   active: 'bg-tertiary/15 text-tertiary border-tertiary/30' },
                        { value: 'planned',        label: 'Planned',     dot: 'bg-info',       active: 'bg-info/15 text-info border-info/30' },
                        { value: 'in_progress',    label: 'In Progress', dot: 'bg-warning',    active: 'bg-warning/15 text-warning border-warning/30' },
                        { value: 'waiting_review', label: 'For Review',  dot: 'bg-accent',     active: 'bg-accent/15 text-accent border-accent/30' },
                        { value: 'revision',       label: 'Revision',    dot: 'bg-purple-500', active: 'bg-purple-500/15 text-purple-500 border-purple-500/30' },
                        { value: 'completed',      label: 'Completed',   dot: 'bg-success',    active: 'bg-success/15 text-success border-success/30' },
                    ].filter(opt => opt.value !== 'completed' || init.canComplete || init.status === 'completed'),
                    datePresets: [
                        { label: 'Today',       days: 0 },
                        { label: 'Tomorrow',    days: 1 },
                        { label: 'In 3 days',   days: 3 },
                        { label: 'Next week',   days: 7 },
                        { label: 'In 2 weeks',  days: 14 },
                        { label: 'In 1 month',  days: 30 },
                        { label: 'End of month', endOfMonth: true },
                    ],
                    applyPreset(preset) {
                        const d = new Date();
                        if (preset.endOfMonth) {
                            const end = new Date(d.getFullYear(), d.getMonth() + 1, 0);
                            this.dueDate = this.fmt(end);
                        } else {
                            d.setDate(d.getDate() + (preset.days || 0));
                            this.dueDate = this.fmt(d);
                        }
                        if (!this.startDate) this.startDate = this.fmt(new Date());
                    },
                    fmt(d) {
                        const y = d.getFullYear();
                        const m = String(d.getMonth() + 1).padStart(2, '0');
                        const day = String(d.getDate()).padStart(2, '0');
                        return `${y}-${m}-${day}`;
                    },
                };
            };
        });
    </script>
    @endpush
</x-layouts.app>
