<x-layouts.app title="Publications">
    <x-slot:header>Publications</x-slot:header>

    @php
        $canManage = auth()->user()->can('update', $student);
        $stageStyles = [
            'draft' => 'bg-tertiary/10 text-secondary',
            'submitted' => 'bg-info/10 text-info',
            'under_review' => 'bg-warning/10 text-amber-700 dark:text-dark-warning',
            'revision_required' => 'bg-accent/10 text-accent',
            'accepted' => 'bg-success/10 text-success',
            'published' => 'bg-success/15 text-success',
            'rejected' => 'bg-danger/10 text-danger',
        ];
        $stats = [
            ['label' => 'Total', 'value' => $publicationTracks->total(), 'color' => 'text-primary dark:text-dark-primary'],
            ['label' => 'Published', 'value' => $student->publicationTracks()->where('stage', 'published')->count(), 'color' => 'text-success'],
            ['label' => 'Under review', 'value' => $student->publicationTracks()->where('stage', 'under_review')->count(), 'color' => 'text-amber-700 dark:text-dark-warning'],
            ['label' => 'Needs revision', 'value' => $student->publicationTracks()->where('stage', 'revision_required')->count(), 'color' => 'text-accent'],
        ];
    @endphp

    <div class="max-w-5xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="page-title text-base font-semibold text-primary dark:text-dark-primary">Publications</h2>
                <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">{{ $student->user->name }}'s journal submissions and reviewer feedback</p>
            </div>
            @if($canManage)
                <a href="{{ route('publications.create', $student) }}" class="press inline-flex items-center justify-center gap-2 min-h-[44px] sm:min-h-[40px] px-5 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700 shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Add publication
                </a>
            @endif
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border divide-x divide-border dark:divide-dark-border overflow-hidden">
            @foreach($stats as $stat)
                <div class="p-4 sm:p-5 {{ $loop->index >= 2 ? 'border-t sm:border-t-0 border-border dark:border-dark-border' : '' }}">
                    <p class="text-2xl font-semibold tabular-nums {{ $stat['color'] }}">{{ $stat['value'] }}</p>
                    <p class="text-xs text-secondary dark:text-dark-secondary mt-0.5">{{ $stat['label'] }}</p>
                </div>
            @endforeach
        </div>

        @if($publicationTracks->isEmpty())
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border">
                <div class="flex flex-col items-center justify-center text-center py-14 px-6">
                    <div class="w-16 h-16 rounded-3xl bg-gradient-to-br from-accent/15 to-accent/5 flex items-center justify-center mb-5">
                        <svg class="w-8 h-8 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </div>
                    <h3 class="text-base font-semibold text-primary dark:text-dark-primary mb-1">No publications yet</h3>
                    <p class="text-sm text-secondary dark:text-dark-secondary max-w-sm {{ $canManage ? 'mb-6' : '' }}">Track each manuscript from draft to published, including reviewer comments after a rejection.</p>
                    @if($canManage)
                        <a href="{{ route('publications.create', $student) }}" class="press inline-flex items-center gap-2 min-h-[44px] px-5 rounded-xl text-sm font-semibold bg-accent text-white hover:bg-amber-700">Add publication</a>
                    @endif
                </div>
            </div>
        @else
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border dark:divide-dark-border">
                @foreach($publicationTracks as $publicationTrack)
                    @php
                        $rejections = collect([1, 2, 3])->filter(fn ($r) => $publicationTrack->wasRejectedInRound($r));
                    @endphp
                    <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-start gap-3 sm:gap-5">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $stageStyles[$publicationTrack->stage] ?? 'bg-accent/10 text-accent' }}">{{ $publicationTrack->stage_label }}</span>
                                @if($publicationTrack->quartile)
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary border border-border dark:border-dark-border">{{ $publicationTrack->quartile }}</span>
                                @endif
                            </div>
                            <p class="text-sm font-semibold text-primary dark:text-dark-primary leading-snug">{{ $publicationTrack->title }}</p>
                            <p class="text-xs text-secondary dark:text-dark-secondary mt-1">
                                {{ $publicationTrack->journal }}
                                @if($publicationTrack->impact_factor) · IF <span class="tabular-nums">{{ number_format((float) $publicationTrack->impact_factor, 3) }}</span> @endif
                                @if($publicationTrack->submission_date) · Submitted {{ $publicationTrack->submission_date->format('d M Y') }} @endif
                            </p>
                            @if($rejections->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5 mt-2.5">
                                    @foreach($rejections as $round)
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-danger/5 dark:bg-dark-danger-light px-2 py-1 text-[11px] text-danger">
                                            Rejected {{ $publicationTrack->{'rejected_' . $round . '_date'}?->format('d M Y') }}
                                            <span class="text-secondary dark:text-dark-secondary">· {{ $publicationTrack->hasReviewerInputForRound($round) ? 'comments saved' : 'no comments' }}</span>
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        @if($canManage)
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('publications.edit', [$student, $publicationTrack]) }}" class="press inline-flex items-center justify-center min-h-[40px] px-4 rounded-xl text-sm font-medium text-primary dark:text-dark-primary border border-border dark:border-dark-border hover:bg-surface dark:hover:bg-dark-surface">Edit</a>
                                <form method="POST" action="{{ route('publications.destroy', [$student, $publicationTrack]) }}" onsubmit="return confirm('Delete this publication record?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="press inline-flex items-center justify-center w-10 h-10 rounded-xl text-tertiary hover:text-danger hover:bg-danger/10" aria-label="Delete publication">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if($publicationTracks->hasPages())
            <div>{{ $publicationTracks->links() }}</div>
        @endif
    </div>
</x-layouts.app>
