<x-layouts.app title="Supervisor Dashboard" :header="'Dashboard'">
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
        $nameParts = preg_split('/\s+/', trim(auth()->user()->name));
        $nameParts = array_values(array_filter($nameParts, fn ($p) => ! preg_match('/^(dr|prof|assoc|associate|ir|ts|mr|mrs|ms|madam|puan|encik|professor)\.?$/i', $p)));
        $firstName = $nameParts[0] ?? auth()->user()->name;
        $attentionCount = $attention->count() + $pendingApprovals->count();
        $summary = $attentionCount > 0
            ? $attentionCount . ' ' . Str::plural('student', $attentionCount) . ($attentionCount === 1 ? ' needs' : ' need') . ' your attention.'
            : "You're all caught up.";
        $tones = ['warning' => 'bg-warning', 'info' => 'bg-info', 'danger' => 'bg-danger'];
    @endphp

    <div class="space-y-8">
        <x-page-header :title="$greeting . ', ' . $firstName" :subtitle="now()->format('l, j F') . ' · ' . $summary" />

        <x-stat-strip :items="[
            ['label' => 'Reports to review', 'value' => $stats['pending_reviews'], 'href' => route('supervisor.reports.index', ['filter' => 'review'])],
            ['label' => 'Tasks to review', 'value' => $stats['tasks_waiting_review'], 'href' => route('supervisor.tasks.index', ['filter' => 'review'])],
            ['label' => 'Upcoming meetings', 'value' => $stats['upcoming_meetings'], 'href' => route('supervisor.meetings.index')],
            ['label' => 'Active students', 'value' => $stats['active_students'], 'href' => route('supervisor.students.index', ['status' => 'active'])],
        ]" />

        @include('supervisor._pending-approvals')

        <div class="grid grid-cols-1 items-start gap-x-6 gap-y-8 lg:grid-cols-3">
            <x-section title="Needs attention" id="attention" class="min-w-0 scroll-mt-24 lg:col-span-2">
                <div class="panel rows">
                    @forelse($attention as $row)
                        <div class="px-4 pb-2 pt-4 sm:px-5" x-data="{ all: false }">
                            <a href="{{ route('supervisor.students.show', $row['student']) }}" class="flex items-center gap-3">
                                <x-avatar :name="$row['student']->user->name" size="md" />
                                <span class="truncate text-[15px] font-medium text-primary dark:text-dark-primary">{{ $row['student']->user->name }}</span>
                            </a>
                            <ul class="mt-1 sm:pl-11">
                                @foreach($row['signals'] as $signal)
                                    <li @if($loop->index >= 3) x-show="all" x-cloak @endif>
                                        <a href="{{ $signal['url'] }}" class="-mx-2 flex h-9 items-center gap-2.5 rounded-lg px-2 text-sm text-primary hover:bg-surface dark:text-dark-primary dark:hover:bg-dark-surface">
                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $tones[$signal['tone']] }}"></span>
                                            <span class="min-w-0 flex-1 truncate">{{ $signal['label'] }}</span>
                                            @if($signal['since'])<span class="shrink-0 text-[13px] tabular-nums text-secondary dark:text-dark-secondary">{{ $signal['since']->format('j M') }}</span>@endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            @if(count($row['signals']) > 3)
                                <button type="button" x-show="!all" @click="all = true" class="link h-9 sm:ml-11">Show {{ count($row['signals']) - 3 }} more</button>
                            @endif
                        </div>
                    @empty
                        <div class="px-6 py-14 text-center">
                            <p class="text-[15px] font-medium text-primary dark:text-dark-primary">Nothing waiting for you</p>
                            <p class="mx-auto mt-1 max-w-sm text-sm text-secondary dark:text-dark-secondary">Reports to review, overdue work and students without a recent report appear here.</p>
                        </div>
                    @endforelse
                </div>
            </x-section>

            <div class="min-w-0 space-y-8">
                <x-section title="Upcoming meetings" :href="$upcomingMeetings->isNotEmpty() ? route('supervisor.meetings.index') : null">
                    <div class="panel rows [--inset:76px]">
                        @forelse($upcomingMeetings as $meeting)
                            <a href="{{ route('meetings.show', [$meeting->student_id, $meeting]) }}" class="row">
                                <x-date-tile :date="$meeting->scheduled_at" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[15px] font-medium leading-5 text-primary dark:text-dark-primary">{{ $meeting->title }}</span>
                                    <span class="mt-0.5 block truncate text-[13px] leading-[18px] text-secondary dark:text-dark-secondary">{{ $meeting->scheduled_at->format('g:i A') }} · {{ $meeting->student->user->name }}</span>
                                </span>
                            </a>
                        @empty
                            <p class="row text-sm text-secondary dark:text-dark-secondary">Nothing scheduled.</p>
                        @endforelse
                    </div>
                </x-section>

                <x-section title="Student progress" :href="$students->isNotEmpty() ? route('supervisor.students.index') : null">
                    <div class="panel rows">
                        @forelse($students as $s)
                            @php $progress = (int) ($s->overall_progress ?? 0); @endphp
                            <a href="{{ route('supervisor.students.show', $s) }}" class="row">
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-medium text-primary dark:text-dark-primary">{{ $s->user->name }}</span>
                                        <span class="text-[13px] tabular-nums text-secondary dark:text-dark-secondary">{{ $progress }}%</span>
                                    </span>
                                    <span class="mt-2 block h-1 overflow-hidden rounded-full bg-border dark:bg-dark-border" role="progressbar" aria-label="Progress" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                                        <span class="block h-full rounded-full bg-accent" style="width: {{ $progress }}%"></span>
                                    </span>
                                </span>
                            </a>
                        @empty
                            <p class="row text-sm text-secondary dark:text-dark-secondary">Students appear here once they're assigned to you.</p>
                        @endforelse
                    </div>
                </x-section>
            </div>
        </div>
    </div>
</x-layouts.app>
