<x-layouts.app title="{{ $meeting->title }}">
    <x-slot:header>Meeting Detail</x-slot:header>

    @php
        $modeLabels = ['in_person' => 'In person', 'online' => 'Online', 'hybrid' => 'Hybrid'];
        $statuses = ['scheduled' => 'Scheduled', 'in_progress' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
        $total = $meeting->actionItems->count();
        $done = $meeting->actionItems->where('is_completed', true)->count();
    @endphp

    <div class="max-w-4xl">
        <nav class="flex items-center gap-1.5 text-xs text-secondary dark:text-dark-secondary mb-4">
            <a href="{{ route('meetings.index', $student) }}" class="hover:text-primary dark:hover:text-dark-primary">Meetings</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <span class="text-primary dark:text-dark-primary truncate">{{ $meeting->title }}</span>
        </nav>

        <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6 mb-5 flex items-start gap-4">
            <div class="w-14 shrink-0 text-center rounded-xl border border-border dark:border-dark-border overflow-hidden">
                <div class="text-[11px] font-semibold py-0.5 bg-accent text-white">{{ $meeting->scheduled_at->format('M') }}</div>
                <div class="text-xl font-semibold text-primary dark:text-dark-primary leading-8 tabular-nums">{{ $meeting->scheduled_at->format('j') }}</div>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-lg font-semibold text-primary dark:text-dark-primary">{{ $meeting->title }}</h2>
                    <x-status-badge :status="$meeting->status" />
                </div>
                <p class="text-sm text-secondary dark:text-dark-secondary mt-1">
                    {{ $meeting->scheduled_at->format('l, g:i A') }}
                    @if($meeting->duration_minutes) · {{ $meeting->duration_minutes }} min @endif
                    · {{ ucfirst(str_replace('_', ' ', $meeting->type)) }}
                </p>
                @if($meeting->meeting_link)
                    <a href="{{ $meeting->meeting_link }}" target="_blank" rel="noopener" class="press mt-3 inline-flex items-center gap-2 min-h-[40px] px-4 rounded-xl text-sm font-semibold bg-info text-white hover:bg-blue-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        Join meeting
                    </a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 space-y-5">
                @if($meeting->agenda)
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                        <h3 class="text-sm font-semibold text-primary dark:text-dark-primary mb-2">Agenda</h3>
                        <div class="text-sm text-secondary dark:text-dark-secondary leading-relaxed whitespace-pre-wrap">{{ $meeting->agenda }}</div>
                    </div>
                @endif

                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                    <h3 class="text-sm font-semibold text-primary dark:text-dark-primary mb-3">Notes</h3>
                    @if($meeting->isConfirmed())
                        <div class="text-sm text-secondary dark:text-dark-secondary leading-relaxed whitespace-pre-wrap">{{ $meeting->notes }}</div>
                    @else
                        <form method="POST" action="{{ route('meetings.update', [$student, $meeting]) }}"
                              x-data="{ items: [], status: @js(old('status', $meeting->status)), saving: false }"
                              @submit="saving = true" class="space-y-5">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" :value="status">

                            <textarea name="notes" rows="6" placeholder="What was discussed and decided…" class="field leading-relaxed">{{ old('notes', $meeting->notes) }}</textarea>
                            @error('notes') <p class="text-xs text-danger">{{ $message }}</p> @enderror

                            <div>
                                <p class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">New action items</p>
                                <div class="space-y-2">
                                    <template x-for="(item, index) in items" :key="index">
                                        <div class="flex flex-col sm:flex-row gap-2 p-2 rounded-xl bg-surface dark:bg-dark-surface">
                                            <input :name="`action_items[${index}][description]`" x-model="item.description" required class="field flex-1" placeholder="What needs to happen?">
                                            <div class="flex gap-2">
                                                <input :name="`action_items[${index}][due_date]`" x-model="item.due_date" type="date" class="field sm:w-40" aria-label="Due date">
                                                <button type="button" @click="items.splice(index, 1)" class="press shrink-0 w-11 h-11 rounded-xl flex items-center justify-center text-tertiary hover:text-danger hover:bg-danger/10" aria-label="Remove action item">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                <button type="button" @click="items.push({ description: '', due_date: '' }); $nextTick(() => [...$root.querySelectorAll('input[name$=\'[description]\']')].pop()?.focus())"
                                        class="press mt-2 inline-flex items-center gap-1.5 min-h-[40px] px-3 rounded-xl text-sm font-medium text-accent hover:bg-accent/10">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    Add action item
                                </button>
                                @error('action_items.*.description') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <p class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Meeting status</p>
                                <div class="seg flex-wrap" role="tablist">
                                    @foreach($statuses as $value => $label)
                                        <button type="button" role="tab" class="press min-h-[36px]" :aria-selected="status === @js($value)" @click="status = @js($value)">{{ $label }}</button>
                                    @endforeach
                                </div>
                                @error('status') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" :disabled="saving" class="press inline-flex items-center justify-center min-h-[44px] px-6 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 shadow-sm disabled:opacity-60">
                                    <span x-text="saving ? 'Saving…' : 'Save notes'"></span>
                                </button>
                            </div>
                        </form>
                    @endif
                </div>

                @if($meeting->status === 'completed')
                    <div class="bg-card dark:bg-dark-card rounded-2xl border {{ $mayConfirm ? 'border-accent/40' : 'border-border dark:border-dark-border' }} p-5 sm:p-6">
                        <h3 class="text-sm font-semibold text-primary dark:text-dark-primary">Confirmation</h3>
                        <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">
                            @if($meeting->isConfirmed())
                                Both sides confirmed these notes. They are locked and part of the supervision log.
                            @elseif(blank($meeting->notes))
                                Write the notes first. The student and a supervisor can then confirm them.
                            @else
                                The notes join the supervision log once the student and a supervisor confirm them. Any change clears the confirmations.
                            @endif
                        </p>
                        <dl class="mt-4 space-y-2 text-sm">
                            @foreach([
                                [$student->user->name, $meeting->student_confirmed_at],
                                [$meeting->supervisorConfirmer?->name ?? $student->supervisor?->name ?? 'Supervisor', $meeting->supervisor_confirmed_at],
                            ] as [$name, $confirmedAt])
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-primary dark:text-dark-primary truncate">{{ $name }}</dt>
                                    <dd class="shrink-0 {{ $confirmedAt ? 'text-success' : 'text-secondary dark:text-dark-secondary' }}">{{ $confirmedAt ? 'Confirmed ' . $confirmedAt->timezone(\App\Services\SupervisionLogService::TIMEZONE)->format('j M Y') : 'Not confirmed' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        @if($mayConfirm)
                            <form method="POST" action="{{ route('meetings.confirm', [$student, $meeting]) }}" class="mt-5">
                                @csrf
                                <input type="hidden" name="version" value="{{ $meeting->notesVersion() }}">
                                <button type="submit" class="press min-h-[44px] px-6 rounded-xl text-sm font-semibold bg-success text-white hover:bg-emerald-700">Confirm notes</button>
                            </form>
                        @elseif($meeting->isConfirmed())
                            <a href="{{ route('meetings.export', [$student, $meeting]) }}" class="press inline-flex items-center mt-5 min-h-[44px] px-5 rounded-xl text-sm font-medium border border-border dark:border-dark-border text-primary dark:text-dark-primary hover:bg-surface dark:hover:bg-dark-surface">Download PDF</a>
                        @endif
                    </div>
                @endif

                @if($total)
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
                        <div class="px-5 sm:px-6 py-4 border-b border-border dark:border-dark-border flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-primary dark:text-dark-primary">Action items</h3>
                            <span class="text-xs text-secondary dark:text-dark-secondary tabular-nums">{{ $done }} of {{ $total }} done</span>
                        </div>
                        <div class="divide-y divide-border dark:divide-dark-border">
                            @foreach($meeting->actionItems as $item)
                                <div class="flex items-start gap-3 px-5 sm:px-6 py-3.5">
                                    <form method="POST" action="{{ route('meetings.action-items.toggle', [$student, $meeting, $item]) }}" class="contents">
                                    @csrf @method('PUT')
                                    <button type="submit" @disabled($item->task) aria-label="{{ $item->is_completed ? 'Mark as open' : 'Mark as done' }}" class="w-5 h-5 mt-0.5 rounded-full border-2 shrink-0 flex items-center justify-center {{ $item->is_completed ? 'bg-success border-success' : 'border-border dark:border-dark-border' }}">
                                        @if($item->is_completed)
                                            <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                        @endif
                                    </button>
                                    </form>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm {{ $item->is_completed ? 'line-through text-tertiary' : 'text-primary dark:text-dark-primary' }}">{{ $item->description }}</p>
                                        @if($item->assignee || $item->due_date)
                                            <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">
                                                {{ $item->assignee?->name }}
                                                @if($item->assignee && $item->due_date) · @endif
                                                @if($item->due_date) Due {{ $item->due_date->format('d M') }} @endif
                                            </p>
                                        @endif
                                    </div>
                                    @if($item->task)
                                        <a href="{{ route('tasks.show', [$student, $item->task]) }}" class="shrink-0 text-[13px] font-medium text-accent hover:text-amber-700">Open task</a>
                                    @elseif(!$item->is_completed)
                                        <form method="POST" action="{{ route('meetings.action-items.task', [$student, $meeting, $item]) }}" class="shrink-0">
                                            @csrf
                                            <button type="submit" class="text-[13px] font-medium text-accent hover:text-amber-700">Make task</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="space-y-5">
                <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6">
                    <dl class="space-y-4 text-sm">
                        <div>
                            <dt class="text-xs text-secondary dark:text-dark-secondary">Where</dt>
                            <dd class="mt-0.5 text-primary dark:text-dark-primary">{{ $modeLabels[$meeting->mode] ?? ucfirst(str_replace('_', ' ', $meeting->mode)) }}</dd>
                        </div>
                        @if($meeting->location)
                            <div>
                                <dt class="text-xs text-secondary dark:text-dark-secondary">Location</dt>
                                <dd class="mt-0.5 text-primary dark:text-dark-primary">{{ $meeting->location }}</dd>
                            </div>
                        @endif
                        @if($meeting->meeting_link)
                            <div>
                                <dt class="text-xs text-secondary dark:text-dark-secondary">Link</dt>
                                <dd class="mt-0.5"><a href="{{ $meeting->meeting_link }}" target="_blank" rel="noopener" class="text-accent hover:underline text-xs break-all">{{ $meeting->meeting_link }}</a></dd>
                            </div>
                        @endif
                        @if($meeting->duration_minutes)
                            <div>
                                <dt class="text-xs text-secondary dark:text-dark-secondary">Duration</dt>
                                <dd class="mt-0.5 text-primary dark:text-dark-primary">{{ $meeting->duration_minutes }} minutes</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-xs text-secondary dark:text-dark-secondary mb-2">Attendees</dt>
                            <dd class="space-y-2">
                                @forelse($meeting->attendees as $attendee)
                                    <div class="flex items-center gap-2">
                                        <x-avatar :name="$attendee->name" size="xs" />
                                        <span class="text-sm text-primary dark:text-dark-primary truncate">{{ $attendee->name }}</span>
                                    </div>
                                @empty
                                    <p class="text-xs text-tertiary">No attendees recorded</p>
                                @endforelse
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
