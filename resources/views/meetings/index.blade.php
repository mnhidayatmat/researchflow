<x-layouts.app title="Meetings">
    <x-slot:header>Meetings</x-slot:header>

    @php
        $upcoming = $meetings->getCollection()->filter(fn ($m) => $m->scheduled_at->isFuture() && in_array($m->status, ['scheduled', 'in_progress']))->sortBy('scheduled_at');
        $past = $meetings->getCollection()->diff($upcoming);
        $modeLabels = ['in_person' => 'In person', 'online' => 'Online', 'hybrid' => 'Hybrid'];
    @endphp

    <div class="max-w-4xl">
        <div class="mb-5 sm:mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="page-title text-base font-semibold text-primary dark:text-dark-primary">Meetings</h2>
                <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">Supervision meetings for {{ $student->user->name }}</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-2">
            @if($confirmedCount)
                <a href="{{ route('meetings.log', $student) }}" class="press inline-flex items-center justify-center min-h-[44px] sm:min-h-[40px] px-5 rounded-xl text-sm font-medium border border-border dark:border-dark-border text-primary dark:text-dark-primary hover:bg-card dark:hover:bg-dark-card">Supervision log (PDF)</a>
            @endif
            <a href="{{ route('meetings.create', $student) }}" class="press inline-flex items-center justify-center gap-2 min-h-[44px] sm:min-h-[40px] px-5 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Schedule meeting
            </a>
            </div>
        </div>

        @if($meetings->isEmpty())
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border">
                <div class="flex flex-col items-center justify-center text-center py-14 px-6">
                    <div class="w-16 h-16 rounded-3xl bg-gradient-to-br from-info/15 to-info/5 flex items-center justify-center mb-5">
                        <svg class="w-8 h-8 text-info" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <h3 class="text-base font-semibold text-primary dark:text-dark-primary mb-1">No meetings yet</h3>
                    <p class="text-sm text-secondary dark:text-dark-secondary max-w-sm mb-6">Schedule a supervision meeting to agree on an agenda and track action items.</p>
                    <a href="{{ route('meetings.create', $student) }}" class="press inline-flex items-center gap-2 min-h-[44px] px-5 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700">Schedule meeting</a>
                </div>
            </div>
        @else
            @foreach(['Upcoming' => $upcoming, 'Past' => $past] as $groupLabel => $group)
                @if($group->isNotEmpty())
                    <h3 class="text-xs font-semibold text-secondary dark:text-dark-secondary mb-2 {{ $loop->first ? '' : 'mt-6' }}">{{ $groupLabel }}</h3>
                    <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border dark:divide-dark-border">
                        @foreach($group as $meeting)
                            @php
                                $total = $meeting->actionItems->count();
                                $done = $meeting->actionItems->where('is_completed', true)->count();
                                $muted = $meeting->status === 'cancelled';
                            @endphp
                            <a href="{{ route('meetings.show', [$student, $meeting]) }}" class="flex items-center gap-4 p-4 sm:p-5 hover:bg-surface dark:hover:bg-dark-surface transition-colors group {{ $muted ? 'opacity-60' : '' }}">
                                <div class="w-12 shrink-0 text-center rounded-xl border border-border dark:border-dark-border overflow-hidden">
                                    <div class="text-[10px] font-semibold py-0.5 {{ $groupLabel === 'Upcoming' ? 'bg-accent text-white' : 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary' }}">{{ $meeting->scheduled_at->format('M') }}</div>
                                    <div class="text-lg font-semibold text-primary dark:text-dark-primary leading-7 tabular-nums">{{ $meeting->scheduled_at->format('j') }}</div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-semibold text-primary dark:text-dark-primary group-hover:text-accent transition-colors truncate {{ $muted ? 'line-through' : '' }}">{{ $meeting->title }}</p>
                                    </div>
                                    <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5 truncate">
                                        {{ $meeting->scheduled_at->format('D, g:i A') }}
                                        · {{ ucfirst(str_replace('_', ' ', $meeting->type)) }}
                                        @if($meeting->isConfirmed()) · Confirmed @elseif($meeting->isReadyToConfirm()) · Waiting for confirmation @endif
                                        · {{ $modeLabels[$meeting->mode] ?? ucfirst(str_replace('_', ' ', $meeting->mode)) }}
                                        @if($meeting->duration_minutes) · {{ $meeting->duration_minutes }} min @endif
                                    </p>
                                    @if($total)
                                        <div class="flex items-center gap-2 mt-2">
                                            <div class="w-24 h-1.5 bg-border-light dark:bg-dark-border rounded-full overflow-hidden">
                                                <div class="h-full bg-success rounded-full" style="width: {{ round($done / $total * 100) }}%"></div>
                                            </div>
                                            <span class="text-[11px] text-secondary dark:text-dark-secondary tabular-nums">{{ $done }}/{{ $total }} actions done</span>
                                        </div>
                                    @endif
                                </div>
                                <x-status-badge :status="$meeting->status" size="sm" />
                                <svg class="w-5 h-5 text-tertiary group-hover:text-accent transition-colors hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        @endif

        @if($meetings->hasPages())
            <div class="mt-4">{{ $meetings->links() }}</div>
        @endif
    </div>
</x-layouts.app>
