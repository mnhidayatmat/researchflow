<x-layouts.app title="Create Task">
    <x-slot:header>Create Task</x-slot:header>

    <div class="max-w-2xl mx-auto"
         x-data="taskForm({
             priority: '{{ old('priority', 'medium') }}',
             status: 'planned',
             startDate: '{{ old('start_date', '') }}',
             dueDate: '{{ old('due_date', '') }}',
             progress: 0,
             showProgress: false,
         })">
        <form method="POST" action="{{ route('tasks.store', $student) }}" class="space-y-5">
            @csrf

            {{-- Title card --}}
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                <label for="title" class="block text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-2">Task Title</label>
                <input type="text" name="title" id="title" required autofocus
                       value="{{ old('title') }}"
                       placeholder="What needs to be done?"
                       class="w-full bg-transparent border-0 px-0 py-1 text-xl sm:text-2xl font-semibold text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0">
                @error('title')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror

                <div class="mt-4">
                    <textarea name="description" rows="3"
                              placeholder="Add a description — context, acceptance criteria, links…"
                              class="w-full bg-transparent border-0 px-0 py-0 text-sm text-primary dark:text-dark-primary placeholder:text-tertiary focus:outline-none focus:ring-0 resize-none">{{ old('description') }}</textarea>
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
                                <option value="{{ $milestone->id }}" @selected(old('milestone_id') == $milestone->id)>{{ $milestone->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="estimated_hours" class="block text-xs font-medium text-secondary dark:text-dark-secondary uppercase tracking-wide mb-2">Estimated hours</label>
                        <input type="number" name="estimated_hours" id="estimated_hours" min="0" step="0.5"
                               value="{{ old('estimated_hours') }}"
                               placeholder="e.g. 4"
                               class="w-full px-3 py-2.5 text-sm bg-surface dark:bg-dark-surface border border-border dark:border-dark-border rounded-xl text-primary dark:text-dark-primary focus:border-accent focus:ring-1 focus:ring-accent/20 outline-none">
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-end gap-3 pt-1">
                <x-button href="{{ route('tasks.index', $student) }}" variant="secondary" class="w-full justify-center sm:w-auto">Cancel</x-button>
                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 shadow-sm active:scale-95 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Create Task
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            window.taskForm = function (init) {
                return {
                    priority: init.priority,
                    startDate: init.startDate,
                    dueDate: init.dueDate,
                    priorityOptions: [
                        { value: 'low',    label: 'Low',    active: 'bg-card dark:bg-dark-card text-secondary' },
                        { value: 'medium', label: 'Medium', active: 'bg-card dark:bg-dark-card text-info' },
                        { value: 'high',   label: 'High',   active: 'bg-card dark:bg-dark-card text-warning' },
                        { value: 'urgent', label: 'Urgent', active: 'bg-card dark:bg-dark-card text-danger' },
                    ],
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
