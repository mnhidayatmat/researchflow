<x-layouts.app title="Progress Reports">
    <x-slot:header>Progress Reports</x-slot:header>

    @php
        $isOwner = auth()->id() === $student->user_id;
        $statusAccent = [
            'draft' => 'bg-tertiary',
            'submitted' => 'bg-info',
            'reviewed' => 'bg-success',
            'accepted' => 'bg-success',
            'revision_needed' => 'bg-warning',
        ];
    @endphp

    <div class="max-w-3xl mx-auto">
        <div class="flex items-end justify-between gap-4 mb-5">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold text-primary dark:text-dark-primary">Reports</h1>
                <p class="text-sm text-secondary dark:text-dark-secondary mt-1 truncate">
                    {{ $isOwner ? 'Your progress reports' : $student->user->name . '’s progress reports' }}
                    @if($reports->total() > 0)<span class="text-tertiary dark:text-dark-tertiary"> · {{ $reports->total() }}</span>@endif
                </p>
            </div>
            <a href="{{ route('reports.create', $student) }}"
               class="press shrink-0 inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-amber-700 shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                New report
            </a>
        </div>

        @if($reports->isEmpty())
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-6 py-14 text-center">
                <div class="w-14 h-14 rounded-2xl bg-accent/10 dark:bg-dark-accent-light flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-accent dark:text-dark-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <p class="text-base font-semibold text-primary dark:text-dark-primary">No reports yet</p>
                <p class="text-sm text-secondary dark:text-dark-secondary mt-1 mb-5 max-w-xs mx-auto">Submit your first progress report to get started.</p>
                <a href="{{ route('reports.create', $student) }}" class="press inline-flex items-center min-h-[44px] px-5 rounded-xl bg-accent text-white text-sm font-semibold hover:bg-amber-700">Write a report</a>
            </div>
        @else
            <ul class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border divide-y divide-border-light dark:divide-dark-border overflow-hidden">
                @foreach($reports as $report)
                    <li>
                        <a href="{{ route('reports.show', [$student, $report]) }}" class="flex items-center gap-4 px-4 sm:px-5 py-4 min-h-[64px] hover:bg-surface dark:hover:bg-dark-surface active:bg-surface group">
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $statusAccent[$report->status] ?? 'bg-tertiary' }}" aria-hidden="true"></span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-primary dark:text-dark-primary truncate group-hover:text-accent">{{ $report->title }}</p>
                                <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5 truncate">
                                    {{ $report->type_label }} · {{ $report->submitted_at ? 'Submitted ' . $report->submitted_at->format('j M Y') : 'Edited ' . $report->updated_at->diffForHumans() }}
                                    @if($report->period_start && $report->period_end)
                                        <span class="hidden sm:inline"> · {{ $report->period_start->format('j M') }} – {{ $report->period_end->format('j M') }}</span>
                                    @endif
                                </p>
                                @if($report->attachment_path)
                                    <p class="flex items-center gap-1 mt-1 text-[11px] text-tertiary dark:text-dark-tertiary">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                        <span class="truncate">{{ $report->attachment_original_name }}</span>
                                    </p>
                                @endif
                            </div>
                            <x-status-badge :status="$report->status" size="sm" />
                            <svg class="w-4 h-4 text-tertiary dark:text-dark-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </li>
                @endforeach
            </ul>

            @if($reports->hasPages())
                <div class="mt-4">{{ $reports->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
