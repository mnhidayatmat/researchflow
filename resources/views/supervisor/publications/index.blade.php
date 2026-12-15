<x-layouts.app title="Publications">
    <x-slot:header>Publications</x-slot:header>

    @php
        $filterUrl = fn (array $override) => route('supervisor.publications.index', array_filter(array_merge(request()->only(['search', 'stage', 'journal_index', 'quartile']), $override), fn ($v) => $v !== null && $v !== ''));
        $stageTone = fn ($stage) => match ($stage) {
            'published', 'accepted' => 'bg-success/10 text-success',
            'rejected' => 'bg-danger/10 text-danger',
            'revision_required' => 'bg-warning/10 text-warning',
            'submitted', 'under_review' => 'bg-info/10 text-info',
            default => 'bg-surface dark:bg-dark-surface text-secondary dark:text-dark-secondary',
        };
        $filtered = request()->anyFilled(['search', 'stage', 'journal_index', 'quartile']);
    @endphp

    <div class="space-y-6">
        <header class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-primary dark:text-dark-primary">Publications</h2>
                <p class="mt-0.5 text-sm text-secondary dark:text-dark-secondary">Submissions, rejections and reviewer feedback.</p>
            </div>
            <a href="{{ route('supervisor.publications.create') }}" class="press inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-accent text-white text-sm font-semibold shadow-sm hover:bg-amber-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="M12 5v14m7-7H5"/></svg>
                New
            </a>
        </header>

        <div class="grid grid-cols-2 lg:grid-cols-4 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
            @foreach([
                ['label' => 'My records', 'value' => $stats['total'], 'stage' => null],
                ['label' => 'Published', 'value' => $stats['published'], 'stage' => 'published'],
                ['label' => 'Under review', 'value' => $stats['under_review'], 'stage' => 'under_review'],
                ['label' => 'Revision required', 'value' => $stats['revision_required'], 'stage' => 'revision_required'],
            ] as $i => $stat)
                <a href="{{ $filterUrl(['stage' => $stat['stage']]) }}" class="press block px-5 py-4 border-border dark:border-dark-border hover:bg-surface dark:hover:bg-dark-surface {{ $i % 2 === 1 ? 'border-l' : '' }} {{ $i >= 2 ? 'border-t lg:border-t-0' : '' }} {{ $i === 2 ? 'lg:border-l' : '' }}">
                    <p class="text-xs text-secondary dark:text-dark-secondary">{{ $stat['label'] }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-primary dark:text-dark-primary">{{ $stat['value'] }}</p>
                </a>
            @endforeach
        </div>

        <div class="space-y-3">
            <form method="GET" action="{{ route('supervisor.publications.index') }}" x-data class="flex flex-col sm:flex-row sm:items-center gap-3">
                @if(request('stage'))<input type="hidden" name="stage" value="{{ request('stage') }}">@endif
                <label class="search-field flex-1 min-w-0">
                    <span class="sr-only">Search publications</span>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search title or journal" enterkeyhint="search">
                </label>
                <div class="flex items-center gap-2">
                    <select name="journal_index" @change="$el.form.submit()" aria-label="Journal index" class="field !w-auto !py-[7px] !text-[13px]">
                        <option value="">Any index</option>
                        @foreach($journalIndexes as $value => $label)
                            <option value="{{ $value }}" @selected(request('journal_index') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="quartile" @change="$el.form.submit()" aria-label="Quartile" class="field !w-auto !py-[7px] !text-[13px]">
                        <option value="">Any quartile</option>
                        @foreach($quartiles as $value => $label)
                            <option value="{{ $value }}" @selected(request('quartile') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
            <div class="flex items-center gap-2 overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0 pb-1">
                <a href="{{ $filterUrl(['stage' => null]) }}" class="chip press {{ request('stage') ? '' : 'is-active' }}">All stages</a>
                @foreach($stages as $value => $label)
                    <a href="{{ $filterUrl(['stage' => $value]) }}" class="chip press {{ request('stage') === $value ? 'is-active' : '' }}">{{ $label }}</a>
                @endforeach
                @if($filtered)
                    <a href="{{ route('supervisor.publications.index') }}" class="shrink-0 px-2 text-[13px] font-medium text-accent hover:text-amber-700">Clear</a>
                @endif
            </div>
        </div>

        @if($publications->isEmpty())
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-6 py-16 text-center">
                @if($filtered)
                    <p class="text-sm font-medium text-primary dark:text-dark-primary">No matching publications</p>
                    <p class="mt-1 text-xs text-secondary dark:text-dark-secondary">Try a different search or filter.</p>
                @else
                    <p class="text-sm font-medium text-primary dark:text-dark-primary">No publications yet</p>
                    <p class="mt-1 text-xs text-secondary dark:text-dark-secondary max-w-xs mx-auto">Track each submission, its rejections and reviewer feedback.</p>
                    <a href="{{ route('supervisor.publications.create') }}" class="press mt-5 inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-accent text-white text-sm font-semibold hover:bg-amber-700">New Publication</a>
                @endif
            </div>
        @else
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                @foreach($publications as $publication)
                    @php
                        $owned = $publication->user_id === auth()->id();
                        $meta = collect([
                            $publication->journal_index_label !== 'N/A' ? $publication->journal_index_label : null,
                            $publication->quartile,
                            $publication->impact_factor ? 'IF ' . number_format((float) $publication->impact_factor, 3) : null,
                        ])->filter()->implode(' · ');
                    @endphp
                    <{{ $owned ? 'a' : 'div' }} @if($owned) href="{{ route('supervisor.publications.edit', $publication) }}" @endif
                        class="group flex items-start gap-4 px-4 sm:px-5 py-4 {{ $owned ? 'hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors' : '' }}">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start gap-2">
                                <p class="flex-1 min-w-0 text-sm font-medium text-primary dark:text-dark-primary line-clamp-2">{{ $publication->title }}</p>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $stageTone($publication->stage) }}">{{ $publication->stage_label }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-secondary dark:text-dark-secondary truncate">
                                <span class="italic">{{ $publication->journal }}</span>@if($meta) · {{ $meta }}@endif
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-tertiary">
                                <span class="tabular-nums">{{ $publication->submission_date ? 'Submitted ' . $publication->submission_date->format('j M Y') : 'Not submitted' }}</span>
                                <span class="inline-flex items-center gap-1.5" aria-label="Rejection history">
                                    @for($round = 1; $round <= 3; $round++)
                                        @php $rejected = $publication->wasRejectedInRound($round); @endphp
                                        <span class="w-2 h-2 rounded-full {{ $rejected ? 'bg-danger' : 'bg-border dark:bg-dark-border' }}"
                                              title="Round {{ $round }}: {{ $rejected ? 'rejected ' . $publication->{'rejected_' . $round . '_date'}?->format('j M Y') . ($publication->hasReviewerInputForRound($round) ? ' · reviewer input saved' : '') : 'no rejection' }}"></span>
                                    @endfor
                                    @php $rejections = collect(range(1, 3))->filter(fn ($r) => $publication->wasRejectedInRound($r))->count(); @endphp
                                    <span>{{ $rejections ? $rejections . ' ' . Str::plural('rejection', $rejections) : 'No rejections' }}</span>
                                </span>
                                @if(! $owned)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-info/10 px-2 py-0.5 text-[11px] font-medium text-info">Co-author · {{ $publication->user->name }}</span>
                                @endif
                            </div>
                            @if($publication->authors->count() > 0)
                                <p class="mt-1.5 text-xs text-secondary dark:text-dark-secondary truncate" title="{{ $publication->authors->map(fn ($a) => $a->name . (collect([$a->department, $a->institution])->filter()->isNotEmpty() ? ' (' . collect([$a->department, $a->institution])->filter()->implode(', ') . ')' : ''))->implode('; ') }}">
                                    {{ $publication->authors->pluck('name')->implode(', ') }}
                                </p>
                            @endif
                        </div>
                        @if($owned)
                            <svg class="mt-0.5 w-4 h-4 shrink-0 text-tertiary/70 group-hover:text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        @endif
                    </{{ $owned ? 'a' : 'div' }}>
                @endforeach
            </div>

            @if($publications->hasPages())
                <div>{{ $publications->withQueryString()->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
