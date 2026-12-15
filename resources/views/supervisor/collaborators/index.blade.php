<x-layouts.app title="Collaborators">
    <x-slot:header>Collaborators</x-slot:header>

    @php
        $categories = ['academic' => 'Academic', 'industry' => 'Industry', 'government' => 'Government', 'ngo' => 'NGO', 'other' => 'Other'];
        $filterUrl = fn (array $override) => route('supervisor.collaborators.index', array_filter(array_merge(request()->only(['search', 'category', 'country', 'reviewer_only']), $override), fn ($v) => $v !== null && $v !== ''));
        $reviewerOnly = request()->boolean('reviewer_only');
        $filtered = request()->anyFilled(['search', 'category', 'country', 'reviewer_only']);
    @endphp

    <div class="space-y-6">
        <header class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-primary dark:text-dark-primary">Collaborators</h2>
                <p class="mt-0.5 text-sm text-secondary dark:text-dark-secondary">Academic, industry and government contacts.</p>
            </div>
            <a href="{{ route('supervisor.collaborators.create') }}" class="press inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-accent text-white text-sm font-semibold shadow-sm hover:bg-amber-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="M12 5v14m7-7H5"/></svg>
                New
            </a>
        </header>

        <div class="grid grid-cols-2 lg:grid-cols-4 bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden">
            @foreach([
                ['label' => 'Contacts', 'value' => $stats['total']],
                ['label' => 'Academic', 'value' => $stats['academic']],
                ['label' => 'Industry', 'value' => $stats['industry']],
                ['label' => 'Suggested reviewers', 'value' => $stats['reviewers']],
            ] as $i => $stat)
                <div class="px-5 py-4 border-border dark:border-dark-border {{ $i % 2 === 1 ? 'border-l' : '' }} {{ $i >= 2 ? 'border-t lg:border-t-0' : '' }} {{ $i === 2 ? 'lg:border-l' : '' }}">
                    <p class="text-xs text-secondary dark:text-dark-secondary">{{ $stat['label'] }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-primary dark:text-dark-primary">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="space-y-3">
            <form method="GET" action="{{ route('supervisor.collaborators.index') }}">
                @foreach(request()->only(['category', 'country', 'reviewer_only']) as $key => $value)
                    @if($value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                @endforeach
                <label class="search-field block">
                    <span class="sr-only">Search collaborators</span>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name, organization, expertise or country" enterkeyhint="search">
                </label>
            </form>
            <div class="flex items-center gap-2 overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0 pb-1">
                <a href="{{ $filterUrl(['category' => null]) }}" class="chip press {{ request('category') ? '' : 'is-active' }}">All</a>
                @foreach($categories as $value => $label)
                    <a href="{{ $filterUrl(['category' => $value]) }}" class="chip press {{ request('category') === $value ? 'is-active' : '' }}">{{ $label }}</a>
                @endforeach
                <span class="w-px h-5 bg-border dark:bg-dark-border shrink-0 mx-1" aria-hidden="true"></span>
                <a href="{{ $filterUrl(['reviewer_only' => $reviewerOnly ? null : 1]) }}" class="chip press {{ $reviewerOnly ? 'is-active' : '' }}" aria-pressed="{{ $reviewerOnly ? 'true' : 'false' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Reviewers
                </a>
                @if(request('country'))
                    <a href="{{ $filterUrl(['country' => null]) }}" class="chip press is-active">{{ request('country') }} ×</a>
                @endif
                @if($filtered)
                    <a href="{{ route('supervisor.collaborators.index') }}" class="shrink-0 px-2 text-[13px] font-medium text-accent hover:text-amber-700">Clear</a>
                @endif
            </div>
        </div>

        @if($collaborators->isEmpty())
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border px-6 py-16 text-center">
                @if($filtered)
                    <p class="text-sm font-medium text-primary dark:text-dark-primary">No matching contacts</p>
                    <p class="mt-1 text-xs text-secondary dark:text-dark-secondary">Try a different search or filter.</p>
                @else
                    <p class="text-sm font-medium text-primary dark:text-dark-primary">No collaborators yet</p>
                    <p class="mt-1 text-xs text-secondary dark:text-dark-secondary max-w-xs mx-auto">Keep collaborator and reviewer details in one place.</p>
                    <a href="{{ route('supervisor.collaborators.create') }}" class="press mt-5 inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-accent text-white text-sm font-semibold hover:bg-amber-700">New Collaborator</a>
                @endif
            </div>
        @else
            <div class="bg-card dark:bg-dark-card rounded-2xl border border-border dark:border-dark-border overflow-hidden divide-y divide-border-light dark:divide-dark-border">
                @foreach($collaborators as $collaborator)
                    <a href="{{ route('supervisor.collaborators.show', $collaborator) }}" class="group flex items-center gap-3 sm:gap-4 px-4 sm:px-5 py-3.5 hover:bg-surface dark:hover:bg-dark-surface active:bg-surface transition-colors">
                        <x-avatar :name="$collaborator->name" size="md" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-primary dark:text-dark-primary truncate">{{ $collaborator->name }}</p>
                            <p class="text-xs text-secondary dark:text-dark-secondary truncate">
                                {{ collect([$collaborator->position_title, $collaborator->institution_name])->filter()->implode(' · ') }}
                            </p>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] text-tertiary">{{ $collaborator->category_label }}@if($collaborator->country) · {{ $collaborator->country }}@endif</span>
                                @if($collaborator->expertise_area)
                                    <span class="text-[11px] text-tertiary truncate max-w-[16rem]">· {{ $collaborator->expertise_area }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="hidden sm:flex items-center gap-1 shrink-0">
                            @if($collaborator->suitable_for_grant)
                                <span class="rounded-full bg-success/10 px-2 py-0.5 text-[11px] font-medium text-success">Grant</span>
                            @endif
                            @if($collaborator->suitable_for_publication)
                                <span class="rounded-full bg-info/10 px-2 py-0.5 text-[11px] font-medium text-info">Paper</span>
                            @endif
                            @if($collaborator->suggested_reviewer)
                                <span class="rounded-full bg-accent/10 px-2 py-0.5 text-[11px] font-medium text-accent">Reviewer</span>
                            @endif
                        </div>
                        <svg class="w-4 h-4 shrink-0 text-tertiary/70 group-hover:text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @endforeach
            </div>

            @if($collaborators->hasPages())
                <div>{{ $collaborators->withQueryString()->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
