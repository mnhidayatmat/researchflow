<x-layouts.app title="Schedule Meeting">
    <x-slot:header>Schedule Meeting</x-slot:header>

    @php
        $types = ['supervision' => 'Supervision', 'progress_review' => 'Progress review', 'viva' => 'Viva', 'other' => 'Other'];
        $modes = ['in_person' => 'In person', 'online' => 'Online', 'hybrid' => 'Hybrid'];
        $oldScheduled = old('scheduled_at');
    @endphp

    <div class="max-w-2xl" x-data="meetingForm({
            type: @js(old('type', 'supervision')),
            mode: @js(old('mode', 'in_person')),
            date: @js($oldScheduled ? substr($oldScheduled, 0, 10) : ''),
            time: @js($oldScheduled ? substr($oldScheduled, 11, 5) : '10:00'),
            duration: @js((string) old('duration_minutes', '60')),
        })">
        <nav class="flex items-center gap-1.5 text-xs text-secondary dark:text-dark-secondary mb-4">
            <a href="{{ route('meetings.index', $student) }}" class="hover:text-primary dark:hover:text-dark-primary">Meetings</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <span class="text-primary dark:text-dark-primary">New meeting</span>
        </nav>

        <form method="POST" action="{{ route('meetings.store', $student) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="type" :value="type">
            <input type="hidden" name="mode" :value="mode">
            <input type="hidden" name="scheduled_at" :value="scheduledAt">
            <input type="hidden" name="duration_minutes" :value="duration">

            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6 space-y-4">
                <input name="title" value="{{ old('title') }}" required autofocus
                       placeholder="Meeting title, e.g. Weekly supervision"
                       class="w-full bg-transparent border-0 p-0 text-lg sm:text-xl font-semibold text-primary dark:text-dark-primary placeholder:text-tertiary focus:ring-0 focus:outline-none">
                @error('title') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                <textarea name="agenda" rows="3" placeholder="Agenda: what you want to discuss"
                          class="w-full bg-transparent border-0 p-0 text-sm text-secondary dark:text-dark-secondary placeholder:text-tertiary focus:ring-0 focus:outline-none resize-none">{{ old('agenda') }}</textarea>
                @error('agenda') <p class="text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6 space-y-5">
                <div>
                    <p class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Type</p>
                    <div class="seg flex-wrap" role="tablist">
                        @foreach($types as $value => $label)
                            <button type="button" role="tab" class="press min-h-[36px]" :aria-selected="type === @js($value)" @click="type = @js($value)">{{ $label }}</button>
                        @endforeach
                    </div>
                    @error('type') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <p class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Where</p>
                    <div class="seg" role="tablist">
                        @foreach($modes as $value => $label)
                            <button type="button" role="tab" class="press min-h-[36px]" :aria-selected="mode === @js($value)" @click="mode = @js($value)">{{ $label }}</button>
                        @endforeach
                    </div>
                    @error('mode') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror

                    <div class="mt-3 space-y-3">
                        <div x-show="mode !== 'online'" x-transition.opacity>
                            <input name="location" value="{{ old('location') }}" placeholder="Room or building" class="field" aria-label="Location">
                            @error('location') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div x-show="mode !== 'in_person'" x-transition.opacity>
                            <input name="meeting_link" type="url" value="{{ old('meeting_link') }}" placeholder="https://meet.google.com/…" class="field" aria-label="Meeting link">
                            @error('meeting_link') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border p-5 sm:p-6 space-y-5">
                <div>
                    <p class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Date</p>
                    <div class="flex flex-wrap gap-2 mb-3">
                        <template x-for="p in datePresets" :key="p.label">
                            <button type="button" @click="date = p.value()"
                                    :class="date === p.value() ? 'bg-accent text-white border-accent' : 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary border-border dark:border-dark-border hover:text-primary'"
                                    class="press min-h-[36px] px-3.5 rounded-full border text-xs font-medium" x-text="p.label"></button>
                        </template>
                    </div>
                    <input type="date" x-model="date" :min="today()" class="field" aria-label="Date">
                </div>

                <div>
                    <p class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Time</p>
                    <div class="flex flex-wrap gap-2 mb-3">
                        <template x-for="t in timePresets" :key="t">
                            <button type="button" @click="time = t"
                                    :class="time === t ? 'bg-accent text-white border-accent' : 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary border-border dark:border-dark-border hover:text-primary'"
                                    class="press min-h-[36px] px-3.5 rounded-full border text-xs font-medium tabular-nums" x-text="formatTime(t)"></button>
                        </template>
                    </div>
                    <input type="time" x-model="time" class="field" aria-label="Time">
                    @error('scheduled_at') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <p class="text-xs font-medium text-secondary dark:text-dark-secondary mb-2">Duration</p>
                    <div class="seg" role="tablist">
                        <template x-for="d in ['30','45','60','90']" :key="d">
                            <button type="button" role="tab" class="press min-h-[36px] tabular-nums" :aria-selected="duration === d" @click="duration = d" x-text="d + ' min'"></button>
                        </template>
                    </div>
                    @error('duration_minutes') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <p class="text-xs text-secondary dark:text-dark-secondary" x-show="scheduledAt" x-text="summary()"></p>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-1">
                <a href="{{ route('meetings.index', $student) }}" class="press inline-flex items-center justify-center min-h-[44px] px-5 rounded-xl text-sm font-medium text-secondary dark:text-dark-secondary border border-border dark:border-dark-border hover:bg-surface dark:hover:bg-dark-surface">Cancel</a>
                <button type="submit" :disabled="!scheduledAt" class="press inline-flex items-center justify-center min-h-[44px] px-6 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">Schedule meeting</button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            const pad = n => String(n).padStart(2, '0');
            const iso = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
            const addDays = n => { const d = new Date(); d.setDate(d.getDate() + n); return iso(d); };
            const nextWeekday = target => { const d = new Date(); const diff = (target - d.getDay() + 7) % 7 || 7; d.setDate(d.getDate() + diff); return iso(d); };

            window.meetingForm = (init) => ({
                ...init,
                datePresets: [
                    { label: 'Today', value: () => addDays(0) },
                    { label: 'Tomorrow', value: () => addDays(1) },
                    { label: 'Next Monday', value: () => nextWeekday(1) },
                    { label: 'In a week', value: () => addDays(7) },
                    { label: 'In 2 weeks', value: () => addDays(14) },
                ],
                timePresets: ['09:00', '10:00', '11:00', '14:00', '15:00', '16:00'],
                today() { return addDays(0); },
                get scheduledAt() { return this.date && this.time ? `${this.date}T${this.time}` : ''; },
                formatTime(t) {
                    const [h, m] = t.split(':').map(Number);
                    return `${((h + 11) % 12) + 1}:${pad(m)} ${h < 12 ? 'AM' : 'PM'}`;
                },
                summary() {
                    const d = new Date(`${this.date}T${this.time}`);
                    if (isNaN(d)) return '';
                    return d.toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' }) + ' at ' + this.formatTime(this.time) + ' · ' + this.duration + ' min';
                },
            });
        });
    </script>
    @endpush
</x-layouts.app>
