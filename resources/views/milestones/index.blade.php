<x-layouts.app title="Milestones">
    <x-slot:header>Milestones</x-slot:header>

    @php
        $statusLabels = ['not_started' => 'Not started', 'in_progress' => 'In progress', 'completed' => 'Completed'];
        $canStart = auth()->id() === $student->user_id;
    @endphp

    <div class="max-w-4xl">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-6">
            <div>
                <h2 class="page-title text-base font-semibold text-primary dark:text-dark-primary">Milestones</h2>
                <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">
                    {{ $student->user->name }}@if($journey) · {{ $journey->name }}, started {{ $journey->start_date?->format('j M Y') }}@endif
                </p>
            </div>
            @if($journey)
                <div class="flex items-center gap-3 sm:w-56">
                    <div class="flex-1 h-1.5 bg-border-light dark:bg-dark-border rounded-full overflow-hidden" role="progressbar" aria-label="Milestones completed" aria-valuenow="{{ $journey->progress }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full bg-success rounded-full" style="width: {{ $journey->progress }}%"></div>
                    </div>
                    <span class="text-xs font-medium tabular-nums text-secondary dark:text-dark-secondary">{{ $journey->progress }}%</span>
                </div>
            @endif
        </div>

        @if(!$journey)
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                <h3 class="text-sm font-semibold text-primary dark:text-dark-primary">No milestones yet</h3>
                @if($canManage && $templates->isNotEmpty())
                    <p class="text-sm text-secondary dark:text-dark-secondary mt-1 mb-5">Choose a template. You can change every date afterwards.</p>
                    <form method="POST" action="{{ route('milestones.apply', $student) }}" class="grid grid-cols-1 sm:grid-cols-[1fr_180px_auto] gap-3 sm:items-end">
                        @csrf
                        <div>
                            <label for="template_id" class="field-label">Template</label>
                            <select id="template_id" name="template_id" required class="field">
                                @foreach($templates as $template)
                                    <option value="{{ $template->id }}" @selected(old('template_id', $suggested?->id) == $template->id)>{{ $template->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="start_date" class="field-label">Start date</label>
                            <input id="start_date" name="start_date" type="date" required class="field" value="{{ old('start_date', ($student->start_date ?? today())->format('Y-m-d')) }}">
                        </div>
                        <button type="submit" class="press min-h-[44px] px-5 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700">Add milestones</button>
                    </form>
                @else
                    <p class="text-sm text-secondary dark:text-dark-secondary mt-1">{{ $canManage ? 'An administrator needs to create a milestone template first.' : 'Your supervisor has not set them up.' }}</p>
                @endif
            </div>
        @endif

        @foreach($journey?->stages ?? [] as $stage)
            <section class="{{ $loop->first ? '' : 'mt-7' }}" x-data="{ adding: false }">
                <div class="flex items-center justify-between">
                    <h3 class="section-label">{{ $stage->name }}</h3>
                    <span class="mb-2 px-1 text-[11px] font-medium tabular-nums text-tertiary">{{ $stage->milestones->where('status', 'completed')->count() }} of {{ $stage->milestones->count() }}</span>
                </div>
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                    @foreach($stage->milestones as $milestone)
                        <div x-data="{ editing: false }">
                            <div class="flex items-center gap-3 px-4 sm:px-5 py-3.5">
                                <span class="w-5 h-5 rounded-full border-2 shrink-0 flex items-center justify-center {{ ['completed' => 'bg-success border-success', 'in_progress' => 'border-accent', 'not_started' => 'border-border dark:border-dark-border'][$milestone->status] }}">
                                    @if($milestone->status === 'completed')
                                        <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                    @elseif($milestone->status === 'in_progress')
                                        <span class="w-2 h-2 rounded-full bg-accent"></span>
                                    @endif
                                </span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-primary dark:text-dark-primary">{{ $milestone->name }}</p>
                                    <p class="text-xs mt-0.5 {{ $milestone->isOverdue() ? 'text-danger' : 'text-secondary dark:text-dark-secondary' }}">
                                        @if($milestone->status === 'completed')
                                            Completed {{ $milestone->completed_at?->format('j M Y') }}
                                        @elseif($milestone->due_date)
                                            {{ $milestone->isOverdue() ? 'Overdue since' : 'Due' }} {{ $milestone->due_date->format('j M Y') }}
                                        @else
                                            No due date
                                        @endif
                                        @if($milestone->tasks->isNotEmpty())
                                            · {{ $milestone->tasks->where('status', 'completed')->count() }} of {{ $milestone->tasks->count() }} tasks done
                                        @endif
                                    </p>
                                </div>
                                @if($canManage)
                                    <button type="button" @click="editing = !editing" :aria-expanded="editing" class="press shrink-0 min-h-[36px] px-3 rounded-lg text-[13px] font-medium text-accent hover:bg-accent/10">Edit</button>
                                @elseif($canStart && $milestone->status !== 'completed')
                                    <form method="POST" action="{{ route('milestones.update', [$student, $milestone]) }}">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="status" value="{{ $milestone->status === 'in_progress' ? 'not_started' : 'in_progress' }}">
                                        <button type="submit" class="press shrink-0 min-h-[36px] px-3 rounded-lg text-[13px] font-medium text-accent hover:bg-accent/10">{{ $milestone->status === 'in_progress' ? 'Not started' : 'Start' }}</button>
                                    </form>
                                @endif
                            </div>
                            @if($canManage)
                                <div x-show="editing" x-cloak class="px-4 sm:px-5 pb-4">
                                    <form method="POST" action="{{ route('milestones.update', [$student, $milestone]) }}" id="milestone-{{ $milestone->id }}" class="grid grid-cols-1 sm:grid-cols-[1fr_160px_160px] gap-2">
                                        @csrf @method('PUT')
                                        <input name="name" value="{{ $milestone->name }}" required maxlength="255" class="field" aria-label="Milestone name">
                                        <input name="due_date" type="date" value="{{ $milestone->due_date?->format('Y-m-d') }}" class="field" aria-label="Due date">
                                        <select name="status" class="field" aria-label="Status">
                                            @foreach($statusLabels as $value => $label)
                                                <option value="{{ $value }}" @selected($milestone->status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                    <div class="flex items-center justify-between mt-3">
                                        <form method="POST" action="{{ route('milestones.destroy', [$student, $milestone]) }}" onsubmit="return confirm('Remove this milestone?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="press min-h-[36px] px-3 rounded-lg text-[13px] font-medium text-danger hover:bg-danger/10">Remove</button>
                                        </form>
                                        <button type="submit" form="milestone-{{ $milestone->id }}" class="press min-h-[36px] px-4 rounded-lg text-[13px] font-semibold bg-accent text-white hover:bg-amber-700">Save</button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                    @if($canManage)
                        <button type="button" x-show="!adding" @click="adding = true; $nextTick(() => $refs.name.focus())" class="w-full text-left px-4 sm:px-5 py-3 text-sm font-medium text-accent hover:bg-surface dark:hover:bg-dark-surface">Add milestone</button>
                        <form x-show="adding" x-cloak method="POST" action="{{ route('milestones.store', [$student, $stage]) }}" class="grid grid-cols-1 sm:grid-cols-[1fr_160px_auto_auto] gap-2 px-4 sm:px-5 py-3.5">
                            @csrf
                            <input x-ref="name" name="name" required maxlength="255" class="field" placeholder="Milestone name" aria-label="Milestone name">
                            <input name="due_date" type="date" class="field" aria-label="Due date">
                            <button type="button" @click="adding = false" class="press min-h-[44px] px-4 rounded-xl text-sm font-medium text-secondary dark:text-dark-secondary hover:text-primary dark:hover:text-dark-primary">Cancel</button>
                            <button type="submit" class="press min-h-[44px] px-5 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700">Add</button>
                        </form>
                    @endif
                </div>
            </section>
        @endforeach
    </div>
</x-layouts.app>
